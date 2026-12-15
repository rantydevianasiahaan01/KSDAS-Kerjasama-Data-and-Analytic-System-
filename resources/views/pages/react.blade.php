@extends('layouts.react')

@section('title', $title)

@section('head')
    {!! \App\Support\VitePreload::pagePreloads($livewire ?? null) !!}
@endsection

@section('content')
    @livewire($livewire, $params ?? [])
@endsection
