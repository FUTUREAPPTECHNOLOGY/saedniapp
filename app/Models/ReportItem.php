<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class ReportItem extends Model
{
    use HasTranslations;

    protected $fillable = [
        'report_id',
        'name',
        'condition',
        'notes',
    ];

    public array $translatable = ['name'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function conditionLabel(): string
    {
        return match($this->condition) {
            'good'             => 'جيد',
            'needs_attention'  => 'يحتاج انتباه',
            'replaced'         => 'تم الاستبدال',
            default            => $this->condition,
        };
    }

    public function conditionColor(): string
    {
        return match($this->condition) {
            'good'            => 'success',
            'needs_attention' => 'warning',
            'replaced'        => 'primary',
            default           => 'gray',
        };
    }
}
