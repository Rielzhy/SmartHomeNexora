@extends('auth')
@section('judul', 'Masuk')
@section('form')
<form method="POST" action="{{ url('/login') }}">
  @csrf
  <div class="logo"><svg aria-hidden="true"><use href="#logo"/></svg></div>
  <h2>Masuk</h2>
  <p>Masuk ke dashboard Smart Home Alert.</p>
  <label for="email">Email</label>
  <div class="isian"><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@email.com" required autofocus style="padding-right:16px"></div>
  <label for="password" style="margin-top:14px">Kata sandi</label>
  <div class="isian">
    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Kata sandi" required @error('password') class="salah" aria-invalid="true" @enderror>
    <button type="button" class="mata" data-untuk="password" aria-label="Tampilkan kata sandi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
  </div>
  @error('password')<div class="err" role="alert">{{ $message }}</div>@enderror
  <button class="masuk" type="submit">Masuk</button>
  @if($bisaDaftar)<p class="alt">Belum punya akun? <a href="{{ url('/daftar') }}">Daftar</a></p>@endif
</form>
@endsection
