@props([
    'title' => 'Sign in',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} | {{ config('app.name', 'DOT-Track') }}</title>

        {{ \Illuminate\Support\Facades\Vite::fonts() }}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-dvh bg-[#F6F5F1] text-[#141413] font-sans antialiased overflow-x-hidden">
        <main class="min-h-dvh">
            {{ $slot }}
        </main>

        <x-toast />
        @stack('scripts')
    </body>
</html>
