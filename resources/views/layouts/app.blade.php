<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - KINTRA BPS</title>

    <!-- Performance & DNS Preconnects -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="dns-prefetch" href="https://unpkg.com">

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        bps: {
                            50: '#F0F7FF',
                            100: '#E0EFFF',
                            200: '#B9DDFF',
                            300: '#7CC2FF',
                            400: '#36A2FF',
                            500: '#0C83EB',
                            600: '#0066C7',
                            700: '#0051A3',
                            800: '#044586',
                            900: '#0A3B6F',
                        },
                        pastel: {
                            blue: '#E0F2FE',
                            indigo: '#EEF2FF',
                            emerald: '#ECFDF5',
                            amber: '#FEF3C7',
                            rose: '#FFE4E6',
                            purple: '#F3E8FF',
                            cyan: '#ECFEFF',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Instant.page: Ultra-fast hover prefetching for instant page navigation -->
    <script src="https://cdn.jsdelivr.net/npm/instant.page@5.2.0/dist/instantpage.min.js" type="module" defer></script>

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Top Page Loading Bar */
        #top-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0;
            background: linear-gradient(90deg, #3B82F6, #6366F1, #06B6D4);
            z-index: 99999;
            transition: width 0.25s ease-out, opacity 0.3s ease;
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.7);
        }
    </style>
    @stack('styles')
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased flex flex-col min-h-screen" x-data="{ sidebarOpen: false }">

    <!-- Top Loading Indicator -->
    <div id="top-progress-bar"></div>

    <div class="flex h-screen overflow-hidden bg-slate-50">

        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen" 
             x-cloak
             @click="sidebarOpen = false" 
             class="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-sm lg:hidden transition-opacity"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" 
               class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200/80 flex flex-col transition-transform duration-300 ease-in-out lg:static lg:translate-x-0 shadow-sm">
            
            <!-- Logo Header -->
            <div class="h-20 flex items-center justify-between px-6 border-b border-slate-100 bg-gradient-to-r from-blue-50/50 to-indigo-50/30">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white shadow-md shadow-blue-500/20">
                        <i data-lucide="clipboard-check" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-extrabold text-xl tracking-tight text-slate-900">KINTRA</span>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700 tracking-wider">BPS</span>
                        </div>
                        <p class="text-xs text-slate-500 font-medium">Sistem Informasi Kinerja Mitra</p>
                    </div>
                </div>
                <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Sidebar Navigation Links -->
            <div class="flex-1 overflow-y-auto px-4 py-6 space-y-6 custom-scrollbar">
                
                @if(Auth::user()->isAdmin())
                    <!-- Admin Navigation -->
                    <div>
                        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Utama</p>
                        <nav class="space-y-1">
                            <a href="{{ route('admin.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <i data-lucide="layout-dashboard" class="w-5 h-5 {{ request()->routeIs('admin.dashboard') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                <span>Dashboard</span>
                            </a>
                            @if(Auth::user()->canEvaluateOrganik())
                                <a href="{{ route('admin.evaluations.index') }}" 
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.evaluations.*') ? 'bg-indigo-50 text-indigo-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <i data-lucide="check-circle-2" class="w-5 h-5 {{ request()->routeIs('admin.evaluations.*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                                    <span>Penilaian Mitra</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.recap.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.recap.*') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <i data-lucide="award" class="w-5 h-5 {{ request()->routeIs('admin.recap.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                <span>Rekap &amp; Penilaian</span>
                            </a>
                            <a href="{{ route('admin.kepka2027.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.kepka2027.*') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <i data-lucide="user-check" class="w-5 h-5 {{ request()->routeIs('admin.kepka2027.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                <span>Seleksi Kepka 2027</span>
                            </a>
                        </nav>
                    </div>

                    @if(Auth::user()->canManageOperationalData())
                        <div>
                            <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Manajemen Data</p>
                            <nav class="space-y-1">
                                @if(Auth::user()->isStrictAdmin())
                                    <a href="{{ route('admin.activities.index') }}" 
                                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.activities.*') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <i data-lucide="calendar-check" class="w-5 h-5 {{ request()->routeIs('admin.activities.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                        <span>Kegiatan Sensus &amp; Survei</span>
                                    </a>
                                    <a href="{{ route('admin.organiks.index') }}" 
                                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.organiks.*') ? 'bg-indigo-50 text-indigo-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <i data-lucide="user-check" class="w-5 h-5 {{ request()->routeIs('admin.organiks.*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                                        <span>Pegawai Organik BPS</span>
                                    </a>
                                @endif
                                <a href="{{ route('admin.officers.index') }}" 
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.officers.*') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <i data-lucide="users" class="w-5 h-5 {{ request()->routeIs('admin.officers.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                    <span>Biodata Mitra Petugas</span>
                                </a>
                                <a href="{{ route('admin.teams.index') }}" 
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.teams.*') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <i data-lucide="network" class="w-5 h-5 {{ request()->routeIs('admin.teams.*') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                    <span>Penugasan Tim Lapangan</span>
                                </a>
                                @if(Auth::user()->isStrictAdmin())
                                    <a href="{{ route('admin.audit-logs.index') }}" 
                                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('admin.audit-logs.*') ? 'bg-indigo-50 text-indigo-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <i data-lucide="history" class="w-5 h-5 {{ request()->routeIs('admin.audit-logs.*') ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                                        <span>Audit Log</span>
                                    </a>
                                @endif
                            </nav>
                        </div>
                    @endif
                @else
                    <!-- Mitra Navigation -->
                    <div>
                        <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Penilaian</p>
                        <nav class="space-y-1">
                            <a href="{{ route('mitra.dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('mitra.dashboard') || request()->routeIs('mitra.evaluations.*') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <i data-lucide="check-square" class="w-5 h-5 {{ request()->routeIs('mitra.dashboard') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                <span>Tugas Penilaian Tim</span>
                            </a>
                            <a href="{{ route('mitra.my-scores') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all {{ request()->routeIs('mitra.my-scores') ? 'bg-blue-50 text-blue-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <i data-lucide="sparkles" class="w-5 h-5 {{ request()->routeIs('mitra.my-scores') ? 'text-blue-600' : 'text-slate-400' }}"></i>
                                <span>Nilai & Evaluasi Saya</span>
                            </a>
                        </nav>
                    </div>
                @endif

                <!-- Informational Box (Pastel) -->
                <div class="p-4 rounded-2xl bg-gradient-to-br from-blue-50 to-indigo-50/60 border border-blue-100/80 text-xs text-slate-600 space-y-2">
                    <div class="flex items-center gap-2 text-blue-800 font-bold">
                        <i data-lucide="info" class="w-4 h-4 text-blue-600"></i>
                        <span>Standar Penilaian</span>
                    </div>
                    <p class="leading-relaxed">Skala penilaian berkisar antara <strong class="text-blue-900">70 - 100</strong> dengan 5 kriteria utama dan catatan deskripsi alasan evaluasi.</p>
                </div>

            </div>

            <!-- User Info Footer -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-blue-500 to-indigo-600 text-white font-bold flex items-center justify-center text-sm shadow-xs flex-shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900 truncate">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-slate-500 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full {{ Auth::user()->isStrictAdmin() ? 'bg-indigo-500' : (Auth::user()->isOrganik() ? 'bg-blue-500' : (Auth::user()->isViewer() ? 'bg-amber-500' : 'bg-emerald-500')) }}"></span>
                                {{ Auth::user()->role_label }}
                            </p>
                        </div>
                    </div>
                    
                    <a href="{{ route('profile') }}" title="Pengaturan Profil" class="p-2 text-slate-400 hover:text-blue-600 hover:bg-white rounded-lg transition-colors border border-transparent hover:border-slate-200">
                        <i data-lucide="settings" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-50">
            
            <!-- Top Navbar -->
            <header class="h-20 bg-white border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between z-10 sticky top-0 shadow-xs">
                
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>

                    <div>
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">@yield('page-title', 'Dashboard')</h1>
                        <p class="text-xs text-slate-500 hidden sm:block">@yield('page-subtitle', 'Sistem Evaluasi Kinerja Petugas Sensus & Survei BPS')</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    
                    @yield('header-actions')

                    <!-- User Dropdown (Alpine) -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center gap-2.5 p-1.5 pr-3 rounded-full hover:bg-slate-100 transition border border-slate-200/60 bg-white">
                            <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center text-xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <span class="text-xs font-semibold text-slate-700 hidden md:block max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                        </button>

                        <div x-show="open" 
                             x-cloak
                             @click.away="open = false" 
                             class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50 animate-in fade-in slide-in-from-top-2 duration-150">
                            
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-semibold text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ Auth::user()->email }}</p>
                                <div class="mt-1.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ Auth::user()->isAdmin() ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60' : 'bg-emerald-50 text-emerald-700 border border-emerald-200/60' }}">
                                        {{ Auth::user()->isAdmin() ? 'Administrator (Organik BPS)' : 'Mitra (PPL / PML)' }}
                                    </span>
                                </div>
                            </div>

                            <a href="{{ route('profile') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="user-cog" class="w-4 h-4 text-slate-400"></i>
                                <span>Profil & Ubah Password</span>
                            </a>

                            <div class="border-t border-slate-100 my-1"></div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 transition">
                                    <i data-lucide="log-out" class="w-4 h-4 text-rose-500"></i>
                                    <span>Keluar (Logout)</span>
                                </button>
                            </form>
                        </div>
                    </div>

                </div>

            </header>

            <!-- Main Scrollable Area -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-8 custom-scrollbar">
                
                <!-- Flash Alerts -->
                @if(session('success'))
                    <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 flex items-start gap-3 shadow-xs animate-in fade-in duration-200" role="alert">
                        <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0 text-emerald-600 mt-0.5">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                        </div>
                        <div class="flex-1 text-sm font-medium">
                            {{ session('success') }}
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 flex items-start gap-3 shadow-xs animate-in fade-in duration-200" role="alert">
                        <div class="w-6 h-6 rounded-full bg-rose-100 flex items-center justify-center flex-shrink-0 text-rose-600 mt-0.5">
                            <i data-lucide="alert-circle" class="w-4 h-4"></i>
                        </div>
                        <div class="flex-1 text-sm font-medium">
                            {{ session('error') }}
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-900 flex items-start gap-3 shadow-xs animate-in fade-in duration-200" role="alert">
                        <div class="w-6 h-6 rounded-full bg-amber-100 flex items-center justify-center flex-shrink-0 text-amber-700 mt-0.5">
                            <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                        </div>
                        <div class="flex-1 text-sm">
                            <p class="font-bold mb-1">Terdapat kesalahan isian formulir:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-xs text-amber-800">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-amber-500 hover:text-amber-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                <!-- Page Content -->
                @yield('content')

            </main>

            <!-- Footer -->
            <footer class="py-4 px-8 border-t border-slate-200/60 bg-white/80 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                <div>
                    <span class="font-semibold text-slate-700">KINTRA</span> &copy; {{ date('Y') }} Badan Pusat Statistik &bull; Sistem Informasi Kinerja Mitra
                </div>
                <div class="flex items-center gap-4 text-[11px] text-slate-400">
                    <span>Versi 1.0.0 (Hostinger Ready)</span>
                </div>
            </footer>

        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                lucide.createIcons();
            }

            // Top Progress Bar for Instant Page Transitions
            const progressBar = document.getElementById('top-progress-bar');
            function startProgress() {
                if (!progressBar) return;
                progressBar.style.opacity = '1';
                progressBar.style.width = '30%';
                setTimeout(() => { progressBar.style.width = '70%'; }, 150);
            }
            function finishProgress() {
                if (!progressBar) return;
                progressBar.style.width = '100%';
                setTimeout(() => {
                    progressBar.style.opacity = '0';
                    setTimeout(() => { progressBar.style.width = '0'; }, 300);
                }, 150);
            }

            // Trigger on internal links click
            document.querySelectorAll('a[href]').forEach(link => {
                const href = link.getAttribute('href');
                if (href && !href.startsWith('#') && !href.startsWith('javascript:') && !link.hasAttribute('target') && !link.hasAttribute('download')) {
                    link.addEventListener('click', (e) => {
                        if (!e.ctrlKey && !e.metaKey && !e.shiftKey) {
                            startProgress();
                        }
                    });
                }
            });

            // Trigger on forms submit
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', () => {
                    startProgress();
                });
            });

            window.addEventListener('pageshow', finishProgress);
            finishProgress();
        });
    </script>
    @stack('scripts')
</body>
</html>
