<?php

namespace App\Console\Commands;

use App\Models\ContactActivity;
use App\Models\User;
use App\Services\ResendMailer;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendDailyTasks extends Command
{
    protected $signature = 'tasks:send-daily {--date= : Fecha a enviar en formato YYYY-MM-DD} {--dry-run : Muestra los envios sin mandar emails}';

    protected $description = 'Envia a cada usuario activo sus tareas del dia.';

    public function handle(ResendMailer $mailer): int
    {
        $day = $this->selectedDay();

        if (! $day) {
            return self::FAILURE;
        }

        $fromEmail = config('services.resend.from_email');
        $fromName = config('services.resend.from_name', config('app.name'));

        if (! $this->option('dry-run') && ! $fromEmail) {
            $this->error('Falta configurar RESEND_FROM_EMAIL.');

            return self::FAILURE;
        }

        $users = User::query()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->orderBy('name')
            ->get();

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($users as $user) {
            $tasks = $this->tasksForUser($user, $day);

            if ($tasks->isEmpty()) {
                $skipped++;
            }

            if ($this->option('dry-run')) {
                $this->line("[dry-run] {$user->email}: {$tasks->count()} tareas");
                continue;
            }

            try {
                $mailer->send(
                    "{$fromName} <{$fromEmail}>",
                    $user->email,
                    'Tus tareas para hoy - '.$day->format('d/m/Y'),
                    $this->htmlFor($user, $tasks, $day),
                    $this->textFor($tasks, $day),
                    [
                        ['name' => 'daily_tasks_date', 'value' => $day->toDateString()],
                        ['name' => 'user_id', 'value' => (string) $user->id],
                    ],
                );

                $sent++;
            } catch (Throwable $exception) {
                $failed++;
                Log::error('No se pudo enviar resumen diario de tareas.', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'date' => $day->toDateString(),
                    'error' => $exception->getMessage(),
                ]);
                $this->error("Error enviando a {$user->email}: {$exception->getMessage()}");
            }
        }

        $this->info("Resumen tareas {$day->toDateString()}. Enviados: {$sent}. Sin tareas: {$skipped}. Errores: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function selectedDay(): ?Carbon
    {
        $date = $this->option('date');

        if (! $date) {
            return now()->startOfDay();
        }

        try {
            return Carbon::createFromFormat('Y-m-d', (string) $date)->startOfDay();
        } catch (Throwable) {
            $this->error('La opcion --date debe tener formato YYYY-MM-DD.');

            return null;
        }
    }

    private function tasksForUser(User $user, Carbon $day): Collection
    {
        return ContactActivity::query()
            ->with(['contact', 'prospectContact'])
            ->where('type', 'task')
            ->where('is_completed', false)
            ->where('activity_at', '>=', $day->copy()->startOfDay())
            ->where('activity_at', '<', $day->copy()->addDay()->startOfDay())
            ->where(function ($query) use ($user) {
                $query->where('assigned_user_id', $user->id)
                    ->orWhere(function ($fallback) use ($user) {
                        $fallback->whereNull('assigned_user_id')
                            ->whereHas('contact', fn ($contact) => $contact->where('user_id', $user->id));
                    });
            })
            ->orderBy('activity_at')
            ->get();
    }

    private function htmlFor(User $user, Collection $tasks, Carbon $day): string
    {
        $calendarUrl = '/tareas/calendario?month='.$day->format('Y-m');
        $items = $tasks->map(function (ContactActivity $task): string {
            $time = $task->activity_at?->format('H:i') ?: 'Sin hora';
            $contact = $task->contact?->company ?: $task->contact?->full_name ?: 'Sin prospecto';
            $person = $task->prospectContact?->full_name ?: $task->prospectContact?->email;
            $important = $task->is_important ? ' <strong>(Importante)</strong>' : '';
            $body = $task->body ? '<br><span style="color:#475569;">'.nl2br(e($task->body)).'</span>' : '';

            return '<li style="margin-bottom:14px;"><strong>'.e($time).' - '.e($task->subject).'</strong>'.$important.'<br><span>'.e($contact).($person ? ' - '.e($person) : '').'</span>'.$body.'</li>';
        })->implode('');

        $message = $tasks->isEmpty()
            ? '<p>No tenes tareas para hoy.</p>'
            : '<p>Estas son tus tareas para hoy, '.$day->format('d/m/Y').'.</p>';

        return '<p>Hola '.e($user->name).',</p>'
            .$message
            .($tasks->isEmpty() ? '' : '<ul style="padding-left:20px;">'.$items.'</ul>')
            .'<p><a href="'.e($calendarUrl).'">Ver calendario de tareas</a></p>';
    }

    private function textFor(Collection $tasks, Carbon $day): string
    {
        $lines = ['Tareas para hoy '.$day->format('d/m/Y').':'];

        if ($tasks->isEmpty()) {
            $lines[] = 'No tenes tareas para hoy.';

            return implode("\n", $lines);
        }

        foreach ($tasks as $task) {
            $time = $task->activity_at?->format('H:i') ?: 'Sin hora';
            $contact = $task->contact?->company ?: $task->contact?->full_name ?: 'Sin prospecto';
            $lines[] = "- {$time} - {$task->subject} ({$contact})";
        }

        return implode("\n", $lines);
    }
}
