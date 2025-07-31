<?php

namespace App\Enum;

enum ServiceType: string
{
    case RECORDING = 'recording';
    case MIXING = 'mixing';
    case PRODUCTION = 'production';
}
