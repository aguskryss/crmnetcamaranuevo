<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IndividualEmail extends Model
{
    protected $fillable = [
        'contact_id',
        'user_id',
        'from_email',
        'from_name',
        'recipients',
        'subject',
        'html_body',
        'attachments',
        'is_quote_email',
        'status',
        'resend_id',
        'tracking_token',
        'open_count',
        'click_count',
        'delivered_count',
        'bounce_count',
        'complaint_count',
        'first_opened_at',
        'last_opened_at',
        'first_clicked_at',
        'last_clicked_at',
        'delivered_at',
        'bounced_at',
        'complained_at',
        'last_event',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'recipients' => 'array',
        'attachments' => 'array',
        'is_quote_email' => 'boolean',
        'sent_at' => 'datetime',
        'first_opened_at' => 'datetime',
        'last_opened_at' => 'datetime',
        'first_clicked_at' => 'datetime',
        'last_clicked_at' => 'datetime',
        'delivered_at' => 'datetime',
        'bounced_at' => 'datetime',
        'complained_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(EmailEvent::class);
    }
}
