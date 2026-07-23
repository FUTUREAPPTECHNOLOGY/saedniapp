<?php

namespace App\Console\Commands;

use App\Actions\Subscription\ExpireSubscriptions;
use Illuminate\Console\Command;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:expire';
    protected $description = 'Mark active subscriptions as expired when their expiry date has passed';

    public function handle(ExpireSubscriptions $action): int
    {
        $count = $action->execute();
        $this->info("Expired {$count} subscription(s).");
        return self::SUCCESS;
    }
}
