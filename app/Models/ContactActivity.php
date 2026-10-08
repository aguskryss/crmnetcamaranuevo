<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactActivity extends Model
{
    public const TYPES = [
        'note' => 'Nota',
        'call' => 'Llamada',
        'email' => 'Email',
        'meeting' => 'Reunion',
        'whatsapp' => 'WhatsApp',
        'task' => 'Tarea',
        'status' => 'Estado',
    ];

    protected $fillable = [
        'contact_id',
        'quote_id',
        'prospect_contact_id',
        'assigned_user_id',
        'type',
        'subject',
        'body',
        'activity_at',
        'is_important',
        'is_completed',
    ];

    protected $casts = [
        'activity_at' => 'datetime',
        'is_important' => 'boolean',
        'is_completed' => 'boolean',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function prospectContact(): BelongsTo
    {
        return $this->belongsTo(ProspectContact::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
