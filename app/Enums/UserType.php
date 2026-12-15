<?php

namespace App\Enums;

enum UserType: string
{
    case Patient = 'patient';
    case Provider = 'provider';
}
