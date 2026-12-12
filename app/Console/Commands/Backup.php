<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class Backup extends Command
{
    protected $signature = 'erp:backup';

    protected $description = 'Create a gzipped SQL backup of the database in storage/app/backups';

    public function handle(): int
    {
        $this->info('Backup: '.BackupService::run());

        return 0;
    }
}
