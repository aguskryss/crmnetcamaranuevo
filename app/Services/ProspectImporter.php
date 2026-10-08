<?php

namespace App\Services;

use App\Models\AcquisitionChannel;
use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\ContactStatus;
use App\Models\ContactTag;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ProspectImporter
{
    private const TIMEZONE = 'America/Argentina/Buenos_Aires';

    private const MAX_DETAILS_PER_BUCKET = 500;

    private array $usersByName = [];

    private array $statusesByName = [];

    private array $channelsByName = [];

    private array $categoriesByName = [];

    private array $tagsByName = [];

    public function import(string $file, bool $dryRun = false, ?callable $tick = null): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        DB::connection()->disableQueryLog();

        if (! is_file($file)) {
            throw new RuntimeException("No encontre el archivo: {$file}");
        }

        $rows = $this->readWorksheet($file);

        if (count($rows) < 2) {
            return ['total' => 0, 'imported' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'dry_run' => $dryRun, 'details' => $this->emptyDetails()];
        }

        $headers = array_map(fn ($value) => trim((string) $value), array_shift($rows));
        $stats = ['total' => count($rows), 'imported' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'dry_run' => $dryRun, 'details' => $this->emptyDetails()];

        $this->warmCaches();

        if ($dryRun) {
            DB::beginTransaction();
        }

        try {
            foreach (array_chunk($rows, 100) as $chunk) {
                $chunkStats = $this->importChunk($headers, $chunk);
                foreach (['imported', 'created', 'updated', 'skipped'] as $key) {
                    $stats[$key] += $chunkStats[$key];
                }
                $this->mergeDetails($stats, $chunkStats);

                $tick && $tick($stats);
            }

            if ($dryRun) {
                DB::rollBack();
            }

            return $stats;
        } catch (\Throwable $exception) {
            if ($dryRun) {
                DB::rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Import a plain Excel with columns Nombre, Apellido, DNI, Email, Telefono, CUIT
     * and Razon Social de la Empresa / Franquicia. Unlike import(), there is no
     * external ID to key updates on: existing contacts are matched by email (blank
     * fields are filled in, existing data is never overwritten) and everything else
     * is created new. New contacts get the "Nuevo" status and, if given, the chosen
     * assigned user - existing contacts only get those filled in if they were empty.
     * All imported/updated contacts get the given tags.
     */
    public function importSimple(string $file, array $tagNames, bool $dryRun = false, ?callable $tick = null, ?int $userId = null): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        DB::connection()->disableQueryLog();

        if (! is_file($file)) {
            throw new RuntimeException("No encontre el archivo: {$file}");
        }

        $rows = $this->readWorksheet($file);

        if (count($rows) < 2) {
            return ['total' => 0, 'imported' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'dry_run' => $dryRun, 'details' => $this->emptyDetails()];
        }

        $headerRow = array_map(fn ($value) => trim((string) $value), array_shift($rows));
        $columns = $this->mapSimpleColumns($headerRow);

        $stats = ['total' => count($rows), 'imported' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'dry_run' => $dryRun, 'details' => $this->emptyDetails()];

        $this->warmCaches();
        $tags = collect($tagNames)->map(fn ($name) => $this->tagFor($name))->values();
        $defaultCategory = $this->categoryFor('Cliente final');
        $defaultStatus = $this->statusFor('Nuevo');
        $assignedUser = $userId ? User::find($userId) : null;

        if (! $dryRun && $tags->isNotEmpty()) {
            ContactTag::whereIn('id', $tags->pluck('id'))->update(['last_used_at' => now(self::TIMEZONE)->toDateString()]);
        }

        if ($dryRun) {
            DB::beginTransaction();
        }

        try {
            foreach (array_chunk($rows, 200) as $chunk) {
                $chunkStats = $this->importSimpleChunk($columns, $chunk, $tags, $defaultCategory, $defaultStatus, $assignedUser);

                foreach (['created', 'updated', 'skipped'] as $key) {
                    $stats[$key] += $chunkStats[$key];
                }
                $stats['imported'] += $chunkStats['created'] + $chunkStats['updated'];
                $this->mergeDetails($stats, $chunkStats);

                $tick && $tick($stats);
            }

            if ($dryRun) {
                DB::rollBack();
            }

            return $stats;
        } catch (\Throwable $exception) {
            if ($dryRun) {
                DB::rollBack();
            }
            throw $exception;
        }
    }

    private function mapSimpleColumns(array $headerRow): array
    {
        $synonyms = [
            'name' => ['nombre'],
            'last_name' => ['apellido'],
            'dni' => ['dni'],
            'email' => ['email', 'correo', 'mail'],
            'phone' => ['telefono', 'tel'],
            'tax_id' => ['cuit'],
            'company' => ['razon social', 'empresa', 'franquicia'],
        ];

        $columns = [];
        foreach ($headerRow as $index => $header) {
            $key = $this->key($header);
            if ($key === '') {
                continue;
            }

            foreach ($synonyms as $field => $candidates) {
                if (array_key_exists($field, $columns)) {
                    continue;
                }

                foreach ($candidates as $candidate) {
                    if ($key === $candidate || str_contains($key, $candidate)) {
                        $columns[$field] = $index;
                        continue 2;
                    }
                }
            }
        }

        return $columns;
    }

    private function importSimpleChunk(array $columns, array $rows, Collection $tags, ?ContactCategory $defaultCategory, ?ContactStatus $defaultStatus, ?User $assignedUser): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'details' => $this->emptyDetails()];
        $now = now(self::TIMEZONE)->toDateTimeString();
        $tagIds = $tags->pluck('id')->all();

        foreach ($rows as $row) {
            $get = fn (string $field) => array_key_exists($field, $columns) ? $this->clean($row[$columns[$field]] ?? null) : null;

            $name = $get('name');
            $lastName = $get('last_name');
            $dni = $get('dni');
            $email = $get('email');
            $phone = $get('phone');
            $taxId = $get('tax_id');
            $company = $get('company');

            if (! $name && ! $lastName && ! $email && ! $company) {
                $stats['skipped']++;
                $stats['details']['skipped'][] = [
                    'name' => trim(($name ?? '').' '.($lastName ?? '')) ?: null,
                    'email' => $email,
                    'company' => $company,
                ];
                continue;
            }

            $contact = $email ? Contact::where('email', $email)->first() : null;

            if ($contact) {
                $fill = array_filter([
                    'name' => $contact->name ? null : ($name ?: $lastName ?: $company),
                    'last_name' => $contact->last_name ? null : $lastName,
                    'phone' => $contact->phone ? null : $phone,
                    'whatsapp' => $contact->whatsapp ? null : $phone,
                    'company' => $contact->company ? null : $company,
                    'tax_id' => $contact->tax_id ? null : $taxId,
                ], fn ($value) => $value !== null);

                if ($dni && ! str_contains((string) $contact->other_fields, "DNI: {$dni}")) {
                    $fill['other_fields'] = trim(($contact->other_fields ? $contact->other_fields."\n" : '')."DNI: {$dni}");
                }

                if (! $contact->contact_status_id && $defaultStatus) {
                    $fill['contact_status_id'] = $defaultStatus->id;
                    $fill['contact_status_changed_at'] = $now;
                }

                if (! $contact->user_id && $assignedUser) {
                    $fill['user_id'] = $assignedUser->id;
                }

                if ($fill !== []) {
                    $contact->update($fill);
                }

                $stats['updated']++;
                $bucket = 'updated';
            } else {
                $contact = Contact::create([
                    'contact_category_id' => $defaultCategory?->id,
                    'contact_status_id' => $defaultStatus?->id,
                    'contact_status_changed_at' => $defaultStatus ? $now : null,
                    'user_id' => $assignedUser?->id,
                    'name' => $name ?: ($company ?: 'Prospecto'),
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'whatsapp' => $phone,
                    'company' => $company,
                    'tax_id' => $taxId,
                    'other_fields' => $dni ? "DNI: {$dni}" : null,
                    'is_subscribed' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $stats['created']++;
                $bucket = 'created';
            }

            $stats['details'][$bucket][] = [
                'name' => trim(($contact->name ?? '').' '.($contact->last_name ?? '')) ?: null,
                'email' => $contact->email,
                'company' => $contact->company,
            ];

            if ($tagIds !== []) {
                $contact->contactTags()->syncWithoutDetaching($tagIds);
            }
        }

        return $stats;
    }

    private function importChunk(array $headers, array $rows): array
    {
        $stats = ['imported' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'details' => $this->emptyDetails()];
        $records = [];

        foreach ($rows as $row) {
            $record = $this->combineRow($headers, $row);
            $externalId = $this->field($record, 'ID');

            if (! $externalId) {
                $stats['skipped']++;
                $stats['details']['skipped'][] = $this->detailFromRecord($record);
                continue;
            }

            $records[$externalId] = $record;
        }

        if ($records === []) {
            return $stats;
        }

        $externalIds = array_keys($records);

        $existingContacts = Contact::whereIn('external_prospect_id', $externalIds)
            ->get(['external_prospect_id', 'contact_status_id', 'contact_status_changed_at'])
            ->keyBy(fn ($contact) => (string) $contact->external_prospect_id);

        $existingLookup = array_flip($existingContacts->keys()->all());

        $prepared = [];
        foreach ($records as $externalId => $record) {
            $prepared[$externalId] = $this->contactPayload($record, $externalId, $existingContacts->get((string) $externalId));
        }
        $payloads = array_column($prepared, 'data');
        $updateColumns = array_values(array_diff(array_keys($payloads[0]), ['external_prospect_id', 'created_at']));

        DB::table('contacts')->upsert($payloads, ['external_prospect_id'], $updateColumns);

        $contactIds = Contact::whereIn('external_prospect_id', $externalIds)
            ->pluck('id', 'external_prospect_id')
            ->mapWithKeys(fn ($id, $externalId) => [(string) $externalId => $id])
            ->all();

        $pivotRows = [];
        $prospectContactRows = [];
        $tagUsedDates = [];
        $now = now(self::TIMEZONE)->toDateTimeString();

        foreach ($prepared as $externalId => $item) {
            $contactId = $contactIds[(string) $externalId] ?? null;
            if (! $contactId) {
                continue;
            }

            foreach ($item['tags'] as $tagName) {
                $tag = $this->tagFor($tagName);
                $usedAt = $item['lead_date']?->toDateString() ?: now(self::TIMEZONE)->toDateString();

                if (! isset($tagUsedDates[$tag->id]) || $usedAt > $tagUsedDates[$tag->id]) {
                    $tagUsedDates[$tag->id] = $usedAt;
                }

                $pivotRows[] = [
                    'contact_id' => $contactId,
                    'contact_tag_id' => $tag->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($item['people'] as $index => $person) {
                $prospectContactRows[] = [
                    'contact_id' => $contactId,
                    'name' => $person['name'],
                    'last_name' => $person['last_name'],
                    'email' => $person['email'],
                    'phone' => $person['phone'],
                    'is_primary' => $index === 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($contactIds !== []) {
            DB::table('contact_contact_tag')->whereIn('contact_id', array_values($contactIds))->delete();
            if (DB::getSchemaBuilder()->hasTable('prospect_contacts')) {
                DB::table('prospect_contacts')->whereIn('contact_id', array_values($contactIds))->delete();
            }
        }

        foreach (array_chunk($pivotRows, 500) as $pivotChunk) {
            DB::table('contact_contact_tag')->insert($pivotChunk);
        }

        if (DB::getSchemaBuilder()->hasTable('prospect_contacts')) {
            foreach (array_chunk($prospectContactRows, 500) as $peopleChunk) {
                DB::table('prospect_contacts')->insert($peopleChunk);
            }
        }

        foreach ($tagUsedDates as $tagId => $usedAt) {
            DB::table('contact_tags')
                ->where('id', $tagId)
                ->where(fn ($query) => $query->whereNull('last_used_at')->orWhere('last_used_at', '<', $usedAt))
                ->update(['last_used_at' => $usedAt, 'updated_at' => $now]);
        }

        foreach ($externalIds as $externalId) {
            $bucket = isset($existingLookup[(string) $externalId]) ? 'updated' : 'created';
            $stats[$bucket]++;

            $data = $prepared[$externalId]['data'];
            $stats['details'][$bucket][] = [
                'name' => trim(($data['name'] ?? '').' '.($data['last_name'] ?? '')) ?: null,
                'email' => $data['email'] ?? null,
                'company' => $data['company'] ?? null,
            ];
        }

        $stats['imported'] = count($externalIds);

        return $stats;
    }

    private function detailFromRecord(array $record): array
    {
        [$email] = $this->splitTwo($this->field($record, 'Emails'));
        $name = trim(($this->field($record, 'Nombre') ?? '').' '.($this->field($record, 'Apellido') ?? ''));

        return [
            'name' => $name !== '' ? $name : null,
            'email' => $email,
            'company' => $this->field($record, 'Empresa'),
        ];
    }

    private function emptyDetails(): array
    {
        return ['created' => [], 'updated' => [], 'skipped' => []];
    }

    private function mergeDetails(array &$stats, array $chunkStats): void
    {
        foreach (['created', 'updated', 'skipped'] as $bucket) {
            $stats['details'][$bucket] = array_slice(
                array_merge($stats['details'][$bucket] ?? [], $chunkStats['details'][$bucket] ?? []),
                0,
                self::MAX_DETAILS_PER_BUCKET
            );
        }
    }

    private function contactPayload(array $record, string $externalId, ?Contact $existing = null): array
    {
        $leadDate = $this->parseDateTime($this->field($record, 'Fecha de ingreso'));
        $status = $this->statusFor($this->field($record, 'Estado'));
        $channel = $this->channelFor($this->field($record, 'Canal de adquisicion'));
        $user = $this->userFor($this->field($record, 'Asignado a'));
        [$email, $email2] = $this->splitTwo($this->field($record, 'Emails'));
        [$phone, $phone2] = $this->splitTwo($this->field($record, 'Telefono'));
        $tagNames = $this->splitTags($this->field($record, 'Etiquetas'));
        $people = $this->prospectPeople($record, $email, $email2, $phone, $phone2);
        $primaryPerson = $people[0] ?? [];
        $now = now(self::TIMEZONE)->toDateTimeString();

        $statusUnchanged = $existing && (int) $existing->contact_status_id === (int) $status?->id;
        $statusChangedAt = $statusUnchanged
            ? $existing->contact_status_changed_at?->toDateTimeString()
            : ($status ? ($leadDate?->toDateTimeString() ?? $now) : null);

        return [
            'lead_date' => $leadDate,
            'tags' => $tagNames,
            'people' => $people,
            'data' => [
                'external_prospect_id' => $externalId,
                'contact_category_id' => $this->inferCategory($this->field($record, 'Tipo'), $channel?->name)?->id,
                'user_id' => $user?->id,
                'contact_status_id' => $status?->id,
                'acquisition_channel_id' => $channel?->id,
                'company' => $this->field($record, 'Empresa'),
                'name' => ($primaryPerson['name'] ?? null) ?: $this->field($record, 'Empresa') ?: "Prospecto {$externalId}",
                'last_name' => $primaryPerson['last_name'] ?? null,
                'position' => $this->field($record, 'Cargo'),
                'country' => $this->field($record, 'Pais'),
                'email' => $primaryPerson['email'] ?? $email,
                'email_2' => $email2,
                'phone' => $primaryPerson['phone'] ?? $phone,
                'phone_2' => $phone2,
                'whatsapp' => $primaryPerson['phone'] ?? $phone,
                'source' => $channel?->name,
                'landing_page' => $this->field($record, 'Landing'),
                'acquisition_method' => $this->field($record, 'Metodo'),
                'state_age' => $this->field($record, 'Tiempo en estado actual'),
                'quality' => $this->quality($this->field($record, 'Calidad')),
                'utm_campaign' => $this->field($record, 'UTM Campaign'),
                'utm_medium' => $this->field($record, 'UTM Medium'),
                'utm_source' => $this->field($record, 'UTM Source'),
                'utm_content' => $this->field($record, 'UTM Content'),
                'utm_keywords' => $this->field($record, 'UTM Keywords'),
                'address' => $this->field($record, 'Direccion'),
                'type' => $this->field($record, 'Tipo'),
                'url' => $this->field($record, 'URL'),
                'vertical' => $this->field($record, 'Vertical'),
                'message' => $this->field($record, 'Consulta'),
                'support_end_date_1' => $this->parseDate($this->field($record, 'FECHA FIN SOPORTE 1')),
                'support_end_date_2' => $this->parseDate($this->field($record, 'FECHA SIN SOPORTE 2')),
                'support_end_date_3' => $this->parseDate($this->field($record, 'FECHA SIN SOPORTE 3')),
                'distribution_final_clients' => $this->field($record, 'SI ES CANAL DE DISTRIBUCION VA SUS CLIENTES FINALES'),
                'tags' => implode(', ', $tagNames),
                'is_subscribed' => true,
                'lead_entered_at' => $leadDate?->toDateTimeString(),
                'contact_status_changed_at' => $statusChangedAt,
                'notes' => $this->field($record, 'Notas'),
                'other_fields' => $this->field($record, 'Otros campos'),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];
    }

    private function warmCaches(): void
    {
        $this->usersByName = User::all()->mapWithKeys(fn (User $user) => [$this->key($user->name) => $user])->all();
        $this->statusesByName = ContactStatus::all()->mapWithKeys(fn (ContactStatus $status) => [$this->key($status->name) => $status])->all();
        $this->channelsByName = AcquisitionChannel::all()->mapWithKeys(fn (AcquisitionChannel $channel) => [$this->key($channel->name) => $channel])->all();
        $this->categoriesByName = ContactCategory::all()->mapWithKeys(fn (ContactCategory $category) => [$this->key($category->name) => $category])->all();
        $this->tagsByName = ContactTag::all()->mapWithKeys(fn (ContactTag $tag) => [$this->key($tag->name) => $tag])->all();
    }

    private function readWorksheet(string $file): array
    {
        $zip = new ZipArchive();

        if ($zip->open($file) !== true) {
            throw new RuntimeException('No pude abrir el XLSX.');
        }

        $sharedStrings = $this->sharedStrings($zip);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('No encontre la hoja principal dentro del XLSX.');
        }

        $sheet = simplexml_load_string($sheetXml);
        if (! $sheet instanceof SimpleXMLElement) {
            throw new RuntimeException('No pude leer la hoja principal del XLSX.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $values = [];
            foreach ($row->c as $cell) {
                $index = $this->columnIndex((string) $cell['r']);
                $type = (string) $cell['t'];
                $value = (string) $cell->v;

                if ($type === 's') {
                    $value = $sharedStrings[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($cell->is->t ?? '');
                }

                $values[$index] = trim($value);
            }

            if ($values !== []) {
                ksort($values);
                $max = max(array_keys($values));
                $rows[] = array_replace(array_fill(0, $max + 1, null), $values);
            }
        }

        return $rows;
    }

    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $strings = simplexml_load_string($xml);
        if (! $strings instanceof SimpleXMLElement) {
            return [];
        }

        $values = [];
        foreach ($strings->si as $item) {
            $parts = [];
            foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $textNode) {
                $parts[] = (string) $textNode;
            }
            $values[] = implode('', $parts);
        }

        return $values;
    }

    private function columnIndex(string $reference): int
    {
        preg_match('/^[A-Z]+/', $reference, $matches);
        $letters = $matches[0] ?? 'A';
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function combineRow(array $headers, array $row): array
    {
        $record = [];
        foreach ($headers as $index => $header) {
            if ($header !== '') {
                $record[$this->key($header)] = $row[$index] ?? null;
            }
        }

        return $record;
    }

    private function field(array $record, string $header): ?string
    {
        return $this->clean($record[$this->key($header)] ?? null);
    }

    private function userFor(?string $name): ?User
    {
        if (! $name) {
            return null;
        }

        $key = $this->key($name);
        if (array_key_exists($key, $this->usersByName)) {
            return $this->usersByName[$key];
        }

        $user = $this->usersByName[$key] ?? null;

        if (! $user) {
            $baseEmail = Str::slug($name) ?: 'usuario';
            $user = User::create([
                'name' => $name,
                'email' => "{$baseEmail}@netcamara.local",
                'password' => Str::random(24),
                'role' => 'Ventas',
                'is_active' => true,
            ]);
        }

        return $this->usersByName[$key] = $user;
    }

    private function statusFor(?string $name): ?ContactStatus
    {
        if (! $name) {
            return null;
        }

        $key = $this->key($name);
        if (array_key_exists($key, $this->statusesByName)) {
            return $this->statusesByName[$key];
        }

        $status = $this->statusesByName[$key] ?? null;

        if (! $status) {
            $status = ContactStatus::create([
                'name' => $name,
                'category' => 'Nuevo',
                'sale_probability' => 0,
                'color' => '#0f766e',
                'sort_order' => ((int) ContactStatus::max('sort_order')) + 10,
                'is_active' => true,
            ]);
        }

        return $this->statusesByName[$key] = $status;
    }

    private function channelFor(?string $name): ?AcquisitionChannel
    {
        if (! $name) {
            return null;
        }

        $key = $this->key($name);
        if (array_key_exists($key, $this->channelsByName)) {
            return $this->channelsByName[$key];
        }

        $channel = $this->channelsByName[$key] ?? null;

        if (! $channel) {
            $channel = AcquisitionChannel::create(['name' => $name, 'is_active' => true]);
        }

        return $this->channelsByName[$key] = $channel;
    }

    private function syncTags(Contact $contact, array $tagNames, ?Carbon $leadDate): void
    {
        $tagIds = [];
        $usedAt = $leadDate?->toDateString() ?: now()->toDateString();

        foreach ($tagNames as $tagName) {
            $tag = $this->tagFor($tagName);

            if (! $tag->last_used_at || Carbon::parse($usedAt)->greaterThan($tag->last_used_at)) {
                $tag->update(['last_used_at' => $usedAt]);
            }

            $tagIds[] = $tag->id;
        }

        $contact->contactTags()->sync($tagIds);
    }

    private function tagFor(string $name): ContactTag
    {
        $key = $this->key($name);
        if (array_key_exists($key, $this->tagsByName)) {
            return $this->tagsByName[$key];
        }

        $tag = $this->tagsByName[$key] ?? null;

        if (! $tag) {
            $tag = ContactTag::create([
                'name' => $name,
                'color' => '#0f766e',
                'is_active' => true,
            ]);
        }

        return $this->tagsByName[$key] = $tag;
    }

    private function splitTags(?string $value): array
    {
        return collect(preg_split('/[,;\n]+/', (string) $value) ?: [])
            ->map(fn ($item) => $this->clean($item))
            ->filter()
            ->unique(fn ($item) => $this->key($item))
            ->values()
            ->all();
    }

    private function splitTwo(?string $value): array
    {
        $parts = collect(preg_split('/[,;\n]+/', (string) $value) ?: [])
            ->map(fn ($item) => $this->clean($item))
            ->filter()
            ->values();

        return [$parts->get(0), $parts->get(1)];
    }

    private function splitList(?string $value): array
    {
        return collect(preg_split('/[,;\n]+/', (string) $value) ?: [])
            ->map(fn ($item) => $this->clean($item))
            ->filter()
            ->values()
            ->all();
    }

    private function prospectPeople(array $record, ?string $email, ?string $email2, ?string $phone, ?string $phone2): array
    {
        $names = $this->splitList($this->field($record, 'Nombre'));
        $lastNames = $this->splitList($this->field($record, 'Apellido'));
        $emails = array_values(array_filter([$email, $email2]));
        $phones = array_values(array_filter([$phone, $phone2]));
        $count = max(count($names), count($lastNames), count($emails), count($phones), 1);
        $people = [];

        for ($index = 0; $index < $count; $index++) {
            $people[] = [
                'name' => $names[$index] ?? ($index === 0 ? $this->field($record, 'Nombre') : null),
                'last_name' => $lastNames[$index] ?? ($index === 0 ? $this->field($record, 'Apellido') : null),
                'email' => $emails[$index] ?? null,
                'phone' => $phones[$index] ?? null,
            ];
        }

        return collect($people)
            ->filter(fn ($person) => filled($person['name']) || filled($person['last_name']) || filled($person['email']) || filled($person['phone']))
            ->values()
            ->all();
    }

    private function parseDateTime(?string $value): ?Carbon
    {
        $value = $this->clean($value);
        if (! $value) {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::create(1899, 12, 30, 0, 0, 0, self::TIMEZONE)
                ->addSeconds((int) round(((float) $value) * 86400));
        }

        $value = trim(str_ireplace(['hs.', 'hs'], '', $value));
        foreach (['d/m/Y H:i', 'd/m/Y H:i:s', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $value, self::TIMEZONE);
            } catch (\Throwable) {
                //
            }
        }

        return null;
    }

    private function parseDate(?string $value): ?string
    {
        return $this->parseDateTime($value)?->toDateString();
    }

    private function quality(?string $value): ?int
    {
        $value = $this->clean($value);
        if (! $value) {
            return null;
        }

        if (is_numeric($value)) {
            return max(0, min(3, (int) $value));
        }

        $stars = substr_count($value, '*') + substr_count($value, '★');

        return $stars > 0 ? max(0, min(3, $stars)) : null;
    }

    private function inferCategory(?string $type, ?string $channel): ?ContactCategory
    {
        $text = $this->key(trim(($type ?? '').' '.($channel ?? '')));

        if (str_contains($text, 'mayorista')) {
            return $this->categoryFor('Mayorista');
        }

        if (str_contains($text, 'integrador') || str_contains($text, 'representante') || str_contains($text, 'reseller')) {
            return $this->categoryFor('Integrador');
        }

        return $this->categoryFor('Cliente final');
    }

    private function categoryFor(string $name): ?ContactCategory
    {
        $key = $this->key($name);
        if (array_key_exists($key, $this->categoriesByName)) {
            return $this->categoriesByName[$key];
        }

        $category = ContactCategory::create([
            'name' => $name,
            'is_active' => true,
            'sort_order' => ((int) ContactCategory::max('sort_order')) + 10,
        ]);

        return $this->categoriesByName[$key] = $category;
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return in_array($value, ['', '-', '<<Sin valor>>'], true) ? null : $value;
    }

    private function key(string $value): string
    {
        return Str::of($value)->ascii()->lower()->squish()->toString();
    }
}
