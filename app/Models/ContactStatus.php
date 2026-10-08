<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactStatus extends Model
{
    public const CATEGORIES = [
        'Nuevo' => 'Nuevo',
        'En proceso' => 'En proceso',
        'Sin venta' => 'Sin venta',
        'Con venta' => 'Con venta',
        'Irrelevante' => 'Irrelevante',
    ];

    public const BASE_STATUSES = [
        ['name' => '2. Contactado', 'category' => 'Nuevo', 'sale_probability' => 15, 'color' => '#ff9800', 'sort_order' => 20],
        ['name' => '3. Reunion Agendada', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#ff9800', 'sort_order' => 30],
        ['name' => '3.1 No Asistio', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#ff0000', 'sort_order' => 31],
        ['name' => '3.2 Asistio', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#43f000', 'sort_order' => 32],
        ['name' => '4. Derivado M/I', 'category' => 'En proceso', 'sale_probability' => 0, 'color' => '#0000ff', 'sort_order' => 40],
        ['name' => '4.1 Presupuestado', 'category' => 'En proceso', 'sale_probability' => 50, 'color' => '#ff0000', 'sort_order' => 41],
        ['name' => '5. Seguimiento Integrador', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#0000ff', 'sort_order' => 50],
        ['name' => '6. Reunion Seguimiento', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#0037ff', 'sort_order' => 60],
        ['name' => '6.1 No asistio', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#ff0000', 'sort_order' => 61],
        ['name' => '6.2 Asistio', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#43f000', 'sort_order' => 62],
        ['name' => '6.5 Demo', 'category' => 'En proceso', 'sale_probability' => 70, 'color' => '#8f8f8f', 'sort_order' => 65],
        ['name' => '7. Instalacion', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#00e68a', 'sort_order' => 70],
        ['name' => '8. Cliente Activo', 'category' => 'Con venta', 'sale_probability' => 100, 'color' => '#22c55e', 'sort_order' => 80],
        ['name' => '8.1 Renovacion Soporte', 'category' => 'Con venta', 'sale_probability' => 0, 'color' => '#ffff00', 'sort_order' => 81],
        ['name' => '8.2 Cliente Inactivo', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#ff0000', 'sort_order' => 82],
        ['name' => 'En Proceso', 'category' => 'En proceso', 'sale_probability' => 0, 'color' => '#0f766e', 'sort_order' => 90],
        ['name' => 'FUERA DE FUNNEL', 'category' => 'Nuevo', 'sale_probability' => 0, 'color' => '#d000ff', 'sort_order' => 100],
        ['name' => 'No Aplica', 'category' => 'Irrelevante', 'sale_probability' => 0, 'color' => '#000000', 'sort_order' => 110],
        ['name' => 'No Responde', 'category' => 'Sin venta', 'sale_probability' => 0, 'color' => '#9b9b9b', 'sort_order' => 120],
        ['name' => 'Nuevo', 'category' => 'Nuevo', 'sale_probability' => 10, 'color' => '#ff2d2d', 'sort_order' => 10],
        ['name' => 'Sin venta', 'category' => 'Sin venta', 'sale_probability' => 0, 'color' => '#9b9b9b', 'sort_order' => 130],
    ];

    protected $fillable = [
        'name',
        'category',
        'sale_probability',
        'color',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sale_probability' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
