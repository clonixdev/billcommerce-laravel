<?php

namespace Clonixdev\Billcommerce\Models;

use Illuminate\Database\Eloquent\Model;

class BillcommerceProduct extends Model
{
    protected $fillable = [
        'name',
        'product_id',
        'sku',
        'price',
        'billing_cycle',
        'metadata',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'metadata' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTable(config('billcommerce.tables.products', 'billcommerce_products'));
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
