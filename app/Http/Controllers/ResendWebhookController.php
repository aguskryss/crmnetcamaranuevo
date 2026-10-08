<?php

namespace App\Http\Controllers;

use App\Models\EmailCampaignRecipient;
use App\Models\EmailEvent;
use App\Models\IndividualEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ResendWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $payload = $request->all();
        $data = $payload['data'] ?? [];
        $tags = $this->normalizeTags($data['tags'] ?? []);
        $svixId = $request->header('svix-id');

        if ($svixId && EmailEvent::where('svix_id', $svixId)->exists()) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        $recipient = $this->findRecipient($data, $tags);
        $individualEmail = $recipient ? null : $this->findIndividualEmail($data, $tags);
        $eventAt = $this->parseDate($payload['created_at'] ?? $data['created_at'] ?? null);
        $eventType = (string) ($payload['type'] ?? 'unknown');

        $event = EmailEvent::create([
            'email_campaign_id' => $recipient?->email_campaign_id ?? ($tags['campaign_id'] ?? null),
            'email_campaign_recipient_id' => $recipient?->id ?? ($tags['recipient_id'] ?? null),
            'individual_email_id' => $individualEmail?->id ?? ($tags['individual_email_id'] ?? null),
            'svix_id' => $svixId,
            'event_type' => $eventType,
            'resend_email_id' => $data['email_id'] ?? null,
            'email' => $this->firstEmail($data['to'] ?? null),
            'subject' => $data['subject'] ?? null,
            'url' => $data['link']['url'] ?? $data['url'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'ip' => $data['ip'] ?? null,
            'tags' => $tags,
            'payload' => $payload,
            'event_created_at' => $eventAt,
            'webhook_received_at' => now(),
        ]);

        if ($recipient) {
            $this->applyRecipientMetrics($recipient, $eventType, $eventAt ?? now());
        } elseif ($individualEmail) {
            $this->applyIndividualEmailMetrics($individualEmail, $eventType, $eventAt ?? now());
        }

        return response()->json(['ok' => true, 'event_id' => $event->id]);
    }

    private function findRecipient(array $data, array $tags): ?EmailCampaignRecipient
    {
        if (! empty($tags['recipient_id'])) {
            $recipient = EmailCampaignRecipient::find($tags['recipient_id']);

            if ($recipient) {
                return $recipient;
            }
        }

        if (! empty($data['email_id'])) {
            $recipient = EmailCampaignRecipient::where('resend_id', $data['email_id'])->first();

            if ($recipient) {
                return $recipient;
            }
        }

        $email = $this->firstEmail($data['to'] ?? null);

        if ($email && ! empty($tags['campaign_id'])) {
            return EmailCampaignRecipient::where('email_campaign_id', $tags['campaign_id'])
                ->where('email', $email)
                ->latest()
                ->first();
        }

        return null;
    }

    private function findIndividualEmail(array $data, array $tags): ?IndividualEmail
    {
        if (! empty($tags['individual_email_id'])) {
            $individualEmail = IndividualEmail::find($tags['individual_email_id']);

            if ($individualEmail) {
                return $individualEmail;
            }
        }

        if (! empty($data['email_id'])) {
            return IndividualEmail::where('resend_id', $data['email_id'])->first();
        }

        return null;
    }

    private function applyIndividualEmailMetrics(IndividualEmail $individualEmail, string $eventType, Carbon $eventAt): void
    {
        $updates = ['last_event' => $eventType];

        match ($eventType) {
            'email.sent' => $updates['status'] = 'sent',
            'email.delivered' => $updates = array_merge($updates, [
                'status' => 'delivered',
                'delivered_count' => $individualEmail->delivered_count + 1,
                'delivered_at' => $individualEmail->delivered_at ?? $eventAt,
            ]),
            'email.opened' => $updates = array_merge($updates, [
                'status' => 'opened',
                'open_count' => $individualEmail->open_count + 1,
                'first_opened_at' => $individualEmail->first_opened_at ?? $eventAt,
                'last_opened_at' => $eventAt,
            ]),
            'email.clicked' => $updates = array_merge($updates, [
                'status' => 'clicked',
                'click_count' => $individualEmail->click_count + 1,
                'first_clicked_at' => $individualEmail->first_clicked_at ?? $eventAt,
                'last_clicked_at' => $eventAt,
            ]),
            'email.bounced' => $updates = array_merge($updates, [
                'status' => 'bounced',
                'bounce_count' => $individualEmail->bounce_count + 1,
                'bounced_at' => $eventAt,
            ]),
            'email.complained' => $updates = array_merge($updates, [
                'status' => 'complained',
                'complaint_count' => $individualEmail->complaint_count + 1,
                'complained_at' => $eventAt,
            ]),
            'email.failed' => $updates['status'] = 'failed',
            default => null,
        };

        $individualEmail->update($updates);
    }

    private function applyRecipientMetrics(EmailCampaignRecipient $recipient, string $eventType, Carbon $eventAt): void
    {
        $updates = ['last_event' => $eventType];

        match ($eventType) {
            'email.sent' => $updates['status'] = 'sent',
            'email.delivered' => $updates = array_merge($updates, [
                'status' => 'delivered',
                'delivered_count' => $recipient->delivered_count + 1,
                'delivered_at' => $recipient->delivered_at ?? $eventAt,
            ]),
            'email.opened' => $updates = array_merge($updates, [
                'status' => 'opened',
                'open_count' => $recipient->open_count + 1,
                'first_opened_at' => $recipient->first_opened_at ?? $eventAt,
                'last_opened_at' => $eventAt,
            ]),
            'email.clicked' => $updates = array_merge($updates, [
                'status' => 'clicked',
                'click_count' => $recipient->click_count + 1,
                'first_clicked_at' => $recipient->first_clicked_at ?? $eventAt,
                'last_clicked_at' => $eventAt,
            ]),
            'email.bounced' => $updates = array_merge($updates, [
                'status' => 'bounced',
                'bounce_count' => $recipient->bounce_count + 1,
                'bounced_at' => $eventAt,
            ]),
            'email.complained' => $updates = array_merge($updates, [
                'status' => 'complained',
                'complaint_count' => $recipient->complaint_count + 1,
                'complained_at' => $eventAt,
            ]),
            'email.failed' => $updates['status'] = 'failed',
            default => null,
        };

        $recipient->update($updates);
    }

    private function normalizeTags(array $tags): array
    {
        $normalized = [];

        foreach ($tags as $key => $value) {
            if (is_array($value) && isset($value['name'], $value['value'])) {
                $normalized[$value['name']] = $value['value'];
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    private function firstEmail(mixed $value): ?string
    {
        if (is_array($value)) {
            return $value[0] ?? null;
        }

        return $value ?: null;
    }

    private function parseDate(?string $value): ?Carbon
    {
        // Resend sends UTC timestamps (with a Z offset). Convert to the app timezone before this
        // gets saved, since Eloquent will later re-hydrate the stored naive string as app-timezone
        // (Argentina) - leaving it in UTC would make every webhook-sourced event 3 hours off.
        return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : null;
    }
}
