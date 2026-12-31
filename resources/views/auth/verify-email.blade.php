@extends('plantilla')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/auth-aero.css') }}?v={{ filemtime(public_path('css/auth-aero.css')) }}">
@endsection

@section('titulo_pagina', 'Verifica tu correo | FlyLow')

@section('contenido')
    <div class="au-page">
        <div class="au-card animate__animated animate__fadeIn">
            <div class="au-head">
                <div class="au-logo"><img src="{{ asset('img/logo.svg') }}?v={{ filemtime(public_path('img/logo.svg')) }}" alt="FlyLow Logo"></div>
                <h1>Verifica tu correo</h1>
                <p>Pulsa el enlace que hemos enviado a <strong>{{ Auth::user()->email }}</strong></p>
            </div>

            @if(session('message') || session('status') === 'verification-link-sent')
                <div class="au-alert au-alert--ok">
                    <i class="fas fa-circle-check"></i>{{ session('message') ?? 'Te hemos enviado un nuevo enlace de verificación.' }}
                </div>
            @endif

            <p class="au-verify">¿No lo ves? Mira en spam o promociones, o pide otro enlace.</p>

            <form method="POST" action="{{ route('verification.send') }}" class="au-form">
                @csrf
                <button type="submit" class="au-submit">
                    <span>Reenviar correo</span>
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="au-back">
                @csrf
                <button type="submit" class="au-linkbtn">Cerrar sesión</button>
            </form>
        </div>
    </div>
@endsection
