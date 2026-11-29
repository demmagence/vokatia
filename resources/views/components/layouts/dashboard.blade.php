@props(['title' => null])

@php
    use App\Enums\UserRole;

    $user = auth()->user();

    $menus = match ($user->role) {
        UserRole::Admin => [
            'Analitik' => [
                ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'heroicon-o-squares-2x2'],
                ['map', 'map', 'Peta Sebaran', 'heroicon-o-map'],
                ['admin.reports.index', 'admin.reports.*', 'Laporan', 'heroicon-o-document-chart-bar'],
            ],
            'Manajemen PKL' => [
                ['admin.internships.index', 'admin.internships.*', 'Penempatan PKL', 'heroicon-o-briefcase'],
                ['admin.users.index', 'admin.users.*', 'Pengguna', 'heroicon-o-users'],
                ['admin.companies.index', 'admin.companies.*', 'Perusahaan Mitra', 'heroicon-o-building-office-2'],
            ],
            'Kurikulum' => [
                ['admin.departments.index', 'admin.departments.*', 'Jurusan', 'heroicon-o-academic-cap'],
                ['admin.competencies.index', 'admin.competencies.*', 'Capaian Pembelajaran', 'heroicon-o-clipboard-document-list'],
            ],
            'Sistem' => [
                ['admin.activity-logs.index', 'admin.activity-logs.*', 'Log Aktivitas', 'heroicon-o-shield-check'],
            ],
        ],
        UserRole::Teacher => [
            'Monitoring' => [
                ['teacher.dashboard', 'teacher.dashboard', 'Siswa Bimbingan', 'heroicon-o-squares-2x2'],
                ['map', 'map', 'Peta Sebaran', 'heroicon-o-map'],
            ],
        ],
        default => [
            'Bimbingan' => [
                ['mentor.dashboard', 'mentor.dashboard', 'Dashboard', 'heroicon-o-squares-2x2'],
                ['mentor.journals.index', 'mentor.journals.*', 'Validasi Jurnal', 'heroicon-o-clipboard-document-check'],
                ['mentor.attendances.index', 'mentor.attendances.*', 'Verifikasi Dinas Luar', 'heroicon-o-map-pin'],
            ],
        ],
    };
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" />
</head>
<body class="min-h-dvh bg-surface text-ink" x-data="{ sidebar: false }">
    {{-- Overlay sidebar mobile --}}
    <div x-cloak x-show="sidebar" x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-forest/50 lg:hidden"></div>

    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 flex w-68 -translate-x-full flex-col bg-forest text-white transition-transform duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] lg:translate-x-0">
        <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <span class="flex size-9 items-center justify-center rounded-lg bg-brand-600 text-white">
                <x-heroicon-s-academic-cap class="size-5" />
            </span>
            <div class="min-w-0 leading-tight">
                <p class="font-display truncate text-lg font-bold tracking-tight text-white">Vokatia</p>
                <p class="truncate text-[0.75rem] text-[#94b5af]">{{ config('vokatia.school_name') }}</p>
            </div>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Navigasi utama">
            @foreach ($menus as $group => $items)
                <div>
                    <p class="mb-2 px-3 text-[0.8125rem] font-medium text-[#7fa19b]">{{ $group }}</p>
                    <ul class="space-y-1">
                        @foreach ($items as [$route, $match, $label, $icon])
                            @php $isActive = request()->routeIs($match); @endphp
                            <li>
                                <a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif @class(['nav-link', 'nav-link-active' => $isActive])>
                                    <x-dynamic-component :component="$icon" class="size-5 shrink-0" />
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-3">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg p-2 transition-[background-color] duration-150 hover:bg-white/8">
                <x-avatar :user="$user" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[0.875rem] font-semibold text-white">{{ $user->name }}</p>
                    <p class="truncate text-[0.75rem] text-[#94b5af]">{{ $user->role->label() }}</p>
                </div>
            </a>
        </div>
    </aside>

    <div class="lg:pl-68">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-[#e2e6e0] bg-white/95 px-4 backdrop-blur sm:px-6">
            <button type="button" @click="sidebar = true" class="btn-ghost btn -ml-2 p-2 lg:hidden" aria-label="Buka menu">
                <x-heroicon-o-bars-3 class="size-6" />
            </button>
            <p class="font-display flex-1 truncate text-[0.9375rem] font-semibold text-ink">{{ $title }}</p>

            <a href="{{ route('notifications.index') }}" class="relative rounded-lg p-2 text-ink-muted transition-[background-color,color] duration-150 hover:bg-surface-subtle hover:text-ink" aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)">
                <x-heroicon-o-bell class="size-5" />
                @if ($unreadCount > 0)
                    <span class="absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white tabular-nums">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                @endif
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-ghost btn btn-sm" title="Keluar">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" />
                    <span class="hidden sm:inline">Keluar</span>
                </button>
            </form>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
