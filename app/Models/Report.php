<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'user_id',
        'status',
        'notes',
        'amount',
        'file_path',
        'rejection_reason',
        'sent_at',
        'approved_at',
        'rejected_at',
        'paid_at',
    ];

    protected $casts = [
        'status'      => ReportStatus::class,
        'amount'      => 'decimal:2',
        'sent_at'     => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'paid_at'     => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReportItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function fileUrl(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        if (str_starts_with($this->file_path, 'reports/')) {
            return url('report-files/' . basename($this->file_path));
        }

        return url($this->file_path);
    }

    public function isSent(): bool
    {
        return $this->status === ReportStatus::SENT;
    }

    public function isDraft(): bool
    {
        return $this->status === ReportStatus::DRAFT;
    }

    public function hasPaymentDue(): bool
    {
        return (float) $this->amount > 0;
    }
}
