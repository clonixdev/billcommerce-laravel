<?php

namespace Clonixdev\Billcommerce\Facades;

use Illuminate\Support\Facades\Facade;

class Billcommerce extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Clonixdev\Billcommerce\BillcommerceClient::class;
    }
}
