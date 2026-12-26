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
    <link rel="stylesheet" href="{{ asset('css/lms.css') }}?v={{ filemtime(public_path('css/lms.css')) }}">
</head>
<body>

    <!-- TOP NAVBAR -->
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

            <span class="role-pill">{{ Auth::user()->role }}</span>
            <span style="font-weight: 600;">{{ Auth::user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
            </form>
        </div>
    </header>

    <!-- LAYOUT UTAMA -->
    <div class="app-shell">
        <!-- SIDEBAR TERPISAH: MENU SCROLLABLE & FOOTER TETAP -->
        <aside class="sidebar">
            <!-- BAGIAN ATAS: MENU UTAMA (DAPAT DI-SCROLL MANDIRI) -->
            <div class="sidebar-scroll">
                <div class="nav-label">Menu Utama {{ ucfirst(Auth::user()->role) }}</div>
                <ul class="nav-menu">
                    @if(Auth::user()->role === 'admin')
                        <li>
                            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                                Dashboard Admin
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.mahasiswa') }}" class="nav-link {{ request()->routeIs('admin.mahasiswa*') ? 'active' : '' }}">
                                Data Mahasiswa
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.dosen') }}" class="nav-link {{ request()->routeIs('admin.dosen*') ? 'active' : '' }}">
                                Data Dosen
                            </a>
                        </li>
                        <li>
                            @php $isAkademikActive = request()->routeIs('admin.akademik.*'); @endphp
                            <button
                                type="button"
                                id="btn-menu-akademik"
                                class="nav-link nav-parent {{ $isAkademikActive ? 'active' : '' }}"
                                aria-expanded="{{ $isAkademikActive ? 'true' : 'false' }}"
                            >
                                <span>Mata Kuliah &amp; Absensi</span>
                                <span class="nav-chevron">&#9656;</span>
                            </button>

                            <ul id="submenu-akademik" class="nav-submenu {{ $isAkademikActive ? 'open' : '' }}">
                                <li>
                                    <a href="{{ route('admin.akademik.matakuliah') }}" class="nav-sublink {{ request()->routeIs('admin.akademik.matakuliah*') ? 'active' : '' }}">
                                        Data Master Mata Kuliah
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.akademik.revisi') }}" class="nav-sublink {{ request()->routeIs('admin.akademik.revisi*') ? 'active' : '' }}">
                                        Revisi Presensi Dosen
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.akademik.monitoring') }}" class="nav-sublink {{ request()->routeIs('admin.akademik.monitoring*') ? 'active' : '' }}">
                                        Monitoring Kehadiran
                                    </a>
                                </li>

                                <li>
                                    <a href="{{ route('admin.akademik.kelas') }}" class="nav-sublink {{ request()->routeIs('admin.akademik.kelas*') ? 'active' : '' }}">
                                        Manajemen Kelas
                                    </a>
                                </li>

                            </ul>
                        </li>
                    @elseif(Auth::user()->role === 'dosen')
                        <li>
                            <a href="{{ route('dosen.dashboard') }}" class="nav-link {{ request()->routeIs('dosen.dashboard') || request()->routeIs('dosen.kelas*') ? 'active' : '' }}">
                                Dashboard &amp; Kelas Saya
                            </a>
                        </li>
                        <li>
                            <a href="{{ Route::has('dosen.tugas') ? route('dosen.tugas') : '#' }}" class="nav-link {{ request()->routeIs('dosen.tugas*') ? 'active' : '' }}">
                                Tugas &amp; Penilaian
                            </a>
                        </li>
                        <li>
                            <a href="{{ Route::has('dosen.presensi') ? route('dosen.presensi') : '#' }}" class="nav-link {{ request()->routeIs('dosen.presensi*') ? 'active' : '' }}">
                                Presensi Perkuliahan
                            </a>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('mahasiswa.dashboard') }}" class="nav-link {{ request()->routeIs('mahasiswa.dashboard') || request()->routeIs('mahasiswa.kelas*') ? 'active' : '' }}">
                                Dashboard &amp; Kelas Kuliah
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('mahasiswa.tugas') }}" class="nav-link {{ request()->routeIs('mahasiswa.tugas*') ? 'active' : '' }}">
                                Tugas Saya
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('mahasiswa.presensi') }}" class="nav-link {{ request()->routeIs('mahasiswa.presensi*') ? 'active' : '' }}">
                                Presensi &amp; Rekap
                            </a>
                        </li>
                    @endif
                </ul>
            </div>

            <!-- BAGIAN BAWAH TETAP: PROFIL & ID AKADEMIK RINGKAS -->
            <div class="sidebar-footer">
                <a href="{{ route('profil.index') }}" class="sidebar-profile-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                    <span>Profil &amp; Password</span>
                    <span style="font-size: 11px; color: var(--text-muted);">Akun</span>
                </a>

                <div class="sidebar-id-bar">
                    <span>ID Akademik</span>
                    <strong>{{ Auth::user()->nomor_induk }}</strong>
                </div>
            </div>
        </aside>

        <!-- KONTEN HALAMAN -->
        <main class="main-content">
            <div class="content-container">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if(session('warning'))
                    <div class="alert alert-warning">{{ session('warning') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin-left: 18px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>

            <footer class="footer">
                &copy; {{ date('Y') }} Muhamad Alfarid
            </footer>
        </main>
    </div>

    <script>
        const switcher = document.getElementById('theme-switcher');
        const currentTheme = localStorage.getItem('lms_theme') || 'light';
        switcher.value = currentTheme;

        switcher.addEventListener('change', function() {
            const selected = this.value;
            document.documentElement.setAttribute('data-theme', selected);
            localStorage.setItem('lms_theme', selected);
        });

        const btnAkademik = document.getElementById('btn-menu-akademik');
        const submenuAkademik = document.getElementById('submenu-akademik');
        if (btnAkademik && submenuAkademik) {
            btnAkademik.addEventListener('click', function() {
                const isOpen = submenuAkademik.classList.toggle('open');
                this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        }
        function toggleEditForm(formId, btn) {
            const form = document.getElementById(formId);
            if (!form) return;

            const isHidden = form.hasAttribute('hidden');
            if (isHidden) {
                form.removeAttribute('hidden');
                btn.textContent = 'Batal';
            } else {
                form.setAttribute('hidden', '');
                btn.textContent = 'Edit';
            }
        }
    </script>
</body>
</html>