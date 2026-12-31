@extends('plantilla')

@section('titulo_pagina', 'Añadir un vuelo | FlyLow')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ filemtime(public_path('css/content.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tracking.css') }}?v={{ filemtime(public_path('css/tracking.css')) }}">
@endsection

@section('contenido')
    <div class="tk-wrap tk-wrap--narrow">
        <a href="{{ route('flight.tracking.index') }}" class="tk-back"><i class="fas fa-arrow-left"></i>Volver a mis vuelos</a>

        <div class="tk-form-card ct-card">
            <h1>Añadir un vuelo</h1>
            <p>Escribe su número y verás dónde está, su altitud, su velocidad y su ruta.</p>

            @if(session('error'))
                <div class="tk-alert tk-alert--error"><i class="fas fa-triangle-exclamation"></i>{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="tk-alert tk-alert--error"><i class="fas fa-triangle-exclamation"></i>{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('flight.tracking.submit') }}" method="POST" class="tk-form">
                @csrf
                <div class="tk-form__label">
                    <label for="flight_number">Número de vuelo</label>
                    <span>Ej: D84451, IB3812, VY3015</span>
                </div>
                <div class="tk-input">
                    <i class="fas fa-plane"></i>
                    <input type="text" id="flight_number" name="flight_number" value="{{ old('flight_number', substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string) request('vuelo'))), 0, 10)) }}"
                        placeholder="Ej: D84451" maxlength="10" required autofocus autocomplete="off" spellcheck="false">
                    <button type="button" class="tk-input__clear" id="clearFlight" title="Borrar" aria-label="Borrar"
                        hidden><i class="fas fa-xmark"></i></button>
                </div>
                <p class="tk-hint">Solo hay posición mientras el avión está volando y tiene cobertura.</p>

                <button type="submit" class="tk-submit">Añadir vuelo</button>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/tracking-form.js') }}?v={{ filemtime(public_path('js/tracking-form.js')) }}"></script>
@endsection
