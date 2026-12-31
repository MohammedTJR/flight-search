@extends('plantilla')

@section('titulo_pagina', 'Vuelo no disponible | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
@endsection

@section('contenido')
    <main class="ct-message">
        <h1>Hay que volver a buscar este vuelo</h1>
        @if ($busqueda)
            @php
                $fecha = str_replace('.', '', \Carbon\Carbon::parse($busqueda['date'])->locale('es')->translatedFormat('j M Y'));
            @endphp
            <p>Los precios cambian a menudo y no guardamos las búsquedas. Repítela y elige el <strong>{{ $numeros }}</strong> en los resultados.</p>
            <div class="ct-message-actions">
                <a href="{{ route('flights', $busqueda) }}" class="ct-btn ct-btn--primary" rel="nofollow">Buscar {{ \App\Support\Airports::city($busqueda['departure']) }} – {{ \App\Support\Airports::city($busqueda['arrival']) }}, {{ $fecha }}</a>
                <a href="{{ route('home', $busqueda) }}" class="ct-btn">Cambiar la búsqueda</a>
            </div>
        @else
            <p>Los precios cambian a menudo y no guardamos las búsquedas. Busca de nuevo la ruta y la fecha para ver el vuelo.</p>
            <div class="ct-message-actions">
                <a href="{{ route('home') }}" class="ct-btn ct-btn--primary">Buscar vuelos</a>
            </div>
        @endif
    </main>
@endsection
