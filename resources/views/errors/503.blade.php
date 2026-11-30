@extends('errors::minimal')

@php
    $raw = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $detail = ($raw !== '' && $raw !== 'Service Unavailable') ? __($raw) : null;
@endphp

@section('title', 'Estamos en mantenimiento')
@section('code', '503')
@section('message', 'El sistema no está disponible por el momento. Vuelve a intentarlo en unos minutos.')
@if ($detail)
    @section('detail', $detail)
@endif
@section('actions')
    <a class="btn btn-primary" href="javascript:location.reload()">Volver a intentar</a>
@endsection
