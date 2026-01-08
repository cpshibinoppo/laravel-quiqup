<?php

namespace Shibin\Quiqup\Facades;

use Illuminate\Support\Facades\Facade;

class Quiqup extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'quiqup';
    }
}