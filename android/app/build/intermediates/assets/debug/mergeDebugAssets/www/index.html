<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>KINTRA Mobile - Sistem Penilaian Petugas BPS</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
                        pastel: {
                            blue: '#E0F2FE',
                            indigo: '#EEF2FF',
                            mint: '#ECFDF5',
                            amber: '#FFFBEB',
                            rose: '#FFF1F2',
                            purple: '#F5F3FF',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        /* Mobile viewport and app styling */
        html, body {
            -webkit-tap-highlight-color: transparent;
            user-select: none;
            overscroll-behavior: none;
        }
        .overflow-y-auto {
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-y: contain;
            touch-action: pan-y;
        }
        input, textarea, select {
            user-select: text;
        }
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .pastel-shadow {
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.08), 0 8px 10px -6px rgba(99, 102, 241, 0.04);
        }
        .card-shadow {
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
        }
        /* Range slider styling */
        input[type=range] {
            -webkit-appearance: none;
            background: transparent;
        }
        input[type=range]::-webkit-slider-thumb {
            -webkit-appearance: none;
            height: 24px;
            width: 24px;
            border-radius: 50%;
            background: #4F46E5;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(79, 70, 229, 0.4);
            border: 3px solid #FFFFFF;
        }
        input[type=range]::-webkit-slider-runnable-track {
            height: 8px;
            border-radius: 4px;
            background: #E2E8F0;
        }
    </style>
