<?php

namespace App\Imports;

use App\Models\Department;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Validators\Failure;
use Throwable;

class StudentsImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure, SkipsOnError, WithChunkReading
{
    private ?int $studentRoleId = null;
    private array $departments = [];
    private array $sections = [];
    private array $createdUserIds = [];

    public function __construct()
    {
        $this->studentRoleId = Role::query()->where('role_name', User::ROLE_STUDENT)->first()?->id;
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // 1. Identify Student Number (StudID, Student Number, etc.)
        $studentNumber = $row['student_number'] ?? $row['student_id'] ?? $row['id_number'] ?? $row['studid'] ?? $row['id'] ?? null;
        
        if (empty($studentNumber)) {
            return null;
        }

        // 2. Identify Email
        $email = $row['email'] ?? $row['email_address'] ?? $row['e_mail'] ?? $row['emailaddress'] ?? null;

        // 3. Handle Name Parsing
        $firstName = $row['first_name'] ?? $row['firstname'] ?? $row['fname'] ?? $row['2'] ?? '';
        $middleName = $row['middle_name'] ?? $row['middlename'] ?? $row['mname'] ?? $row['mi'] ?? $row['3'] ?? '';
        $lastName = $row['last_name'] ?? $row['lastname'] ?? $row['lname'] ?? '';
        
        // If first/middle/last are empty, check for single "name" columns
        if (empty($firstName) && empty($lastName)) {
            $fullName = $row['name'] ?? $row['full_name'] ?? $row['fullname'] ?? $row['student_name'] ?? $row['studentname'] ?? '';
        } else {
            $fullName = trim(preg_replace('/\s+/', ' ', $firstName . ' ' . $middleName . ' ' . $lastName));
        }

        if (empty($fullName)) {
            $fullName = 'Student ' . $studentNumber;
        }

        // 4. Identify Department and Section
        $departmentName = $row['department'] ?? $row['course'] ?? $row['program'] ?? $row['dept'] ?? null;
        
        $yearLevel = $row['yearlevel'] ?? $row['year_level'] ?? $row['year'] ?? $row['yr'] ?? $row['grade'] ?? null;
        if (!empty($yearLevel)) {
            preg_match('/\d/', $yearLevel, $m);
            $yearLevel = $m[0] ?? $yearLevel;
        }
        
        $sectionLetter = $row['section'] ?? $row['sec'] ?? $row['block'] ?? '';
        
        $sectionString = '';
        if (!empty($departmentName) && !empty($yearLevel) && !empty($sectionLetter) && strlen($sectionLetter) <= 2) {
            $sectionString = $departmentName . ' ' . $yearLevel . $sectionLetter;
        } else if (!empty($yearLevel) && !empty($sectionLetter) && strlen($sectionLetter) <= 2) {
            $sectionString = $yearLevel . $sectionLetter;
        } else {
            $sectionString = $sectionLetter;
        }

        $departmentId = $this->getDepartmentId($departmentName);
        $sectionId = $this->getSectionId($sectionString, $departmentId);

        // 5. Update or Create User
        $user = User::where('student_number', $studentNumber)->first();

        if ($user) {
            $user->update([
                'name' => $fullName,
                'email' => $email ?? $user->email,
                'role_id' => $this->studentRoleId,
                'department_id' => $departmentId,
                'section_id' => $sectionId,
            ]);
            return null; // Return null so Laravel Excel doesn't try to insert it again
        }

        $newUser = User::query()->create([
            'student_number' => $studentNumber,
            'name' => $fullName,
            'email' => $email,
            'role_id' => $this->studentRoleId,
            'department_id' => $departmentId,
            'section_id' => $sectionId,
            'password' => $studentNumber, // Set default password to student number
            'status' => 'pending_email',
            'must_change_password' => true,
            'qr_token' => (string) Str::uuid(),
        ]);

        $this->createdUserIds[] = $newUser->id;
        return null;
    }

    public function getCreatedUserIds(): array
    {
        return $this->createdUserIds;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function rules(): array
    {
        return [
            // Removed strict validation to allow various header names.
            // Empty rows or rows without a student ID are handled in the model() method.
        ];
    }

    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            \Illuminate\Support\Facades\Log::warning('Excel Import Validation Failure', [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors(),
                'values' => $failure->values(),
            ]);
        }
    }

    public function onError(Throwable $e)
    {
        \Illuminate\Support\Facades\Log::error('Excel Import Error', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
    }

    private function getDepartmentId(?string $departmentName): ?int
    {
        if (empty($departmentName)) {
            return null;
        }

        $name = trim($departmentName);
        $upperName = strtoupper($name);
        
        // Map common acronyms and variations to their new full names
        $acronymMap = [
            'BSIT' => 'College of Computer Studies',
            'BEED' => 'College of Teacher Education',
            'BEED-GE' => 'College of Teacher Education',
            'BSAB' => 'College of Agriculture & Forestry',
            'BS AGRI BUS' => 'College of Agriculture & Forestry',
        ];
        
        if (array_key_exists($upperName, $acronymMap)) {
            $name = $acronymMap[$upperName];
        }

        if (array_key_exists($name, $this->departments)) {
            return $this->departments[$name];
        }

        $department = Department::query()
            ->where('department_name', 'like', "%{$name}%")
            ->first();
            
        $this->departments[$name] = $department ? $department->id : null;
        return $this->departments[$name];
    }

    private function getSectionId(?string $sectionName, ?int $departmentId): ?int
    {
        if (empty($sectionName)) {
            return null;
        }

        $name = trim($sectionName);
        $cacheKey = $departmentId . '_' . $name;
        
        if (array_key_exists($cacheKey, $this->sections)) {
            return $this->sections[$cacheKey];
        }

        $query = Section::query()->where('section_name', 'like', "%{$name}%");
        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $section = $query->first();
        $this->sections[$cacheKey] = $section ? $section->id : null;
        return $this->sections[$cacheKey];
    }
}
