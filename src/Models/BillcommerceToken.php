<?php

namespace Clonixdev\Billcommerce\Models;

use Illuminate\Database\Eloquent\Model;

class BillcommerceToken extends Model
{
    protected $fillable = ['user_id', 'bill_user_id', 'token', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('billcommerce.tables.tokens', 'billcommerce_tokens'));
    }

    public function user()
    {
        $userClass = config('billcommerce.user_model');

        return $this->belongsTo($userClass);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
