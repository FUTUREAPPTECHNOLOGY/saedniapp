@extends('layouts.app')
@section('title', __('admin.report_details'))
@section('page-title', __('admin.manage_reports'))

@section('content')
<div class="form-page-wide">

    {{-- Back + header --}}
    <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;">
        <a href="{{ route('reports.index') }}" class="back-link" style="margin:0;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        </a>
        <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
                <h2 style="font-size:1.125rem;font-weight:700;color:var(--color-dark);margin:0;">
                    {{ __('admin.reports') }} #{{ $report->id }}
                </h2>
                <x-badge :type="$report->status->color()" dot>{{ $report->status->label() }}</x-badge>
            </div>
            <p style="font-size:.8125rem;color:var(--color-text-muted);margin:.25rem 0 0;">
                {{ $report->booking?->user?->name }}
                @if($report->booking?->scheduled_date)
                    — {{ $report->booking->scheduled_date->format('Y/m/d') }}
                @endif
            </p>
        </div>
        @if($report->isDraft())
            <a href="{{ route('bookings.show', $report->booking) }}" class="btn btn-secondary btn-sm">{{ __('admin.booking_details') }}</a>
        @endif
    </div>

    {{-- Rejection alert --}}
    @if($report->status->value === 'rejected' && $report->rejection_reason)
        <div class="alert alert-danger" style="margin-bottom:1.25rem;">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div><strong>{{ __('admin.rejection_reason') }}:</strong> {{ $report->rejection_reason }}</div>
        </div>
    @endif

    {{-- Send form (draft only) --}}
    @if($report->isDraft())
        <div class="form-card" style="margin-bottom:1.25rem;">
            <div class="form-card-header">
                <div class="form-card-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                </div>
                <div>
                    <h2 class="form-card-title">{{ __('admin.send_report') }}</h2>
                    <p class="form-card-subtitle">سيصل إشعار للمستخدم عند الإرسال. يكفي إضافة ملاحظات أو مرفق أو تكلفة أو عنصر واحد.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('reports.send', $report) }}" x-data="reportForm()" enctype="multipart/form-data">
                @csrf
                <div class="form-card-body">
                    @error('report')
                        <div class="alert alert-danger" style="margin-bottom:1rem;">{{ $message }}</div>
                    @enderror

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                        <div class="form-group">
                            <label class="form-label">{{ __('admin.amount') }} (ر.س)</label>
                            <input type="number" name="amount" class="form-input" step="0.01" min="0"
                                   value="{{ old('amount', '0') }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">{{ __('common.file') }}</label>
                            <input type="file" name="file" class="form-input" accept=".pdf,.jpg,.jpeg,.png">
                            <p style="font-size:.75rem;color:var(--color-text-muted);margin-top:.25rem;">PDF, JPG, PNG (حد أقصى 10 ميجا)</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">{{ __('common.notes') }}</label>
                        <textarea name="notes" class="form-input" rows="3"
                                  placeholder="ملاحظات عامة على حالة المركبة...">{{ old('notes') }}</textarea>
                    </div>

                    <div>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.875rem;">
                            <div>
                                <div class="section-divider" style="border:none;padding:0;margin:0;">{{ __('admin.report_items') }}</div>
                                <span style="font-size:.75rem;color:var(--color-text-muted);" x-text="items.length + ' قطعة'"></span>
                            </div>
                            <button type="button" @click="addItem()" class="btn btn-secondary btn-sm">
                                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                {{ __('admin.add_item') }}
                            </button>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:.75rem;">
                            <template x-for="(item, index) in items" :key="index">
                                <div class="report-item-row">
                                    <div class="form-group">
                                        <label class="form-label">{{ __('admin.name_ar') }}</label>
                                        <input type="text" :name="`items[${index}][name_ar]`" x-model="item.name_ar"
                                               class="form-input" placeholder="فلتر الزيت">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">{{ __('admin.name_en') }}</label>
                                        <input type="text" :name="`items[${index}][name_en]`" x-model="item.name_en"
                                               class="form-input" placeholder="Oil Filter">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">{{ __('admin.condition') }}</label>
                                        <select :name="`items[${index}][condition]`" x-model="item.condition" class="form-input">
                                            <option value="good">✓ {{ __('admin.good') }}</option>
                                            <option value="needs_attention">⚠ {{ __('admin.needs_attention') }}</option>
                                            <option value="replaced">↺ {{ __('admin.replaced') }}</option>
                                        </select>
                                    </div>
                                    <div style="padding-bottom:.1rem;">
                                        <button type="button" @click="removeItem(index)" class="report-item-remove" title="حذف">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        </button>
                                    </div>
                                    <div class="form-group full-row">
                                        <label class="form-label">{{ __('common.notes') }}</label>
                                        <input type="text" :name="`items[${index}][notes]`" x-model="item.notes"
                                               class="form-input" placeholder="ملاحظة اختيارية...">
                                    </div>
                                </div>
                            </template>
                        </div>

                        <template x-if="items.length === 0">
                            <div style="text-align:center;padding:2.5rem 1rem;background:var(--color-bg);border-radius:var(--radius-md);border:2px dashed var(--color-border);margin-top:.75rem;">
                                <svg width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="color:var(--color-text-muted);margin-bottom:.5rem;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                                <p style="color:var(--color-text-muted);font-size:.875rem;margin:0;">اضغط "+ {{ __('admin.add_item') }}" لإضافة قطعة مفحوصة</p>
                            </div>
                        </template>
                    </div>

                </div>

                <div class="form-card-footer">
                    <button type="submit" class="btn btn-primary">
                        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        {{ __('admin.send_report') }}
                    </button>
                    <a href="{{ route('bookings.show', $report->booking) }}" class="btn btn-secondary">{{ __('common.cancel') }}</a>
                </div>
            </form>
        </div>

    @else
        {{-- Report details read-only --}}
        @php
            $reportPayment = $report->relationLoaded('payments')
                ? $report->payments->sortByDesc('id')->first()
                : null;
        @endphp
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.25rem;">
            @if($report->amount > 0)
                <div class="form-card" style="padding:1.5rem;">
                    <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:.625rem;">{{ __('admin.amount') }}</div>
                    <p style="font-size:1.5rem;margin:0;font-weight:700;color:var(--color-dark);">{{ number_format($report->amount, 2) }} ر.س</p>
                    @if($reportPayment)
                        <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin-top:.875rem;">
                            <x-badge :type="$reportPayment->status->color()">{{ $reportPayment->status->label() }}</x-badge>
                            <a href="{{ route('payments.show', $reportPayment) }}" class="btn btn-secondary btn-sm">{{ __('payment.details') }}</a>
                        </div>
                    @endif
                </div>
            @endif

            @if($report->fileUrl())
                <div class="form-card" style="padding:1.5rem;">
                    <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:.625rem;">{{ __('common.file') }}</div>
                    <a href="{{ $report->fileUrl() }}" target="_blank" class="btn btn-secondary btn-sm" download>
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="13" x2="12" y2="19"/><polyline points="9 16 12 19 15 16"/></svg>
                        {{ __('common.download') }}
                    </a>
                </div>
            @endif
        </div>

        {{-- Notes read-only --}}
        @if($report->notes)
            <div class="form-card" style="padding:1.5rem;margin-bottom:1.25rem;">
                <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:.625rem;">{{ __('common.notes') }}</div>
                <p style="font-size:.875rem;margin:0;line-height:1.7;color:var(--color-text);">{{ $report->notes }}</p>
            </div>
        @endif
    @endif

    {{-- Items table --}}
    @if(!$report->isDraft() && $report->items->count())
        <div class="form-card">
            <div style="padding:1.125rem 1.5rem;border-bottom:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;">
                <h3 style="font-size:.875rem;font-weight:700;color:var(--color-dark);margin:0;">{{ __('admin.report_items') }}</h3>
                <span class="badge badge-info">{{ $report->items->count() }} قطعة</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('common.name') }}</th>
                            <th>{{ __('admin.condition') }}</th>
                            <th>{{ __('common.notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report->items as $item)
                            <tr>
                                <td style="font-weight:600;">{{ $item->name }}</td>
                                <td><x-badge :type="$item->conditionColor()">{{ $item->conditionLabel() }}</x-badge></td>
                                <td style="color:var(--color-text-muted);font-size:.8125rem;">{{ $item->notes ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
function reportForm() {
    return {
        items: [],
        addItem() {
            this.items.push({ name_ar: '', name_en: '', condition: 'good', notes: '' });
        },
        removeItem(index) {
            this.items.splice(index, 1);
        }
    }
}
</script>
@endpush

@endsection
