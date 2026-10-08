<?php

namespace App\Http\Controllers;

use App\Models\ContactActivity;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class TaskCalendarController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $month = $this->selectedMonth($request->string('month')->toString());
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $selectedUserId = $request->integer('user_id') ?: null;

        $tasksQuery = ContactActivity::query()
            ->with(['contact.assignedUser', 'prospectContact', 'assignedUser'])
            ->where('type', 'task');

        if ($user?->isAdmin()) {
            $tasksQuery->when($selectedUserId, fn ($query) => $query->where('assigned_user_id', $selectedUserId));
        } else {
            $tasksQuery->where(function ($query) use ($user) {
                $query->where('assigned_user_id', $user->id)
                    ->orWhere(function ($fallback) use ($user) {
                        $fallback->whereNull('assigned_user_id')
                            ->whereHas('contact', fn ($contact) => $contact->where('user_id', $user->id));
                    });
            });
        }

        $datedTasks = (clone $tasksQuery)
            ->whereBetween('activity_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->orderBy('activity_at')
            ->get();

        $undatedTasks = (clone $tasksQuery)
            ->whereNull('activity_at')
            ->latest()
            ->limit(20)
            ->get();

        $days = collect(CarbonPeriod::create(
            $start->copy()->startOfWeek(Carbon::MONDAY),
            $end->copy()->endOfWeek(Carbon::SUNDAY),
        ));

        return view('task-calendar.index', [
            'days' => $days,
            'tasksByDate' => $datedTasks->groupBy(fn ($task) => $task->activity_at->toDateString()),
            'undatedTasks' => $undatedTasks,
            'month' => $month,
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'selectedUserId' => $selectedUserId,
            'users' => $user?->isAdmin() ? User::where('is_active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    private function selectedMonth(?string $month): Carbon
    {
        if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            return Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
