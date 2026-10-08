<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\EmailUnsubscribe;
use App\Models\ProspectContact;
use App\Models\TaskTemplate;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ProspectContactController extends Controller
{
    public function store(Request $request, Contact $contact, NotificationService $notifications)
    {
        $this->authorizeProspect($contact);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
        ]);

        if (! filled($data['name'] ?? null) && ! filled($data['last_name'] ?? null) && ! filled($data['email'] ?? null) && ! filled($data['phone'] ?? null)) {
            return $this->validationError($request, 'prospect_contact', 'Carga al menos un dato del contacto.');
        }

        $isPrimary = ! $contact->prospectContacts()->exists();
        $person = $contact->prospectContacts()->create($data + ['is_primary' => $isPrimary]);

        if ($isPrimary) {
            $contact->update([
                'name' => $data['name'] ?: $contact->name,
                'last_name' => $data['last_name'] ?: $contact->last_name,
                'email' => $data['email'] ?: $contact->email,
                'phone' => $data['phone'] ?: $contact->phone,
                'whatsapp' => $data['phone'] ?: $contact->whatsapp,
            ]);
        } else {
            $fallback = [];
            if (! $contact->email_2 && filled($data['email'] ?? null)) {
                $fallback['email_2'] = $data['email'];
            }
            if (! $contact->phone_2 && filled($data['phone'] ?? null)) {
                $fallback['phone_2'] = $data['phone'];
            }
            if ($fallback !== []) {
                $contact->update($fallback);
            }
        }

        if ($request->expectsJson()) {
            $person->setRelation('prospect', $contact);
            $notifications->prospectContactCreated($person, $request->user());

            return response()->json(['ok' => true, 'message' => 'Contacto agregado al prospecto.']);
        }

        $person->setRelation('prospect', $contact);
        $notifications->prospectContactCreated($person, $request->user());

        return back()->with('success', 'Contacto agregado al prospecto.');
    }

    public function update(Request $request, ProspectContact $prospectContact)
    {
        $this->authorizeProspect($prospectContact->prospect);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        if (! filled($data['name'] ?? null) && ! filled($data['last_name'] ?? null) && ! filled($data['email'] ?? null) && ! filled($data['phone'] ?? null)) {
            return $this->validationError($request, 'prospect_contact', 'Carga al menos un dato del contacto.');
        }

        $prospectContact->update($data);

        if ($request->boolean('is_primary')) {
            $prospectContact->prospect->prospectContacts()
                ->whereKeyNot($prospectContact->id)
                ->update(['is_primary' => false]);
            $this->syncPrimary($prospectContact);
        }

        // Each person's mailing subscription is tracked independently of the others
        // grouped under the same lead - toggling it here only affects this one email.
        if (filled($prospectContact->email)) {
            if ($request->boolean('is_subscribed')) {
                EmailUnsubscribe::where('email', EmailUnsubscribe::normalize($prospectContact->email))->delete();
            } else {
                EmailUnsubscribe::record($prospectContact->email, $prospectContact->contact_id);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Contacto actualizado.',
            ]);
        }

        return back()->with('success', 'Contacto actualizado.');
    }

    public function destroy(Request $request, ProspectContact $prospectContact)
    {
        $this->authorizeProspect($prospectContact->prospect);

        $contact = $prospectContact->prospect;
        $wasPrimary = $prospectContact->is_primary;

        $prospectContact->delete();

        if ($wasPrimary) {
            $next = $contact->prospectContacts()->orderBy('id')->first();
            if ($next) {
                $next->update(['is_primary' => true]);
                $this->syncPrimary($next);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Contacto eliminado del prospecto.']);
        }

        return back()->with('success', 'Contacto eliminado del prospecto.');
    }

    public function task(Request $request, ProspectContact $prospectContact, NotificationService $notifications)
    {
        $this->authorizeProspect($prospectContact->prospect);

        $data = $request->validate([
            'task_template_id' => ['nullable', 'exists:task_templates,id'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'activity_at' => ['nullable', 'date'],
            'is_important' => ['nullable', 'boolean'],
        ]);

        $template = filled($data['task_template_id'] ?? null) ? TaskTemplate::find($data['task_template_id']) : null;
        if (! $template && ! filled($data['subject'] ?? null)) {
            return $this->validationError($request, 'subject', 'Elegi una plantilla o carga un titulo para la tarea.');
        }

        $subject = $data['subject'] ?: $template?->title;
        $body = $data['body'] ?? $template?->description;
        $activityAt = $data['activity_at'] ?? ($template ? $template->dueDateFrom(now()) : now());
        $personName = $prospectContact->full_name ?: $prospectContact->email ?: 'contacto';

        $activity = $prospectContact->prospect->activities()->create([
            'prospect_contact_id' => $prospectContact->id,
            'assigned_user_id' => $data['assigned_user_id'] ?? $prospectContact->prospect->user_id,
            'type' => 'task',
            'subject' => $subject,
            'body' => trim("Contacto: {$personName}\n".($body ?? '')),
            'activity_at' => $activityAt,
            'is_important' => $request->boolean('is_important') || (bool) $template?->is_important,
        ]);
        $activity->setRelation('contact', $prospectContact->prospect);
        $notifications->taskCreated($activity, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Tarea asignada al contacto.']);
        }

        return back()->with('success', 'Tarea asignada al contacto.');
    }

    private function syncPrimary(ProspectContact $prospectContact): void
    {
        $prospectContact->prospect->update([
            'name' => $prospectContact->name ?: $prospectContact->prospect->name,
            'last_name' => $prospectContact->last_name,
            'email' => $prospectContact->email,
            'phone' => $prospectContact->phone,
            'whatsapp' => $prospectContact->phone,
        ]);
    }

    private function authorizeProspect(Contact $contact): void
    {
        if (request()->user()?->isAdmin()) {
            return;
        }

        abort_unless((int) $contact->user_id === (int) request()->user()?->id, 403);
    }

    private function validationError(Request $request, string $field, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
        }

        return back()->withErrors([$field => $message]);
    }
}
