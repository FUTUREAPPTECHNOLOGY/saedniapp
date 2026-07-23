<?php

namespace App\Actions\Report;

use App\Actions\Payment\GetOrInitiatePayment;
use App\Enums\PaymentPurpose;
use App\Models\Report;
use App\Services\NotificationService;
use Illuminate\Http\UploadedFile;

class SendReport
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly GetOrInitiatePayment $getOrInitiatePayment,
    ) {}

    public function execute(
        Report $report,
        string $notes,
        array $items,
        float $amount = 0,
        ?UploadedFile $file = null,
    ): Report {
        $report->items()->delete();
        foreach ($items as $item) {
            $nameAr = $item['name_ar'] ?? $item['name_en'] ?? $item['notes'] ?? 'Report item';
            $nameEn = $item['name_en'] ?? $item['name_ar'] ?? $item['notes'] ?? $nameAr;

            $report->items()->create([
                'name'      => ['ar' => $nameAr, 'en' => $nameEn],
                'condition' => $item['condition'] ?? 'good',
                'notes'     => $item['notes'] ?? null,
            ]);
        }

        $filePath = $report->file_path;
        if ($file) {
            if ($filePath && file_exists(public_path($filePath))) {
                unlink(public_path($filePath));
            }
            $directory = public_path('report-files');
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $filename = 'report-files/' . $file->hashName();
            $file->move($directory, $file->hashName());
            $filePath = $filename;
        }

        $report->update([
            'status'    => 'sent',
            'notes'     => $notes,
            'amount'    => $amount,
            'file_path' => $filePath,
            'sent_at'   => now(),
        ]);

        if ($amount > 0) {
            $report->loadMissing('user');

            $this->getOrInitiatePayment->execute(
                payable: $report,
                purpose: PaymentPurpose::REPAIR_COST,
                amount: $amount,
                userId: $report->user_id,
                customerName: $report->user?->name ?: ($report->user?->phone ?: 'Customer'),
                customerEmail: $report->user?->email,
            );
        }

        $this->notificationService->sendPush(
            $report->user,
            'تقرير صيانة جديد',
            $amount > 0
                ? 'تم إرسال تقرير الصيانة. المبلغ المطلوب: ' . number_format($amount, 2) . ' ر.س'
                : 'تم إرسال تقرير الصيانة الخاص بمركبتك، يرجى المراجعة.',
            [
                'type'        => 'report_sent',
                'report_id'   => (string) $report->id,
                'pdf_url'     => $report->fileUrl(),
                'file_url'    => $report->fileUrl(),
                'amount'      => (string) $amount,
                'has_payment' => $amount > 0 ? '1' : '0',
            ],
        );

        return $report->fresh(['items', 'payments']);
    }
}
