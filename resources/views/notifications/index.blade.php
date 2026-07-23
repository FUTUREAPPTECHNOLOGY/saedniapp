@extends('layouts.app')
@section('title', __('admin.notifications'))
@section('page-title', __('admin.notifications'))

@section('content')

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h1 class="page-title">{{ __('admin.notifications') }}</h1>
            <p class="page-subtitle">{{ __('admin.manage_notifications') }}</p>
        </div>
    </div>

    <div class="card">
        <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--color-border);">
            <form method="GET" style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="{{ __('admin.notif_search_placeholder') }}"
                       class="form-input" style="max-width:280px;">
                <select name="type" class="form-input" style="max-width:200px;">
                    <option value="">{{ __('admin.notif_all_types') }}</option>
                    @foreach($types as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secondary">{{ __('admin.notif_search') }}</button>
                @if(request()->hasAny(['search', 'type']))
                    <a href="{{ route('notifications.index') }}" class="btn btn-secondary">{{ __('admin.notif_clear') }}</a>
                @endif
            </form>
        </div>

        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.notif_user') }}</th>
                        <th>{{ __('admin.notif_type') }}</th>
                        <th>{{ __('admin.notif_title') }}</th>
                        <th>{{ __('admin.notif_body') }}</th>
                        <th>{{ __('admin.notif_status') }}</th>
                        <th>{{ __('admin.notif_date') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $notification)
                        @php $data = $notification->data; @endphp
                        <tr>
                            <td>
                                @if($notification->notifiable)
                                    <a href="{{ route('users.show', $notification->notifiable) }}"
                                       style="font-weight:600;color:var(--color-primary);text-decoration:none;">
                                        {{ $notification->notifiable->name ?: $notification->notifiable->phone }}
                                    </a>
                                @else
                                    <span style="color:var(--color-text-muted);">—</span>
                                @endif
                            </td>
                            <td>
                                @php $typeLabel = \App\Enums\NotificationType::tryFrom($data['type'] ?? '')?->label() ?? ($data['type'] ?? '—'); @endphp
                                <span style="font-size:.75rem;background:var(--color-bg-subtle,#f3f4f6);padding:.125rem .5rem;border-radius:4px;display:inline-block;">
                                    {{ $typeLabel }}
                                </span>
                            </td>
                            <td style="font-weight:600;max-width:180px;">{{ $data['title'] ?? '—' }}</td>
                            <td style="color:var(--color-text-muted);font-size:.8125rem;max-width:220px;">
                                {{ Str::limit($data['body'] ?? '—', 80) }}
                            </td>
                            <td>
                                @if($notification->read_at)
                                    <x-badge type="success" dot>{{ __('admin.notif_read') }}</x-badge>
                                @else
                                    <x-badge type="warning" dot>{{ __('admin.notif_unread') }}</x-badge>
                                @endif
                            </td>
                            <td style="color:var(--color-text-muted);font-size:.8125rem;white-space:nowrap;">
                                {{ $notification->created_at->format('Y/m/d H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('admin.notif_empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($notifications->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>

@endsection
