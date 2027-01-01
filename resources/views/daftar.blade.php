@extends('auth')
@section('judul', 'Daftar')
@section('form')
<form method="POST" action="{{ url('/daftar') }}">
  @csrf
  <div class="logo"><svg aria-hidden="true"><use href="#logo"/></svg></div>
  <h2>Daftar</h2>
  <p>Buat akun untuk membuka dashboard.</p>
  <label for="name">Nama</label>
  <div class="isian"><input id="name" name="name" value="{{ old('name') }}" maxlength="80" autocomplete="name" placeholder="Nama kamu" required autofocus style="padding-right:16px"></div>
  @error('name')<div class="err" role="alert">{{ $message }}</div>@enderror
  <label for="email" style="margin-top:14px">Email</label>
  <div class="isian"><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@email.com" required style="padding-right:16px"></div>
  @error('email')<div class="err" role="alert">{{ $message }}</div>@enderror
  <label for="password" style="margin-top:14px">Kata sandi</label>
  <div class="isian"><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Minimal 8 karakter" required>
    <button type="button" class="mata" data-untuk="password" aria-label="Tampilkan kata sandi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
  @error('password')<div class="err" role="alert">{{ $message }}</div>@enderror
  <label for="password_confirmation" style="margin-top:14px">Ulangi kata sandi</label>
  <div class="isian"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi" required style="padding-right:16px"></div>
  <button class="masuk" type="submit">Daftar</button>
  <p class="alt">Sudah punya akun? <a href="{{ url('/login') }}">Masuk</a></p>
</form>
@endsection
