@extends('sakes.layout')
@section('title', 'QR読み取り')

@section('content')
    <main class="qr-page">
        <div class="qr-card">
            <p>No.{{ sprintf('%03d', $sake->number) }}</p>
            <h1>{{ $sake->name }}</h1>
            <p>読み取り日　<time datetime="{{ $date->toDateString() }}">{{ $date->format('Y年n月j日') }}</time></p>
        </div>
    </main>
@endsection
