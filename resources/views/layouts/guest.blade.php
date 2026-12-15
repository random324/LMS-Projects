<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'LMS Kampus') - Portal Akademik Digital</title>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('lms_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/lms.css') }}">
</head>
<body style="background: var(--bg-canvas); min-height: 100vh; display: flex; flex-direction: column;">

    <header class="topbar">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-badge">IT-LMS</span>
            <span>Portal Akademik Kampus</span>
        </a>

        <div class="topbar-right">
            <select id="theme-switcher" class="theme-select" aria-label="Pilih Mode Tampilan dan Aksesibilitas" title="Mode Tampilan & Filter Buta Warna">
                <option value="light">Mode: Terang (Standar)</option>
                <option value="dark">Mode: Gelap (Dark)</option>
                <option value="cb-rg">Filter: Buta Warna Merah-Hijau</option>
                <option value="hc">Filter: Kontras Tinggi</option>
            </select>

            @auth
                @php
                    $dashRoute = match(Auth::user()->role) {
                        'admin' => route('admin.dashboard'),
                        'dosen' => route('dosen.dashboard'),
                        default => route('mahasiswa.dashboard'),
                    };
                @endphp
                <a href="{{ $dashRoute }}" class="btn btn-primary btn-sm">Buka Dashboard</a>
            @else
                <a href="{{ route('home') }}" class="btn btn-outline btn-sm">Beranda</a>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Masuk Portal</a>
            @endauth
        </div>
    </header>

    <main style="flex: 1; padding-top: var(--topbar-height); display: flex; flex-direction: column;">
        @yield('content')
    </main>

    <footer class="footer" style="background: var(--bg-surface); padding: 18px;">
        &copy; {{ date('Y') }} Muhamad Alfarid
    </footer>

    <script>
        const switcher = document.getElementById('theme-switcher');
        const currentTheme = localStorage.getItem('lms_theme') || 'light';
        switcher.value = currentTheme;

        switcher.addEventListener('change', function() {
            const selected = this.value;
            document.documentElement.setAttribute('data-theme', selected);
            localStorage.setItem('lms_theme', selected);
        });
    </script>
</body>
</html>