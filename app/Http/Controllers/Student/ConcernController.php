<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConcernRequest;
use App\Models\Concern;
use App\Models\User;
use App\Services\ConcernService;
use App\Services\SystemNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConcernController extends Controller
{
    public function index(Request $request): View
    {
        /** @var \App\Models\User $student */
        $student = Auth::user();
        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'latest';

        $query = Concern::query()
            ->with(['replier', 'source'])
            ->where('submitted_by_user_id', $student->id)
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('reply_message', 'like', '%'.$search.'%');
                });
            })
            ->when($status !== '' && in_array($status, ['pending', 'in_review', 'resolved'], true), fn (Builder $builder) => $builder->where('status', $status));

        if ($sort === 'oldest') {
            $query->orderBy('created_at');
        } else {
            $query->orderByDesc('created_at');
        }

        return view('student.concerns.index', [
            'concerns' => $query
                ->paginate(10)
                ->withQueryString(),
            'filters' => [
                'q' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(ConcernService $concernService): View
    {
        /** @var \App\Models\User $student */
        $student = Auth::user();

        return view('student.concerns.create', [
            'titleOptions' => $concernService->titleOptionsForStudent($student),
        ]);
    }

    public function store(
        StoreConcernRequest $request,
        ConcernService $concernService,
        SystemNotificationService $notificationService
    ): RedirectResponse
    {
        /** @var \App\Models\User $student */
        $student = Auth::user();

        $sourceReference = $request->string('source_reference')->toString();
        $sourceModel = $concernService->resolveStudentSource($student, $sourceReference);

        if ($sourceModel === null) {
            return back()
                ->withErrors(['source_reference' => 'Please choose a valid announcement or event title.'])
                ->withInput();
        }

        $concern = Concern::query()->create([
            'title' => $sourceModel instanceof \App\Models\Announcement
                ? $sourceModel->title
                : $sourceModel->event_title,
            'source_type' => $sourceModel::class,
            'source_id' => $sourceModel->id,
            'description' => $request->string('description')->toString(),
            'submitted_by_user_id' => $student->id,
        ]);

        $notificationService->createForUser(
            $student,
            'Concern Submitted',
            'Your concern "'.$concern->title.'" was submitted successfully.',
            'concern',
            route('student.concerns.show', $concern->id),
            null,
            $concern->id,
        );

        $managementUsers = User::query()
            ->with('role')
            ->whereHas('role', fn ($query) => $query->whereIn('role_name', [User::ROLE_ADMIN, User::ROLE_OFFICER, User::ROLE_SSG_OFFICER]))
            ->get();

        foreach ($managementUsers as $manager) {
            $link = $manager->isAdmin()
                ? route('admin.concerns.show', $concern->id)
                : route('officer.concerns.show', $concern->id);

            $notificationService->createForUser(
                $manager,
                'New Student Concern',
                $student->name.' submitted a new concern: '.$concern->title,
                'concern',
                $link,
                null,
                $concern->id,
            );
        }

        return redirect()
            ->route('student.concerns.index')
            ->with('success', 'Concern submitted successfully.');
    }

    public function show(int $concern): View
    {
        /** @var \App\Models\User $student */
        $student = Auth::user();

        $record = Concern::query()
            ->with(['replier', 'source'])
            ->where('submitted_by_user_id', $student->id)
            ->findOrFail($concern);

        $timeline = collect([
            [
                'title' => 'Concern submitted',
                'message' => $record->description,
                'author' => $student->name,
                'time' => $record->created_at?->format('M d, Y h:i A') ?? 'N/A',
                'tone' => 'info',
            ],
            filled($record->reply_message) ? [
                'title' => 'SSG reply posted',
                'message' => $record->reply_message,
                'author' => $record->replier?->name ?? 'SSG Team',
                'time' => optional($record->replied_at)->format('M d, Y h:i A') ?? 'N/A',
                'tone' => 'success',
            ] : null,
        ])->filter()->values()->all();

        return view('student.concerns.show', [
            'concern' => $record,
            'timeline' => $timeline,
        ]);
    }
}
