<?php

namespace App\Console\Commands;

use App\Http\Services\Notification\EmailDigestProcessor;
use Illuminate\Console\Command;

class ProcessEmailDigest extends Command
{
    protected $signature = 'notifications:process-email-digest';

    protected $description = 'Process due email digest notifications';

    public function handle(EmailDigestProcessor $processor): int
    {
        $processed = $processor->processDueItems();

        $this->info("Processed {$processed} email digest items.");

        return self::SUCCESS;
    }
}