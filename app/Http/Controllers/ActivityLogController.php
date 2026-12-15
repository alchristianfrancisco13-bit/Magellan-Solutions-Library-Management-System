<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    /**
     * Display the paginated administrative activity and audit log.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $subjectType = (string) $request->string('subject_type', 'all');
        $action = (string) $request->string('action', 'all');

        $logs = ActivityLog::query()
            ->when($subjectType !== 'all', fn ($query) => $query->where('subject_type', $subjectType))
            ->when($action !== 'all', fn ($query) => $query->where('action', $action))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('subject_label', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'actor_name' => $log->actor_name,
                'actor_role' => $log->actor_role,
                'action' => $log->action,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'subject_label' => $log->subject_label,
                'description' => $log->description,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at?->format('Y-m-d h:i A') ?? '',
                'created_ago' => $log->created_at?->diffForHumans() ?? '',
            ]);

        return Inertia::render('ActivityLogs/Index', [
            'logs' => $logs,
            'summary' => [
                'totalLogs' => ActivityLog::count(),
                'bookLogs' => ActivityLog::where('subject_type', 'Book')->count(),
                'memberLogs' => ActivityLog::where('subject_type', 'Member')->count(),
                'todayLogs' => ActivityLog::whereDate('created_at', now()->toDateString())->count(),
            ],
            'filters' => [
                'search' => $search,
                'subject_type' => $subjectType,
                'action' => $action,
            ],
        ]);
    }
}
