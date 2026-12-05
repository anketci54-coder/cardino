@extends('layouts.base')
@section('title', 'Giriş · Motero')
@push('head')
<style>
    .wrap { min-height: 100vh; display: grid; place-items: center; padding: 24px 16px; }
    .card { width: 100%; max-width: 420px; background: var(--surface); border: 1px solid var(--line); border-radius: 18px; padding: 36px 32px; box-shadow: 0 12px 38px rgba(23,56,60,.07); }
    .head { margin-bottom: 24px; }
    .head h1 { font-size: 23px; font-weight: 650; letter-spacing: -.025em; color: var(--brand); margin: 22px 0 0; }
    .head p { margin: 12px 0 0; color: var(--muted); font-size: 14px; }
    form { display: grid; gap: 16px; }
    .row { display: flex; align-items: center; gap: .5rem; color: var(--muted); font-size: 14px; }
    .row label { margin: 0; font-weight: 400; }
    .btn { width: 100%; }
    .brand-footer { display:flex; justify-content:space-between; gap:8px; border-top:1px solid var(--line); padding-top:18px; margin:24px 0 0; color:var(--muted); font-size:12px; }
    .brand-footer span { font-weight:700; letter-spacing:.08em; color:var(--brand); }
</style>
@endpush
@section('body')
<main class="wrap">
    <div class="card">
        <div class="head">
            <div class="wordmark"><img src="{{ asset('brand/logo-primary.svg') }}" alt="Motero" width="164" height="46"></div>
            <p>Galeri yönetim paneli</p>
            <h1>Tekrar hoş geldiniz.</h1>
        </div>

        <form method="POST" action="{{ url('/giris') }}" novalidate>
            @csrf
            @if ($errors->any())
                <div class="error" role="alert">{{ $errors->first() }}</div>
            @endif
            <div>
                <label for="username">Kullanıcı adı</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus>
            </div>
            <div>
                <label for="password">Şifre</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <div class="row">
                <input id="remember" name="remember" type="checkbox" value="1">
                <label for="remember">Beni hatırla</label>
            </div>
            <button class="btn" type="submit">Giriş yap</button>
        </form>
        <div style="margin-top:14px;font-size:14px"><a href="{{ route('password.request') }}">Şifremi unuttum</a></div>
        <p class="brand-footer">Ticaretin doğru yönü. <span>KKTC</span></p>
    </div>
</main>
@endsection
