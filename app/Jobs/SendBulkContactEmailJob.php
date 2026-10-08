<?php

namespace App\Jobs;

use App\Models\Contact;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\IndividualEmail;
use App\Models\User;
use App\Services\EmailTrackingService;
use App\Services\MailingRecipientResolver;
use App\Services\NotificationService;
use App\Services\ResendMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SendBulkContactEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(
        public EmailCampaign $campaign,
        public array $contactIds,
        public string $subject,
        public string $bodyRaw,
        public ?int $userId,
    ) {
    }

    public function handle(ResendMailer $mailer, NotificationService $notifications, EmailTrackingService $tracking): void
    {
        $user = $this->userId ? User::find($this->userId) : null;
        $fromEmail = $user?->email ?: config('services.resend.from_email');
        $fromName = $user?->name ?: config('services.resend.from_name');

        $contacts = Contact::with('prospectContacts')->whereIn('id', $this->contactIds)->get();

        $sent = 0;
        $failed = 0;

        foreach ($contacts as $contact) {
            $recipientTargets = MailingRecipientResolver::eligibleTargets($contact);

            if ($recipientTargets->isEmpty()) {
                $failed++;
                continue;
            }

            foreach ($recipientTargets as $target) {
                $toEmail = $target['email'];
                $subject = $this->personalizeText($this->subject, $contact, $target);
                $html = $this->appendSignature($this->personalizeText($this->bodyRaw, $contact, $target), $user);

                $campaignRecipient = EmailCampaignRecipient::create([
                    'email_campaign_id' => $this->campaign->id,
                    'contact_id' => $contact->id,
                    'email' => $toEmail,
                    'name' => $target['full_name'] ?: $contact->full_name ?: $contact->company,
                    'unsubscribe_token' => Str::random(48),
                ]);

                $record = IndividualEmail::create([
                    'contact_id' => $contact->id,
                    'user_id' => $user?->id,
                    'from_email' => $fromEmail,
                    'from_name' => $fromName,
                    'recipients' => [$toEmail],
                    'subject' => $subject,
                    'html_body' => $html,
                    'status' => 'sending',
                ]);

                try {
                    $unsubscribeUrl = route('mailing.unsubscribe', $campaignRecipient->unsubscribe_token);
                    $trackedHtml = $this->withUnsubscribeFooter($html, $unsubscribeUrl);
                    $trackedHtml = $tracking->rewriteLinksForClickTracking($trackedHtml, route('mailing.click', $campaignRecipient->unsubscribe_token));
                    $trackedHtml = $tracking->injectOpenPixel($trackedHtml, route('mailing.open', $campaignRecipient->unsubscribe_token));

                    $response = $mailer->send("{$fromName} <{$fromEmail}>", $toEmail, $subject, $trackedHtml, null, [
                        ['name' => 'individual_email_id', 'value' => (string) $record->id],
                        ['name' => 'campaign_id', 'value' => (string) $this->campaign->id],
                        ['name' => 'recipient_id', 'value' => (string) $campaignRecipient->id],
                        ['name' => 'contact_id', 'value' => (string) $contact->id],
                        ['name' => 'bulk_action', 'value' => '1'],
                    ]);

                    $record->update(['status' => 'sent', 'recipients' => [$toEmail], 'resend_id' => $response['id'] ?? null, 'sent_at' => now()]);
                    $campaignRecipient->update([
                        'status' => 'sent',
                        'resend_id' => $response['id'] ?? null,
                        'sent_at' => now(),
                    ]);
                    $sent++;
                } catch (Throwable $exception) {
                    $record->update(['status' => 'failed', 'error_message' => $exception->getMessage(), 'recipients' => [$toEmail]]);
                    $campaignRecipient->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
                    $failed++;
                }
            }

            $contact->activities()->create([
                'assigned_user_id' => $user?->id,
                'type' => 'email',
                'subject' => $this->personalizeText($this->subject, $contact),
                'body' => 'Email masivo enviado a: '.$recipientTargets->pluck('email')->implode(', '),
                'activity_at' => now(),
            ]);
        }

        $this->campaign->update([
            'status' => $failed > 0 ? 'failed' : 'sent',
            'sent_at' => now(),
            'sent_count' => $sent,
            'failed_count' => $failed,
        ]);

        $notifications->bulkContactEmailSent($this->campaign, $user, $sent + $failed, $sent, $failed);
    }

    private function personalizeText(string $body, Contact $contact, ?array $recipient = null): string
    {
        return strtr($body, [
            '{{nombre}}' => $recipient['name'] ?? $contact->name ?? '',
            '{{apellido}}' => $recipient['last_name'] ?? $contact->last_name ?? '',
            '{{empresa}}' => $contact->company ?? '',
            '{{categoria}}' => $contact->category_label,
            '{{pais}}' => $contact->country ?? '',
        ]);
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

    private function withUnsubscribeFooter(string $html, string $unsubscribeUrl): string
    {
        $footer = '<div style="margin-top:28px;padding-top:16px;border-top:1px solid #e5e7eb;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;color:#64748b;text-align:center;">'
            .'Recibis este email porque formas parte de la base comercial de Netcamara.<br>'
            .'<a href="'.e($unsubscribeUrl).'" style="color:#0f766e;text-decoration:underline;">Desuscribirme de futuros mailings</a>'
            .'</div>';

        if (str_contains($html, $unsubscribeUrl)) {
            return $html;
        }

        if (preg_match('/<\/body\s*>/i', $html)) {
            return preg_replace('/<\/body\s*>/i', $footer.'</body>', $html, 1);
        }

        return $html.$footer;
    }
}
