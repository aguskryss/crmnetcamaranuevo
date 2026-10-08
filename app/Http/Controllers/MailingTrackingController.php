<?php

namespace App\Http\Controllers;

use App\Models\EmailCampaignRecipient;
use App\Models\EmailEvent;
use App\Models\IndividualEmail;
use App\Services\EmailTrackingService;
use Illuminate\Http\Request;

class MailingTrackingController extends Controller
{
    // Handles both flavors of outbound email this CRM sends: campaign/bulk sends (one row per
    // recipient in email_campaign_recipients) and one-off individual emails from a contact's
    // ficha (individual_emails, tracked at the whole-send level - just one recipient in practice).
    // The token identifies which one a hit belongs to, since both share this same endpoint.

    public function open(Request $request, string $token, EmailTrackingService $tracking)
    {
        $eventAt = now();

        if ($recipient = EmailCampaignRecipient::where('unsubscribe_token', $token)->first()) {
            EmailEvent::create([
                'email_campaign_id' => $recipient->email_campaign_id,
                'email_campaign_recipient_id' => $recipient->id,
                'event_type' => 'email.opened',
                'resend_email_id' => $recipient->resend_id,
                'email' => $recipient->email,
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'tags' => ['source' => 'crm_pixel'],
                'payload' => ['source' => 'crm_pixel'],
                'event_created_at' => $eventAt,
                'webhook_received_at' => $eventAt,
            ]);

            $updates = [
                'last_event' => 'email.opened',
                'open_count' => $recipient->open_count + 1,
                'first_opened_at' => $recipient->first_opened_at ?? $eventAt,
                'last_opened_at' => $eventAt,
            ];

            if (! in_array($recipient->status, ['clicked', 'bounced', 'complained', 'unsubscribed'], true)) {
                $updates['status'] = 'opened';
            }

            $recipient->update($updates);
        } elseif ($individualEmail = IndividualEmail::where('tracking_token', $token)->first()) {
            EmailEvent::create([
                'individual_email_id' => $individualEmail->id,
                'event_type' => 'email.opened',
                'resend_email_id' => $individualEmail->resend_id,
                'email' => $individualEmail->recipients[0] ?? null,
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'tags' => ['source' => 'crm_pixel'],
                'payload' => ['source' => 'crm_pixel'],
                'event_created_at' => $eventAt,
                'webhook_received_at' => $eventAt,
            ]);

            $individualEmail->update([
                'open_count' => $individualEmail->open_count + 1,
                'first_opened_at' => $individualEmail->first_opened_at ?? $eventAt,
                'last_opened_at' => $eventAt,
            ]);
        }

        return $tracking->pixelResponse();
    }

    public function click(Request $request, string $token)
    {
        $destination = $this->safeDestination($request->query('url'));
        $eventAt = now();

        if ($recipient = EmailCampaignRecipient::where('unsubscribe_token', $token)->first()) {
            EmailEvent::create([
                'email_campaign_id' => $recipient->email_campaign_id,
                'email_campaign_recipient_id' => $recipient->id,
                'event_type' => 'email.clicked',
                'resend_email_id' => $recipient->resend_id,
                'email' => $recipient->email,
                'url' => $destination,
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'tags' => ['source' => 'crm_link'],
                'payload' => ['source' => 'crm_link'],
                'event_created_at' => $eventAt,
                'webhook_received_at' => $eventAt,
            ]);

            $recipient->update([
                'last_event' => 'email.clicked',
                'status' => 'clicked',
                'click_count' => $recipient->click_count + 1,
                'first_clicked_at' => $recipient->first_clicked_at ?? $eventAt,
                'last_clicked_at' => $eventAt,
            ]);
        } elseif ($individualEmail = IndividualEmail::where('tracking_token', $token)->first()) {
            EmailEvent::create([
                'individual_email_id' => $individualEmail->id,
                'event_type' => 'email.clicked',
                'resend_email_id' => $individualEmail->resend_id,
                'email' => $individualEmail->recipients[0] ?? null,
                'url' => $destination,
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'tags' => ['source' => 'crm_link'],
                'payload' => ['source' => 'crm_link'],
                'event_created_at' => $eventAt,
                'webhook_received_at' => $eventAt,
            ]);

            $individualEmail->update([
                'click_count' => $individualEmail->click_count + 1,
                'first_clicked_at' => $individualEmail->first_clicked_at ?? $eventAt,
                'last_clicked_at' => $eventAt,
            ]);
        }

        return redirect()->away($destination ?? url('/'));
    }

    // Only ever redirect to an absolute http(s) URL - the token isn't attached to a real record
    // for a malformed/missing url, and this keeps the endpoint from being usable as an open
    // redirect to javascript:/data: URIs even though the links it rewrites are always ones our
    // own users authored in the first place.
    private function safeDestination(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return preg_match('/^https?:\/\//i', $url) ? $url : null;
    }
}
