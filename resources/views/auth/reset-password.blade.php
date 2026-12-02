@extends('admin.layout')

@section('title', 'Password Baru')

@section('card')
<h2>Password Baru</h2>
<p class="lead">Buat password baru untuk akun Anda.</p>

<form method="POST" action="{{ route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <label class="field-label" for="email">Email</label>
    <div class="input">
        <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" autocomplete="username" required>
    </div>
    @error('email') <div class="error">{{ $message }}</div> @enderror

<label class="field-label" for="password">Password Baru</label>
<div class="input">
    <svg class="icon" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
    <input type="password" id="password" name="password" autocomplete="new-password" required>
    <button type="button" class="eye" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></svg></button>
</div>
@error('password') <div class="error">{{ $message }}</div> @enderror
<label class="field-label" for="password_confirmation">Ulangi Password Baru</label>
<div class="input">
    <svg class="icon" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg>
    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
    <button type="button" class="eye" aria-label="Tampilkan password"><svg viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></svg></button>
</div>
@error('password_confirmation') <div class="error">{{ $message }}</div> @enderror

    <button type="submit" class="btn">Simpan Password <span>&#8594;</span></button>
</form>
@endsection
