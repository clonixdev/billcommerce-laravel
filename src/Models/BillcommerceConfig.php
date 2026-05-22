<?php

namespace Clonixdev\Billcommerce\Models;

use Illuminate\Database\Eloquent\Model;

class BillcommerceConfig extends Model
{
    protected $fillable = [
        'billing_url',
        'master_token',
        'webhook_secret',
        'default_product_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'master_token',
        'webhook_secret',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('billcommerce.tables.configs', 'billcommerce_configs'));
    }

    public static function getActive(): ?self
    {
        $class = config('billcommerce.models.config');

        return $class::where('is_active', true)->first();
    }
}
