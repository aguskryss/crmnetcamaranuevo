<?php

use App\Models\EmailTemplateCategory;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['Bienvenida', '#999999'],
            ['CUENTAS CG', '#0ea5e9'],
            ['ENCUESTA', '#1d4ed8'],
            ['EXPO SOLUTIONSBOX CR', '#ef4444'],
            ['FollowUp', '#999999'],
            ['Newsletter', '#999999'],
            ['NOVEDAD COMERCIAL', '#64dd17'],
            ['SERVICIO DE SOPORTE', '#ef4444'],
            ['WEBINAR', '#1d4ed8'],
        ] as [$name, $color]) {
            EmailTemplateCategory::firstOrCreate(['name' => $name], ['color' => $color, 'is_active' => true]);
        }
    }

    public function down(): void
    {
        EmailTemplateCategory::whereIn('name', [
            'Bienvenida',
            'CUENTAS CG',
            'ENCUESTA',
            'EXPO SOLUTIONSBOX CR',
            'FollowUp',
            'Newsletter',
            'NOVEDAD COMERCIAL',
            'SERVICIO DE SOPORTE',
            'WEBINAR',
        ])->delete();
    }
};
