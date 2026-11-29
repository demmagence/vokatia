@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" />
</head>
<body class="flex min-h-dvh items-center justify-center bg-slate-50 px-6">
    <main class="text-center">
        <p class="text-6xl font-extrabold tracking-tight text-brand-600">{{ $code }}</p>
        <h1 class="mt-3 text-xl font-bold text-slate-900">{{ $title }}</h1>
        <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">{{ $message }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-6">Kembali ke beranda</a>
    </main>
</body>
</html>
