@extends('plantilla')

@section('titulo_pagina', 'No encontramos esta página | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
@endsection

@section('contenido')
    <main class="ct-message">
        <h1>No encontramos esta página</h1>
        <p>Puede que el enlace esté mal escrito o que la página ya no exista.</p>
        <div class="ct-message-actions">
            <a href="{{ route('home') }}" class="ct-btn ct-btn--primary">Buscar vuelos</a>
            <a href="{{ route('help') }}" class="ct-btn">Centro de ayuda</a>
        </div>
    </main>
@endsection
