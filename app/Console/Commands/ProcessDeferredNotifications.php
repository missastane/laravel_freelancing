<?php

namespace App\Console\Commands;

use App\Http\Services\Notification\DeferredNotificationProcessor;
use Illuminate\Console\Command;

class ProcessDeferredNotifications extends Command
{
    protected $signature = 'notifications:process-deferred';

    protected $description = 'Process due deferred notifications';

    public function handle(DeferredNotificationProcessor $processor): int
    {
        $processed = $processor->processDueItems();

        $this->info("Processed {$processed} deferred notifications.");

        return self::SUCCESS;
    }
}
