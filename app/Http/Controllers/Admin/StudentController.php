<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Mail\StudentCredentialsMail;
use App\Models\EmailLog;
use App\Models\ImportLog;
use App\Imports\StudentsImport;
use App\Models\User;
use App\Support\AppUrl;
use App\Services\AttendanceService;
use App\Services\StudentNumberService;
use App\Services\StudentService;
use App\Support\StudentSectionRules;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class StudentController extends Controller
{
    public function index(StudentService $studentService): View
    {
        return view('admin.students.index', [
            'students' => $studentService->getStudents(),
            'studentService' => $studentService,
            'importLogs' => \App\Models\ImportLog::with('user')->orderByDesc('created_at')->limit(10)->get(),
        ]);
    }

    public function show(int $student, AttendanceService $attendanceService): View
    {
        $record = $this->studentQuery()
            ->with(['role', 'department', 'section'])
            ->findOrFail($student);

        return view('admin.students.show', [
            'student' => $record,
            'semesterSummary' => $attendanceService->getStudentSemesterSummary($record),
        ]);
    }

    public function create(StudentService $studentService): View
    {
        $sections = $studentService->getSections();

        return view('admin.students.create', [
            'roles' => $studentService->getRoles(),
            'departments' => $studentService->getDepartments(),
            'sections' => $sections,
            'sectionRules' => StudentSectionRules::map(),
            'sectionsForDropdown' => $this->sectionsForDropdown($sections),
        ]);
    }

    public function search(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $query = $request->query('q');
        
        if (blank($query)) {
            return response()->json([]);
        }

        $users = User::query()
            ->with(['department', 'section'])
            ->where('name', 'like', "%{$query}%")
            ->orWhere('student_number', 'like', "%{$query}%")
            ->limit(10)
            ->get()
            ->map(function ($user) {
                // Parse year from section if possible
                $year = null;
                if ($user->section) {
                    $parsed = StudentSectionRules::parseSectionName($user->section->section_name);
                    $year = $parsed['year'] ?? null;
                }
                
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'student_number' => $user->student_number,
                    'email' => $user->email,
                    'department_id' => $user->department_id,
                    'section_id' => $user->section_id,
                    'year' => $year,
                ];
            });

        return response()->json($users);
    }

    public function analyzeImport(\Illuminate\Http\Request $request): View|RedirectResponse
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,csv'
        ]);

        try {
            $file = $request->file('file');
            $path = $file->store('temp_imports');
            
            // Analyze the file
            $collection = Excel::toCollection(new class implements \Maatwebsite\Excel\Concerns\WithHeadingRow {}, $path)->first();
            $totalRows = $collection ? $collection->count() : 0;
            
            $existingStudentNumbers = User::pluck('student_number')->toArray();
            
            $duplicateCount = 0;
            $newCount = 0;
            
            if ($collection) {
                foreach ($collection as $row) {
                    $studentNumber = $row['student_number'] ?? $row['student_id'] ?? $row['id_number'] ?? $row['studid'] ?? $row['id'] ?? null;
                    if (empty($studentNumber)) continue;
                    
                    if (in_array((string)$studentNumber, $existingStudentNumbers)) {
                        $duplicateCount++;
                    } else {
                        $newCount++;
                    }
                }
            }

            return view('admin.students.import-preview', [
                'filePath' => $path,
                'fileName' => $file->getClientOriginalName(),
                'totalRows' => $totalRows,
                'duplicateCount' => $duplicateCount,
                'newCount' => $newCount,
            ]);

        } catch (\Throwable $e) {
            return redirect()->route('admin.students.index')->with('error', 'An error occurred during analysis: ' . $e->getMessage());
        }
    }

    public function processImport(\Illuminate\Http\Request $request): RedirectResponse
    {
        $request->validate([
            'file_path' => 'required|string',
            'file_name' => 'required|string',
        ]);

        $filePath = $request->input('file_path');
        
        if (!Storage::exists($filePath)) {
            return redirect()->route('admin.students.index')->with('error', 'Import file not found or expired.');
        }

        try {
            // Dispatch the import to be processed in the background queue
            \App\Jobs\ProcessStudentImportJob::dispatch(
                $filePath,
                $request->input('file_name'),
                Auth::id()
            );

            return redirect()->route('admin.students.index')->with('success', "Import has been queued. It will process in the background. You'll see the records appear shortly.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.students.index')->with('error', 'An error occurred during import: ' . $e->getMessage());
        }
    }

    public function store(StoreStudentRequest $request, StudentNumberService $studentNumberService): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['year']);
        $validated['must_change_password'] = false;
        $validated['qr_token'] = $validated['qr_token'] ?? (string) Str::uuid();

        // Generate a readable temporary password when the form leaves it blank.
        $plainPassword = filled($validated['password'] ?? null)
            ? $validated['password']
            : $this->generateTemporaryPassword();
        $validated['password'] = $plainPassword;

        // Auto-generate student number and create record within transaction to prevent race conditions
        $maxRetries = 3;
        $attempt = 0;
        $student = null;
        $isUpsert = false;

        while ($attempt < $maxRetries && $student === null) {
            try {
                $student = DB::transaction(function () use ($validated, $studentNumberService, &$isUpsert) {
                    $data = $validated; // Copy to allow modification

                    // Auto-generate student number if not provided, inside transaction
                    if (blank($data['student_number'] ?? null)) {
                        $data['student_number'] = $studentNumberService->generate();
                    }

                    // Check if exists for upsert
                    $existingUser = User::where('student_number', $data['student_number'])->first();
                    if (!$existingUser && isset($data['email'])) {
                        $existingUser = User::where('email', $data['email'])->first();
                    }
                    
                    if ($existingUser) {
                        $isUpsert = true;
                        
                        // Hash the password since we are bypassing the default observer/create hooks
                        if (isset($data['password'])) {
                            $data['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
                            $data['must_change_password'] = true;
                        }
                        
                        $existingUser->update($data);
                        return $existingUser;
                    }

                    return User::query()->create($data);
                });
            } catch (Throwable $e) {
                if ($this->isStudentNumberUniqueConstraint($e)) {
                    $attempt++;
                    if ($attempt >= $maxRetries) {
                        throw $e;
                    }
                } else {
                    throw $e;
                }
            }
        }

        $statusMessage = $isUpsert ? 'Account updated successfully.' : 'Account created successfully.';

        $mailError = $this->sendCredentialMail($student, $plainPassword);
        $mailSent = $mailError === null;
        $mailMessage = $mailSent
            ? 'Credentials email sent successfully.'
            : 'The account was saved, but the credentials email could not be sent. '.$mailError;

        return redirect()
            ->route('admin.students.index')
            ->with('success', trim($statusMessage.' '.$mailMessage));
    }

    public function edit(int $student, StudentService $studentService): View
    {
        $sections = $studentService->getSections();

        return view('admin.students.edit', [
            'student' => $studentService->findStudent($student),
            'roles' => $studentService->getRoles(),
            'departments' => $studentService->getDepartments(),
            'sections' => $sections,
            'sectionRules' => StudentSectionRules::map(),
            'sectionsForDropdown' => $this->sectionsForDropdown($sections),
        ]);
    }

    public function update(StoreStudentRequest $request, int $student): RedirectResponse
    {
        $record = $this->studentQuery()->findOrFail($student);
        $validated = $request->validated();
        unset($validated['year']);

        $plainPassword = null;
        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        } else {
            $plainPassword = $validated['password'];
            $validated['must_change_password'] = true;
        }

        if (blank($validated['student_number'] ?? null)) {
            $validated['student_number'] = DB::transaction(
                fn () => app(StudentNumberService::class)->generate()
            );
        }

        $record->update($validated);

        $mailMessage = '';
        if ($plainPassword !== null) {
            $mailError = $this->sendCredentialMail($record->fresh(), $plainPassword);
            $mailMessage = $mailError === null
                ? ' A new password was generated and sent to the student.'
                : ' The account was updated, but the credentials email could not be sent. ' . $mailError;
        }

        return redirect()
            ->route('admin.students.index')
            ->with('success', trim('Account updated successfully.' . $mailMessage));
    }

    public function resendCredentials(int $student): RedirectResponse
    {
        $record = $this->studentQuery()->findOrFail($student);

        if (blank($record->email)) {
            return redirect()
                ->back()
                ->with('error', 'This student does not have an email address to send credentials to.');
        }

        $plainPassword = $this->generateTemporaryPassword();
        $originalPassword = $record->getRawOriginal('password');

        $record->password = $plainPassword;
        $record->must_change_password = false;
        $record->save();

        $mailError = $this->sendCredentialMail($record->fresh(), $plainPassword);

        if ($mailError !== null) {
            DB::table('users')
                ->where('id', $record->id)
                ->update([
                    'password' => $originalPassword,
                    'updated_at' => now(),
                ]);

            return redirect()
                ->back()
                ->with('error', 'The password was not changed because the credentials email could not be sent. '.$mailError);
        }

        return redirect()
            ->back()
            ->with('success', 'A new permanent password was generated and sent to the student email address.');
    }

    public function regenerateQr(int $student, \App\Services\QrCodeService $qrCodeService): RedirectResponse
    {
        $record = $this->studentQuery()->findOrFail($student);
        $qrCodeService->regenerateStudentToken($record);

        return redirect()
            ->back()
            ->with('success', "The QR token for {$record->name} has been rotated. Their old QR pass is now invalid.");
    }

    public function destroy(int $student): RedirectResponse
    {
        $record = $this->studentQuery()->findOrFail($student);

        if ((int) Auth::id() === $record->id) {
            return redirect()
                ->route('admin.students.index')
                ->with('status', 'You cannot delete the account you are currently using.');
        }

        $record->delete();

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Account record removed successfully.');
    }

    private function sendCredentialMail(User $student, string $plainPassword): ?string
    {
        if (blank($student->email)) {
            return 'Student email address is missing.';
        }

        $subject = 'Your SSG Management System Access';
        $message = 'Your account is ready. Use your assigned email and password to access the student portal.';

        try {
            Mail::to($student->email)->send(
                new StudentCredentialsMail(
                    studentName: $student->name,
                    studentEmail: $student->email,
                    temporaryPassword: $plainPassword,
                    loginUrl: AppUrl::route('login'),
                    studentQrToken: $student->qr_token,
                )
            );

            EmailLog::query()->create([
                'user_id' => $student->id,
                'email' => $student->email,
                'subject' => $subject,
                'message' => $message,
                'status' => 'sent',
                'email_type' => 'student_credentials',
                'sent_at' => now(),
            ]);

            return null;
        } catch (Throwable $exception) {
            EmailLog::query()->create([
                'user_id' => $student->id,
                'email' => $student->email,
                'subject' => $subject,
                'message' => $message,
                'status' => 'failed',
                'email_type' => 'student_credentials',
                'error_message' => $exception->getMessage(),
                'sent_at' => now(),
                'last_attempt_at' => now(),
            ]);

            return $this->humanizeMailError($exception);
        }
    }

    private function humanizeMailError(Throwable $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, '535-5.7.8') || str_contains($message, 'Username and Password not accepted')) {
            return 'SMTP authentication failed (Gmail rejected the current app password). Update MAIL_PASSWORD in .env with a new Gmail App Password, then run `php artisan config:clear`.';
        }

        return 'Mail error: '.str($message)->limit(220)->toString();
    }

    private function sectionsForDropdown(array $sections): array
    {
        $groupedSections = [];

        foreach ($sections as $section) {
            if (! isset($section['year'], $section['department_id'], $section['letter']) || $section['year'] === null) {
                continue;
            }

            $groupedSections[$section['year']][] = [
                'id' => $section['id'],
                'name' => $section['section_name'],
                'department_id' => $section['department_id'],
                'department_code' => $section['department_code'],
                'letter' => $section['letter'],
            ];
        }

        return $groupedSections;
    }

    private function studentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return User::query()
            ->whereHas(
                'role',
                fn ($roleQuery) => $roleQuery->whereIn('role_name', StudentService::manageableRoleNames())
            );
    }

    private function generateTemporaryPassword(): string
    {
        $upper = chr(random_int(65, 90));
        $lower = chr(random_int(97, 122));
        $digits = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $chars = str_split($upper . $lower . $digits);
        shuffle($chars);

        return implode('', $chars);
    }

    private function isStudentNumberUniqueConstraint(Throwable $exception): bool
    {
        if ($exception instanceof UniqueConstraintViolationException) {
            return str_contains($exception->getMessage(), 'users_student_number_unique');
        }

        return str_contains($exception->getMessage(), 'Duplicate entry')
            && str_contains($exception->getMessage(), 'users_student_number_unique');
    }
}
