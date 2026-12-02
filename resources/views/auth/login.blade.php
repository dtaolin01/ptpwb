@extends('admin.layout')

@section('title', 'Sign In')

@section('card')
<h2>Sign In</h2>
<p class="lead">Masuk ke akun untuk melanjutkan.</p>

@if (session('status'))
    <div class="notice">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ url('/admin/login') }}">
    @csrf
    @include('admin.partials.fields')

    <div class="row">
        <label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat Saya</label>
        @if (\App\Support\EmailAktif::bisa())
            <a href="{{ route('password.request') }}">Lupa Password?</a>
        @endif
    </div>

    <button type="submit" class="btn">Masuk <span>&#8594;</span></button>
</form>

@unless (\App\Support\EmailAktif::bisa())
    <p class="hint">Lupa password? Minta pemilik website mengatur ulang password Anda.</p>
@endunless
<p class="foot">Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a></p>
@endsection
