<?php

namespace App\Jobs;

use App\Models\Contact;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Services\EmailTrackingService;
use App\Services\ResendMailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class SendEmailCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public EmailCampaign $emailCampaign, public array $contactIds)
    {
    }

    public function handle(ResendMailer $mailer, EmailTrackingService $tracking): void
    {
        $emailCampaign = $this->emailCampaign;
        $contacts = Contact::whereIn('id', $this->contactIds)->get();
        $from = "{$emailCampaign->from_name} <{$emailCampaign->from_email}>";
        $sent = 0;
        $failed = 0;

        foreach ($contacts as $contact) {
            $recipient = EmailCampaignRecipient::create([
                'email_campaign_id' => $emailCampaign->id,
                'contact_id' => $contact->id,
                'email' => $contact->email,
                'name' => $contact->name,
                'unsubscribe_token' => Str::random(48),
            ]);

            try {
                $unsubscribeUrl = route('mailing.unsubscribe', $recipient->unsubscribe_token);
                $html = $this->withUnsubscribeFooter($this->personalize($emailCampaign->html_body, $contact, $unsubscribeUrl), $unsubscribeUrl);
                $html = $tracking->rewriteLinksForClickTracking($html, route('mailing.click', $recipient->unsubscribe_token));
                $html = $tracking->injectOpenPixel($html, route('mailing.open', $recipient->unsubscribe_token));
                $text = $this->withUnsubscribeText(
                    $emailCampaign->text_body ? $this->personalize($emailCampaign->text_body, $contact, $unsubscribeUrl) : null,
                    $unsubscribeUrl
                );

                $response = $mailer->send($from, $contact->email, $emailCampaign->subject, $html, $text, [
                    ['name' => 'campaign_id', 'value' => (string) $emailCampaign->id],
                    ['name' => 'recipient_id', 'value' => (string) $recipient->id],
                    ['name' => 'contact_id', 'value' => (string) $contact->id],
                ]);

                $recipient->update([
                    'status' => 'sent',
                    'resend_id' => $response['id'] ?? null,
                    'sent_at' => now(),
                ]);
                $sent++;
            } catch (Throwable $exception) {
                $recipient->update([
                    'status' => 'failed',
                    'error_message' => $exception->getMessage(),
                ]);
                $failed++;
            }
        }

        $emailCampaign->update([
            'status' => $failed > 0 ? 'failed' : 'sent',
            'sent_at' => now(),
            'sent_count' => $sent,
            'failed_count' => $failed,
        ]);
    }

    private function personalize(string $body, Contact $contact, ?string $unsubscribeUrl = null): string
    {
        return strtr($body, [
            '{{nombre}}' => $contact->name,
            '{{apellido}}' => $contact->last_name ?? '',
            '{{empresa}}' => $contact->company ?? '',
            '{{categoria}}' => $contact->category_label,
            '{{pais}}' => $contact->country ?? '',
            '{{desuscripcion}}' => $unsubscribeUrl ?? '',
        ]);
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

    private function withUnsubscribeText(?string $text, string $unsubscribeUrl): string
    {
        $text = trim((string) $text);
        $footer = "Para desuscribirte de futuros mailings: {$unsubscribeUrl}";

        return trim($text.PHP_EOL.PHP_EOL.$footer);
    }
}
