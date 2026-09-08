<?php

namespace App\Enums;

enum ReportPriority: string
{
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';
}
