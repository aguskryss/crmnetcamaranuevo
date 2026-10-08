<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $templates = [
            [
                'name' => 'Cierre de Demo',
                'title' => 'Obtener resultados de la demo',
                'description' => 'Pasar a Comercial',
                'due_days' => 28,
                'due_time' => '10:59:00',
                'is_important' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Renovar Soporte',
                'title' => 'Cambiar estado de Cliente Activo a Renovar Soporte',
                'description' => null,
                'due_days' => 0,
                'due_time' => null,
                'is_important' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Seguimiento Demo 2',
                'title' => 'Follow Up Demo',
                'description' => 'Follow Up Demo 2 semanas',
                'due_days' => 14,
                'due_time' => '10:59:00',
                'is_important' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Seguimiento Demo1',
                'title' => 'Seguimiento de Demo Activa',
                'description' => 'Primer Follow up',
                'due_days' => 7,
                'due_time' => '10:59:00',
                'is_important' => false,
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            DB::table('task_templates')->updateOrInsert(
                ['name' => $template['name']],
                $template + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('task_templates')
            ->whereIn('name', [
                'Cierre de Demo',
                'Renovar Soporte',
                'Seguimiento Demo 2',
                'Seguimiento Demo1',
            ])
            ->delete();
    }
};
