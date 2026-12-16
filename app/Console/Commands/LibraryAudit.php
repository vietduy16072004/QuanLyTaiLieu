<?php

namespace App\Console\Commands;

use App\Services\FileInventory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class LibraryAudit extends Command
{
    protected $signature = 'library:audit';
    protected $description = 'List missing references and unreferenced files without modifying storage';

    public function handle(FileInventory $inventory)
    {
        $known = [];
        $issues = 0;
        foreach ($inventory->entries() as [$file]) {
            if (!is_file($file)) {
                $this->warn('Missing: ' . $file);
                $issues++;
            } else {
                $known[realpath($file)] = true;
            }
        }

        foreach ([public_path('uploads'), Storage::disk('local')->path('versions'),
            Storage::disk('local')->path('trash'), Storage::disk('local')->path('drafts')] as $path) {
            if (!is_dir($path) || is_link($path)) {
                continue;
            }
            foreach (new \DirectoryIterator($path) as $file) {
                if (!$file->isFile() || $file->isLink() || $file->getFilename() === '.gitignore') {
                    continue;
                }
                if (!isset($known[$file->getRealPath()])) {
                    $this->warn('Unreferenced: ' . $file->getPathname());
                    $issues++;
                }
            }
        }
        $this->info('Findings: ' . $issues);
        return $issues ? 1 : 0;
    }
}
