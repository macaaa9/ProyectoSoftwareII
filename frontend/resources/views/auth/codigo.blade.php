@extends('layouts.auth')

@section('title', 'Contraseña nueva')

@section('content')
@php $correo = old('email', session('correo')); @endphp
<h1>Elige una contraseña nueva</h1>
<p>Escribe el código que llegó a tu correo.</p>

@if (session('exito'))
    <div class="flash flash--ok" role="status"><x-icon name="check-circle" :size="20" /><span>{{ session('exito') }}</span></div>
@endif

@if ($errors->any())
    <div class="form-error" role="alert"><x-icon name="alert" :size="18" /><span>{{ $errors->first() }}</span></div>
@endif

<form action="{{ route('password.store') }}" method="POST">
    @csrf
    <label class="label" for="email">Correo electrónico</label>
    <input class="input" id="email" type="email" name="email" value="{{ $correo }}" autocomplete="username" required>

    <label class="label" for="code">Código</label>
    <input class="input" id="code" name="code" maxlength="20" placeholder="Ej. ABCD-2345" autocomplete="one-time-code" spellcheck="false" style="text-transform: uppercase" required @if ($correo) autofocus @endif>

    <label class="label" for="password">Contraseña nueva</label>
    <input class="input" id="password" type="password" name="password" minlength="8" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>

    <label class="label" for="password_confirmation">Confirmar contraseña</label>
    <input class="input" id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>

    <button type="submit" class="btn btn--primary">Cambiar contraseña</button>
</form>

<p style="margin: 18px 0 0; text-align: center"><a class="link" href="{{ route('password.request') }}">Pedir otro código</a></p>
@endsection
