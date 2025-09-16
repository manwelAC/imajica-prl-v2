<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MoveModuleFiles extends Command
{
    protected $signature = 'modules:move-files';
    protected $description = 'Move module files from public/modules to storage/app/public/modules';

    public function handle()
    {
        $publicPath = public_path('modules');
        $storagePath = storage_path('app/public/modules');

        if (!is_dir($publicPath)) {
            $this->info('No public/modules directory found.');
            return;
        }

        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0755, true);
        }

        $directories = glob($publicPath . '/*', GLOB_ONLYDIR);
        
        foreach ($directories as $dir) {
            $moduleName = basename($dir);
            $newPath = $storagePath . '/' . $moduleName;
            
            if (!is_dir($newPath)) {
                mkdir($newPath, 0755, true);
            }

            $files = glob($dir . '/*');
            foreach ($files as $file) {
                $filename = basename($file);
                $newFile = $newPath . '/' . $filename;
                rename($file, $newFile);
                $this->info("Moved: $filename");
            }
            
            // Remove empty directory
            rmdir($dir);
        }

        // Remove parent directory if empty
        if (is_dir($publicPath) && count(glob($publicPath . '/*')) === 0) {
            rmdir($publicPath);
        }

        $this->info('All module files have been moved to storage/app/public/modules');
    }
}
