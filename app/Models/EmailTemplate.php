<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailTemplate extends Model
{
    protected $fillable = [
        'email_template_category_id',
        'name',
        'subject',
        'html_body',
        'is_quote_email',
        'is_active',
    ];

    protected $casts = [
        'is_quote_email' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(EmailTemplateCategory::class, 'email_template_category_id');
    }
}
