<?php

namespace Hardpdf\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

class Hardpdf extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'hardpdf';
    }
}
