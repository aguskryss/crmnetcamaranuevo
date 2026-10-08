<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    public const STATUSES = [
        'draft' => 'Borrador',
        'sent' => 'Abierto',
        'follow_up' => 'Seguimiento',
        'approved' => 'Vendido',
        'rejected' => 'Rechazado',
        'expired' => 'Vencido',
    ];

    protected $fillable = [
        'contact_id',
        'sent_by_user_id',
        'title',
        'status',
        'is_rental',
        'rental_installments',
        'amount',
        'currency',
        'probability',
        'valid_until',
        'sent_at',
        'closed_at',
        'description',
        'next_step',
    ];

    protected $casts = [
        'is_rental' => 'boolean',
        'rental_installments' => 'integer',
        'amount' => 'decimal:2',
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'quote_product_items')
            ->withPivot(['quantity', 'notes'])
            ->withTimestamps();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ContactActivity::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(QuoteInstallment::class)->orderBy('number');
    }

    public function syncInstallments(): void
    {
        // Paid cuotas are a historical record of what was actually charged and collected - they
        // are never rewritten or deleted here, no matter how the quote changes afterwards.
        if (! $this->is_rental || (int) $this->rental_installments < 1) {
            $this->installments()->whereNull('paid_at')->delete();

            return;
        }

        $count = (int) $this->rental_installments;
        $startDate = $this->sent_at ?? now();

        for ($number = 1; $number <= $count; $number++) {
            $existing = $this->installments()->where('number', $number)->first();

            if ($existing && $existing->paid_at) {
                continue;
            }

            $this->installments()->updateOrCreate(
                ['number' => $number],
                [
                    'amount' => $this->amount,
                    'due_date' => $startDate->copy()->addMonthsNoOverflow($number - 1),
                ]
            );
        }

        // Lowering "cantidad de cuotas" cancels the remaining (still unpaid) cuotas beyond the
        // new count - e.g. cutting a 36-cuota rental short at cuota 20.
        $this->installments()->where('number', '>', $count)->whereNull('paid_at')->delete();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->is_rental ? 'Renta' : 'Venta';
    }

    public function getTotalRentalAmountAttribute(): float
    {
        return round((float) $this->amount * max(1, (int) $this->rental_installments), 2);
    }

    public function getAmountLabelAttribute(): string
    {
        if ($this->is_rental && $this->rental_installments > 1) {
            return $this->currency.' '.number_format((float) $this->amount, 2).' x '.$this->rental_installments.' cuotas';
        }

        return $this->currency.' '.number_format((float) $this->amount, 2);
    }
}
