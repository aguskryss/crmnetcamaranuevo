<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    public const COUNTRIES = [
        'Argentina',
        'Bolivia',
        'Brasil',
        'Chile',
        'Colombia',
        'Costa Rica',
        'Cuba',
        'Ecuador',
        'El Salvador',
        'Espana',
        'Estados Unidos',
        'Guatemala',
        'Honduras',
        'Mexico',
        'Nicaragua',
        'Panama',
        'Paraguay',
        'Peru',
        'Puerto Rico',
        'Republica Dominicana',
        'Uruguay',
        'Venezuela',
        'Alemania',
        'Australia',
        'Canada',
        'China',
        'Francia',
        'Italia',
        'Reino Unido',
        'Otro',
    ];

    protected $fillable = [
        'external_prospect_id',
        'contact_category_id',
        'user_id',
        'contact_status_id',
        'acquisition_channel_id',
        'company',
        'name',
        'last_name',
        'position',
        'country',
        'province',
        'city',
        'email',
        'email_2',
        'phone',
        'phone_2',
        'whatsapp',
        'tax_id',
        'source',
        'landing_page',
        'acquisition_method',
        'state_age',
        'quality',
        'utm_campaign',
        'utm_medium',
        'utm_source',
        'utm_content',
        'utm_keywords',
        'address',
        'type',
        'url',
        'vertical',
        'message',
        'support_end_date_1',
        'support_end_date_2',
        'support_end_date_3',
        'distribution_final_clients',
        'contact_status_changed_at',
        'tags',
        'is_subscribed',
        'last_contacted_at',
        'lead_entered_at',
        'notes',
        'other_fields',
    ];

    protected $casts = [
        'is_subscribed' => 'boolean',
        'last_contacted_at' => 'datetime',
        'lead_entered_at' => 'datetime',
        'contact_status_changed_at' => 'datetime',
        'quality' => 'integer',
        'support_end_date_1' => 'date',
        'support_end_date_2' => 'date',
        'support_end_date_3' => 'date',
    ];

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(ContactStatus::class, 'contact_status_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ContactCategory::class, 'contact_category_id');
    }

    public function acquisitionChannel(): BelongsTo
    {
        return $this->belongsTo(AcquisitionChannel::class, 'acquisition_channel_id');
    }

    public function contactTags(): BelongsToMany
    {
        return $this->belongsToMany(ContactTag::class)->withTimestamps();
    }

    public function scopeSubscribedToMailings($query)
    {
        return $query->where('is_subscribed', true)
            ->whereDoesntHave('contactTags', fn ($tags) => $tags->where('name', ContactTag::UNSUBSCRIBED_TAG_NAME));
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ContactActivity::class);
    }

    public function prospectContacts(): HasMany
    {
        return $this->hasMany(ProspectContact::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ContactAttachment::class);
    }

    public function individualEmails(): HasMany
    {
        return $this->hasMany(IndividualEmail::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->category?->name ?? '';
    }

    public function getStatusAgeAttribute(): ?int
    {
        if ($this->contact_status_changed_at) {
            return $this->contact_status_changed_at->diffInDays(now());
        }

        if ($this->state_age !== null) {
            if (preg_match('/\d+/', (string) $this->state_age, $matches)) {
                return (int) $matches[0];
            }

            return (int) $this->state_age;
        }

        return null;
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->name.' '.($this->last_name ?? ''));
    }

    public function getTagNamesAttribute(): string
    {
        if ($this->relationLoaded('contactTags')) {
            return $this->contactTags->pluck('name')->implode(', ');
        }

        return (string) ($this->tags ?? '');
    }
}
