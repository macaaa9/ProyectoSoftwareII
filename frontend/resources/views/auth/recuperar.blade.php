@extends('layouts.auth')

@section('title', 'Recuperar contraseña')

@section('content')
<h1>Recuperar contraseña</h1>
<p>Escribe tu correo y te enviaremos un código para elegir una contraseña nueva.</p>

@if ($errors->any())
    <div class="form-error" role="alert"><x-icon name="alert" :size="18" /><span>{{ $errors->first() }}</span></div>
@endif

<form action="{{ route('password.send') }}" method="POST">
    @csrf
    <label class="label" for="email">Correo electrónico</label>
    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
    <button type="submit" class="btn btn--primary">Enviar código</button>
</form>

<p style="margin: 18px 0 0; text-align: center"><a class="link" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
@endsection
