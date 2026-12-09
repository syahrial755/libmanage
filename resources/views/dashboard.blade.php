@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 mb-1">Halo, {{ auth()->user()->name }}</h1>
    <p class="text-muted mb-4">
        Anda masuk sebagai <strong>{{ ucfirst(auth()->user()->role) }}</strong>.
    </p>

    <div class="row g-3">
        @foreach ($stats as $label => $value)
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="display-6 fw-semibold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
