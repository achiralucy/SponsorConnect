<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SponsorConnect') - SponsorConnect</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="navbar">
        <div class="navbar-inner">
            <a href="{{ url('/') }}" class="brand">Sponsor<span>Connect</span></a>

            @auth
                <nav class="nav-links">
                    {{-- Menu Sponsor --}}
                    @if (auth()->user()->role === 'sponsor')
                        <a href="{{ route('sponsor.sponsorships.index') }}"
                           class="{{ request()->routeIs('sponsor.sponsorships.*') ? 'active' : '' }}">Beranda</a>
                        <a href="{{ route('sponsor.applications.index') }}"
                           class="{{ request()->routeIs('sponsor.applications.*') ? 'active' : '' }}">
                            Pengajuan Masuk
                            @if ($navSponsorPendingCount > 0)
                                <span class="nav-count" aria-label="{{ $navSponsorPendingCount }} pengajuan baru">{{ $navSponsorPendingCount }}</span>
                            @endif
                        </a>
                    @endif

                    {{-- Menu Admin --}}
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}"
                           class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Beranda</a>
                        <a href="{{ route('admin.users.index') }}"
                           class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Kelola Pengguna</a>
                        <a href="{{ route('admin.verifications.index') }}"
                           class="{{ request()->routeIs('admin.verifications.*') ? 'active' : '' }}">Verifikasi Akun</a>
                    @endif

                    {{-- Menu Panitia --}}
                    @if (auth()->user()->role === 'panitia')
                        <a href="{{ route('dashboard') }}"
                           class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Beranda</a>
                        <a href="{{ route('panitia.sponsorships.index') }}"
                           class="{{ request()->routeIs('panitia.sponsorships.*') ? 'active' : '' }}">Cari Sponsorship</a>
                        <a href="{{ route('panitia.applications.index') }}"
                           class="{{ request()->routeIs('panitia.applications.*') ? 'active' : '' }}">
                            Pengajuan Saya
                            @if ($navPanitiaUpdateCount > 0)
                                <span class="nav-count" aria-label="{{ $navPanitiaUpdateCount }} pembaruan pengajuan">{{ $navPanitiaUpdateCount }}</span>
                            @endif
                        </a>
                    @endif
                </nav>

                @php
                    $navUser = auth()->user();
                    $initials = collect(preg_split('/\s+/', trim($navUser->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                        ->implode('');

                    $profileUrl = match ($navUser->role) {
                        'panitia' => route('panitia.profile'),
                        'sponsor' => route('sponsor.profile'),
                        default   => null,
                    };

                    $onProfile = request()->routeIs('panitia.profile*', 'sponsor.profile*');

                    // Sponsor yang sudah upload logo -> logo dipakai sebagai foto profil
                    $avatarUrl = $navUser->role === 'sponsor'
                        ? $navUser->sponsorProfile?->logo_url
                        : null;
                @endphp

                <div class="nav-user">
                    <div class="profile-menu" data-profile-menu>
                        <button type="button" class="profile-trigger" aria-haspopup="true" aria-expanded="false"
                        aria-label="Menu akun {{ $navUser->name }}">
                            <span class="avatar-btn {{ $onProfile ? 'active' : '' }}">
                                @if ($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="" class="avatar-img">
                                @else
                                    {{ $initials }}
                                @endif
                            </span>
                            <span class="profile-name">{{ $navUser->name }}</span>
                            <svg class="profile-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 8l5 5 5-5"/>
                            </svg>
                        </button>

                        <div class="profile-dropdown" hidden>
                            <p class="profile-dropdown-label">Saat ini menggunakan</p>

                            <div class="profile-current">
                                <span class="avatar-btn avatar-lg">
                                    @if ($avatarUrl)
                                        <img src="{{ $avatarUrl }}" alt="" class="avatar-img">
                                    @else
                                        {{ $initials }}
                                    @endif
                                </span>
                                <div class="profile-current-info">
                                    <strong>{{ $navUser->name }}</strong>
                                    <span>{{ ucfirst($navUser->role) }}</span>
                                    <span>{{ $navUser->email }}</span>
                                </div>
                            </div>

                            @if ($profileUrl)
                                <a href="{{ $profileUrl }}" class="profile-item">Edit Profil</a>
                            @endif

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="profile-item">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endauth
        </div>
    </header>

    <main class="container @yield('container_class')">
        @include('partials.alerts')
        @yield('content')
    </main>
    @include('partials.confirm-dialog')
    @include('partials.session-timeout')

    <script>
        document.querySelectorAll('[data-profile-menu]').forEach(function (menu) {
            var trigger = menu.querySelector('.profile-trigger');
            var dropdown = menu.querySelector('.profile-dropdown');

            function setOpen(open) {
                dropdown.hidden = !open;
                trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                setOpen(dropdown.hidden);
            });
            document.addEventListener('click', function (e) {
                if (!menu.contains(e.target)) setOpen(false);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setOpen(false);
            });
        });
    </script>
</body>
</html>