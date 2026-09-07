<?php

namespace App\Console\Commands;

use App\Services\Catalog\ExpirePasarProducts;
use Illuminate\Console\Command;

class ExpirePasarProductsCommand extends Command
{
    protected $signature = 'products:expire-pasar';

    protected $description = 'Ubah listing Pasar aktif yang melewati masa tayang menjadi kedaluwarsa';

    public function handle(ExpirePasarProducts $expiry): int
    {
        $count = $expiry->run();
        $this->info($count.' listing Pasar diperbarui.');

        return self::SUCCESS;
    }
}
