@extends('layouts.app')
@section('title', __('admin.reports'))
@section('page-title', __('admin.reports'))

@section('content')

    <div class="page-header">
        <h1 class="page-title">{{ __('admin.manage_reports') }}</h1>
        <p class="page-subtitle">{{ __('admin.report_details') }}</p>
    </div>

    <form id="filter-form" method="GET" action="{{ route('reports.index') }}" style="margin-bottom:1.25rem;">

        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:nowrap;">

            {{-- Status tabs --}}
            <div style="display:flex;gap:.5rem;align-items:center;overflow-x:auto;flex-shrink:1;min-width:0;padding-bottom:2px;">
                @foreach(['' => __('common.all'), 'draft' => __('admin.draft'), 'sent' => __('admin.sent'), 'approved' => __('admin.approved'), 'rejected' => __('admin.rejected')] as $val => $lbl)
                    @php $params = array_filter(['status' => $val, 'date_from' => request('date_from'), 'date_to' => request('date_to')]); @endphp
                    <a href="{{ route('reports.index', $params) }}"
                       style="padding:.4rem 1rem;border-radius:99px;font-size:.8125rem;font-weight:600;text-decoration:none;white-space:nowrap;flex-shrink:0;
                              border:1.5px solid {{ request('status','') === $val ? 'var(--color-primary)' : 'var(--color-border)' }};
                              color:{{ request('status','') === $val ? 'var(--color-primary)' : 'var(--color-text-muted)' }};
                              background:{{ request('status','') === $val ? 'rgba(231,49,21,.07)' : 'var(--color-surface)' }};">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>

            {{-- Date range picker --}}
            <div style="flex-shrink:0;">
                <x-date-range-picker
                    route="reports.index"
                    form-id="filter-form"
                    :date-from="request('date_from', '')"
                    :date-to="request('date_to', '')"
                    :status="request('status', '')"
                />
            </div>

        </div>

    </form>

    <div class="card">
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('common.id') }}</th>
                        <th>{{ __('admin.users') }}</th>
                        <th>{{ __('common.date') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('admin.sent_at') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                        <tr>
                            <td style="color:var(--color-text-muted);font-size:.8rem;">{{ $report->id }}</td>
                            <td>
                                <div style="font-weight:600;">{{ $report->user?->name ?: '—' }}</div>
                                <div style="font-size:.775rem;color:var(--color-text-muted);direction:ltr;text-align:start;">{{ $report->user?->phone }}</div>
                            </td>
                            <td style="font-size:.8125rem;">{{ $report->booking?->scheduled_date?->format('Y/m/d') ?? '—' }}</td>
                            <td>
                                <x-badge :type="$report->status->color()" dot>{{ $report->status->label() }}</x-badge>
                            </td>
                            <td style="font-size:.8125rem;color:var(--color-text-muted);">
                                {{ $report->sent_at?->format('Y/m/d') ?? '—' }}
                            </td>
                            <td>
                                <a href="{{ route('reports.show', $report) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('admin.no_reports') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);">
                {{ $reports->links() }}
            </div>
        @endif
    </div>

@endsection
