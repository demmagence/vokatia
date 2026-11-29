@props(['title' => null, 'heading' => null])

@php
    $user = auth()->user();
    $tabs = [
        ['route' => 'student.home', 'match' => 'student.home', 'label' => 'Beranda', 'icon' => 'heroicon-o-home', 'active' => 'heroicon-s-home'],
        ['route' => 'student.attendance.index', 'match' => 'student.attendance.*', 'label' => 'Presensi', 'icon' => 'heroicon-o-map-pin', 'active' => 'heroicon-s-map-pin'],
        ['route' => 'student.journals.index', 'match' => 'student.journals.*', 'label' => 'Jurnal', 'icon' => 'heroicon-o-book-open', 'active' => 'heroicon-s-book-open'],
        ['route' => 'student.competencies.index', 'match' => 'student.competencies.*', 'label' => 'Kompetensi', 'icon' => 'heroicon-o-chart-pie', 'active' => 'heroicon-s-chart-pie'],
        ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'Profil', 'icon' => 'heroicon-o-user-circle', 'active' => 'heroicon-s-user-circle'],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" />
</head>
<body class="min-h-dvh bg-slate-200/60">
    {{-- Layout mobile-first: pada layar lebar ditampilkan terpusat seperti aplikasi ponsel. --}}
    <div class="mx-auto flex min-h-dvh max-w-md flex-col bg-slate-50 shadow-2xl shadow-slate-300/40">
        <header class="sticky top-0 z-20 bg-gradient-to-br from-brand-600 to-brand-700 px-4 pt-3 pb-4 text-white">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <x-avatar :user="$user" class="ring-2 ring-white/40" />
                    <div class="min-w-0">
                        <p class="truncate text-xs text-brand-100">{{ config('vokatia.school_name') }}</p>
                        <p class="truncate text-sm font-semibold">{{ $heading ?? $user->name }}</p>
                    </div>
                </div>
                <a href="{{ route('notifications.index') }}" class="relative rounded-full p-2 hover:bg-white/10" aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)">
                    <x-heroicon-o-bell class="size-6" />
                    @if ($unreadCount > 0)
                        <span class="absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                    @endif
                </a>
            </div>
        </header>

        <main class="flex-1 px-4 pt-4 pb-28">
            <x-flash />
            {{ $slot }}
        </main>

        <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 mx-auto max-w-md border-t border-slate-200 bg-white/95 backdrop-blur" aria-label="Navigasi utama">
            <ul class="grid grid-cols-5">
                @foreach ($tabs as $tab)
                    @php $isActive = request()->routeIs($tab['match']); @endphp
                    <li>
                        <a href="{{ route($tab['route']) }}" @if ($isActive) aria-current="page" @endif
                           @class(['flex flex-col items-center gap-0.5 pt-2.5 pb-1 text-[11px] font-medium transition', 'text-brand-600' => $isActive, 'text-slate-500 hover:text-slate-800' => ! $isActive])>
                            <x-dynamic-component :component="$isActive ? $tab['active'] : $tab['icon']" class="size-6" />
                            {{ $tab['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</body>
</html>
