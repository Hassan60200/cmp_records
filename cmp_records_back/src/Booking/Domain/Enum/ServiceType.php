<?php

namespace App\Booking\Domain\Enum;

enum ServiceType: string
{
    case RECORDING = 'recording';
    case MIXING = 'mixing';
    case PRODUCTION = 'production';
}
