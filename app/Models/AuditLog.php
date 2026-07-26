<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{

  public const ORDER_CREATED = 'ORDER_CREATED';
    public const ORDER_CANCELLED = 'ORDER_CANCELLED';
    public const STOCK_DEDUCTED = 'STOCK_DEDUCTED';
    public const STOCK_RESTORED = 'STOCK_RESTORED';
    public const PAYMENT_SUCCESS = 'PAYMENT_SUCCESS';
    public const PAYMENT_FAILED = 'PAYMENT_FAILED';
    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}