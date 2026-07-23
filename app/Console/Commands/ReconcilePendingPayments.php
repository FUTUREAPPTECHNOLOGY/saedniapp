<?php

namespace App\Console\Commands;

use App\Actions\Payment\HandleCallback;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

class ReconcilePendingPayments extends Command
{
    protected $signature = 'payments:reconcile
                            {--minutes=15 : Only reconcile payments older than this many minutes}
                            {--max-age-hours=72 : Skip payments older than this many hours (likely abandoned)}
                            {--limit=100 : Maximum payments to process per run}';

    protected $description = 'Reconcile PENDING payments with MyFatoorah (catches lost callbacks/webhooks)';

    public function handle(HandleCallback $handler): int
    {
        $minMinutes  = (int) $this->option('minutes');
        $maxAgeHours = (int) $this->option('max-age-hours');
        $limit       = (int) $this->option('limit');

        $payments = Payment::query()
            ->where('status', PaymentStatus::PENDING)
            ->whereNotNull('invoice_id')
            ->where('created_at', '<=', now()->subMinutes($minMinutes))
            ->where('created_at', '>=', now()->subHours($maxAgeHours))
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        if ($payments->isEmpty()) {
            $this->info('No pending payments to reconcile.');
            return self::SUCCESS;
        }

        $this->info("Reconciling {$payments->count()} pending payment(s)…");

        $stats = ['paid' => 0, 'failed' => 0, 'still_pending' => 0, 'errored' => 0];

        foreach ($payments as $payment) {
            try {
                $updated = $handler->execute($payment->invoice_id, 'InvoiceId');

                match (true) {
                    $updated->isPaid()    => $stats['paid']++,
                    $updated->isFailed()  => $stats['failed']++,
                    default               => $stats['still_pending']++,
                };
            } catch (ModelNotFoundException) {
                $stats['errored']++;
                Log::warning('Reconcile: payment vanished mid-run', ['payment_id' => $payment->id]);
            } catch (\Throwable $e) {
                $stats['errored']++;
                Log::error('Reconcile: failed to query gateway', [
                    'payment_id' => $payment->id,
                    'invoice_id' => $payment->invoice_id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        $this->table(
            ['Paid', 'Failed', 'Still Pending', 'Errored'],
            [[$stats['paid'], $stats['failed'], $stats['still_pending'], $stats['errored']]],
        );

        return self::SUCCESS;
    }
}
