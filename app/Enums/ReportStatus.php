<?php

namespace App\Enums;

enum ReportStatus: string
{
    case DRAFT    = 'draft';
    case SENT     = 'sent';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match($this) {
            self::DRAFT    => __('admin.report_status.draft'),
            self::SENT     => __('admin.report_status.sent'),
            self::APPROVED => __('admin.report_status.approved'),
            self::REJECTED => __('admin.report_status.rejected'),
        };
    }

    public function color(): string
    {
        return match($this) {
            self::DRAFT    => 'gray',
            self::SENT     => 'info',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
