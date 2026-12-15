@extends('layouts.auth-ksdas')

@section('title', $title)
@section('description', 'Masuk ke Kerjasama Data Analytics System (KSDAS) Institut Teknologi Del untuk pengelolaan naskah MoU, PKS, IA, dan analisis kerja sama.')

@section('head')
    <link
        rel="preload"
        as="image"
        type="image/avif"
        media="(prefers-color-scheme: light)"
        imagesrcset="/images/ksdas/login-background-420.avif 420w, /images/ksdas/login-background-640.avif 640w, /images/ksdas/login-background-768.avif 768w, /images/ksdas/login-background.avif 1050w"
        imagesizes="(max-width: 1023px) 100vw, 54vw"
        fetchpriority="high"
    />
    <link
        rel="preload"
        as="image"
        type="image/avif"
        media="(prefers-color-scheme: dark)"
        imagesrcset="/images/ksdas/login-background-dark-420.avif 420w, /images/ksdas/login-background-dark-640.avif 640w, /images/ksdas/login-background-dark-768.avif 768w, /images/ksdas/login-background-dark.avif 1050w"
        imagesizes="(max-width: 1023px) 100vw, 54vw"
        fetchpriority="high"
    />
@endsection

@section('content')
    @livewire($livewire)
@endsection
