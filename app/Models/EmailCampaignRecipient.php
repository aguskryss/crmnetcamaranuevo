<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaignRecipient extends Model
{
    protected $fillable = [
        'email_campaign_id',
        'contact_id',
        'email',
        'name',
        'status',
        'delivered_count',
        'open_count',
        'click_count',
        'bounce_count',
        'complaint_count',
        'resend_id',
        'error_message',
        'sent_at',
        'delivered_at',
        'first_opened_at',
        'last_opened_at',
        'first_clicked_at',
        'last_clicked_at',
        'bounced_at',
        'complained_at',
        'last_event',
        'unsubscribe_token',
        'unsubscribed_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'first_opened_at' => 'datetime',
        'last_opened_at' => 'datetime',
        'first_clicked_at' => 'datetime',
        'last_clicked_at' => 'datetime',
        'bounced_at' => 'datetime',
        'complained_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(EmailEvent::class);
    }
}
