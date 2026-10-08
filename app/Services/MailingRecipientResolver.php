<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\EmailUnsubscribe;
use Illuminate\Support\Collection;

class MailingRecipientResolver
{
    /**
     * Every person that could receive an individual email for this contact
     * (each additional contact, plus the contact's own email / email_2),
     * deduplicated by email address.
     */
    public static function targets(Contact $contact): Collection
    {
        // Named people go first so unique() (which keeps the first match per email) prefers
        // their real name over the contact-level fallback rows below - otherwise a person whose
        // email happens to match the contact's email/email_2 field shows up with the primary
        // contact's name instead of their own (e.g. two people sharing a company record).
        return $contact->prospectContacts->map(fn ($person) => [
            'email' => $person->email,
            'name' => $person->name,
            'last_name' => $person->last_name,
            'full_name' => $person->full_name,
        ])
            ->concat([
                [
                    'email' => $contact->email,
                    'name' => $contact->name,
                    'last_name' => $contact->last_name,
                    'full_name' => $contact->full_name,
                ],
                [
                    'email' => $contact->email_2,
                    'name' => $contact->name,
                    'last_name' => $contact->last_name,
                    'full_name' => $contact->full_name,
                ],
            ])
            ->map(function (array $target) {
                $target['email'] = trim((string) ($target['email'] ?? ''));
                $target['name'] = trim((string) ($target['name'] ?? ''));
                $target['last_name'] = trim((string) ($target['last_name'] ?? ''));
                $target['full_name'] = trim((string) ($target['full_name'] ?? ''));

                return $target;
            })
            ->filter(fn (array $target) => $target['email'] !== '')
            ->unique(fn (array $target) => mb_strtolower($target['email']))
            ->values();
    }

    /**
     * Same as targets(), minus any individual email address that has unsubscribed.
     * Each person's subscription status is tracked independently - one person opting
     * out does not affect the others grouped under the same contact/lead.
     */
    public static function eligibleTargets(Contact $contact): Collection
    {
        return static::targets($contact)
            ->reject(fn (array $target) => EmailUnsubscribe::isUnsubscribed($target['email']))
            ->values();
    }
}
