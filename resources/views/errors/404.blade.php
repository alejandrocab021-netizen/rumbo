@extends('errors::minimal')

@php
    $raw = isset($exception) ? trim((string) $exception->getMessage()) : '';
    // No mostrar mensajes técnicos (modelo no encontrado, ruta inexistente).
    $technical = $raw === ''
        || str_contains($raw, 'No query results')
        || str_contains($raw, 'could not be found')
        || $raw === 'Not Found';
    $detail = $technical ? null : __($raw);
@endphp

@section('title', 'No encontramos esta página')
@section('code', '404')
@section('message', 'La dirección no existe o el registro ya no está disponible.')
@if ($detail)
    @section('detail', $detail)
@endif
