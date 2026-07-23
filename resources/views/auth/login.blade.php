@extends('layouts.auth')
@section('title', 'تسجيل الدخول')

@section('content')
    <h1 style="font-size:1.25rem;font-weight:700;color:var(--color-dark);margin-bottom:1.5rem;text-align:center;">
        مرحباً بك
    </h1>

    <form method="POST" action="{{ route('auth.login.submit') }}" style="display:flex;flex-direction:column;gap:1.125rem;">
        @csrf

        <x-form-input
            name="email"
            type="email"
            label="البريد الإلكتروني"
            placeholder="admin@saadny.com"
            :required="true"
        />

        <div>
            <label for="password" class="form-label">
                كلمة المرور <span style="color:var(--color-danger);">*</span>
            </label>
            <div x-data="{ show: false }" style="position:relative;">
                <input
                    :type="show ? 'text' : 'password'"
                    id="password"
                    name="password"
                    placeholder="••••••••"
                    required
                    class="form-input {{ $errors->has('password') ? 'error' : '' }}"
                    style="padding-inline-end: 2.75rem;"
                >
                <button type="button" @click="show = !show"
                    style="position:absolute;inset-inline-end:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--color-text-muted);">
                    <svg x-show="!show" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg x-show="show" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
                        <line x1="1" y1="1" x2="23" y2="23"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p style="font-size:.75rem;color:var(--color-danger);margin-top:.25rem;">{{ $message }}</p>
            @enderror
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;">
            <label style="display:flex;align-items:center;gap:.5rem;font-size:.8125rem;color:var(--color-text-muted);cursor:pointer;">
                <input type="checkbox" name="remember" value="1" style="accent-color:var(--color-primary);"> تذكرني
            </label>
            <a href="{{ route('password.request') }}"
               style="font-size:.8125rem;color:var(--color-primary);text-decoration:none;font-weight:500;">
                نسيت كلمة المرور؟
            </a>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:.25rem;">
            تسجيل الدخول
        </button>
    </form>
@endsection
