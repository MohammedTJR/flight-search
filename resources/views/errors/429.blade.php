@extends('plantilla')

@section('titulo_pagina', 'Demasiados intentos seguidos | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
@endsection

@section('contenido')
    <main class="ct-message">
        <h1>Demasiados intentos seguidos</h1>
        <p>Espera un minuto y vuelve a intentarlo.</p>
        <div class="ct-message-actions">
            <a href="{{ url()->previous() }}" class="ct-btn ct-btn--primary">Volver</a>
            <a href="{{ route('home') }}" class="ct-btn">Buscar vuelos</a>
        </div>
    </main>
@endsection
