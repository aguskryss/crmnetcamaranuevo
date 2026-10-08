<?php

namespace App\Console\Commands;

use App\Models\ContactTag;
use App\Models\EmailCampaignRecipient;
use App\Models\EmailUnsubscribe;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListSuspiciousUnsubscribes extends Command
{
    protected $signature = 'mailing:suspicious-unsubscribes
        {--minutes=10 : Maximo de minutos entre el envio y la baja para considerarla sospechosa}
        {--campaign= : Limitar a una campana (id)}
        {--csv= : Ruta de un archivo CSV donde guardar el listado}
        {--restore : Reactiva las bajas listadas (quita la baja, la etiqueta Desuscripto y vuelve a suscribir el contacto)}
        {--dry-run : Con --restore, muestra que se haria sin guardar cambios}';

    protected $description = 'Lista las bajas de mailing que probablemente hizo un escaner de correo (sin apertura ni click y pocos minutos despues del envio). Con --restore las reactiva.';

    public function handle(): int
    {
        $recipients = $this->suspiciousRecipients();

        if ($recipients->isEmpty()) {
            $this->info('No se encontraron bajas sospechosas con esos criterios.');

            return self::SUCCESS;
        }

        $rows = $recipients->map(function (EmailCampaignRecipient $recipient) {
            $sentAt = $recipient->sent_at ?? $recipient->created_at;

            return [
                'id' => $recipient->id,
                'campana' => $recipient->campaign?->name ?? '#'.$recipient->email_campaign_id,
                'email' => $recipient->email,
                'enviado' => $sentAt?->format('Y-m-d H:i:s'),
                'baja' => $recipient->unsubscribed_at->format('Y-m-d H:i:s'),
                'segundos' => (int) $sentAt->diffInSeconds($recipient->unsubscribed_at, false),
            ];
        })->all();

        $this->table(['ID', 'Campana', 'Email', 'Enviado', 'Baja', 'Segundos'], $rows);
        $this->info('Bajas sospechosas: '.count($rows).' (sin apertura ni click, hasta '.$this->option('minutes').' minutos despues del envio).');

        if ($path = $this->option('csv')) {
            $handle = fopen($path, 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM so Excel opens the accents correctly
            fputcsv($handle, ['id', 'campana', 'email', 'enviado', 'baja', 'segundos']);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
            $this->info("CSV guardado en {$path}");
        }

        if ($this->option('restore')) {
            $this->restore($recipients, (bool) $this->option('dry-run'));
        }

        return self::SUCCESS;
    }

    private function suspiciousRecipients(): Collection
    {
        $maxSeconds = max(0, (int) $this->option('minutes')) * 60;

        return EmailCampaignRecipient::with(['campaign:id,name', 'contact'])
            ->whereNotNull('unsubscribed_at')
            ->whereNull('first_opened_at')
            ->whereNull('first_clicked_at')
            ->when($this->option('campaign'), fn ($query, $campaignId) => $query->where('email_campaign_id', $campaignId))
            ->orderBy('email_campaign_id')
            ->orderBy('unsubscribed_at')
            ->get()
            // Compared in PHP rather than SQL so it works the same on MySQL and SQLite.
            ->filter(function (EmailCampaignRecipient $recipient) use ($maxSeconds) {
                $sentAt = $recipient->sent_at ?? $recipient->created_at;

                return $sentAt && $sentAt->diffInSeconds($recipient->unsubscribed_at, false) <= $maxSeconds;
            })
            ->values();
    }

    private function restore(Collection $recipients, bool $dryRun): void
    {
        $tag = ContactTag::where('name', ContactTag::UNSUBSCRIBED_TAG_NAME)->first();
        $suspiciousIds = $recipients->pluck('id')->all();
        $restoredEmails = 0;
        $keptEmails = [];
        $restoredContacts = 0;

        DB::transaction(function () use ($recipients, $suspiciousIds, $tag, $dryRun, &$restoredEmails, &$keptEmails, &$restoredContacts) {
            foreach ($recipients as $recipient) {
                $email = EmailUnsubscribe::normalize($recipient->email);

                if (! $dryRun) {
                    $recipient->update([
                        'unsubscribed_at' => null,
                        'status' => match (true) {
                            $recipient->bounced_at !== null => 'bounced',
                            $recipient->delivered_at !== null => 'delivered',
                            default => 'sent',
                        },
                    ]);
                }

                // Keep the suppression if the same address also has a real unsubscribe
                // (one that isn't in this suspicious list) on another send.
                $hasRealUnsubscribe = EmailCampaignRecipient::whereRaw('LOWER(TRIM(email)) = ?', [$email])
                    ->whereNotNull('unsubscribed_at')
                    ->whereNotIn('id', $suspiciousIds)
                    ->exists();

                if ($hasRealUnsubscribe) {
                    $keptEmails[] = $email;

                    continue;
                }

                if (! $dryRun) {
                    EmailUnsubscribe::where('email', $email)->delete();
                }

                $restoredEmails++;

                $contact = $recipient->contact;

                if ($contact && EmailUnsubscribe::normalize($contact->email) === $email) {
                    if (! $dryRun) {
                        $contact->update(['is_subscribed' => true]);

                        if ($tag) {
                            $contact->contactTags()->detach($tag->id);
                        }
                    }

                    $restoredContacts++;
                }
            }
        });

        if ($dryRun) {
            $this->warn('Dry-run: no se guardo nada todavia.');
        }

        $this->info("Emails reactivados: {$restoredEmails}. Contactos resuscritos y sin etiqueta Desuscripto: {$restoredContacts}.");

        if ($keptEmails !== []) {
            $this->warn('Se mantuvo la baja de estos emails porque tienen otra baja real: '.implode(', ', array_unique($keptEmails)));
        }
    }
}
