<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcquisitionChannel extends Model
{
    public const BASE_CHANNELS = [
        '98 PARA PRUEBA MAILING',
        '99 SIN CANAL DE ADQUISICION',
        'CANAL INTEGRADOR APINTER',
        'CANAL INTEGRADOR BRUNCASA',
        'CANAL INTEGRADOR BWNET',
        'CANAL INTEGRADOR HASAR AR',
        'CANAL INTEGRADOR HASAR BR',
        'CANAL INTEGRADOR HASAR MX',
        'CANAL INTEGRADOR ICOP',
        'CANAL INTEGRADOR ISIKAWA',
        'CANAL INTEGRADOR LANERO',
        'CANAL INTEGRADOR SOLITEK',
        'CANAL INTEGRADOR VIGILANCIA ONLINE',
        'CANAL MAYORISTA DNT WEBINAR',
        'CANAL MAYORISTA FIESA WEBINAR',
        'CANAL MAYORISTA GELIN GROUP',
        'CANAL MAYORISTA SECURITY ONE',
        'CANAL MAYORISTA SOLBX COSTA RICA',
        'CANAL MAYORISTA SOLBX CTRO AMERICA WEBINAR 2025-07-11',
        'CANAL MAYORISTA SOLBX CTRO AMERICA WEBINAR 2025-08-20',
        'CANAL MAYORISTA SOLUTION BOX ARGENTINA',
        'CANAL MAYORISTA SOLUTION BOX USA WEBINAR',
        'CANAL MAYORISTA WESCO | ANIXTER',
        'CANAL ORIGEN LLAMADO',
        'CANAL ORIGEN BASE DE DATOS OBTENIDA',
        'CANAL ORIGEN CARTERA CONTACTOS',
        'CANAL ORIGEN EVENTO Antad',
        'CANAL ORIGEN EVENTO AXIS Partner Summit 2025',
        'CANAL ORIGEN EVENTO Logistics Summit MX24',
        'CANAL ORIGEN EXPO SOLUTION BOX CR',
        'CANAL ORIGEN Facebook',
        'CANAL ORIGEN LANDING PAGE NETCAMARA',
        'CANAL ORIGEN LinkedIn',
        'CANAL ORIGEN MAIL',
        'CANAL ORIGEN Referido',
        'CANAL ORIGEN SOFTGUARD',
        'CANAL ORIGEN WEBINAR DE TERCEROS',
        'CANAL ORIGEN WEBPAGE NETCAMARA',
        'CANAL ORIGEN Whatsapp',
        'CANAL REPRESENTANTE MARCAS DigitalBit',
        'CANAL REPRESENTANTE MARCAS DreiNet',
        'CANAL REPRESENTANTE MARCAS MIcrocom',
        'CANAL REPRESENTANTE MARCAS OCRL INTERNATIONAL',
        'CANAL REPRESENTANTE MARCAS Silicon Group',
        'CANAL RESELLER NETCAMARA HUGO VILLAREAL',
        'CANAL RESELLER NETCAMARA REPSOM',
        'Chatgpt.com',
        'EXPOSEGURIDAD BUENOS AIRES 2025',
        'EXPOSEGURIDAD CORDOBA 2026',
        'Google',
        'Ig',
        'Web Netcamara',
    ];

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
