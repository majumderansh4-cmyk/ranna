<?php

namespace App\Models;

use App\Support\Enums\LedgerAccount;
use App\Support\Enums\LedgerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinancialLedgerEntry extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'entry_number',
        'order_id',
        'subscription_id',
        'payment_id',
        'account',
        'user_id',
        'type',
        'debit',
        'credit',
        'description',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'account' => LedgerAccount::class,
            'type' => LedgerType::class,
            'debit' => 'float',
            'credit' => 'float',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry) {
            $entry->entry_number ??= 'LED-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            $entry->created_at ??= now();
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
