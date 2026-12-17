@extends('layouts.app')

@section('title', 'Dashboard Monitoring')
@section('page-title', 'Dashboard Monitoring')
@section('page-subtitle', 'Pantauan progres penilaian, statistik nilai per kriteria, dan ranking kinerja petugas')

@section('header-actions')
<!-- Year & Activity Filter Bar -->
<form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
    <!-- Year Filter -->
    <select name="year" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-xs">
        @foreach($years as $yr)
            <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
        @endforeach
    </select>

    <!-- Activity Filter -->
    <select name="activity_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-xs max-w-[200px] sm:max-w-xs truncate">
        @forelse($activities as $act)
            <option value="{{ $act->id }}" {{ $selectedActivityId == $act->id ? 'selected' : '' }}>
                {{ $act->name }} {{ $act->is_active ? '(Aktif)' : '' }}
            </option>
        @empty
            <option value="">(Belum Ada Kegiatan)</option>
        @endforelse
    </select>
</form>
@endsection

@section('content')
<div class="space-y-8">

    <!-- Activity Banner (Pastel Gradient) -->
    @if($currentActivity)
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-600 via-indigo-600 to-sky-500 p-6 sm:p-8 text-white shadow-lg shadow-blue-500/15">
            <div class="absolute -right-8 -bottom-8 w-64 h-64 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-white/20 backdrop-blur-md text-white uppercase tracking-wider">
                            {{ $currentActivity->code ?: 'KEGIATAN' }} &bull; {{ $currentActivity->year }}
                        </span>
                        @if($currentActivity->is_active)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-400/30 text-emerald-100 border border-emerald-300/40">
                                Sedang Berjalan
                            </span>
                        @endif
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-black tracking-tight">{{ $currentActivity->name }}</h2>
                    <p class="text-blue-100 text-xs sm:text-sm max-w-2xl leading-relaxed">
                        {{ $currentActivity->description ?: 'Evaluasi kinerja terstruktur petugas sensus/survei berdasarkan 5 kriteria utama dan perbandingan rekomendasi organik BPS.' }}
                    </p>
                    <div class="flex items-center gap-4 pt-1 text-xs text-blue-100 font-medium">
                        <span>Bobot Nilai Tim: <strong>{{ $currentActivity->team_weight }}%</strong></span>
                        <span>&bull;</span>
                        <span>Bobot Rekomendasi Organik: <strong>{{ $currentActivity->organik_weight }}%</strong></span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.recap.index', ['year' => $currentActivity->year, 'activity_id' => $currentActivity->id]) }}" 
                       class="px-4 py-2.5 rounded-xl bg-white text-blue-700 font-bold text-xs hover:bg-blue-50 transition shadow-sm flex items-center gap-2">
                        <i data-lucide="table" class="w-4 h-4"></i>
                        <span>Lihat Rekapitulasi Nilai</span>
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- KPI Metric Cards (Soft Pastel Palette) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        
        <!-- Card 1: Total Petugas -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Petugas</span>
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $totalOfficers }}</div>
            <p class="text-xs text-slate-500 mt-1">Terdaftar dalam master biodata</p>
        </div>

        <!-- Card 2: Tim Lapangan -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tim Lapangan</span>
                <div class="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="network" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $totalTeams }}</div>
            <p class="text-xs text-slate-500 mt-1">Grup PML & PPL pada kegiatan ini</p>
        </div>

        <!-- Card 3: Progres Pengisian Evaluasi -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Progres Penilaian</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $evaluationProgress }}%</div>
            <div class="w-full bg-slate-100 h-2 rounded-full mt-2 overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-full rounded-full transition-all duration-500" style="width: {{ $evaluationProgress }}%"></div>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">{{ $totalEvaluations }} review telah terisi</p>
        </div>

        <!-- Card 4: Rata-Rata Nilai -->
        <div class="p-5 rounded-3xl bg-white border border-slate-200/80 shadow-xs hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="star" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900">{{ $averageScore ?: '-' }}</div>
            <p class="text-xs text-slate-500 mt-1">Skala penilaian standar (70 - 100)</p>
        </div>

    </div>

    <!-- Section: Monitoring Capaian Penilaian per Kecamatan terhadap Target -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6" x-data="kecamatanMonitoring()">
        
        <!-- Section Header & Filter Tabs -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="p-1.5 rounded-xl bg-indigo-50 text-indigo-600">
                        <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
                    </span>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Capaian Penilaian per Kecamatan vs Target</h3>
                </div>
                <p class="text-xs sm:text-sm text-slate-500">
                    Pantau progres pengisian formulir evaluasi terhadap target per kecamatan untuk mendeteksi wilayah yang belum selesai.
                </p>
            </div>

            <!-- Filter Buttons (All, Incomplete, Complete) -->
            <div class="flex items-center gap-2 p-1.5 rounded-2xl bg-slate-100 border border-slate-200/60 self-start lg:self-auto">
                <button type="button" @click="setFilter('all')" 
                        :class="currentFilter === 'all' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="px-3.5 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5">
                    <span>Semua</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-slate-200 text-slate-700 font-extrabold">{{ $districtSummary['total'] }}</span>
                </button>
                <button type="button" @click="setFilter('incomplete')" 
                        :class="currentFilter === 'incomplete' ? 'bg-amber-500 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="px-3.5 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5">
                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                    <span>Belum Selesai</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 text-amber-900 font-extrabold">{{ $districtSummary['incomplete'] }}</span>
                </button>
                <button type="button" @click="setFilter('completed')" 
                        :class="currentFilter === 'completed' ? 'bg-emerald-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="px-3.5 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                    <span>Selesai 100%</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-emerald-100 text-emerald-900 font-extrabold">{{ $districtSummary['completed'] }}</span>
                </button>
            </div>
        </div>

        <!-- KPI Mini Cards for Kecamatan -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Total Wilayah</span>
                <div class="text-xl sm:text-2xl font-black text-slate-900">{{ $districtSummary['total'] }} <span class="text-xs font-medium text-slate-500">Kecamatan</span></div>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ $districtSummary['overall_target'] }} total form target</p>
            </div>

            <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200/70">
                <span class="text-[11px] font-bold text-amber-700 uppercase tracking-wider block mb-1 flex items-center gap-1">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>
                    <span>Belum Selesai</span>
                </span>
                <div class="text-xl sm:text-2xl font-black text-amber-900">{{ $districtSummary['incomplete'] }} <span class="text-xs font-medium text-amber-700">Kecamatan</span></div>
                <p class="text-[11px] text-amber-700/80 mt-0.5">Perlu tindak lanjut</p>
            </div>

            <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200/70">
                <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider block mb-1 flex items-center gap-1">
                    <i data-lucide="check-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Selesai 100%</span>
                </span>
                <div class="text-xl sm:text-2xl font-black text-emerald-900">{{ $districtSummary['completed'] }} <span class="text-xs font-medium text-emerald-700">Kecamatan</span></div>
                <p class="text-[11px] text-emerald-700/80 mt-0.5">Seluruh review tuntas</p>
            </div>

            <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-200/70">
                <span class="text-[11px] font-bold text-blue-700 uppercase tracking-wider block mb-1">Realisasi Total</span>
                <div class="text-xl sm:text-2xl font-black text-blue-900">{{ $districtSummary['overall_completed'] }} <span class="text-xs font-medium text-blue-700">/ {{ $districtSummary['overall_target'] }}</span></div>
                <p class="text-[11px] text-blue-700/80 mt-0.5">Capaian: <strong>{{ $districtSummary['overall_percentage'] }}%</strong></p>
            </div>
        </div>

        <!-- Chart Container -->
        <div class="p-4 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-100">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Grafik Persentase Capaian Penilaian per Kecamatan (0 - 100%)</h4>
                    <p class="text-xs text-slate-400">Menampilkan persentase penyelesaian formulir evaluasi per wilayah dengan total 1 kabupaten di posisi paling bawah</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-bold text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-emerald-500"></span>
                        <span>100% Selesai</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-amber-500"></span>
                        <span>50% - 99%</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-rose-500"></span>
                        <span>< 50%</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-indigo-600"></span>
                        <span>Total 1 Kabupaten</span>
                    </div>
                </div>
            </div>

            <div class="relative w-full" :style="{ height: getChartHeight() }">
                <canvas id="districtProgressChart"></canvas>
            </div>
        </div>

        <!-- Detailed Kecamatan Cards / Table -->
        <div class="space-y-3 pt-2">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-800">Detail Status & Daftar Petugas Belum Menilai per Kecamatan</h4>
                <span class="text-xs text-slate-400" x-text="`Menampilkan ${filteredDistricts.length} Kecamatan`"></span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="d in filteredDistricts" :key="d.name">
                    <div class="p-4 rounded-2xl border transition-all" 
                         :class="d.is_complete ? 'bg-emerald-50/20 border-emerald-200/60 hover:border-emerald-300' : (d.completed > 0 ? 'bg-amber-50/20 border-amber-200/60 hover:border-amber-300' : 'bg-rose-50/20 border-rose-200/60 hover:border-rose-300')">
                        
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h5 class="text-sm font-extrabold text-slate-900" x-text="'Kecamatan ' + d.name"></h5>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                          :class="d.is_complete ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : (d.completed > 0 ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-rose-100 text-rose-900 border border-rose-200')">
                                        <span x-text="d.is_complete ? '✅ Selesai (100%)' : (d.completed > 0 ? '⏳ Belum Selesai (' + d.percentage + '%)' : '⛔ Belum Mulai (0%)')"></span>
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5" x-text="`${d.teams} Tim • ${d.officers} Petugas Lapangan`"></p>
                            </div>

                            <div class="text-right flex-shrink-0">
                                <span class="text-base font-black" 
                                      :class="d.is_complete ? 'text-emerald-700' : (d.completed > 0 ? 'text-amber-700' : 'text-rose-700')"
                                      x-text="`${d.completed} / ${d.target}`">
                                </span>
                                <span class="text-xs text-slate-400 block">Form Terisi</span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="w-full bg-slate-200/80 h-2.5 rounded-full overflow-hidden mb-2">
                            <div class="h-full rounded-full transition-all duration-500"
                                 :style="`width: ${d.percentage}%;`"
                                 :class="d.is_complete ? 'bg-emerald-500' : (d.percentage >= 50 ? 'bg-amber-500' : 'bg-rose-500')">
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs text-slate-500 mb-3">
                            <span x-text="`Capaian: ${d.percentage}%`" class="font-bold text-slate-700"></span>
                            <span :class="d.remaining > 0 ? 'text-rose-600 font-bold' : 'text-emerald-600 font-bold'"
                                  x-text="d.remaining > 0 ? `Sisa: ${d.remaining} form belum dinilai` : 'Semua penilaian selesai'">
                            </span>
                        </div>

                        <!-- Expandable Pending Evaluators -->
                        <div x-data="{ expanded: false }" class="pt-2 border-t border-slate-100/80">
                            <template x-if="d.pending_evaluators && d.pending_evaluators.length > 0">
                                <div>
                                    <button type="button" @click="expanded = !expanded" 
                                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl bg-amber-50/80 hover:bg-amber-100/80 text-amber-900 text-xs font-bold transition">
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="user-x" class="w-3.5 h-3.5 text-amber-700"></i>
                                            <span x-text="`Lihat ${d.pending_evaluators.length} Petugas yang Belum Menilai`"></span>
                                        </div>
                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="expanded ? 'rotate-180' : ''"></i>
                                    </button>

                                    <div x-show="expanded" x-cloak class="mt-2 space-y-1.5 pl-1 max-h-48 overflow-y-auto custom-scrollbar">
                                        <template x-for="p in d.pending_evaluators" :key="p.name + p.role">
                                            <div class="p-2 rounded-xl bg-white border border-slate-200/80 text-xs flex items-center justify-between gap-2 shadow-2xs">
                                                <div class="min-w-0">
                                                    <span class="font-bold text-slate-800" x-text="p.name"></span>
                                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-extrabold ml-1"
                                                          :class="p.role === 'PML' ? 'bg-indigo-100 text-indigo-700' : 'bg-blue-100 text-blue-700'"
                                                          x-text="p.role">
                                                    </span>
                                                    <p class="text-[10px] text-slate-400 truncate" x-text="p.team_name"></p>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[10px] flex-shrink-0"
                                                      x-text="`Kurang ${p.pending_count} form`">
                                                </span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!d.pending_evaluators || d.pending_evaluators.length === 0">
                                <div class="flex items-center justify-between text-xs pt-1">
                                    <span class="text-emerald-700 text-xs flex items-center gap-1 font-semibold">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        <span>Seluruh petugas di kecamatan ini telah selesai menilai</span>
                                    </span>
                                    <a :href="`{{ route('admin.recap.index', ['activity_id' => $currentActivity ? $currentActivity->id : '']) }}&district=${encodeURIComponent(d.name)}`" 
                                       class="text-blue-600 hover:text-blue-800 font-bold text-xs hover:underline flex items-center gap-1">
                                        <span>Rekap</span>
                                        <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                    </a>
                                </div>
                            </template>
                        </div>

                    </div>
                </template>

                <template x-if="filteredDistricts.length === 0">
                    <div class="col-span-2 py-8 text-center bg-slate-50 rounded-2xl border border-slate-100">
                        <p class="text-slate-500 font-semibold text-xs">Tidak ada kecamatan yang sesuai dengan filter.</p>
                    </div>
                </template>
            </div>

            <!-- Full Width Card: Progres 1 Kabupaten (Paling Bawah) -->
            <div class="mt-4 p-5 rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-950 text-white shadow-md border border-indigo-900/50">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-blue-300 font-black text-xl shadow-inner border border-white/10">
                            <i data-lucide="building-2" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="text-base font-black tracking-tight text-white">PROGRES KESELURUHAN 1 KABUPATEN</h4>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                                      :class="summary.completed === summary.total && summary.total > 0 ? 'bg-emerald-400/20 text-emerald-300 border border-emerald-400/30' : (summary.overall_completed > 0 ? 'bg-amber-400/20 text-amber-300 border border-amber-400/30' : 'bg-rose-400/20 text-rose-300 border border-rose-400/30')">
                                    <span x-text="summary.completed === summary.total && summary.total > 0 ? '✅ Selesai 100%' : (summary.overall_completed > 0 ? '⏳ Sedang Berjalan (' + summary.overall_percentage + '%)' : '⛔ Belum Mulai (0%)')"></span>
                                </span>
                            </div>
                            <p class="text-xs text-blue-200/80 mt-0.5" x-text="`Total akumulasi dari ${summary.total} Kecamatan pada kegiatan ini`"></p>
                        </div>
                    </div>

                    <div class="text-left sm:text-right flex items-center sm:block gap-3">
                        <div>
                            <span class="text-2xl font-black text-white" x-text="`${summary.overall_completed} / ${summary.overall_target}`"></span>
                            <span class="text-xs text-blue-300/80 block sm:inline sm:ml-1">Form Terisi</span>
                        </div>
                    </div>
                </div>

                <!-- Big Progress Bar for 1 Kabupaten -->
                <div class="w-full bg-white/10 h-3.5 rounded-full overflow-hidden mb-2.5 p-0.5 backdrop-blur-sm border border-white/10">
                    <div class="h-full rounded-full transition-all duration-700 bg-gradient-to-r from-blue-400 via-indigo-400 to-emerald-400"
                         :style="`width: ${summary.overall_percentage}%;`">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between text-xs text-blue-200/90 gap-2 font-medium">
                    <div class="flex items-center gap-3">
                        <span>Capaian Kabupaten: <strong class="text-white font-extrabold" x-text="`${summary.overall_percentage}%`"></strong></span>
                        <span>&bull;</span>
                        <span x-text="`${summary.completed} dari ${summary.total} Kecamatan Selesai`"></span>
                    </div>
                    <div class="font-bold">
                        <span :class="summary.overall_target - summary.overall_completed > 0 ? 'text-amber-300' : 'text-emerald-300'"
                              x-text="summary.overall_target - summary.overall_completed > 0 ? `⚠️ Sisa: ${summary.overall_target - summary.overall_completed} form belum selesai dinilai` : '🎉 Seluruh formulir penilaian 1 Kabupaten tuntas 100%!'">
                        </span>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- Charts & Criteria Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Radar / Bar Chart: 5 Kriteria Penilaian -->
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Performa Rata-Rata 5 Kriteria Penilaian</h3>
                    <p class="text-xs text-slate-500">Kualitas data, target waktu, SOP, etika komunikasi, dan koordinasi</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    @if($lowestCriterion)
                        <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1" title="Kriteria dengan rata-rata terendah untuk fokus pembinaan">
                            <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                            <span>Terendah: {{ $lowestCriterion['title'] }} ({{ number_format($lowestCriterion['score'], 2) }})</span>
                        </span>
                    @endif
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">Skala 70-100</span>
                </div>
            </div>

            <div class="h-64 sm:h-72">
                <canvas id="criteriaChart"></canvas>
            </div>
        </div>

        <!-- Leaderboard Top Petugas -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Petugas Kinerja Terbaik</h3>
                    <p class="text-xs text-slate-500">Ranking berdasarkan nilai evaluasi</p>
                </div>
                <i data-lucide="trophy" class="w-5 h-5 text-amber-500"></i>
            </div>

            <div class="flex-1 space-y-3 overflow-y-auto custom-scrollbar">
                @forelse($topOfficers as $index => $top)
                    <div class="p-3 rounded-2xl bg-slate-50/80 border border-slate-100 flex items-center justify-between gap-3 hover:bg-blue-50/50 transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center font-black text-xs {{ $index === 0 ? 'bg-amber-100 text-amber-700' : ($index === 1 ? 'bg-slate-200 text-slate-700' : ($index === 2 ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-500')) }}">
                                {{ $index + 1 }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $top['officer']->name }}</p>
                                <p class="text-[10px] text-slate-400 truncate">Kec. {{ $top['officer']->district }} &bull; {{ $top['reviews'] }} Penilai</p>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-700 font-extrabold text-xs">
                                {{ number_format($top['score'], 2) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-400 text-xs">
                        Belum ada penilaian yang masuk pada kegiatan ini.
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Analitik Lanjutan: Selisih (Gap) Tim vs Organik & Prioritas Tim Belum Lengkap -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Selisih / Gap Nilai Tim vs Rekomendasi Organik per Tim -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Selisih (Gap) Nilai Tim vs Organik</h3>
                    <p class="text-xs text-slate-500">Deteksi ketidakselarasan penilaian antar tim lapangan dan pengawas</p>
                </div>
                @if($gapAnomalyCount > 0)
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-extrabold">
                        {{ $gapAnomalyCount }} Anomali (&ge;10 poin)
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                        Selaras
                    </span>
                @endif
            </div>

            <div class="space-y-2.5">
                @forelse($teamGapStats as $tg)
                    <div class="p-3.5 rounded-2xl border {{ $tg['abs_gap'] >= 10 || $tg['anomaly_count'] > 0 ? 'bg-rose-50/40 border-rose-200/80' : 'bg-slate-50/70 border-slate-100' }} flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-xs text-slate-900">{{ $tg['team_name'] }}</span>
                                <span class="text-[10px] text-slate-500">Kec. {{ $tg['district'] }}</span>
                                @if($tg['anomaly_count'] > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[9px] font-extrabold">
                                        {{ $tg['anomaly_count'] }} mitra anomali
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                PML: {{ $tg['pml_name'] }} &bull;
                                Tim: <strong>{{ $tg['avg_team'] !== null ? number_format($tg['avg_team'], 2) : '-' }}</strong> &bull;
                                Organik: <strong>{{ $tg['avg_organik'] !== null ? number_format($tg['avg_organik'], 2) : '-' }}</strong>
                            </p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            @if($tg['gap'] !== null)
                                <span class="px-2.5 py-1 rounded-xl text-xs font-black {{ $tg['abs_gap'] >= 10 ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                    {{ $tg['gap'] > 0 ? '+' : '' }}{{ number_format($tg['gap'], 2) }}
                                </span>
                            @else
                                <span class="text-[11px] text-slate-400">-</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-400 text-xs">
                        Belum ada data perbandingan Nilai Tim dan Organik pada kegiatan ini.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Daftar Prioritas Tim Belum Lengkap -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Prioritas Tindak Lanjut Tim</h3>
                    <p class="text-xs text-slate-500">Tim dengan formulir penilaian tim terbanyak yang belum selesai</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                    {{ count($priorityTeams) }} Tim Prioritas
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse($priorityTeams as $pt)
                    <div class="p-3.5 rounded-2xl bg-amber-50/40 border border-amber-200/70 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-xs text-slate-900 truncate">{{ $pt['team_name'] }} <span class="text-slate-500 font-medium">(Kec. {{ $pt['district'] }})</span></div>
                                <div class="text-[11px] text-slate-500">PML: {{ $pt['pml_name'] }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-900 text-xs font-extrabold flex-shrink-0">
                                Sisa {{ $pt['remaining'] }} form
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-amber-100 h-2 rounded-full overflow-hidden">
                                <div class="bg-amber-500 h-full rounded-full" style="width: {{ $pt['percentage'] }}%"></div>
                            </div>
                            <span class="text-[11px] font-bold text-amber-800">{{ $pt['completed'] }}/{{ $pt['target'] }} ({{ $pt['percentage'] }}%)</span>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-emerald-600 text-xs font-semibold">
                        Seluruh tim pada kegiatan ini telah menuntaskan penilaian.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Tren Kinerja Lintas Kegiatan & Tahun -->
    @if(!empty($activityTrend))
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-base text-slate-900">Tren Kinerja Mitra Lintas Kegiatan &amp; Tahun</h3>
                    <p class="text-xs text-slate-500">Perbandingan rata-rata nilai keseluruhan, Nilai Tim, dan Rekomendasi Organik antar kegiatan</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold">{{ count($activityTrend) }} Kegiatan</span>
            </div>
            <div class="h-64">
                <canvas id="activityTrendChart"></canvas>
            </div>
        </div>
    @endif

    <!-- Recent Evaluations Stream -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
        <h3 class="font-bold text-base text-slate-900 mb-1">Aktivitas Penilaian Terkini</h3>
        <p class="text-xs text-slate-500 mb-4">Umpan balik dan evaluasi terbaru yang masuk dari seluruh wilayah</p>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($recentEvaluations as $rev)
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5 text-xs truncate max-w-[70%]">
                            <span class="font-bold text-slate-800 truncate">{{ $rev->evaluatorOfficer ? $rev->evaluatorOfficer->name : ($rev->evaluatorUser->name . ' (Organik)') }}</span>
                            <i data-lucide="arrow-right" class="w-3 h-3 text-slate-400 flex-shrink-0"></i>
                            <span class="font-bold text-blue-700 truncate">{{ $rev->evaluateeOfficer->name }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-800 flex-shrink-0">
                            Skor: {{ $rev->average_score }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 italic bg-white p-2.5 rounded-xl border border-slate-100/80 line-clamp-2">
                        "{{ $rev->comments }}"
                    </p>
                    <p class="text-[10px] text-slate-400 text-right">{{ $rev->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <div class="col-span-3 py-6 text-center text-xs text-slate-400">Belum ada aktivitas penilaian.</div>
            @endforelse
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    // Alpine Data Function for Kecamatan Monitoring
    function kecamatanMonitoring() {
        return {
            districts: @json($districtProgress),
            summary: @json($districtSummary),
            currentFilter: 'all',
            chartInstance: null,

            get filteredDistricts() {
                if (this.currentFilter === 'incomplete') {
                    return this.districts.filter(d => !d.is_complete);
                } else if (this.currentFilter === 'completed') {
                    return this.districts.filter(d => d.is_complete);
                }
                return this.districts;
            },

            setFilter(filter) {
                this.currentFilter = filter;
                this.renderChart();
                this.$nextTick(() => {
                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                });
            },

            getChartHeight() {
                const count = this.filteredDistricts.length + 1; // +1 for 1 Kabupaten row
                if (count <= 3) return '240px';
                if (count <= 6) return '320px';
                if (count <= 10) return '450px';
                return Math.max(320, count * 38) + 'px';
            },

            init() {
                this.$nextTick(() => {
                    this.renderChart();
                });
            },

            renderChart() {
                const ctx = document.getElementById('districtProgressChart');
                if (!ctx) return;

                const items = [...this.filteredDistricts];
                const labels = items.map(d => 'Kec. ' + d.name);
                const completedData = items.map(d => d.completed);
                const targetData = items.map(d => d.target);
                const percentages = items.map(d => d.percentage);
                const remainings = items.map(d => d.remaining);
                const isKabupaten = items.map(() => false);

                // Conditional bar colors for individual districts based on percentage:
                const barColors = items.map(d => {
                    if (d.is_complete) return 'rgba(16, 185, 129, 0.88)'; // emerald (100%)
                    if (d.percentage >= 50) return 'rgba(245, 158, 11, 0.88)'; // amber (50-99%)
                    return 'rgba(244, 63, 94, 0.88)'; // rose (<50%)
                });

                const borderColors = items.map(d => {
                    if (d.is_complete) return '#059669';
                    if (d.percentage >= 50) return '#D97706';
                    return '#E11D48';
                });

                // Append 1 Kabupaten Summary at the VERY BOTTOM of the chart
                if (this.summary && this.summary.total > 0) {
                    const kabTarget = this.summary.overall_target;
                    const kabCompleted = this.summary.overall_completed;
                    const kabPct = this.summary.overall_percentage;
                    const kabRem = Math.max(0, kabTarget - kabCompleted);
                    const isKabComplete = (kabTarget > 0 && kabCompleted >= kabTarget);

                    labels.push('🏛️ TOTAL 1 KABUPATEN');
                    completedData.push(kabCompleted);
                    targetData.push(kabTarget);
                    percentages.push(kabPct);
                    remainings.push(kabRem);
                    isKabupaten.push(true);

                    // Bold distinguished Indigo styling for 1 Kabupaten bar at bottom
                    barColors.push(isKabComplete ? 'rgba(16, 185, 129, 0.95)' : 'rgba(79, 70, 229, 0.95)');
                    borderColors.push(isKabComplete ? '#047857' : '#3730A3');
                }

                if (this.chartInstance) {
                    this.chartInstance.destroy();
                }

                this.chartInstance = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [
                            {
                                label: 'Persentase Capaian (%)',
                                data: percentages,
                                backgroundColor: barColors,
                                borderColor: borderColors,
                                borderWidth: 1.5,
                                borderRadius: 8,
                                barPercentage: 0.65,
                                categoryPercentage: 0.8,
                            }
                        ]
                    },
                    options: {
                        indexAxis: 'y', // Horizontal bar chart
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: { left: 10, right: 25, top: 10, bottom: 10 }
                        },
                        scales: {
                            x: {
                                min: 0,
                                max: 100,
                                ticks: {
                                    stepSize: 20,
                                    font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' },
                                    color: '#64748B',
                                    callback: function(val) {
                                        return val + '%';
                                    }
                                },
                                grid: { color: '#F1F5F9' },
                                title: {
                                    display: true,
                                    text: 'Persentase Capaian Penilaian (%)',
                                    font: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
                                    color: '#64748B'
                                }
                            },
                            y: {
                                ticks: {
                                    font: function(context) {
                                        const idx = context.index;
                                        if (isKabupaten[idx]) {
                                            return { family: 'Plus Jakarta Sans', size: 12, weight: '800' };
                                        }
                                        return { family: 'Plus Jakarta Sans', size: 11, weight: '600' };
                                    },
                                    color: function(context) {
                                        const idx = context.index;
                                        if (isKabupaten[idx]) {
                                            return '#4338CA'; // Indigo-700
                                        }
                                        return '#1E293B';
                                    }
                                },
                                grid: { display: false }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                backgroundColor: '#0F172A',
                                titleFont: { family: 'Plus Jakarta Sans', size: 13, weight: 'bold' },
                                bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    title: function(tooltipItems) {
                                        const idx = tooltipItems[0].dataIndex;
                                        if (isKabupaten[idx]) {
                                            return '🏛️ PROGRES KESELURUHAN 1 KABUPATEN';
                                        }
                                        return tooltipItems[0].label;
                                    },
                                    label: function(context) {
                                        return `Persentase Capaian: ${context.parsed.x}%`;
                                    },
                                    afterBody: function(tooltipItems) {
                                        const idx = tooltipItems[0].dataIndex;
                                        const tgt = targetData[idx];
                                        const comp = completedData[idx];
                                        const rem = remainings[idx];
                                        const isKab = isKabupaten[idx];
                                        return [
                                            `Realisasi: ${comp} dari ${tgt} form terisi`,
                                            rem > 0 ? `⚠️ Sisa Belum Selesai: ${rem} form` : `✅ ${isKab ? 'Seluruh Kabupaten Tuntas (100%)' : 'Penilaian Tuntas (100%)'}`
                                        ];
                                    }
                                }
                            }
                        }
                    }
                });
            }
        };
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Activity Trend Chart
        const trendCtx = document.getElementById('activityTrendChart');
        if (trendCtx) {
            const trendData = @json($activityTrend);
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.map(item => item.label),
                    datasets: [
                        {
                            label: 'Rata-Rata Keseluruhan',
                            data: trendData.map(item => item.avg_overall),
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.12)',
                            borderWidth: 2.5,
                            tension: 0.3,
                            fill: true,
                        },
                        {
                            label: 'Nilai Tim',
                            data: trendData.map(item => item.avg_team),
                            borderColor: '#059669',
                            borderWidth: 2,
                            borderDash: [4, 4],
                            tension: 0.3,
                            spanGaps: true,
                        },
                        {
                            label: 'Rekomendasi Organik',
                            data: trendData.map(item => item.avg_organik),
                            borderColor: '#7C3AED',
                            borderWidth: 2,
                            tension: 0.3,
                            spanGaps: true,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { min: 65, max: 100, grid: { color: '#F1F5F9' } },
                        x: { grid: { display: false } }
                    },
                    plugins: {
                        legend: { position: 'top', labels: { font: { family: 'Plus Jakarta Sans', size: 11 } } }
                    }
                }
            });
        }

        // Criteria Chart
        const criteriaCtx = document.getElementById('criteriaChart');
        if (criteriaCtx) {
            new Chart(criteriaCtx, {
                type: 'bar',
                data: {
                    labels: [
                        ['1. Kualitas &', 'Akurasi Data'],
                        ['2. Ketepatan Waktu', '& Target'],
                        ['3. Kepatuhan', 'SOP'],
                        ['4. Sikap, Etika', '& Komunikasi'],
                        ['5. Koordinasi &', 'Solusi Masalah']
                    ],
                    datasets: [{
                        label: 'Skor Rata-Rata',
                        data: [
                            {{ $criteriaAverages['c1'] }},
                            {{ $criteriaAverages['c2'] }},
                            {{ $criteriaAverages['c3'] }},
                            {{ $criteriaAverages['c4'] }},
                            {{ $criteriaAverages['c5'] }}
                        ],
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.65)',
                            'rgba(147, 51, 234, 0.65)',
                            'rgba(16, 185, 129, 0.65)',
                            'rgba(245, 158, 11, 0.65)',
                            'rgba(6, 182, 212, 0.65)'
                        ],
                        borderColor: [
                            '#2563EB',
                            '#7C3AED',
                            '#059669',
                            '#D97706',
                            '#0891B2'
                        ],
                        borderWidth: 1.5,
                        borderRadius: 12,
                        barPercentage: 0.55,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            min: 60,
                            max: 100,
                            ticks: {
                                stepSize: 10,
                                font: { family: 'Plus Jakarta Sans', size: 11 }
                            },
                            grid: { color: '#F1F5F9' }
                        },
                        x: {
                            ticks: {
                                font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' }
                            },
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#1E293B',
                            titleFont: { family: 'Plus Jakarta Sans', size: 12, weight: 'bold' },
                            bodyFont: { family: 'Plus Jakarta Sans', size: 11 },
                            padding: 10,
                            cornerRadius: 8,
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
