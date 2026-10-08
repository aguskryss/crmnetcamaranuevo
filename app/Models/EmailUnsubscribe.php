<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailUnsubscribe extends Model
{
    protected $fillable = [
        'email',
        'contact_id',
        'unsubscribed_at',
    ];

    protected $casts = [
        'unsubscribed_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public static function normalize(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    public static function isUnsubscribed(?string $email): bool
    {
        $email = static::normalize($email);

        if ($email === '') {
            return false;
        }

        return static::where('email', $email)->exists();
    }

    public static function record(?string $email, ?int $contactId = null): void
    {
        $email = static::normalize($email);

        if ($email === '') {
            return;
        }

        static::firstOrCreate(
            ['email' => $email],
            ['contact_id' => $contactId, 'unsubscribed_at' => now()]
        );
    }
}
