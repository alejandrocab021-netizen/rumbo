@extends('errors::minimal')

@php
    $raw = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $detail = ($raw !== '' && $raw !== 'Forbidden') ? __($raw) : null;
@endphp

@section('title', 'No tienes acceso a esta sección')
@section('code', '403')
@section('message', 'Tu cuenta no tiene permiso para ver esta página. Si crees que es un error, pide ayuda a la administración de tu centro.')
@if ($detail)
    @section('detail', $detail)
@endif
