<?php

namespace App\Enums;

enum CatalogSort: string
{
    case Latest = 'latest';
    case PriceAscending = 'price_asc';
    case PriceDescending = 'price_desc';
}
