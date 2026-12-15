@extends('layouts.react')

@section('title', $title)

@section('content')
    @livewire($livewire, $params ?? [])
@endsection
