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
<body class="min-h-dvh bg-[#e8ece7]">
    {{-- Layout mobile-first: pada layar lebar ditampilkan terpusat seperti aplikasi ponsel. --}}
    <div class="mx-auto flex min-h-dvh max-w-md flex-col bg-surface shadow-xl shadow-forest/8">
        <header class="sticky top-0 z-20 bg-forest px-4 pt-3.5 pb-4 text-white">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <x-avatar :user="$user" class="ring-2 ring-white/25" />
                    <div class="min-w-0">
                        <p class="truncate text-[0.8125rem] text-[#94b5af]">{{ config('vokatia.school_name') }}</p>
                        <p class="font-display truncate text-[0.9375rem] font-semibold tracking-tight text-white">{{ $heading ?? $user->name }}</p>
                    </div>
                </div>
                <a href="{{ route('notifications.index') }}" class="relative rounded-lg p-2 text-white/90 transition-[background-color] duration-150 hover:bg-white/10" aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)">
                    <x-heroicon-o-bell class="size-5" />
                    @if ($unreadCount > 0)
                        <span class="absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold tabular-nums">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                    @endif
                </a>
            </div>
        </header>

        <main class="flex-1 px-4 pt-4 pb-28">
            <x-flash />
            {{ $slot }}
        </main>

        <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 mx-auto max-w-md border-t border-[#e2e6e0] bg-white/98 backdrop-blur" aria-label="Navigasi utama">
            <ul class="grid grid-cols-5">
                @foreach ($tabs as $tab)
                    @php $isActive = request()->routeIs($tab['match']); @endphp
                    <li>
                        <a href="{{ route($tab['route']) }}" @if ($isActive) aria-current="page" @endif
                           @class(['relative flex flex-col items-center gap-0.5 pt-2.5 pb-1.5 text-[0.75rem] font-medium transition-[color] duration-150', 'text-brand-700 font-semibold' => $isActive, 'text-ink-muted hover:text-ink' => ! $isActive])>
                            @if ($isActive)
                                <span class="absolute top-0 inset-x-4 h-0.5 rounded-b bg-brand-600" aria-hidden="true"></span>
                            @endif
                            <x-dynamic-component :component="$isActive ? $tab['active'] : $tab['icon']" class="size-5" />
                            {{ $tab['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</body>
</html>
