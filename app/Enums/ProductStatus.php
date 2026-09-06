<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case OutOfStock = 'out_of_stock';
    case Sold = 'sold';
    case Expired = 'expired';
    case Archived = 'archived';
}
