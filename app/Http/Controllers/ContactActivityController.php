<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\TaskTemplate;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactActivityController extends Controller
{
    public function __invoke(Request $request, Contact $contact, NotificationService $notifications)
    {
        if (! $request->user()?->isAdmin()) {
            abort_unless((int) $contact->user_id === (int) $request->user()?->id, 403);
        }

        $data = $request->validate([
            'quote_id' => ['nullable', 'exists:quotes,id'],
            'task_template_id' => ['nullable', 'exists:task_templates,id'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'type' => ['required', Rule::in(array_keys(ContactActivity::TYPES))],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'activity_at' => ['nullable', 'date'],
            'is_important' => ['nullable', 'boolean'],
            'is_completed' => ['nullable', 'boolean'],
        ]);

        $template = filled($data['task_template_id'] ?? null) ? TaskTemplate::find($data['task_template_id']) : null;
        if ($data['type'] === 'task' && ! $template && ! filled($data['subject'] ?? null)) {
            return $this->validationError($request, 'subject', 'Elegi una plantilla o carga un titulo para la tarea.');
        }

        if ($data['type'] === 'note' && ! filled($data['body'] ?? null)) {
            return $this->validationError($request, 'body', 'Carga el texto de la nota.');
        }

        $data['subject'] = ($data['subject'] ?? null) ?: $template?->title ?: ($data['type'] === 'note' ? 'Nota' : null);
        $data['body'] = $data['body'] ?? $template?->description;
        $data['activity_at'] = $data['activity_at'] ?? ($template ? $template->dueDateFrom(now()) : now());
        $data['is_important'] = $request->boolean('is_important') || (bool) $template?->is_important;
        $data['is_completed'] = $request->boolean('is_completed');
        unset($data['task_template_id']);

        $activity = $contact->activities()->create($data);
        $contact->update(['last_contacted_at' => $data['activity_at']]);

        if ($activity->type === 'task') {
            $activity->setRelation('contact', $contact);
            $notifications->taskCreated($activity, $request->user());
        } else {
            $activity->setRelation('contact', $contact);
            $notifications->activityCreated($activity, $request->user());
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Actividad registrada.']);
        }

        return back()->with('success', 'Actividad registrada.');
    }

    public function toggleComplete(Request $request, ContactActivity $contactActivity)
    {
        $this->authorizeTaskAccess($request, $contactActivity);

        $contactActivity->is_completed = ! $contactActivity->is_completed;
        $contactActivity->save();

        $message = $contactActivity->is_completed ? 'Tarea marcada como completada.' : 'Tarea marcada como pendiente.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, ContactActivity $contactActivity)
    {
        abort_unless($contactActivity->type === 'task', 404);

        $this->authorizeTaskAccess($request, $contactActivity);

        $contactActivity->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Tarea eliminada.']);
        }

        return back()->with('success', 'Tarea eliminada.');
    }

    private function validationError(Request $request, string $field, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
        }

        return back()->withErrors([$field => $message]);
    }

    private function authorizeTaskAccess(Request $request, ContactActivity $contactActivity): void
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return;
        }

        abort_unless(
            $contactActivity->assigned_user_id === $user?->id || (
                $contactActivity->assigned_user_id === null && $contactActivity->contact?->user_id === $user?->id
            ),
            403,
        );
    }
}
