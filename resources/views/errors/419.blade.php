@extends('errors::minimal')

@section('title', 'Tu sesión expiró')
@section('code', '419')
@section('message', 'Por seguridad, la página caducó después de un tiempo sin actividad. Vuelve a cargarla e intenta de nuevo.')
@section('actions')
    <a class="btn btn-primary" href="{{ url('/login') }}">Iniciar sesión</a>
    <a class="btn btn-secondary" href="javascript:history.back()">Regresar</a>
@endsection
