<?php

namespace App\Enums;

enum ReportReason: string
{
    case IllegalItem = 'illegal_item';
    case Fraud = 'fraud';
    case FalseInfo = 'false_info';
    case Inappropriate = 'inappropriate';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::IllegalItem => 'Barang ilegal atau berbahaya',
            self::Fraud => 'Dugaan penipuan',
            self::FalseInfo => 'Informasi tidak sesuai',
            self::Inappropriate => 'Konten tidak pantas',
            self::Other => 'Alasan lainnya',
        };
    }
}
