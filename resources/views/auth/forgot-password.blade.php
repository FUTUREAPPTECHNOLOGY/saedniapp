@extends('layouts.auth')
@section('title', 'استعادة كلمة المرور')

@section('content')
    <div style="text-align:center;margin-bottom:1.5rem;">
        <h1 style="font-size:1.125rem;font-weight:700;color:var(--color-dark);">استعادة كلمة المرور</h1>
        <p style="font-size:.8125rem;color:var(--color-text-muted);margin-top:.375rem;">
            أدخل بريدك الإلكتروني وسنرسل لك رابط إعادة التعيين
        </p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" style="display:flex;flex-direction:column;gap:1rem;">
        @csrf
        <x-form-input name="email" type="email" label="البريد الإلكتروني" placeholder="admin@saadny.com" :required="true" />
        <button type="submit" class="btn btn-primary" style="width:100%;">إرسال رابط الاستعادة</button>
    </form>

    <div style="text-align:center;margin-top:1.25rem;">
        <a href="{{ route('auth.login') }}" style="font-size:.8125rem;color:var(--color-primary);text-decoration:none;">
            ← العودة لتسجيل الدخول
        </a>
    </div>
@endsection
