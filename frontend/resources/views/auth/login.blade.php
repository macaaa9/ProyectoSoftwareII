@extends('layouts.auth')

@section('title', 'Iniciar sesión')

@section('content')
<h1>Iniciar sesión</h1>
<p>Ingresa con tu cuenta para continuar.</p>

@if (session('exito'))
    <div class="flash flash--ok" role="status"><x-icon name="check-circle" :size="20" /><span>{{ session('exito') }}</span></div>
@endif

@if ($errors->any())
    <div class="form-error" role="alert">
        <x-icon name="alert" :size="18" />
        <span>{{ $errors->first() }}</span>
    </div>
@endif

<form action="{{ route('login.authenticate') }}" method="POST">
    @csrf

    <label class="label" for="email">Correo electrónico</label>
    <input class="input" id="email" type="email" name="email" placeholder="Ingrese su correo"
           value="{{ old('email') }}" autocomplete="username" required autofocus>

    <label class="label" for="password">Contraseña</label>
    <input class="input" id="password" type="password" name="password" placeholder="Ingrese su contraseña"
           autocomplete="current-password" required>

    <button type="submit" class="btn btn--primary">Iniciar sesión</button>
</form>

<p style="margin: 18px 0 0; text-align: center"><a class="link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></p>
@endsection
