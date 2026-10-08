<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class TaskTemplate extends Model
{
    protected $fillable = [
        'name',
        'title',
        'description',
        'due_days',
        'due_time',
        'is_important',
        'is_active',
    ];

    protected $casts = [
        'due_days' => 'integer',
        'is_important' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function getDueLabelAttribute(): string
    {
        if ($this->due_days === 0 && ! $this->due_time) {
            return '<<Sin seleccionar>>';
        }

        $parts = [];
        $parts[] = $this->due_days === 1 ? '1 dia' : "{$this->due_days} dias";

        if ($this->due_time) {
            $parts[] = substr($this->due_time, 0, 5).' hs.';
        }

        return implode(' ', $parts);
    }

    public function dueDateFrom(CarbonInterface $base): CarbonInterface
    {
        $due = $base->copy()->addDays($this->due_days);

        if ($this->due_time) {
            [$hour, $minute] = explode(':', substr($this->due_time, 0, 5));
            $due->setTime((int) $hour, (int) $minute);
        }

        return $due;
    }
}
