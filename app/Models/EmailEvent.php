<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailEvent extends Model
{
    protected $fillable = [
        'email_campaign_id',
        'email_campaign_recipient_id',
        'individual_email_id',
        'svix_id',
        'event_type',
        'resend_email_id',
        'email',
        'subject',
        'url',
        'user_agent',
        'ip',
        'tags',
        'payload',
        'event_created_at',
        'webhook_received_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'payload' => 'array',
        'event_created_at' => 'datetime',
        'webhook_received_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(EmailCampaignRecipient::class, 'email_campaign_recipient_id');
    }

    public function individualEmail(): BelongsTo
    {
        return $this->belongsTo(IndividualEmail::class);
    }
}
