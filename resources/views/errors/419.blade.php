@extends('plantilla')

@section('titulo_pagina', 'La página ha caducado | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
@endsection

@section('contenido')
    <main class="ct-message">
        <h1>La página ha caducado</h1>
        <p>Ha pasado demasiado tiempo desde que la abriste. Vuelve atrás, recárgala e inténtalo de nuevo.</p>
        <div class="ct-message-actions">
            <a href="{{ url()->previous() }}" class="ct-btn ct-btn--primary">Volver</a>
            <a href="{{ route('home') }}" class="ct-btn">Buscar vuelos</a>
        </div>
    </main>
@endsection
