<?php

namespace App\Enums;

enum AdminLevel: string
{
    case Moderator = 'moderator';
    case SuperAdmin = 'super_admin';
}
