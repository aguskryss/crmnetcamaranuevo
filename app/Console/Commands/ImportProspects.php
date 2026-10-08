<?php

namespace App\Console\Commands;

use App\Services\ProspectImporter;
use Illuminate\Console\Command;

class ImportProspects extends Command
{
    protected $signature = 'prospects:import {file : Ruta del archivo .xlsx} {--dry-run : Lee el archivo sin guardar cambios}';

    protected $description = 'Importa prospectos desde el Excel de Clienty hacia contactos.';

    public function handle(ProspectImporter $importer): int
    {
        $file = (string) $this->argument('file');

        try {
            $stats = $importer->import($file, (bool) $this->option('dry-run'));

            if ($stats['dry_run']) {
                $this->warn('Dry-run: no se guardaron cambios.');
            }

            $this->info("Leidas: {$stats['total']}. Importadas: {$stats['imported']}. Nuevas: {$stats['created']}. Actualizadas: {$stats['updated']}. Saltadas: {$stats['skipped']}.");

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
