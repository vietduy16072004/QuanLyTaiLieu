<?php

namespace App\Console\Commands;

use App\Services\FileInventory;
use Illuminate\Console\Command;

class LibraryUsage extends Command
{
    protected $signature = 'library:usage';
    protected $description = 'Measure document storage by department and file type';

    public function handle(FileInventory $inventory)
    {
        $this->table(['Department','Type','Paths','Known bytes','Unmeasured'], $inventory->summary());
        return 0;
    }
}
