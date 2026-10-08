<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ContactTag extends Model
{
    public const UNSUBSCRIBED_TAG_NAME = 'Desuscripto';

    public const BASE_TAGS = [
        ['name' => '00 ENVIAR MAIL', 'category' => 'Sin categoria', 'color' => '#0d6efd', 'last_used_at' => '2025-08-21'],
        ['name' => '01 LEAD', 'category' => 'ESTADOS CG', 'color' => '#ff0033', 'last_used_at' => '2025-09-08'],
        ['name' => '02 01 PROSPECT OPTY', 'category' => 'Sin categoria', 'color' => '#00f020', 'last_used_at' => '2025-08-06'],
        ['name' => '02 PROSPECT', 'category' => 'ESTADOS CG', 'color' => '#b7efad', 'last_used_at' => '2025-08-05'],
        ['name' => '03 01 CUSTOMER OPTY', 'category' => 'Sin categoria', 'color' => '#00e51a', 'last_used_at' => '2025-09-08'],
        ['name' => '03 CUSTOMER', 'category' => 'ESTADOS CG', 'color' => '#0000ff', 'last_used_at' => '2026-06-25'],
        ['name' => '04 FUERA DE FUNNEL', 'category' => 'Sin categoria', 'color' => '#d000ff', 'last_used_at' => '2025-09-01'],
        ['name' => 'A ENCUESTA SI CONTESTO', 'category' => 'RENOVACION SOPORTE', 'color' => '#00994a', 'last_used_at' => '2025-04-09'],
        ['name' => 'A ENCUESTAR', 'category' => 'RENOVACION SOPORTE', 'color' => '#ff0000', 'last_used_at' => '2025-04-09'],
        ['name' => 'Abrio Presupuesto', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => null],
        ['name' => 'Accion Requerida', 'category' => 'Canal', 'color' => '#ffa600', 'last_used_at' => '2024-08-29'],
        ['name' => 'Analiticas', 'category' => 'Producto', 'color' => '#0000ff', 'last_used_at' => '2026-04-28'],
        ['name' => 'Antad', 'category' => 'Evento', 'color' => '#6d00ff', 'last_used_at' => '2025-02-17'],
        ['name' => 'Argentina', 'category' => 'Pais', 'color' => '#00b8d9', 'last_used_at' => '2024-07-06'],
        ['name' => 'AUTOMATIZAR VTO SOPORTE', 'category' => 'RENOVACION SOPORTE', 'color' => '#ff0000', 'last_used_at' => '2025-08-12'],
        ['name' => 'AVISA QUE ESTA SIN SOPORTE', 'category' => 'RENOVACION SOPORTE', 'color' => '#0000ff', 'last_used_at' => null],
        ['name' => 'AXIS PARTNER SUMMIT 2025', 'category' => 'Sin categoria', 'color' => '#3f46cc', 'last_used_at' => '2025-07-03'],
        ['name' => 'Bienvenida', 'category' => 'Sin categoria', 'color' => '#0b4ba8', 'last_used_at' => '2026-07-28'],
        ['name' => 'Cert', 'category' => 'Canal', 'color' => '#008000', 'last_used_at' => '2024-05-06'],
        ['name' => 'Cliente duplicado', 'category' => 'Sin categoria', 'color' => '#ff0000', 'last_used_at' => '2026-07-28'],
        ['name' => 'Club', 'category' => 'Canal', 'color' => '#00e51a', 'last_used_at' => '2024-06-24'],
        ['name' => 'CON OFERTA RENOVACION SOPORTE', 'category' => 'RENOVACION SOPORTE', 'color' => '#ffff00', 'last_used_at' => '2025-07-17'],
        ['name' => 'CON SOPORTE', 'category' => 'RENOVACION SOPORTE', 'color' => '#00e51a', 'last_used_at' => '2026-05-28'],
        ['name' => 'CRISTIAN', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => '2024-10-18'],
        ['name' => 'Demo Activa', 'category' => 'Oportunidad', 'color' => '#ffbf00', 'last_used_at' => '2024-12-17'],
        ['name' => 'Desuscripto', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => '2026-07-28'],
        ['name' => 'Email invalido', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => '2026-07-27'],
        ['name' => 'EXPO SOLUTIONBOX CR', 'category' => 'Sin categoria', 'color' => '#00e51a', 'last_used_at' => '2025-06-04'],
        ['name' => 'Final', 'category' => 'Canal', 'color' => '#ff00f0', 'last_used_at' => '2026-07-21'],
        ['name' => 'HASAR', 'category' => 'Canal', 'color' => '#00e51a', 'last_used_at' => '2025-07-03'],
        ['name' => 'Integrador', 'category' => 'Canal', 'color' => '#00c900', 'last_used_at' => '2026-07-16'],
        ['name' => 'Invitar Certificacion 2026', 'category' => 'Canal', 'color' => '#999999', 'last_used_at' => '2026-02-18'],
        ['name' => 'KIT COM MKT ENVIAR', 'category' => 'Sin categoria', 'color' => '#0000ff', 'last_used_at' => '2025-07-03'],
        ['name' => 'KIT COMERCIAL ENVIADO', 'category' => 'PROCESO SDR', 'color' => '#00e51a', 'last_used_at' => '2026-02-03'],
        ['name' => 'KIT REITERA', 'category' => 'PROCESO SDR', 'color' => '#ffff00', 'last_used_at' => '2025-05-30'],
        ['name' => 'Logistica', 'category' => 'Vertical', 'color' => '#00c900', 'last_used_at' => null],
        ['name' => 'Mexico', 'category' => 'Pais', 'color' => '#00e51a', 'last_used_at' => '2025-12-27'],
        ['name' => 'MX', 'category' => 'Pais', 'color' => '#00a2ff', 'last_used_at' => null],
        ['name' => 'NC 24 CTAS CLIENTES FINALES', 'category' => 'NOVEDAD COMERCIAL', 'color' => '#ffff00', 'last_used_at' => '2025-07-22'],
        ['name' => 'NC 24 CTAS INTEGRADORES', 'category' => 'NOVEDAD COMERCIAL', 'color' => '#ff0000', 'last_used_at' => '2025-08-20'],
        ['name' => 'NC 24 CTAS LEADS', 'category' => 'NOVEDAD COMERCIAL', 'color' => '#1f2de2', 'last_used_at' => '2025-07-22'],
        ['name' => 'NC 24 CTAS PROSPECTS', 'category' => 'NOVEDAD COMERCIAL', 'color' => '#20e0a0', 'last_used_at' => '2025-07-24'],
        ['name' => 'Oportunidad Abierta', 'category' => 'Sin categoria', 'color' => '#ffff00', 'last_used_at' => '2025-06-30'],
        ['name' => 'Paraguay', 'category' => 'Pais', 'color' => '#999999', 'last_used_at' => null],
        ['name' => 'Presupuesto enviado', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => '2025-05-07'],
        ['name' => 'Prueba', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => '2024-03-13'],
        ['name' => 'PV', 'category' => 'FollowUp', 'color' => '#ffa600', 'last_used_at' => '2025-01-06'],
        ['name' => 'RENOVAR SOPORTE: PLANTILLA PRECIO NO ES BARRERA', 'category' => 'RENOVACION SOPORTE', 'color' => '#ffff00', 'last_used_at' => '2025-03-13'],
        ['name' => 'REPSOM', 'category' => 'Sin categoria', 'color' => '#ff0000', 'last_used_at' => '2025-05-13'],
        ['name' => 'REQUIERE DEMO', 'category' => 'Sin categoria', 'color' => '#00e51a', 'last_used_at' => '2026-02-02'],
        ['name' => 'RETAIL', 'category' => 'Vertical', 'color' => '#00e51a', 'last_used_at' => '2024-10-22'],
        ['name' => 'SDR: transformado', 'category' => 'SDR TRANSFORMACION', 'color' => '#9b00ff', 'last_used_at' => '2025-08-05'],
        ['name' => 'Seg - 240827', 'category' => 'FollowUp', 'color' => '#75dff0', 'last_used_at' => '2024-10-01'],
        ['name' => 'Seg - 240910', 'category' => 'FollowUp', 'color' => '#75dff0', 'last_used_at' => '2024-10-01'],
        ['name' => 'Seg - 240924', 'category' => 'FollowUp', 'color' => '#75dff0', 'last_used_at' => null],
        ['name' => 'Seg - Reunion', 'category' => 'FollowUp', 'color' => '#75dff0', 'last_used_at' => '2025-02-18'],
        ['name' => 'SIN EMAIL MKT', 'category' => 'Sin categoria', 'color' => '#00e51a', 'last_used_at' => '2025-07-03'],
        ['name' => 'SIN SOPORTE', 'category' => 'RENOVACION SOPORTE', 'color' => '#000000', 'last_used_at' => '2025-08-22'],
        ['name' => 'Softguard', 'category' => 'Sin categoria', 'color' => '#c8de00', 'last_used_at' => '2026-07-17'],
        ['name' => 'UPSELLING', 'category' => 'Sin categoria', 'color' => '#00e51a', 'last_used_at' => '2025-08-12'],
        ['name' => 'VMS', 'category' => 'Sin categoria', 'color' => '#999999', 'last_used_at' => '2026-06-25'],
        ['name' => 'VMSCorporate', 'category' => 'Producto', 'color' => '#0000ff', 'last_used_at' => '2026-04-28'],
        ['name' => 'WARNING', 'category' => 'Sin categoria', 'color' => '#ff0000', 'last_used_at' => '2026-01-30'],
        ['name' => 'Webinar Asistio', 'category' => 'Webinar', 'color' => '#ff00f0', 'last_used_at' => '2025-02-19'],
        ['name' => 'Webinar No Asistio', 'category' => 'Webinar', 'color' => '#999999', 'last_used_at' => '2024-11-25'],
        ['name' => 'WHATSAPP RECUERDA ENCUESTA', 'category' => 'RENOVACION SOPORTE', 'color' => '#2ee38d', 'last_used_at' => '2025-04-30'],
    ];

    protected $fillable = [
        'contact_tag_category_id',
        'name',
        'color',
        'last_used_at',
        'is_active',
    ];

    protected $casts = [
        'last_used_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class)->withTimestamps();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ContactTagCategory::class, 'contact_tag_category_id');
    }
}
