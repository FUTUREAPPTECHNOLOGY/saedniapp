@extends('layouts.app')
@section('title', __('admin.users'))
@section('page-title', __('admin.users'))

@section('content')

    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;">
        <div>
            <h1 class="page-title">{{ __('admin.users') }}</h1>
            <p class="page-subtitle">{{ __('admin.manage_subscriptions') }}</p>
        </div>
    </div>

    <div class="card">
        <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--color-border);">
            <form method="GET" style="display:flex;gap:.75rem;align-items:center;">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="{{ __('common.search') }}..."
                       class="form-input" style="max-width:280px;">
                <button type="submit" class="btn btn-secondary">{{ __('common.search') }}</button>
                @if(request('search'))
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">{{ __('common.cancel') }}</a>
                @endif
            </form>
        </div>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('common.id') }}</th>
                        <th>{{ __('common.name') }}</th>
                        <th>{{ __('common.phone') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th>{{ __('common.created_at') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td style="color:var(--color-text-muted);font-size:.8125rem;">{{ $user->id }}</td>
                            <td style="font-weight:600;">{{ $user->name ?: '—' }}</td>
                            <td style="direction:ltr;text-align:start;">{{ $user->phone }}</td>
                            <td>
                                <x-badge :type="$user->status?->value === 'active' ? 'success' : 'warning'" dot>
                                    {{ $user->status?->label() ?? '—' }}
                                </x-badge>
                            </td>
                            <td style="color:var(--color-text-muted);font-size:.8125rem;">
                                {{ $user->created_at->format('Y/m/d') }}
                            </td>
                            <td>
                                <div style="display:flex;gap:.5rem;">
                                    <a href="{{ route('users.show', $user) }}" class="btn btn-secondary btn-sm">{{ __('common.view') }}</a>
                                    <form method="POST" action="{{ route('users.destroy', $user) }}"
                                          onsubmit="return confirm('{{ __('common.are_you_sure') }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:3rem;color:var(--color-text-muted);">
                                {{ __('common.no_data') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div style="padding:1rem 1.5rem;border-top:1px solid var(--color-border);">
                {{ $users->links() }}
            </div>
        @endif
    </div>

@endsection
