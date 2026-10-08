<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProspectContact extends Model
{
    protected $fillable = [
        'contact_id',
        'name',
        'last_name',
        'email',
        'phone',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->name ?? '').' '.($this->last_name ?? ''));
    }

    public function getIsSubscribedAttribute(): bool
    {
        return ! EmailUnsubscribe::isUnsubscribed($this->email);
    }
}
