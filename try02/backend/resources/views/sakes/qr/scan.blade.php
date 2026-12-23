@extends('sakes.layout')
@section('title', 'QR読み取り')

@section('content')
    <main class="max-w-xl">
        <div class="panel space-y-4 border-t-4 border-t-jade text-center [&_a]:block">
            <p>No.{{ sprintf('%03d', $sake->number) }}</p>
            <h1>{{ $sake->name }}</h1>
            <p>読み取り日　<time datetime="{{ $date->toDateString() }}">{{ $date->format('Y年n月j日') }}</time></p>
            <a href="{{ route('cards.index', [], false) }}#book">日本酒図鑑を開く</a>
        </div>
    </main>
@endsection
