@extends('admin.layout')

@section('title', 'Sign Up')

@section('card')
<h2>Sign Up</h2>
<p class="lead">Buat akun untuk mengakses layanan PWB</p>

<form method="POST" action="{{ url('/admin/register') }}">
    @csrf
    @include('admin.partials.fields', ['autocomplete' => 'new-password'])

<label class="field-label" for="password_confirmation">Ulangi Password</label>
<div class="input">
    <svg class="icon" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
    <button type="button" class="eye" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></svg></button>
</div>
@error('password_confirmation') <div class="error">{{ $message }}</div> @enderror

    <p class="hint" style="margin-top:-6px">Pakai email bila ingin bisa memakai fitur Lupa Password. Akun baru aktif setelah disetujui pemilik.</p>
    <button type="submit" class="btn">Daftar <span>&#8594;</span></button>
</form>

<p class="foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
@endsection
