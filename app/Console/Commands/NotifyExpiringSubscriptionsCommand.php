<?php

namespace App\Console\Commands;

use App\Actions\Subscription\NotifyNearExpiry;
use Illuminate\Console\Command;

class NotifyExpiringSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:notify-expiry';
    protected $description = 'Send push notifications to users whose subscriptions expire within 30 days';

    public function handle(NotifyNearExpiry $action): int
    {
        $count = $action->execute();
        $this->info("Notified {$count} user(s) about expiring subscriptions.");
        return self::SUCCESS;
    }
}
