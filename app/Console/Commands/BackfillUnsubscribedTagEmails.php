<?php

namespace App\Console\Commands;

use App\Models\ContactTag;
use App\Models\EmailUnsubscribe;
use Illuminate\Console\Command;

class BackfillUnsubscribedTagEmails extends Command
{
    protected $signature = 'mailing:backfill-unsubscribed-tag {--dry-run : Muestra que se haria sin guardar cambios}';

    protected $description = 'Carga en email_unsubscribes los emails de los contactos que ya tienen la etiqueta Desuscripto, para que ningun envio masivo les llegue.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $tag = ContactTag::where('name', ContactTag::UNSUBSCRIBED_TAG_NAME)->first();

        if (! $tag) {
            $this->warn('No existe la etiqueta "'.ContactTag::UNSUBSCRIBED_TAG_NAME.'" todavia, no hay nada para hacer.');

            return self::SUCCESS;
        }

        $contacts = $tag->contacts()->get(['contacts.id', 'contacts.email', 'contacts.email_2']);

        $this->info("Contactos con la etiqueta \"{$tag->name}\": {$contacts->count()}");

        $added = 0;
        $alreadyThere = 0;
        $skippedNoEmail = 0;

        foreach ($contacts as $contact) {
            $emails = collect([$contact->email, $contact->email_2])
                ->map(fn (?string $email) => EmailUnsubscribe::normalize($email))
                ->filter()
                ->unique()
                ->values();

            if ($emails->isEmpty()) {
                $skippedNoEmail++;

                continue;
            }

            foreach ($emails as $email) {
                if (EmailUnsubscribe::isUnsubscribed($email)) {
                    $alreadyThere++;

                    continue;
                }

                if (! $dryRun) {
                    EmailUnsubscribe::record($email, $contact->id);
                }

                $added++;
            }
        }

        if ($dryRun) {
            $this->warn('Dry-run: no se guardo nada todavia.');
        }

        $this->info("Emails agregados a email_unsubscribes: {$added}. Ya estaban cargados: {$alreadyThere}. Contactos sin ningun email: {$skippedNoEmail}.");

        return self::SUCCESS;
    }
}
