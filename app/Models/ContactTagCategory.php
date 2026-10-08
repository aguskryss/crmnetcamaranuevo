<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactTagCategory extends Model
{
    public const BASE_CATEGORIES = [
        ['name' => 'Sin categoria', 'sort_order' => 0],
        ['name' => 'Canal', 'sort_order' => 10],
        ['name' => 'ESTADOS CG', 'sort_order' => 20],
        ['name' => 'Evento', 'sort_order' => 30],
        ['name' => 'FollowUp', 'sort_order' => 40],
        ['name' => 'NOVEDAD COMERCIAL', 'sort_order' => 50],
        ['name' => 'Oportunidad', 'sort_order' => 60],
        ['name' => 'Pais', 'sort_order' => 70],
        ['name' => 'PROCESO SDR', 'sort_order' => 80],
        ['name' => 'Producto', 'sort_order' => 90],
        ['name' => 'RENOVACION SOPORTE', 'sort_order' => 100],
        ['name' => 'RESPUESTAS EMAIL MKT', 'sort_order' => 110],
        ['name' => 'SDR TRANSFORMACION', 'sort_order' => 120],
        ['name' => 'Vertical', 'sort_order' => 130],
        ['name' => 'Webinar', 'sort_order' => 140],
    ];

    protected $fillable = [
        'name',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function tags(): HasMany
    {
        return $this->hasMany(ContactTag::class);
    }
}
