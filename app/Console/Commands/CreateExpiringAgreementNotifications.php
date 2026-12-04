<?php

namespace App\Console\Commands;

use App\Services\ExpiringAgreementNotificationService;
use Illuminate\Console\Command;

class CreateExpiringAgreementNotifications extends Command
{
    protected $signature = 'module-a:notify-expiring-agreements';

    protected $description = 'Create in-app reminders for agreements expiring within 30 days';

    public function handle(ExpiringAgreementNotificationService $notifications): int
    {
        $created = $notifications->createUpcomingAgreementNotifications();

        $this->info("Created {$created} agreement expiration notification(s).");

        return self::SUCCESS;
    }
}
