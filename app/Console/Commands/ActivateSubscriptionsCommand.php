<?php

namespace App\Console\Commands;

use App\Actions\Subscription\ActivatePendingSubscriptions;
use Illuminate\Console\Command;

class ActivateSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:activate';
    protected $description = 'Activate pending subscriptions that have passed the 60-day waiting period';

    public function handle(ActivatePendingSubscriptions $action): int
    {
        $count = $action->execute();
        $this->info("Activated {$count} subscription(s).");
        return self::SUCCESS;
    }
}
