<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $student */
        $student = Auth::user();
        $search = trim($request->string('q')->toString());
        $visibility = $request->string('visibility')->toString();
        $sort = $request->string('sort')->toString() ?: 'latest';

        $query = Announcement::query()
            ->published()
            ->visibleToUser($student)
            ->when($visibility !== '' && in_array($visibility, ['public', 'private'], true), fn (Builder $builder) => $builder->where('visibility', $visibility))
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%');
                });
            });

        if ($sort === 'oldest') {
            $query->orderBy('created_at');
        } else {
            $query->orderByDesc('created_at');
        }

        return view('student.announcements.index', [
            'announcements' => $query
                ->paginate(9)
                ->withQueryString()
                ->through(fn (Announcement $announcement): array => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'description' => $announcement->description ?: str($announcement->message)->limit(160)->toString(),
                    'visibility' => ucfirst($announcement->visibility),
                    'created_at' => $announcement->created_at->format('M d, Y'),
                    'priority' => $this->priorityLabel($announcement),
                ]),
            'filters' => [
                'q' => $search,
                'visibility' => $visibility,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(int $announcement): View
    {
        /** @var User $student */
        $student = Auth::user();

        $record = Announcement::query()
            ->published()
            ->visibleToUser($student)
            ->findOrFail($announcement);

        return view('student.announcements.show', [
            'announcement' => $record,
        ]);
    }

    private function priorityLabel(Announcement $announcement): string
    {
        $text = Str::lower(trim(
            $announcement->title.' '.$announcement->description.' '.$announcement->message
        ));

        if (Str::contains($text, ['urgent', 'important', 'deadline', 'immediate'])) {
            return 'High';
        }

        if ($announcement->created_at !== null && $announcement->created_at->greaterThanOrEqualTo(now()->subDays(3))) {
            return 'New';
        }

        return 'Normal';
    }
}
