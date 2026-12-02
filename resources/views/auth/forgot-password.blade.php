@extends('admin.layout')

@section('title', 'Lupa Password')

@section('card')
<h2>Lupa Password</h2>
<p class="lead">Masukkan email akun Anda. Kami kirimkan link untuk membuat password baru.</p>

@if (session('status'))
    <div class="notice">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <label class="field-label" for="email">Email</label>
    <div class="input">
        <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
    </div>
    @error('email') <div class="error">{{ $message }}</div> @enderror

    <button type="submit" class="btn">Kirim Link <span>&#8594;</span></button>
</form>

<p class="hint">Akun yang hanya memakai username (tanpa email)? Minta pemilik website mengatur ulang password Anda.</p>
<p class="foot"><a href="{{ route('login') }}">&#8592; Kembali ke halaman masuk</a></p>
@endsection
