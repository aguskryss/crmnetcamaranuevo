<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaign extends Model
{
    public const STATUSES = [
        'draft' => 'Borrador',
        'sending' => 'Enviando',
        'sent' => 'Enviado',
        'failed' => 'Con errores',
    ];

    protected $fillable = [
        'name',
        'from_name',
        'from_email',
        'subject',
        'html_body',
        'text_body',
        'target_contact_category_id',
        'target_country',
        'target_contact_status_id',
        'target_acquisition_channel_id',
        'target_tag_ids',
        'status',
        'sent_at',
        'sent_count',
        'failed_count',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'target_tag_ids' => 'array',
    ];

    public function recipients(): HasMany
    {
        return $this->hasMany(EmailCampaignRecipient::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(EmailEvent::class);
    }

    public function targetStatus(): BelongsTo
    {
        return $this->belongsTo(ContactStatus::class, 'target_contact_status_id');
    }

    public function targetCategory(): BelongsTo
    {
        return $this->belongsTo(ContactCategory::class, 'target_contact_category_id');
    }

    public function targetChannel(): BelongsTo
    {
        return $this->belongsTo(AcquisitionChannel::class, 'target_acquisition_channel_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getAudienceLabelAttribute(): string
    {
        $parts = [];

        if ($this->targetCategory) {
            $parts[] = $this->targetCategory->name;
        }

        if ($this->target_country) {
            $parts[] = $this->target_country;
        }

        if ($this->targetStatus) {
            $parts[] = 'Estado: '.$this->targetStatus->name;
        }

        if ($this->targetChannel) {
            $parts[] = 'Canal: '.$this->targetChannel->name;
        }

        if ($this->target_tag_ids) {
            $tags = ContactTag::whereIn('id', $this->target_tag_ids)->orderBy('name')->pluck('name')->all();
            if ($tags) {
                $parts[] = 'Etiquetas: '.implode(', ', $tags);
            }
        }

        return $parts ? implode(' - ', $parts) : 'Todos los suscriptos';
    }

    public function getReportSentCountAttribute(): int
    {
        return max((int) $this->sent_count, (int) ($this->recipients_count ?? 0));
    }

    public function getReportDeliveredCountAttribute(): int
    {
        return (int) ($this->delivered_recipients_count ?? 0);
    }

    public function getReportOpenedCountAttribute(): int
    {
        return (int) ($this->opened_recipients_count ?? 0);
    }

    public function getReportClickedCountAttribute(): int
    {
        return (int) ($this->clicked_recipients_count ?? 0);
    }

    public function getReportBouncedCountAttribute(): int
    {
        return (int) ($this->bounced_recipients_count ?? 0);
    }

    public function getReportComplainedCountAttribute(): int
    {
        return (int) ($this->complained_recipients_count ?? 0);
    }

    public function getReportUnsubscribedCountAttribute(): int
    {
        return (int) ($this->unsubscribed_recipients_count ?? 0);
    }

    public function getReportTotalOpensAttribute(): int
    {
        return (int) ($this->total_open_count ?? 0);
    }

    public function getReportTotalClicksAttribute(): int
    {
        return (int) ($this->total_click_count ?? 0);
    }

    public function getReportOpenRateAttribute(): float
    {
        if ($this->report_sent_count === 0) {
            return 0;
        }

        return round(($this->report_opened_count / $this->report_sent_count) * 100, 1);
    }

    public function getReportClickRateAttribute(): float
    {
        if ($this->report_sent_count === 0) {
            return 0;
        }

        return round(($this->report_clicked_count / $this->report_sent_count) * 100, 1);
    }

    public function getReportDeliveryRateAttribute(): float
    {
        if ($this->report_sent_count === 0) {
            return 0;
        }

        return round(($this->report_delivered_count / $this->report_sent_count) * 100, 1);
    }

    public function getReportRiskRateAttribute(): float
    {
        if ($this->report_sent_count === 0) {
            return 0;
        }

        $riskCount = $this->report_bounced_count + $this->report_complained_count + (int) $this->failed_count;

        return round(($riskCount / $this->report_sent_count) * 100, 1);
    }

    public function getReportHealthAttribute(): array
    {
        if ($this->status === 'draft' || $this->report_sent_count === 0) {
            return ['label' => 'Sin datos', 'class' => 'text-bg-secondary', 'icon' => 'bi-dash-circle'];
        }

        if ($this->report_risk_rate >= 5 || ($this->report_delivered_count > 0 && $this->report_delivery_rate < 85)) {
            return ['label' => 'Rojo', 'class' => 'text-bg-danger', 'icon' => 'bi-exclamation-octagon'];
        }

        if ($this->report_open_rate >= 25 && $this->report_risk_rate < 2) {
            return ['label' => 'Verde', 'class' => 'text-bg-success', 'icon' => 'bi-check-circle'];
        }

        if ($this->report_open_rate >= 10 || $this->report_delivery_rate >= 90) {
            return ['label' => 'Amarillo', 'class' => 'text-bg-warning', 'icon' => 'bi-exclamation-triangle'];
        }

        return ['label' => 'Rojo', 'class' => 'text-bg-danger', 'icon' => 'bi-exclamation-octagon'];
    }
}
