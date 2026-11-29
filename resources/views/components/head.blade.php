@props(['title' => null])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#0e2623">
<meta name="description" content="Vokatia: Sistem Monitoring PKL dan Pemetaan Kompetensi Siswa SMK">

<title>{{ $title ? $title.' · ' : '' }}Vokatia</title>

<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/icon-192.png">

@vite('resources/js/app.js')
