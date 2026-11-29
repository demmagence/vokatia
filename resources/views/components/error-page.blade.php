@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" />
</head>
<body class="flex min-h-dvh items-center justify-center bg-surface px-6 text-ink">
    <main class="text-center">
        <p class="font-display text-6xl font-extrabold tracking-tight text-brand-600 tabular-nums">{{ $code }}</p>
        <h1 class="mt-3 text-xl font-bold text-ink">{{ $title }}</h1>
        <p class="mx-auto mt-2 max-w-md text-[0.9375rem] text-ink-muted">{{ $message }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-6">Kembali ke beranda</a>
    </main>
</body>
</html>
