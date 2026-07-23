@extends('layouts.app')
@section('title', __('admin.profile'))
@section('page-title', __('admin.profile'))
@section('content')
<div class="form-page">

    {{-- Profile Card --}}
    <div class="form-card" style="margin-bottom:1.25rem;">
        <div class="profile-header">
            <div class="profile-avatar">
                {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
            </div>
            <div>
                <div style="font-size:1.0625rem;font-weight:700;color:var(--color-dark);">{{ auth()->user()->name }}</div>
                <div style="font-size:.8125rem;color:var(--color-text-muted);margin-top:.125rem;">{{ auth()->user()->email }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PUT')
            <div class="form-card-body">
                <div class="section-divider">{{ __('admin.edit_profile') }}</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">{{ __('common.name') }}</label>
                        <input type="text" name="name"
                               class="form-input {{ $errors->has('name') ? 'error' : '' }}"
                               value="{{ old('name', auth()->user()->name) }}" required>
                        @error('name')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('common.email') }}</label>
                        <input type="email" name="email"
                               class="form-input {{ $errors->has('email') ? 'error' : '' }}"
                               value="{{ old('email', auth()->user()->email) }}" required>
                        @error('email')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
            <div class="form-card-footer">
                <button type="submit" class="btn btn-primary">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __('common.save') }}
                </button>
            </div>
        </form>
    </div>

    {{-- Password Card --}}
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-card-icon" style="background:linear-gradient(135deg,#1a1a2e,#374151);">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            </div>
            <div>
                <h2 class="form-card-title">{{ __('admin.change_password') }}</h2>
                <p class="form-card-subtitle">يُنصح بتغيير كلمة المرور بانتظام</p>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf @method('PUT')
            <div class="form-card-body">
                <div class="form-group">
                    <label class="form-label">{{ __('admin.current_password') }} <span style="color:var(--color-danger)">*</span></label>
                    <input type="password" name="current_password"
                           class="form-input {{ $errors->has('current_password') ? 'error' : '' }}" required>
                    @error('current_password')<span class="form-error">{{ $message }}</span>@enderror
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label">{{ __('admin.new_password') }} <span style="color:var(--color-danger)">*</span></label>
                        <input type="password" name="password"
                               class="form-input {{ $errors->has('password') ? 'error' : '' }}" required>
                        @error('password')<span class="form-error">{{ $message }}</span>@enderror
                        <span class="form-hint">8 أحرف على الأقل</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('admin.confirm_password') }} <span style="color:var(--color-danger)">*</span></label>
                        <input type="password" name="password_confirmation" class="form-input" required>
                    </div>
                </div>
            </div>
            <div class="form-card-footer">
                <button type="submit" class="btn btn-primary">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __('common.update') }}
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