</head>
<body class="h-full bg-slate-100 flex items-center justify-center p-0 sm:p-4 text-slate-800 antialiased overflow-hidden">

    <!-- Mobile Device Frame Container -->
    <div id="app" x-data="kintraMobileApp()" x-init="initApp()" class="w-full h-full sm:h-[844px] sm:max-w-[412px] sm:rounded-[40px] bg-slate-50 flex flex-col relative overflow-hidden sm:shadow-2xl sm:ring-1 sm:ring-slate-300">
        
        <!-- Top Status Bar Area -->
        <div class="pt-3 px-5 pb-2 flex items-center justify-between bg-white/80 backdrop-blur-md border-b border-slate-100 z-30">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-blue-600 to-indigo-500 text-white flex items-center justify-center shadow-sm shadow-blue-500/30">
                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                </div>
                <div>
                    <h1 class="text-xs font-bold text-slate-800 tracking-tight flex items-center gap-1.5">
                        <span>KINTRA</span>
                        <span class="px-1.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[9px] font-extrabold uppercase">BPS Android</span>
                    </h1>
                </div>
            </div>

            <!-- Server & Connection Indicator -->
            <div class="flex items-center gap-2">
                <button @click="openServerModal = true" class="px-2 py-1 rounded-full bg-slate-100 hover:bg-slate-200 border border-slate-200/80 text-[10px] font-semibold text-slate-600 flex items-center gap-1 transition">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isOnline ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                    <span x-text="serverLabel"></span>
                </button>
            </div>
        </div>

        <!-- Main Content Area (Scrollable) -->
        <div class="flex-1 overflow-y-auto hide-scrollbar pb-24 relative">
            
            <!-- VIEW: LOGIN -->
            <template x-if="currentView === 'login'">
                <div class="p-6 flex flex-col min-h-full justify-center">
                    
                    <!-- App Hero & Branding -->
                    <div class="text-center mb-8">
                        <div class="inline-flex items-center justify-center w-20 h-20 rounded-3xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-indigo-400 text-white shadow-xl shadow-blue-500/25 mb-4 ring-8 ring-blue-50/80">
                            <i data-lucide="clipboard-check" class="w-10 h-10"></i>
                        </div>
                        <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">KINTRA MOBILE</h2>
                        <p class="text-xs text-slate-500 mt-1 font-medium">Sistem Penilaian Kinerja Mitra & Pegawai BPS</p>
                        <div class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-700 text-[11px] font-semibold">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            <span>Login Organik BPS & Mitra Statistik</span>
                        </div>
                    </div>

                    <!-- Login Card -->
                    <div class="bg-white rounded-3xl p-6 shadow-xl shadow-indigo-100/50 border border-slate-100">
                        
                        <div class="mb-4">
                            <h3 class="text-base font-bold text-slate-900">Masuk ke Akun</h3>
                            <p class="text-xs text-slate-500">Gunakan akun BPS masing-masing</p>
                        </div>

                        <!-- Error Alert -->
                        <div x-show="errorMessage" class="mb-4 p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center gap-2" x-transition>
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 flex-shrink-0"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        <!-- Success Alert -->
                        <div x-show="successMessage" class="mb-4 p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2" x-transition>
                            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
                            <span x-text="successMessage"></span>
                        </div>

                        <form @submit.prevent="handleLogin()" class="space-y-4">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Email Akun BPS</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i data-lucide="mail" class="w-4 h-4"></i>
                                    </div>
                                    <input type="email" x-model="loginForm.email" required placeholder="nama@bps.go.id" 
                                           class="w-full pl-10 pr-4 py-2.5 rounded-2xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 text-xs transition outline-none text-slate-800 bg-slate-50/50 focus:bg-white">
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Password</label>
                                </div>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i data-lucide="lock" class="w-4 h-4"></i>
                                    </div>
                                    <input :type="showPassword ? 'text' : 'password'" x-model="loginForm.password" required placeholder="••••••••" 
                                           class="w-full pl-10 pr-10 py-2.5 rounded-2xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 text-xs transition outline-none text-slate-800 bg-slate-50/50 focus:bg-white">
                                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                                        <i :data-lucide="showPassword ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" x-model="loginForm.remember" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-[11px] text-slate-600 font-medium">Ingat Saya</span>
                                </label>
                                <button type="button" @click="openForgotPasswordModal = true" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800">
                                    Lupa Password?
                                </button>
                            </div>

                            <div class="pt-2">
                                <button type="submit" :disabled="isLoading" 
                                        class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-blue-600 via-indigo-600 to-indigo-700 hover:from-blue-700 hover:to-indigo-800 text-white font-bold text-xs shadow-lg shadow-indigo-500/25 flex items-center justify-center gap-2 transition disabled:opacity-50">
                                    <span x-show="!isLoading">Masuk ke Aplikasi</span>
                                    <span x-show="isLoading">Memproses...</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4" x-show="!isLoading"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                    <p class="text-center text-[10px] text-slate-400 mt-6 font-medium">
                        &copy; 2026 Badan Pusat Statistik &bull; KINTRA Android v1.0
                    </p>
                </div>
            </template>

            <!-- VIEW: ORGANIK PENILAIAN MITRA & FLAGS -->
            <template x-if="currentView === 'organik_evaluations'">
                <div class="p-4 space-y-4">
                    <!-- Organik Header -->
                    <div class="p-4 rounded-3xl bg-gradient-to-br from-blue-600 via-indigo-600 to-indigo-700 text-white shadow-lg relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-base border border-white/30">
                                    <span x-text="getInitials(currentUser.name)"></span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full bg-white/20 text-[9px] font-bold uppercase">Pegawai Organik BPS</span>
                                    </div>
                                    <h3 class="text-sm font-extrabold mt-0.5" x-text="currentUser.name"></h3>
                                    <p class="text-[10px] text-indigo-100" x-text="currentUser.position || 'Fungsional BPS'"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Selector -->
                    <div class="bg-white p-3.5 rounded-2xl border border-slate-100 card-shadow space-y-2.5">
                        <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Pilih Kegiatan Survei / Sensus</label>
                        <select x-model="selectedActivityId" @change="fetchOrganikMitras()" class="w-full text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            <template x-for="act in activities" :key="act.id">
                                <option :value="act.id" x-text="'[' + act.year + '] ' + act.name"></option>
                            </template>
                        </select>

                        <!-- Sub-filters: District & Role -->
                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                            <div>
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Kecamatan</label>
                                <select x-model="selectedOrganikDistrict" @change="filterOrganikMitras()" class="w-full text-[11px] font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 outline-none">
                                    <option value="">Semua Kec.</option>
                                    <template x-for="dist in organikDistrictsList" :key="dist">
                                        <option :value="dist" x-text="'Kec. ' + dist"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Peran Petugas</label>
                                <select x-model="selectedOrganikRole" @change="filterOrganikMitras()" class="w-full text-[11px] font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 outline-none">
                                    <option value="">Semua Peran</option>
                                    <option value="PML">👔 PML (Pengawas)</option>
                                    <option value="PPL">📋 PPL (Pendata)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Sub-filters: Flag & Reset -->
                        <div class="flex items-center gap-2 pt-1">
                            <div class="flex-1">
                                <select x-model="selectedOrganikFlag" @change="filterOrganikMitras()" class="w-full text-[11px] font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-xl px-2 py-1.5 outline-none">
                                    <option value="">Semua Status Flag</option>
                                    <option value="rekomendasi">🌟 Flag Rekomendasi</option>
                                    <option value="blacklist">⛔ Flag Blacklist</option>
                                </select>
                            </div>
                            <template x-if="selectedOrganikDistrict || selectedOrganikRole || selectedOrganikFlag || searchMitraQuery">
                                <button @click="resetOrganikFilters()" class="px-2.5 py-1.5 bg-slate-100 text-slate-600 rounded-xl text-[11px] font-bold flex items-center gap-1 flex-shrink-0">
                                    <i data-lucide="x" class="w-3 h-3"></i>
                                    <span>Reset</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Search Mitra -->
                    <div class="relative">
                        <input type="text" x-model="searchMitraQuery" @input="filterOrganikMitras()" placeholder="Cari nama mitra atau SOBAT ID..."
                               class="w-full pl-9 pr-4 py-2.5 rounded-2xl border border-slate-200 bg-white text-xs outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-3"></i>
                    </div>

                    <!-- Mitras List for Organic Evaluation -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Daftar Mitra (<span x-text="filteredOrganikMitrasList.length"></span> Petugas)
                            </h4>
                        </div>

                        <template x-for="mitra in filteredOrganikMitrasList" :key="mitra.id">
                            <div class="bg-white p-4 rounded-3xl border border-slate-200/80 card-shadow space-y-3">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-500 to-indigo-600 text-white font-bold flex items-center justify-center text-xs shadow-xs flex-shrink-0">
                                            <span x-text="getInitials(mitra.name)"></span>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <h4 class="text-xs font-bold text-slate-900" x-text="mitra.name"></h4>
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold"
                                                      :class="mitra.role_in_activity && mitra.role_in_activity.includes('PML') ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700'"
                                                      x-text="mitra.role_in_activity"></span>
                                            </div>
                                            <p class="text-[10px] text-slate-500" x-text="'ID: ' + (mitra.sobat_id || '-') + ' &bull; Kec. ' + (mitra.district || '-')"></p>
                                        </div>
                                    </div>

                                    <!-- Flag Badge -->
                                    <template x-if="mitra.is_blacklisted">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                                            ⛔ Blacklist
                                        </span>
                                    </template>
                                    <template x-if="mitra.is_recommended && !mitra.is_blacklisted">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            🌟 Rekomendasi
                                        </span>
                                    </template>
                                    <template x-if="!mitra.is_recommended && !mitra.is_blacklisted">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-medium bg-slate-100 text-slate-600">
                                            📋 Standar
                                        </span>
                                    </template>
                                </div>

                                <div class="flex items-center justify-between text-[11px] bg-slate-50 p-2.5 rounded-2xl">
                                    <span class="text-slate-500">Penilaian Anda:</span>
                                    <template x-if="mitra.my_score">
                                        <span class="font-extrabold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-200" x-text="'Skor: ' + Number(mitra.my_score).toFixed(2)"></span>
                                    </template>
                                    <template x-if="!mitra.my_score">
                                        <span class="text-amber-600 font-semibold text-[10px]">Belum Dinilai</span>
                                    </template>
                                </div>

                                <button @click="openOrganikEvaluationModal(mitra)" 
                                        class="w-full py-2.5 px-3 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-500/20 flex items-center justify-center gap-1.5 transition">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    <span x-text="mitra.has_evaluated_by_me ? 'Ubah Penilaian & Flag' : 'Beri Nilai & Flag Mitra'"></span>
                                </button>
                            </div>
                        </template>

                        <div x-show="filteredOrganikMitrasList.length === 0" class="p-8 text-center bg-white rounded-3xl border border-dashed border-slate-200">
                            <p class="text-xs text-slate-500 font-semibold">Tidak ada mitra ditemukan.</p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- VIEW: PEGAWAI ORGANIK BPS DIRECTORY -->
            <template x-if="currentView === 'organic_directory'">
                <div class="p-4 space-y-4">
                    <div class="p-4 rounded-3xl bg-gradient-to-br from-indigo-700 via-indigo-800 to-slate-900 text-white shadow-lg">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center">
                                <i data-lucide="user-check" class="w-5 h-5 text-white"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold">Data Pegawai Organik BPS</h3>
                                <p class="text-[10px] text-indigo-200">Daftar staf dan fungsional penilai internal</p>
                            </div>
                        </div>
                    </div>

                    <!-- Search Pegawai -->
                    <div class="relative">
                        <input type="text" x-model="searchOrganikQuery" @input="filterOrganicStaff()" placeholder="Cari nama atau NIP pegawai..."
                               class="w-full pl-9 pr-4 py-2.5 rounded-2xl border border-slate-200 bg-white text-xs outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-3"></i>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="staff in filteredOrganicStaffList" :key="staff.id">
                            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 card-shadow flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center text-xs flex-shrink-0">
                                    <span x-text="getInitials(staff.name)"></span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-1">
                                        <h4 class="text-xs font-bold text-slate-900 truncate" x-text="staff.name"></h4>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-100 text-indigo-700" x-text="staff.role === 'admin' ? 'Admin' : 'Organik'"></span>
                                    </div>
                                    <p class="text-[10px] font-mono text-indigo-600 mt-0.5" x-text="staff.nip ? 'NIP. ' + staff.nip : 'NIP belum diisi'"></p>
                                    <p class="text-[10px] text-slate-500 mt-0.5" x-text="staff.position || 'Pegawai Organik BPS'"></p>
                                    <div class="flex items-center gap-2 mt-1 text-[10px] text-slate-400">
                                        <span class="truncate" x-text="staff.email"></span>
                                        <span x-show="staff.phone" x-text="'&bull; ' + staff.phone"></span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="filteredOrganicStaffList.length === 0" class="p-8 text-center bg-white rounded-3xl border border-dashed border-slate-200">
                            <p class="text-xs text-slate-500 font-semibold">Tidak ada pegawai ditemukan.</p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- VIEW: MITRA DASHBOARD -->
            <template x-if="currentView === 'mitra_dashboard'">
                <div class="p-4 space-y-4">
                    
                    <!-- Officer Profile Card (Pastel Gradient) -->
                    <div class="p-4 rounded-3xl bg-gradient-to-br from-indigo-500 via-indigo-600 to-blue-600 text-white shadow-lg shadow-indigo-500/20 relative overflow-hidden">
                        <div class="absolute -right-6 -bottom-6 w-32 h-32 rounded-full bg-white/10 blur-xl"></div>
                        <div class="flex items-center justify-between relative z-10">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-base border border-white/30">
                                    <span x-text="getInitials(currentUser.name)"></span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full bg-white/25 text-[10px] font-extrabold uppercase tracking-wide">Mitra Lapangan</span>
                                        <span x-show="currentOfficer && currentOfficer.is_blacklisted" class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[9px] font-bold">Blacklist</span>
                                    </div>
                                    <h3 class="text-sm font-extrabold mt-0.5 leading-tight" x-text="currentUser.name"></h3>
                                    <p class="text-[11px] text-indigo-100 font-medium" x-text="currentUser.district ? (currentUser.district + ', ' + (currentUser.village || '')) : currentUser.email"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Survey Activity Selector -->
                    <div class="bg-white p-3.5 rounded-2xl border border-slate-100 card-shadow space-y-2.5">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-indigo-600"></i>
                                <span>Kegiatan Sensus / Survei</span>
                            </label>
                            <!-- Year selector -->
                            <select x-model="selectedYear" @change="fetchMitraDashboard()" class="text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 rounded-xl px-2.5 py-1 outline-none">
                                <template x-for="yr in years" :key="yr">
                                    <option :value="yr" x-text="'Tahun ' + yr"></option>
                                </template>
                            </select>
                        </div>
                        
                        <!-- Activity Dropdown -->
                        <select x-model="selectedActivityId" @change="fetchMitraDashboard()" class="w-full text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:border-indigo-500">
                            <template x-for="act in activities" :key="act.id">
                                <option :value="act.id" x-text="act.name + (act.is_active ? ' (Aktif)' : '')"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Evaluation Progress Banner -->
                    <div class="p-4 rounded-3xl bg-gradient-to-r from-blue-50 via-indigo-50/60 to-purple-50/50 border border-indigo-100/80">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shadow-sm shadow-indigo-500/30">
                                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800">Progres Penilaian Tim</h4>
                                    <p class="text-[10px] text-slate-500" x-text="dashboardData.completed_count + ' dari ' + dashboardData.total_count + ' Petugas Dinilai'"></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-extrabold text-indigo-600" x-text="dashboardData.progress_percentage + '%'"></span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="w-full h-2.5 bg-indigo-100 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full transition-all duration-500" 
                                 :style="'width: ' + dashboardData.progress_percentage + '%'"></div>
                        </div>
                    </div>

                    <!-- Filter Tabs for Tasks -->
                    <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-2xl border border-slate-200/80">
                        <button @click="taskFilter = 'all'" :class="taskFilter === 'all' ? 'bg-white text-indigo-700 shadow-sm font-bold' : 'text-slate-600 font-medium'" class="flex-1 py-1.5 rounded-xl text-[11px] transition text-center">
                            Semua (<span x-text="dashboardData.tasks ? dashboardData.tasks.length : 0"></span>)
                        </button>
                        <button @click="taskFilter = 'pending'" :class="taskFilter === 'pending' ? 'bg-white text-amber-700 shadow-sm font-bold' : 'text-slate-600 font-medium'" class="flex-1 py-1.5 rounded-xl text-[11px] transition text-center">
                            Belum (<span x-text="dashboardData.tasks ? dashboardData.tasks.filter(t => !t.is_completed).length : 0"></span>)
                        </button>
                        <button @click="taskFilter = 'completed'" :class="taskFilter === 'completed' ? 'bg-white text-emerald-700 shadow-sm font-bold' : 'text-slate-600 font-medium'" class="flex-1 py-1.5 rounded-xl text-[11px] transition text-center">
                            Selesai (<span x-text="dashboardData.tasks ? dashboardData.tasks.filter(t => t.is_completed).length : 0"></span>)
                        </button>
                    </div>

                    <!-- Evaluation Tasks List -->
                    <div class="space-y-3">
                        <template x-for="task in filteredTasks()" :key="task.target_officer_id + '_' + task.evaluation_type">
                            <div class="bg-white p-4 rounded-3xl border border-slate-200/80 card-shadow space-y-3 transition hover:border-indigo-300">
                                
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-2xl flex items-center justify-center font-bold text-xs"
                                             :class="task.is_completed ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700'">
                                            <span x-text="getInitials(task.target_officer_name)"></span>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-slate-900" x-text="task.target_officer_name"></h4>
                                            <p class="text-[10px] text-slate-500 font-medium" x-text="task.team_name + (task.district ? ' &bull; ' + task.district : '')"></p>
                                        </div>
                                    </div>

                                    <!-- Status Pill -->
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="task.is_completed ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'">
                                        <span x-text="task.is_completed ? 'Selesai' : 'Belum'"></span>
                                    </span>
                                </div>

                                <!-- Relation Badge -->
                                <div class="p-2 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-[11px]">
                                    <span class="font-medium text-slate-600" x-text="task.relation_type"></span>
                                    <template x-if="task.is_completed && task.average_score">
                                        <span class="font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100" x-text="'Skor: ' + task.average_score"></span>
                                    </template>
                                </div>

                                <!-- Action Button -->
                                <button @click="openEvaluationForm(task)" 
                                        class="w-full py-2.5 px-3 rounded-2xl font-bold text-xs flex items-center justify-center gap-2 transition"
                                        :class="task.is_completed ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white shadow-md shadow-indigo-500/20'">
                                    <i :data-lucide="task.is_completed ? 'edit-3' : 'star'" class="w-3.5 h-3.5"></i>
                                    <span x-text="task.is_completed ? 'Ubah Nilai Penilaian' : 'Beri Penilaian Sekarang'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Empty State -->
                        <div x-show="filteredTasks().length === 0" class="p-8 text-center bg-white rounded-3xl border border-dashed border-slate-200">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-2">
                                <i data-lucide="check-check" class="w-6 h-6"></i>
                            </div>
                            <h4 class="text-xs font-bold text-slate-800">Tidak Ada Tugas Penilaian</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">Semua penilaian telah selesai atau belum ada pembagian tim di kegiatan ini.</p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- VIEW: ADMIN RECAP DASHBOARD -->
            <template x-if="currentView === 'admin_dashboard'">
                <div class="p-4 space-y-4">
                    <!-- Admin Header Card -->
                    <div class="p-4 rounded-3xl bg-gradient-to-br from-indigo-700 via-indigo-800 to-slate-900 text-white shadow-lg relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-extrabold text-base border border-white/30">
                                    <span>BPS</span>
                                </div>
                                <div>
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-500/40 border border-indigo-400/30 text-[10px] font-extrabold uppercase">Rekap & Monitoring</span>
                                    <h3 class="text-sm font-extrabold mt-0.5" x-text="currentUser.name"></h3>
                                    <p class="text-[11px] text-indigo-200" x-text="currentUser.email"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics Matrix (Pastel Cards) -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="p-3.5 rounded-2xl bg-pastel-blue border border-blue-200/60">
                            <span class="text-[10px] font-bold text-blue-800 uppercase tracking-wider">Kegiatan Sensus</span>
                            <h4 class="text-lg font-extrabold text-blue-900 mt-1" x-text="adminDashboardData.activities_count || 0"></h4>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-pastel-mint border border-emerald-200/60">
                            <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">Total Mitra</span>
                            <h4 class="text-lg font-extrabold text-emerald-900 mt-1" x-text="adminDashboardData.officers_count || 0"></h4>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-pastel-purple border border-indigo-200/60">
                            <span class="text-[10px] font-bold text-indigo-800 uppercase tracking-wider">Pegawai Organik</span>
                            <h4 class="text-lg font-extrabold text-indigo-900 mt-1" x-text="adminDashboardData.organik_count || 0"></h4>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-pastel-rose border border-rose-200/60">
                            <span class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Flag Blacklist</span>
                            <h4 class="text-lg font-extrabold text-rose-900 mt-1" x-text="adminDashboardData.blacklisted_count || 0"></h4>
                        </div>
                    </div>

                    <!-- Activity Selector for Recap -->
                    <div class="bg-white p-3.5 rounded-2xl border border-slate-100 card-shadow space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Pilih Kegiatan untuk Rekap</label>
                        </div>
                        <select x-model="selectedActivityId" @change="fetchAdminRecap()" class="w-full text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            <template x-for="act in activities" :key="act.id">
                                <option :value="act.id" x-text="act.name + ' (' + act.year + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Recap List -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Peringkat & Nilai Petugas</h4>
                        
                        <template x-for="item in adminRecapList" :key="item.officer_id">
                            <div class="bg-white p-4 rounded-3xl border border-slate-200/80 card-shadow space-y-2.5">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-700 font-extrabold text-xs flex items-center justify-center" x-text="'#' + item.rank"></div>
                                        <div>
                                            <h5 class="text-xs font-bold text-slate-900" x-text="item.officer_name"></h5>
                                            <p class="text-[10px] text-slate-500" x-text="item.role + ' &bull; ' + (item.district || 'BPS')"></p>
                                        </div>
                                    </div>
                                    <template x-if="item.is_blacklisted">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200">
                                            ⛔ Blacklist
                                        </span>
                                    </template>
                                    <template x-if="item.is_recommended && !item.is_blacklisted">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700 border border-emerald-200">
                                            🌟 Rekomendasi
                                        </span>
                                    </template>
                                    <template x-if="!item.is_recommended && !item.is_blacklisted">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200"
                                              x-text="item.final_score ? 'Skor ' + item.final_score : 'Belum Selesai'">
                                        </span>
                                    </template>
                                </div>

                                <div class="grid grid-cols-2 gap-2 text-[10px] bg-slate-50 p-2 rounded-xl">
                                    <div>
                                        <span class="text-slate-400">Nilai Tim:</span>
                                        <strong class="text-slate-700 ml-1" x-text="item.team_score !== null ? item.team_score : '-'"></strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Review Organik:</span>
                                        <strong class="text-slate-700 ml-1" x-text="item.organik_score !== null ? item.organik_score : '-'"></strong>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- VIEW: MY SCORES (NILAI SAYA - MITRA) -->
            <template x-if="currentView === 'my_scores'">
                <div class="p-4 space-y-4">
                    
                    <!-- Score Header Selector -->
                    <div class="bg-white p-3.5 rounded-2xl border border-slate-100 card-shadow space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kegiatan Sensus</label>
                            <select x-model="selectedYear" @change="fetchMyScores()" class="text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-100 rounded-xl px-2.5 py-1 outline-none">
                                <template x-for="yr in years" :key="yr">
                                    <option :value="yr" x-text="'Tahun ' + yr"></option>
                                </template>
                            </select>
                        </div>
                        <select x-model="selectedActivityId" @change="fetchMyScores()" class="w-full text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            <template x-for="act in activities" :key="act.id">
                                <option :value="act.id" x-text="act.name"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Score Publication Notice -->
                    <div x-show="!myScoresData.is_published" class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-medium flex items-center gap-2.5">
                        <i data-lucide="clock" class="w-4 h-4 text-amber-600 flex-shrink-0"></i>
                        <span>Nilai akhir kegiatan ini masih dalam proses peninjauan Organik BPS dan belum dipublikasikan secara final.</span>
                    </div>

                    <!-- Composite Final Score Card -->
                    <div class="p-6 rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-blue-700 text-white text-center shadow-xl shadow-indigo-500/25 relative overflow-hidden">
                        <span class="px-3 py-1 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider backdrop-blur-sm">
                            Nilai Kinerja Diterima
                        </span>
                        
                        <div class="my-4">
                            <h2 class="text-4xl font-extrabold tracking-tight" x-text="myScoresData.final_composite_score ? myScoresData.final_composite_score : '-'"></h2>
                            <p class="text-xs font-semibold text-indigo-100 mt-1" x-text="getScoreLabel(myScoresData.final_composite_score)"></p>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-3 border-t border-white/20 text-xs">
                            <div class="bg-white/10 p-2 rounded-2xl">
                                <span class="text-[10px] text-indigo-200">Rata-rata Tim</span>
                                <p class="font-bold text-sm" x-text="myScoresData.team_average_score ? myScoresData.team_average_score : '-'"></p>
                            </div>
                            <div class="bg-white/10 p-2 rounded-2xl">
                                <span class="text-[10px] text-indigo-200">Review Organik</span>
                                <p class="font-bold text-sm" x-text="myScoresData.organik_average_score ? myScoresData.organik_average_score : '-'"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Criteria Breakdown (C1 to C5) -->
                    <div class="bg-white p-4 rounded-3xl border border-slate-200/80 card-shadow space-y-3">
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rincian Nilai per Kriteria</h4>

                        <template x-for="(val, key) in myScoresData.criteria_averages" :key="key">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-700" x-text="getCriteriaName(key)"></span>
                                    <span class="font-extrabold text-indigo-600" x-text="val > 0 ? val : '-'"></span>
                                </div>
                                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-500"
                                         :class="val >= 90 ? 'bg-emerald-500' : (val >= 80 ? 'bg-indigo-500' : 'bg-amber-500')"
                                         :style="'width: ' + (val > 0 ? val : 0) + '%'"></div>
                                </div>
                            </div>
                        </template>
                    </div>

                </div>
            </template>

            <!-- VIEW: PROFILE & SETTINGS -->
            <template x-if="currentView === 'profile'">
                <div class="p-4 space-y-4">
                    
                    <!-- Profile Header Card -->
                    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 card-shadow text-center space-y-2">
                        <div class="w-16 h-16 rounded-3xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-extrabold text-xl flex items-center justify-center mx-auto shadow-lg shadow-indigo-500/20">
                            <span x-text="getInitials(currentUser.name)"></span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900" x-text="currentUser.name"></h3>
                        <p class="text-xs text-slate-500 font-medium" x-text="currentUser.email"></p>
                        <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide"
                              :class="isOrganikUser() ? 'bg-indigo-100 text-indigo-700 border border-indigo-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200'"
                              x-text="isOrganikUser() ? 'Pegawai Organik BPS' : 'Mitra Statistik BPS'"></span>
                    </div>

                    <!-- Update Profile Form -->
                    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 card-shadow space-y-3">
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Perbarui Informasi</h4>
                        
                        <form @submit.prevent="handleUpdateProfile()" class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Nama Lengkap</label>
                                <input type="text" x-model="profileForm.name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:bg-white focus:border-indigo-500">
                            </div>
                            <div x-show="isOrganikUser()">
                                <label class="block font-bold text-slate-600 mb-1">NIP (18 Digit)</label>
                                <input type="text" x-model="profileForm.nip" placeholder="19xxxxxxxxxxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:bg-white focus:border-indigo-500">
                            </div>
                            <div x-show="isOrganikUser()">
                                <label class="block font-bold text-slate-600 mb-1">Jabatan / Tim Kerja</label>
                                <input type="text" x-model="profileForm.position" placeholder="Contoh: Statistisi Ahli Pertama" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:bg-white focus:border-indigo-500">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Nomor HP / WhatsApp</label>
                                <input type="text" x-model="profileForm.phone" placeholder="0812xxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:bg-white focus:border-indigo-500">
                            </div>

                            <hr class="border-slate-100 my-2">

                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Password Baru (Opsional)</label>
                                <input type="password" x-model="profileForm.new_password" placeholder="Kosongkan jika tidak diubah" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:bg-white focus:border-indigo-500">
                            </div>

                            <button type="submit" :disabled="isLoading" class="w-full py-2.5 px-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition disabled:opacity-50">
                                Simpan Perubahan Profil
                            </button>
                        </form>
                    </div>

                    <!-- Server Settings & Logout -->
                    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 card-shadow space-y-2.5">
                        <button @click="openServerModal = true" class="w-full py-2.5 px-3 rounded-2xl bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 flex items-center justify-between transition">
                            <div class="flex items-center gap-2">
                                <i data-lucide="server" class="w-4 h-4 text-slate-500"></i>
                                <span>Pengaturan Server API</span>
                            </div>
                            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                        </button>

                        <button @click="handleLogout()" class="w-full py-2.5 px-3 rounded-2xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 flex items-center justify-center gap-2 transition">
                            <i data-lucide="log-out" class="w-4 h-4 text-rose-600"></i>
                            <span>Keluar dari Aplikasi</span>
                        </button>
                    </div>
                </div>
            </template>

        </div>

        <!-- BOTTOM NAVIGATION BAR (PASTEL DOCK) -->
        <template x-if="currentView !== 'login'">
            <div class="absolute bottom-3 left-3 right-3 h-16 glass-panel rounded-3xl border border-slate-200/80 pastel-shadow flex items-center justify-around px-2 z-30">
                
                <!-- ORGANIK / ADMIN TABS -->
                <template x-if="isOrganikUser()">
                    <div class="flex items-center justify-around w-full">
                        <!-- Tab: Penilaian Mitra -->
                        <button @click="currentView = 'organik_evaluations'; fetchOrganikMitras()" 
                                :class="currentView === 'organik_evaluations' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Nilai Mitra</span>
                            <span x-show="currentView === 'organik_evaluations'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>

                        <!-- Tab: Rekap BPS -->
                        <button @click="currentView = 'admin_dashboard'; fetchAdminRecap()" 
                                :class="currentView === 'admin_dashboard' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="award" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Rekap</span>
                            <span x-show="currentView === 'admin_dashboard'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>

                        <!-- Tab: Pegawai Organik -->
                        <button @click="currentView = 'organic_directory'; fetchOrganicStaff()" 
                                :class="currentView === 'organic_directory' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="users" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Organik</span>
                            <span x-show="currentView === 'organic_directory'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>

                        <!-- Tab: Profile -->
                        <button @click="currentView = 'profile'" 
                                :class="currentView === 'profile' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="user" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Akun</span>
                            <span x-show="currentView === 'profile'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>
                    </div>
                </template>

                <!-- MITRA TABS -->
                <template x-if="!isOrganikUser()">
                    <div class="flex items-center justify-around w-full">
                        <!-- Tab 1: Tugas Penilaian Tim -->
                        <button @click="currentView = 'mitra_dashboard'; fetchMitraDashboard()" 
                                :class="currentView === 'mitra_dashboard' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="layout-grid" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Tugas Nilai</span>
                            <span x-show="currentView === 'mitra_dashboard'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>

                        <!-- Tab 2: My Scores -->
                        <button @click="currentView = 'my_scores'; fetchMyScores()" 
                                :class="currentView === 'my_scores' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="award" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Nilai Saya</span>
                            <span x-show="currentView === 'my_scores'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>

                        <!-- Tab 3: Profile -->
                        <button @click="currentView = 'profile'" 
                                :class="currentView === 'profile' ? 'text-indigo-600 font-bold' : 'text-slate-400 font-medium'"
                                class="flex flex-col items-center justify-center flex-1 py-1 transition relative">
                            <i data-lucide="user" class="w-5 h-5"></i>
                            <span class="text-[10px] mt-0.5">Akun</span>
                            <span x-show="currentView === 'profile'" class="w-1.5 h-1.5 rounded-full bg-indigo-600 mt-0.5"></span>
                        </button>
                    </div>
                </template>

            </div>
        </template>

        <!-- MODAL / BOTTOM SHEET: ORGANIK EVALUATION & FLAG FORM -->
        <div x-show="openOrganikModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4" x-transition>
            <div @click.away="openOrganikModal = false" class="w-full max-h-[92vh] sm:max-w-[412px] bg-white rounded-t-[36px] sm:rounded-[36px] p-5 overflow-y-auto hide-scrollbar flex flex-col space-y-4 shadow-2xl">
                
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <span class="text-[10px] font-bold text-indigo-600 uppercase tracking-wider">Review Organik BPS</span>
                        <h3 class="text-sm font-extrabold text-slate-900" x-text="'Penilaian: ' + (activeOrganikMitra.name || '')"></h3>
                    </div>
                    <button @click="openOrganikModal = false" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Live Average Gauge Card -->
                <div class="p-4 rounded-3xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-between shadow-lg shadow-indigo-500/20">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-100">Nilai Rata-rata</span>
                        <h4 class="text-2xl font-extrabold" x-text="calculateAverage()"></h4>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/20 backdrop-blur-sm" x-text="getScoreLabel(calculateAverage())"></span>
                </div>

                <!-- FLAG SELECTION SECTION (Rekomendasi Baik, Blacklist, Netral) -->
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                    <label class="text-[11px] font-bold text-slate-700 uppercase tracking-wider block">Status Flag Kinerja BPS</label>
                    <div class="grid grid-cols-3 gap-1.5 text-center">
                        <!-- Flag Rekomendasi Baik -->
                        <button type="button" @click="organikFlagType = 'rekomendasi_baik'"
                                :class="organikFlagType === 'rekomendasi_baik' ? 'bg-emerald-600 text-white font-bold ring-2 ring-emerald-300' : 'bg-white text-slate-700 border border-slate-200'"
                                class="p-2 rounded-xl text-[10px] transition flex flex-col items-center gap-1">
                            <span>🌟 Rekomendasi</span>
                        </button>
                        <!-- Flag Netral -->
                        <button type="button" @click="organikFlagType = 'netral'"
                                :class="organikFlagType === 'netral' ? 'bg-blue-600 text-white font-bold ring-2 ring-blue-300' : 'bg-white text-slate-700 border border-slate-200'"
                                class="p-2 rounded-xl text-[10px] transition flex flex-col items-center gap-1">
                            <span>📋 Netral</span>
                        </button>
                        <!-- Flag Blacklist -->
                        <button type="button" @click="organikFlagType = 'blacklist'"
                                :class="organikFlagType === 'blacklist' ? 'bg-rose-600 text-white font-bold ring-2 ring-rose-300' : 'bg-white text-slate-700 border border-slate-200'"
                                class="p-2 rounded-xl text-[10px] transition flex flex-col items-center gap-1">
                            <span>⛔ Blacklist</span>
                        </button>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 mb-1" x-text="organikFlagType === 'rekomendasi_baik' ? 'Alasan Rekomendasi Prioritas:' : (organikFlagType === 'blacklist' ? 'Alasan Blacklist:' : 'Catatan Tambahan Flag (Opsional):')"></label>
                        <input type="text" x-model="organikReasonNote" placeholder="Catatan khusus status..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white outline-none">
                    </div>
                </div>

                <!-- 5 Assessment Criteria (C1 to C5) -->
                <div class="space-y-3.5">
                    <template x-for="c in [1, 2, 3, 4, 5]" :key="c">
                        <div class="bg-slate-50/80 p-3.5 rounded-2xl border border-slate-200/80 space-y-2">
                            <div class="flex items-start justify-between">
                                <div>
                                    <span class="text-[10px] font-bold text-indigo-600 uppercase tracking-wide" x-text="'Kriteria C' + c"></span>
                                    <h5 class="text-xs font-bold text-slate-800" x-text="getCriteriaTitle(c)"></h5>
                                </div>
                                <span class="px-2 py-0.5 rounded-lg text-xs font-extrabold text-indigo-700 bg-indigo-100 border border-indigo-200" x-text="evalScores['c' + c]"></span>
                            </div>

                            <!-- Range Slider -->
                            <div class="space-y-1">
                                <input type="range" min="70" max="100" step="1" x-model="evalScores['c' + c]" class="w-full">
                                <div class="flex justify-between text-[9px] font-bold text-slate-400">
                                    <span>70 (Min)</span>
                                    <span>85 (Baik)</span>
                                    <span>100 (Maks)</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Comments Area -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Hasil Uji Petik / Evaluasi (Wajib)</label>
                    <textarea x-model="evalComments" rows="3" placeholder="Tuliskan catatan konfirmasi dan hasil pengawasan..." 
                              class="w-full p-3 rounded-2xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:border-indigo-500 outline-none"></textarea>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button @click="submitOrganikEvaluation()" :disabled="isLoading" 
                            class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-500/25 flex items-center justify-center gap-2 transition disabled:opacity-50">
                        <span x-show="!isLoading">Simpan Penilaian & Flag Organik</span>
                        <span x-show="isLoading">Menyimpan...</span>
                        <i data-lucide="check" class="w-4 h-4" x-show="!isLoading"></i>
                    </button>
                </div>

            </div>
        </div>

        <!-- MODAL / BOTTOM SHEET: MITRA EVALUATION FORM -->
        <div x-show="openEvaluationModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4" x-transition>
            <div @click.away="openEvaluationModal = false" class="w-full max-h-[92vh] sm:max-w-[412px] bg-white rounded-t-[36px] sm:rounded-[36px] p-5 overflow-y-auto hide-scrollbar flex flex-col space-y-4 shadow-2xl">
                
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <span class="text-[10px] font-bold text-indigo-600 uppercase tracking-wider" x-text="activeEvaluationTask.relation_type"></span>
                        <h3 class="text-sm font-extrabold text-slate-900" x-text="'Penilaian: ' + activeEvaluationTask.target_officer_name"></h3>
                    </div>
                    <button @click="openEvaluationModal = false" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Live Average Gauge Card -->
                <div class="p-4 rounded-3xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-between shadow-lg shadow-indigo-500/20">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-100">Nilai Rata-rata</span>
                        <h4 class="text-2xl font-extrabold" x-text="calculateAverage()"></h4>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/20 backdrop-blur-sm" x-text="getScoreLabel(calculateAverage())"></span>
                </div>

                <!-- 5 Assessment Criteria (C1 to C5) -->
                <div class="space-y-4">
                    <template x-for="c in [1, 2, 3, 4, 5]" :key="c">
                        <div class="bg-slate-50/80 p-4 rounded-3xl border border-slate-200/80 space-y-2.5">
                            <div class="flex items-start justify-between">
                                <div>
                                    <span class="text-[10px] font-bold text-indigo-600 uppercase tracking-wide" x-text="'Kriteria C' + c"></span>
                                    <h5 class="text-xs font-bold text-slate-800" x-text="getCriteriaTitle(c)"></h5>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl text-xs font-extrabold text-indigo-700 bg-indigo-100 border border-indigo-200" x-text="evalScores['c' + c]"></span>
                            </div>

                            <!-- Rubric Guidance -->
                            <p class="text-[10px] text-slate-500 bg-white p-2 rounded-xl border border-slate-100 leading-relaxed" x-text="getCriteriaRubric(c)"></p>

                            <!-- Range Slider -->
                            <div class="space-y-1">
                                <input type="range" min="70" max="100" step="1" x-model="evalScores['c' + c]" class="w-full">
                                <div class="flex justify-between text-[9px] font-bold text-slate-400">
                                    <span>70 (Min)</span>
                                    <span>85 (Baik)</span>
                                    <span>100 (Maks)</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Comments Area -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Alasan Evaluasi (Wajib)</label>
                    <textarea x-model="evalComments" rows="3" placeholder="Tuliskan catatan apresiasi, kelebihan, atau hal yang perlu ditingkatkan..." 
                              class="w-full p-3 rounded-2xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:border-indigo-500 outline-none"></textarea>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button @click="submitEvaluation()" :disabled="isLoading" 
                            class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-500/25 flex items-center justify-center gap-2 transition disabled:opacity-50">
                        <span x-show="!isLoading">Simpan & Kirim Penilaian</span>
                        <span x-show="isLoading">Menyimpan...</span>
                        <i data-lucide="check" class="w-4 h-4" x-show="!isLoading"></i>
                    </button>
                </div>

            </div>
        </div>

        <!-- MODAL: SERVER SETTINGS -->
        <div x-show="openServerModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div @click.away="openServerModal = false" class="w-full max-w-[360px] bg-white rounded-3xl p-5 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="server" class="w-4 h-4 text-indigo-600"></i>
                        <span>Koneksi Server API</span>
                    </h3>
                    <button @click="openServerModal = false" class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <p class="text-[11px] text-slate-500">Pilih atau tentukan alamat backend server Laravel KINTRA:</p>

                <div class="space-y-2">
                    <button @click="setServerUrl('https://bps3307.me/kintra')" class="w-full p-2.5 rounded-xl text-left text-xs font-semibold bg-slate-50 hover:bg-indigo-50 border border-slate-200 flex items-center justify-between">
                        <span>Hostinger (bps3307.me/kintra)</span>
                        <span class="text-[10px] text-emerald-600 font-bold">Produksi</span>
                    </button>
                    <button @click="setServerUrl('http://localhost/kintra')" class="w-full p-2.5 rounded-xl text-left text-xs font-semibold bg-slate-50 hover:bg-indigo-50 border border-slate-200 flex items-center justify-between">
                        <span>Lokal Laragon (localhost/kintra)</span>
                        <span class="text-[10px] text-indigo-600">Lokal</span>
                    </button>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-600 mb-1">Custom API URL:</label>
                    <input type="text" x-model="customApiUrl" placeholder="https://bps3307.me/kintra" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs bg-slate-50 outline-none">
                </div>

                <button @click="saveCustomServerUrl()" class="w-full py-2.5 rounded-2xl bg-indigo-600 text-white font-bold text-xs shadow-md">
                    Terapkan Server URL
                </button>
            </div>
        </div>

        <!-- MODAL: FORGOT PASSWORD -->
        <div x-show="openForgotPasswordModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-transition>
            <div @click.away="openForgotPasswordModal = false" class="w-full max-w-[360px] bg-white rounded-3xl p-5 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Reset Password Mandiri</h3>
                    <button @click="openForgotPasswordModal = false" class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <form @submit.prevent="handleForgotPassword()" class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Email Terdaftar</label>
                        <input type="email" x-model="forgotForm.email" required placeholder="nama@bps.go.id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Nomor HP Terdaftar</label>
                        <input type="text" x-model="forgotForm.phone" required placeholder="08xxxxxxxx" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Password Baru</label>
                        <input type="password" x-model="forgotForm.password" required minlength="6" placeholder="Min. 6 karakter" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 outline-none">
                    </div>
                    <button type="submit" :disabled="isLoading" class="w-full py-2.5 rounded-2xl bg-indigo-600 text-white font-bold text-xs shadow-md">
                        Simpan Password Baru
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- Application Script Logic -->
    <script>
        function kintraMobileApp() {
            return {
                currentView: 'login', // 'login', 'organik_evaluations', 'organic_directory', 'admin_dashboard', 'mitra_dashboard', 'my_scores', 'profile'
                apiBaseUrl: localStorage.getItem('kintra_api_url') || (
                    window.location.origin && window.location.origin.startsWith('http')
                        ? (window.location.pathname.startsWith('/kintra') ? window.location.origin + '/kintra' : window.location.origin)
                        : 'https://bps3307.me/kintra'
                ),
                authToken: localStorage.getItem('kintra_token') || '',
                currentUser: JSON.parse(localStorage.getItem('kintra_user') || '{}'),
                currentOfficer: JSON.parse(localStorage.getItem('kintra_officer') || '{}'),
                
                isOnline: true,
                isLoading: false,
                errorMessage: '',
                successMessage: '',
                showPassword: false,
                
                // Modals
                openEvaluationModal: false,
                openOrganikModal: false,
                openServerModal: false,
                openForgotPasswordModal: false,
                
                // Login & Forms
                loginForm: { email: '', password: '', remember: true },
                forgotForm: { email: '', phone: '', password: '' },
                profileForm: { name: '', nip: '', position: '', phone: '', district: '', village: '', new_password: '' },
                customApiUrl: '',
                
                // Dashboard & Activities State
                years: [2026],
                selectedYear: 2026,
                activities: [],
                selectedActivityId: null,
                currentActivity: null,
                
                // Tasks (Mitra)
                dashboardData: { tasks: [], completed_count: 0, total_count: 0, progress_percentage: 0 },
                taskFilter: 'all',
                
                // Evaluation Form
                activeEvaluationTask: {},
                activeOrganikMitra: {},
                organikFlagType: 'netral', // 'netral', 'rekomendasi_baik', 'blacklist'
                organikReasonNote: '',
                evalScores: { c1: 85, c2: 85, c3: 85, c4: 85, c5: 85 },
                evalComments: '',
                
                // My Scores
                myScoresData: { criteria_averages: {}, final_composite_score: null, is_published: false },
                
                // Admin & Organik Lists
                adminDashboardData: {},
                adminRecapList: [],
                organikMitrasList: [],
                filteredOrganikMitrasList: [],
                organikDistrictsList: [],
                selectedOrganikDistrict: '',
                selectedOrganikRole: '',
                selectedOrganikFlag: '',
                searchMitraQuery: '',
                organicStaffList: [],
                filteredOrganicStaffList: [],
                searchOrganikQuery: '',

                get serverLabel() {
                    try {
                        const url = new URL(this.apiBaseUrl);
                        return url.hostname;
                    } catch {
                        return 'Local';
                    }
                },

                isOrganikUser() {
                    return this.currentUser && (this.currentUser.role === 'admin' || this.currentUser.role === 'organik');
                },

                initApp() {
                    this.customApiUrl = this.apiBaseUrl;
                    if (this.authToken && this.currentUser.id) {
                        this.profileForm = {
                            name: this.currentUser.name || '',
                            nip: this.currentUser.nip || '',
                            position: this.currentUser.position || '',
                            phone: this.currentUser.phone || '',
                            district: this.currentUser.district || '',
                            village: this.currentUser.village || '',
                            new_password: '',
                        };
                        if (this.isOrganikUser()) {
                            this.currentView = 'organik_evaluations';
                            this.loadOrganikInitialData();
                        } else {
                            this.currentView = 'mitra_dashboard';
                            this.fetchMitraDashboard();
                        }
                    }
                    this.$nextTick(() => {
                        lucide.createIcons();
                    });
                },

                async apiRequest(endpoint, method = 'GET', body = null) {
                    this.isLoading = true;
                    this.errorMessage = '';
                    try {
                        const headers = {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        };
                        if (this.authToken) {
                            headers['Authorization'] = 'Bearer ' + this.authToken;
                        }

                        const res = await fetch(this.apiBaseUrl + '/api' + endpoint, {
                            method,
                            headers,
                            body: body ? JSON.stringify(body) : null,
                        });

                        const data = await res.json();
                        if (!res.ok) {
                            throw new Error(data.message || 'Terjadi kesalahan pada server.');
                        }
                        return data;
                    } catch (err) {
                        this.errorMessage = err.message;
                        throw err;
                    } finally {
                        this.isLoading = false;
                        this.$nextTick(() => lucide.createIcons());
                    }
                },

                async handleLogin() {
                    try {
                        const res = await this.apiRequest('/login', 'POST', this.loginForm);
                        if (res.success) {
                            this.authToken = res.data.token;
                            this.currentUser = res.data.user;
                            this.currentOfficer = res.data.officer;

                            localStorage.setItem('kintra_token', this.authToken);
                            localStorage.setItem('kintra_user', JSON.stringify(this.currentUser));
                            localStorage.setItem('kintra_officer', JSON.stringify(this.currentOfficer));

                            this.profileForm.name = this.currentUser.name;
                            this.profileForm.nip = this.currentUser.nip || '';
                            this.profileForm.position = this.currentUser.position || '';
                            this.profileForm.phone = this.currentUser.phone;

                            if (this.isOrganikUser()) {
                                this.currentView = 'organik_evaluations';
                                this.loadOrganikInitialData();
                            } else {
                                this.currentView = 'mitra_dashboard';
                                this.fetchMitraDashboard();
                            }
                        }
                    } catch (err) {}
                },

                async loadOrganikInitialData() {
                    try {
                        const actRes = await this.apiRequest('/activities?year=' + this.selectedYear);
                        if (actRes.success) {
                            this.activities = actRes.data.activities || [];
                            if (this.activities.length > 0 && !this.selectedActivityId) {
                                this.selectedActivityId = this.activities[0].id;
                            }
                            this.fetchOrganikMitras();
                        }
                    } catch (e) {}
                },

                async fetchOrganikMitras() {
                    if (!this.selectedActivityId) return;
                    try {
                        const res = await this.apiRequest(`/admin/mitras/${this.selectedActivityId}`);
                        if (res.success) {
                            this.organikMitrasList = res.data.mitras || [];
                            if (res.data.districts) {
                                this.organikDistrictsList = res.data.districts || [];
                            }
                            this.filterOrganikMitras();
                        }
                    } catch (e) {}
                },

                resetOrganikFilters() {
                    this.selectedOrganikDistrict = '';
                    this.selectedOrganikRole = '';
                    this.selectedOrganikFlag = '';
                    this.searchMitraQuery = '';
                    this.filterOrganikMitras();
                },

                filterOrganikMitras() {
                    let list = this.organikMitrasList;
                    if (this.selectedOrganikDistrict) {
                        list = list.filter(m => m.district === this.selectedOrganikDistrict);
                    }
                    if (this.selectedOrganikRole) {
                        list = list.filter(m => {
                            if (this.selectedOrganikRole === 'PML') return m.role_in_activity && m.role_in_activity.includes('PML');
                            if (this.selectedOrganikRole === 'PPL') return m.role_in_activity && m.role_in_activity.includes('PPL');
                            return true;
                        });
                    }
                    if (this.selectedOrganikFlag) {
                        if (this.selectedOrganikFlag === 'rekomendasi') list = list.filter(m => m.is_recommended);
                        if (this.selectedOrganikFlag === 'blacklist') list = list.filter(m => m.is_blacklisted);
                    }
                    if (this.searchMitraQuery) {
                        const q = this.searchMitraQuery.toLowerCase();
                        list = list.filter(m => 
                            (m.name && m.name.toLowerCase().includes(q)) ||
                            (m.sobat_id && m.sobat_id.toLowerCase().includes(q)) ||
                            (m.district && m.district.toLowerCase().includes(q)) ||
                            (m.email && m.email.toLowerCase().includes(q))
                        );
                    }
                    this.filteredOrganikMitrasList = list;
                },

                async fetchOrganicStaff() {
                    try {
                        const res = await this.apiRequest('/admin/organik-staff');
                        if (res.success) {
                            this.organicStaffList = res.data || [];
                            this.filterOrganicStaff();
                        }
                    } catch (e) {}
                },

                filterOrganicStaff() {
                    if (!this.searchOrganikQuery) {
                        this.filteredOrganicStaffList = this.organicStaffList;
                    } else {
                        const q = this.searchOrganikQuery.toLowerCase();
                        this.filteredOrganicStaffList = this.organicStaffList.filter(s => 
                            (s.name && s.name.toLowerCase().includes(q)) ||
                            (s.nip && s.nip.toLowerCase().includes(q)) ||
                            (s.email && s.email.toLowerCase().includes(q)) ||
                            (s.position && s.position.toLowerCase().includes(q))
                        );
                    }
                },

                async openOrganikEvaluationModal(mitra) {
                    this.activeOrganikMitra = mitra;
                    this.evalScores = { c1: 85, c2: 85, c3: 85, c4: 85, c5: 85 };
                    this.evalComments = '';
                    this.organikFlagType = mitra.is_blacklisted ? 'blacklist' : (mitra.is_recommended ? 'rekomendasi_baik' : 'netral');
                    this.organikReasonNote = mitra.is_blacklisted ? (mitra.blacklist_reason || '') : (mitra.recommendation_reason || '');

                    try {
                        const res = await this.apiRequest(`/admin/evaluations/${this.selectedActivityId}/${mitra.id}`);
                        if (res.success && res.data.existing_evaluation) {
                            const e = res.data.existing_evaluation;
                            this.evalScores.c1 = e.c1_score || 85;
                            this.evalScores.c2 = e.c2_score || 85;
                            this.evalScores.c3 = e.c3_score || 85;
                            this.evalScores.c4 = e.c4_score || 85;
                            this.evalScores.c5 = e.c5_score || 85;
                            this.evalComments = e.comments || '';
                            this.organikFlagType = e.flag_type || (e.is_blacklist_recommendation ? 'blacklist' : (e.is_recommended ? 'rekomendasi_baik' : 'netral'));
                            this.organikReasonNote = e.is_blacklist_recommendation ? (e.blacklist_reason || '') : (e.recommendation_reason || '');
                        }
                    } catch (e) {}

                    this.openOrganikModal = true;
                    this.$nextTick(() => lucide.createIcons());
                },

                async submitOrganikEvaluation() {
                    if (!this.evalComments || this.evalComments.trim().length < 5) {
                        alert('Catatan evaluasi wajib diisi minimal 5 karakter.');
                        return;
                    }

                    try {
                        const payload = {
                            c1_score: Number(this.evalScores.c1),
                            c2_score: Number(this.evalScores.c2),
                            c3_score: Number(this.evalScores.c3),
                            c4_score: Number(this.evalScores.c4),
                            c5_score: Number(this.evalScores.c5),
                            comments: this.evalComments,
                            flag_type: this.organikFlagType,
                            reason_note: this.organikReasonNote,
                        };

                        const res = await this.apiRequest(`/admin/evaluations/${this.selectedActivityId}/${this.activeOrganikMitra.id}`, 'POST', payload);
                        if (res.success) {
                            this.openOrganikModal = false;
                            alert('Penilaian dan Flag Organik berhasil disimpan.');
                            this.fetchOrganikMitras();
                        }
                    } catch (err) {
                        alert(err.message);
                    }
                },

                async fetchMitraDashboard() {
                    try {
                        let query = `?year=${this.selectedYear}`;
                        if (this.selectedActivityId) {
                            query += `&activity_id=${this.selectedActivityId}`;
                        }
                        const res = await this.apiRequest('/mitra/dashboard' + query);
                        if (res.success) {
                            this.years = res.data.years || [2026];
                            this.selectedYear = res.data.selected_year;
                            this.activities = res.data.activities || [];
                            this.currentActivity = res.data.current_activity;
                            if (this.currentActivity) {
                                this.selectedActivityId = this.currentActivity.id;
                            }
                            this.dashboardData = res.data;
                        }
                    } catch (err) {}
                },

                async fetchAdminDashboard() {
                    try {
                        const [dashRes, actRes] = await Promise.all([
                            this.apiRequest('/admin/dashboard'),
                            this.apiRequest('/activities?year=' + this.selectedYear)
                        ]);
                        if (dashRes.success) {
                            this.adminDashboardData = dashRes.data;
                        }
                        if (actRes.success) {
                            this.activities = actRes.data.activities || [];
                            if (this.activities.length > 0 && !this.selectedActivityId) {
                                this.selectedActivityId = this.activities[0].id;
                            }
                            this.fetchAdminRecap();
                        }
                    } catch (err) {}
                },

                async fetchAdminRecap() {
                    if (!this.selectedActivityId) return;
                    try {
                        const res = await this.apiRequest(`/admin/recap/${this.selectedActivityId}`);
                        if (res.success) {
                            this.adminRecapList = res.data.recap || [];
                        }
                    } catch (err) {}
                },

                async fetchMyScores() {
                    try {
                        let query = `?year=${this.selectedYear}`;
                        if (this.selectedActivityId) {
                            query += `&activity_id=${this.selectedActivityId}`;
                        }
                        const res = await this.apiRequest('/mitra/my-scores' + query);
                        if (res.success) {
                            this.myScoresData = res.data;
                        }
                    } catch (err) {}
                },

                filteredTasks() {
                    if (!this.dashboardData.tasks) return [];
                    if (this.taskFilter === 'pending') {
                        return this.dashboardData.tasks.filter(t => !t.is_completed);
                    }
                    if (this.taskFilter === 'completed') {
                        return this.dashboardData.tasks.filter(t => t.is_completed);
                    }
                    return this.dashboardData.tasks;
                },

                async openEvaluationForm(task) {
                    this.activeEvaluationTask = task;
                    this.evalScores = { c1: 85, c2: 85, c3: 85, c4: 85, c5: 85 };
                    this.evalComments = '';

                    try {
                        const res = await this.apiRequest(`/mitra/evaluations/${this.selectedActivityId}/${task.target_officer_id}/${task.evaluation_type}`);
                        if (res.success && res.data.existing_evaluation) {
                            const e = res.data.existing_evaluation;
                            this.evalScores.c1 = e.c1_score || 85;
                            this.evalScores.c2 = e.c2_score || 85;
                            this.evalScores.c3 = e.c3_score || 85;
                            this.evalScores.c4 = e.c4_score || 85;
                            this.evalScores.c5 = e.c5_score || 85;
                            this.evalComments = e.comments || '';
                        }
                    } catch (e) {}

                    this.openEvaluationModal = true;
                    this.$nextTick(() => lucide.createIcons());
                },

                async submitEvaluation() {
                    if (!this.evalComments || this.evalComments.trim().length < 5) {
                        alert('Catatan/alasan evaluasi wajib diisi minimal 5 karakter.');
                        return;
                    }

                    try {
                        const payload = {
                            c1_score: Number(this.evalScores.c1),
                            c2_score: Number(this.evalScores.c2),
                            c3_score: Number(this.evalScores.c3),
                            c4_score: Number(this.evalScores.c4),
                            c5_score: Number(this.evalScores.c5),
                            comments: this.evalComments,
                        };

                        const endpoint = `/mitra/evaluations/${this.selectedActivityId}/${this.activeEvaluationTask.target_officer_id}/${this.activeEvaluationTask.evaluation_type}`;
                        const res = await this.apiRequest(endpoint, 'POST', payload);
                        
                        if (res.success) {
                            this.openEvaluationModal = false;
                            this.fetchMitraDashboard();
                        }
                    } catch (err) {
                        alert(err.message);
                    }
                },

                async handleUpdateProfile() {
                    try {
                        const res = await this.apiRequest('/profile', 'POST', this.profileForm);
                        if (res.success) {
                            alert('Profil berhasil diperbarui.');
                            this.currentUser = res.data.user;
                            localStorage.setItem('kintra_user', JSON.stringify(this.currentUser));
                        }
                    } catch (err) {
                        alert(err.message);
                    }
                },

                async handleForgotPassword() {
                    try {
                        const res = await this.apiRequest('/forgot-password', 'POST', this.forgotForm);
                        if (res.success) {
                            alert(res.message);
                            this.openForgotPasswordModal = false;
                        }
                    } catch (err) {
                        alert(err.message);
                    }
                },

                async handleLogout() {
                    try {
                        await this.apiRequest('/logout', 'POST');
                    } catch (e) {}
                    localStorage.removeItem('kintra_token');
                    localStorage.removeItem('kintra_user');
                    localStorage.removeItem('kintra_officer');
                    this.authToken = '';
                    this.currentUser = {};
                    this.currentOfficer = {};
                    this.currentView = 'login';
                },

                setServerUrl(url) {
                    this.apiBaseUrl = url;
                    localStorage.setItem('kintra_api_url', url);
                    this.openServerModal = false;
                },

                saveCustomServerUrl() {
                    if (this.customApiUrl) {
                        this.setServerUrl(this.customApiUrl);
                    }
                },

                calculateAverage() {
                    const sum = Number(this.evalScores.c1) + Number(this.evalScores.c2) + Number(this.evalScores.c3) + Number(this.evalScores.c4) + Number(this.evalScores.c5);
                    return (sum / 5).toFixed(1);
                },

                getScoreLabel(score) {
                    if (!score || score === '-') return 'Belum Dinilai';
                    const num = Number(score);
                    if (num >= 92) return 'Sangat Baik (A)';
                    if (num >= 84) return 'Baik (B)';
                    if (num >= 76) return 'Cukup (C)';
                    return 'Kurang (D)';
                },

                getInitials(name) {
                    if (!name) return 'BP';
                    return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase();
                },

                getCriteriaTitle(c) {
                    const titles = {
                        1: 'Kualitas dan Akurasi Data',
                        2: 'Ketepatan Waktu & Target',
                        3: 'Kepatuhan pada SOP',
                        4: 'Sikap Kerja & Etika',
                        5: 'Koordinasi & Pemecahan Masalah',
                    };
                    return titles[c] || '';
                },

                getCriteriaRubric(c) {
                    const rubrics = {
                        1: 'Kelengkapan isian kuesioner, ketepatan pengodean jenis usaha (KBLI), dan konsistensi logis data.',
                        2: 'Kesesuaian jumlah target harian/mingguan dengan jadwal yang ditentukan dalam alokasi beban kerja.',
                        3: 'Kepatuhan mendatangi langsung lokasi responden, penggunaan peta sensus, dan tata cara wawancara.',
                        4: 'Keramahan, sopan santun, serta kemampuan menjaga kerahasiaan data usaha sesuai UU Statistik.',
                        5: 'Kecepatan melaporkan kendala lapangan, responsif terhadap supervisi, dan koordinasi berjenjang.',
                    };
                    return rubrics[c] || '';
                },

                getCriteriaName(key) {
                    const map = {
                        'c1': 'C1. Kualitas & Akurasi Data',
                        'c2': 'C2. Ketepatan Waktu & Target',
                        'c3': 'C3. Kepatuhan SOP Lapangan',
                        'c4': 'C4. Sikap Kerja & Etika',
                        'c5': 'C5. Koordinasi & Solusi',
                    };
                    return map[key] || key.toUpperCase();
                }
            }
        }
    </script>
</body>
</html>
