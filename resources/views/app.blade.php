<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <meta name="theme-color" content="#0b2545">

        <style>
            html {
                background-color: #ffffff;
            }
        </style>

        <link rel="icon" href="/favicon.ico?v=2" sizes="any">
        <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @php
            $meta ??= [
                'title' => 'Terumbu: klien tahu proyeknya sudah sampai mana',
                'description' => 'Tahap, revisi pada model 3D, persetujuan dan pembayaran proyek bangunan di satu halaman yang dibuka klien dari WhatsApp.',
                'url' => url()->current(),
                'image' => url('/images/landing/house-cempaka.webp'),
            ];
        @endphp
        <meta name="description" content="{{ $meta['description'] }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Terumbu">
        <meta property="og:title" content="{{ $meta['title'] }}">
        <meta property="og:description" content="{{ $meta['description'] }}">
        <meta property="og:url" content="{{ $meta['url'] }}">
        @if ($meta['image'])
            <meta property="og:image" content="{{ $meta['image'] }}">
        @endif
        <meta name="twitter:card" content="summary_large_image">
        <x-inertia::head>
            <title>{{ config('app.name', 'Terumbu') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
