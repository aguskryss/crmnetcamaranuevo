<?php

namespace App\Http\Controllers;

use App\Models\ContactTag;
use App\Models\EmailCampaignRecipient;
use App\Models\EmailUnsubscribe;

class EmailUnsubscribeController extends Controller
{
    // GET only shows a confirmation page. Corporate mail scanners (Safe Links, Mimecast,
    // Proofpoint, etc.) follow every link in a message as soon as it's delivered, so a GET that
    // unsubscribed on its own was opting people out before they ever opened the email.
    public function show(string $token)
    {
        $recipient = $this->recipient($token);

        return view('email-campaigns.unsubscribe', [
            'recipient' => $recipient,
            'contact' => $recipient->contact,
            'campaign' => $recipient->campaign,
            'confirmed' => (bool) $recipient->unsubscribed_at,
        ]);
    }

    public function confirm(string $token)
    {
        $recipient = $this->recipient($token);

        if (! $recipient->unsubscribed_at) {
            $recipient->update([
                'status' => 'unsubscribed',
                'unsubscribed_at' => now(),
                'last_event' => 'unsubscribe.clicked',
            ]);
        }

        if ($recipient->contact && filled($recipient->email)) {
            // Suppress only this exact email address. A lead can have several people
            // grouped under it (main contact + additional contacts) and each one's
            // mailing subscription must stay independent of the others.
            EmailUnsubscribe::record($recipient->email, $recipient->contact_id);

            $isContactPrimaryEmail = filled($recipient->contact->email)
                && EmailUnsubscribe::normalize($recipient->contact->email) === EmailUnsubscribe::normalize($recipient->email);

            if ($isContactPrimaryEmail) {
                if ($recipient->contact->is_subscribed) {
                    $recipient->contact->update(['is_subscribed' => false]);
                }

                $unsubscribedTag = ContactTag::firstOrCreate(
                    ['name' => ContactTag::UNSUBSCRIBED_TAG_NAME],
                    ['color' => '#999999', 'is_active' => true]
                );

                $recipient->contact->contactTags()->syncWithoutDetaching([$unsubscribedTag->id]);
            }
        }

        return view('email-campaigns.unsubscribe', [
            'recipient' => $recipient,
            'contact' => $recipient->contact,
            'campaign' => $recipient->campaign,
            'confirmed' => true,
        ]);
    }

    private function recipient(string $token): EmailCampaignRecipient
    {
        return EmailCampaignRecipient::with(['campaign', 'contact'])
            ->where('unsubscribe_token', $token)
            ->firstOrFail();
    }
}
