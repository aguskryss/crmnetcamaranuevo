<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\IndividualEmail;
use App\Models\User;
use App\Services\EmailTrackingService;
use App\Services\NotificationService;
use App\Services\ResendMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class IndividualEmailController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = (bool) $user?->isAdmin();

        $query = IndividualEmail::query()->with(['contact', 'user'])
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user?->id))
            ->when($isAdmin && $request->filled('user_id'), fn ($q) => $q->where('user_id', $request->input('user_id')))
            ->when($request->filled('status'), function ($q) use ($request) {
                match ($request->input('status')) {
                    'opened' => $q->where('open_count', '>', 0),
                    'clicked' => $q->where('click_count', '>', 0),
                    'bounced' => $q->where('bounce_count', '>', 0),
                    default => $q->where('status', $request->input('status')),
                };
            });

        $emails = $query->latest('sent_at')->get();

        return view('individual-emails.index', [
            'emails' => $emails,
            'users' => $isAdmin ? User::orderBy('name')->get() : collect(),
            'summary' => [
                'total' => $emails->count(),
                'delivered' => $emails->where('delivered_count', '>', 0)->count(),
                'opened' => $emails->where('open_count', '>', 0)->count(),
                'clicked' => $emails->where('click_count', '>', 0)->count(),
                'bounced' => $emails->where('bounce_count', '>', 0)->count(),
                'failed' => $emails->where('status', 'failed')->count(),
            ],
        ]);
    }

    public function show(Request $request, IndividualEmail $individualEmail)
    {
        if (! $request->user()?->isAdmin()) {
            abort_unless((int) $individualEmail->user_id === (int) $request->user()?->id, 403);
        }

        $individualEmail->load(['contact', 'user', 'events' => fn ($q) => $q->latest('event_created_at')]);

        return view('individual-emails.show', [
            'email' => $individualEmail,
        ]);
    }

    public function store(Request $request, Contact $contact, ResendMailer $mailer, NotificationService $notifications, EmailTrackingService $tracking)
    {
        if (! $request->user()?->isAdmin()) {
            abort_unless((int) $contact->user_id === (int) $request->user()?->id, 403);
        }

        $data = $request->validate([
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body_mode' => ['required', 'in:visual,html'],
            'visual_body' => ['required_if:body_mode,visual', 'nullable', 'string'],
            'html_body' => ['required_if:body_mode,html', 'nullable', 'string'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['image', 'max:8192'],
            'is_quote_email' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $fromName = $user?->name ?: config('services.resend.from_name');
        $fromEmail = $user?->email ?: config('services.resend.from_email');

        if (! $fromEmail) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'El usuario logueado no tiene email configurado.'], 422);
            }

            return redirect()->back()->with('error', 'El usuario logueado no tiene email configurado.');
        }
        $recipients = collect($data['recipients'])->map(fn ($email) => trim($email))->filter()->unique()->values()->all();
        $bodyRaw = $data['body_mode'] === 'html' ? $data['html_body'] : $data['visual_body'];
        $attachments = $this->attachmentsFromRequest($request);
        $attachmentMeta = collect($attachments)->map(fn ($attachment) => [
            'filename' => $attachment['filename'],
            'content_type' => $attachment['content_type'] ?? null,
        ])->values()->all();
        $attachmentsForSend = collect($attachments)->map(fn ($attachment) => [
            'filename' => $attachment['filename'],
            'content' => $attachment['content'],
        ])->values()->all();
        $hasAttachmentsColumn = Schema::hasColumn('individual_emails', 'attachments');

        // Send one email per recipient (no CC) so each one gets their own name in {{nombre}}
        // and their own open/click tracking - a prospect with several contacts must not all
        // see the same greeting or share a single tracking token.
        $contact->loadMissing('prospectContacts');
        $nameMap = $this->recipientNameMap($contact);

        $sent = 0;
        $failed = 0;
        $failedEmails = [];
        $lastError = null;
        $lastRecord = null;

        foreach ($recipients as $toEmail) {
            $target = $nameMap[mb_strtolower($toEmail)] ?? null;
            $subject = $this->personalize($data['subject'], $contact, $target);
            $html = $this->personalize($bodyRaw, $contact, $target);
            $html = $this->appendSignature($html, $user);
            $trackingToken = Str::random(48);

            $recordData = [
                'contact_id' => $contact->id,
                'user_id' => $user?->id,
                'from_email' => $fromEmail,
                'from_name' => $fromName,
                'recipients' => [$toEmail],
                'subject' => $subject,
                'html_body' => $html,
                'is_quote_email' => $request->boolean('is_quote_email'),
                'status' => 'sending',
                'tracking_token' => $trackingToken,
            ];

            if ($hasAttachmentsColumn) {
                $recordData['attachments'] = $attachmentMeta;
            }

            $record = IndividualEmail::create($recordData);

            // The stored html_body stays exactly what the user wrote (readable in the ficha
            // timeline / reusable) - open pixel and click redirects only go into what's actually
            // sent over the wire, same split the bulk-email flow uses.
            $trackedHtml = $tracking->rewriteLinksForClickTracking($html, route('mailing.click', $trackingToken));
            $trackedHtml = $tracking->injectOpenPixel($trackedHtml, route('mailing.open', $trackingToken));

            try {
                $response = $mailer->send("{$fromName} <{$fromEmail}>", $toEmail, $subject, $trackedHtml, null, [
                    ['name' => 'individual_email_id', 'value' => (string) $record->id],
                    ['name' => 'contact_id', 'value' => (string) $contact->id],
                    ['name' => 'user_id', 'value' => (string) ($user?->id ?? '')],
                ], [], $attachmentsForSend);

                $record->update([
                    'status' => 'sent',
                    'resend_id' => $response['id'] ?? null,
                    'sent_at' => now(),
                ]);

                $record->setRelation('contact', $contact);
                $record->setRelation('user', $user);
                $notifications->individualEmailSent($record, $user);
                $lastRecord = $record;
                $sent++;
            } catch (Throwable $exception) {
                $record->update([
                    'status' => 'failed',
                    'error_message' => $exception->getMessage(),
                ]);
                $failedEmails[] = $toEmail;
                $lastError = $exception->getMessage();
                $failed++;
            }
        }

        if ($sent > 0) {
            $contact->activities()->create([
                'assigned_user_id' => $user?->id,
                'type' => 'email',
                'subject' => $lastRecord->subject ?? $data['subject'],
                'body' => 'Email enviado a: '.implode(', ', $recipients),
                'activity_at' => now(),
                'is_important' => $request->boolean('is_quote_email'),
            ]);
        }

        if ($failed === 0) {
            $message = 'Email enviado.';
        } elseif ($sent > 0) {
            $message = "Se envio a {$sent} de ".count($recipients)." destinatarios. No se pudo enviar a: ".implode(', ', $failedEmails).'.';
        } else {
            $message = 'No se pudo enviar el email: '.($lastError ?: 'error desconocido');
        }

        if ($sent === 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'sent' => $sent, 'failed' => $failed]);
        }

        return redirect()->back()->with('success', $message);
    }

    private function personalize(string $body, Contact $contact, ?array $recipient = null): string
    {
        return strtr($body, [
            '{{nombre}}' => $recipient['name'] ?? $contact->name ?? '',
            '{{apellido}}' => $recipient['last_name'] ?? $contact->last_name ?? '',
            '{{empresa}}' => $contact->company ?? '',
            '{{categoria}}' => $contact->category_label,
            '{{pais}}' => $contact->country ?? '',
        ]);
    }

    private function recipientNameMap(Contact $contact): array
    {
        // prospectContacts are merged last and the loop below overwrites by email, so a real
        // person's name always wins over the contact-level fallback rows above even if their
        // email happens to match contact->email/email_2 (e.g. two people sharing a company record).
        $targets = collect([
            ['email' => $contact->email, 'name' => $contact->name, 'last_name' => $contact->last_name],
            ['email' => $contact->email_2, 'name' => $contact->name, 'last_name' => $contact->last_name],
        ])->merge($contact->prospectContacts->map(fn ($person) => [
            'email' => $person->email,
            'name' => $person->name,
            'last_name' => $person->last_name,
        ]));

        $map = [];

        foreach ($targets as $target) {
            $email = trim((string) ($target['email'] ?? ''));

            if ($email === '') {
                continue;
            }

            $map[mb_strtolower($email)] = $target;
        }

        return $map;
    }

    private function appendSignature(string $html, $user): string
    {
        if (! $user?->email_signature_enabled || ! $user->email_signature_path || ! Storage::exists($user->email_signature_path)) {
            return $html;
        }

        $mime = Storage::mimeType($user->email_signature_path) ?: 'image/png';
        $data = base64_encode(Storage::get($user->email_signature_path));

        return $html.'<br><br><img src="data:'.$mime.';base64,'.$data.'" alt="Firma de email" style="max-width:520px;height:auto;">';
    }

    private function attachmentsFromRequest(Request $request): array
    {
        return collect($request->file('attachments', []))
            ->map(fn ($file) => [
                'filename' => $file->getClientOriginalName(),
                'content' => base64_encode(file_get_contents($file->getRealPath())),
                'content_type' => $file->getMimeType(),
            ])
            ->values()
            ->all();
    }
}
