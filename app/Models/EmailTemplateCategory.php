<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplateCategory extends Model
{
    protected $fillable = ['name', 'color', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function templates(): HasMany
    {
        return $this->hasMany(EmailTemplate::class);
    }
}
