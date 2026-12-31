@extends('plantilla')

@section('titulo_pagina', 'No puedes ver esta página | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
@endsection

@section('contenido')
    <main class="ct-message">
        <h1>No puedes ver esta página</h1>
        <p>Es de otra cuenta o el enlace ha caducado. Comprueba que has entrado con tu usuario.</p>
        <div class="ct-message-actions">
            <a href="{{ route('login') }}" class="ct-btn ct-btn--primary">Iniciar sesión</a>
            <a href="{{ route('home') }}" class="ct-btn">Buscar vuelos</a>
        </div>
    </main>
@endsection
