@extends('layouts.app')

@section('title', 'Nilai & Evaluasi Saya')
@section('page-title', 'Hasil Evaluasi Kinerja Saya')
@section('page-subtitle', 'Rekapitulasi perolehan nilai tim, rekomendasi organik BPS, dan umpan balik konstruktif')

@section('header-actions')
<!-- Year & Activity Filter Bar -->
<form method="GET" action="{{ route('mitra.my-scores') }}" class="flex items-center gap-2">
    <select name="year" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-xs">
        @foreach($years as $yr)
            <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
        @endforeach
    </select>

    <select name="activity_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-xs max-w-[200px] truncate">
        @forelse($activities as $act)
            <option value="{{ $act->id }}" {{ $selectedActivityId == $act->id ? 'selected' : '' }}>
                {{ $act->name }}
            </option>
        @empty
            <option value="">(Belum Ada Kegiatan)</option>
        @endforelse
    </select>
</form>
@endsection

@section('content')
<div class="space-y-6">

    @if(!$isPublished)
        <!-- Pending / Locked State (Pastel) -->
        <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200/80 shadow-xs text-center max-w-2xl mx-auto space-y-4">
            <div class="w-16 h-16 rounded-3xl bg-gradient-to-tr from-amber-100 to-orange-100 text-amber-600 flex items-center justify-center mx-auto shadow-inner">
                <i data-lucide="lock" class="w-8 h-8"></i>
            </div>
            
            <div class="space-y-1.5">
                <h3 class="text-xl font-bold text-slate-900">Hasil Evaluasi Belum Dipublikasikan</h3>
                <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto leading-relaxed">
                    Pengumuman nilai untuk kegiatan <strong>{{ $currentActivity ? $currentActivity->name : 'ini' }}</strong> saat ini masih dalam tahap rekapitulasi dan review internal oleh Badan Pusat Statistik.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-100/80 text-xs text-amber-900 max-w-md mx-auto text-left flex items-start gap-3">
                <i data-lucide="info" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                <p class="leading-relaxed">
                    Rincian nilai tim dan rekomendasi organik akan otomatis dapat Anda lihat di halaman ini setelah dibuka/dipublikasikan oleh Administrator BPS.
                </p>
            </div>

            <div class="pt-2">
                <a href="{{ route('mitra.dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Halaman Penilaian</span>
                </a>
            </div>
        </div>
    @else
        <!-- Published Score State -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            
            <!-- Card 1: Nilai Tim Lapangan -->
            <div class="p-6 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Nilai Tim (Lapangan)</span>
                    <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="text-3xl font-black text-slate-900">
                    {{ $teamAverageScore !== null ? number_format($teamAverageScore, 2) : '-' }}
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Dari <strong>{{ $teamEvaluations->count() }}</strong> penilai tim (PML & rekan PPL)
                </p>
            </div>

            <!-- Card 2: Nilai Rekomendasi Organik BPS -->
            <div class="p-6 rounded-3xl bg-white border border-slate-200/80 shadow-xs">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rekomendasi Organik</span>
                    <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="text-3xl font-black text-slate-900">
                    {{ $organikAverageScore !== null ? number_format($organikAverageScore, 2) : '-' }}
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $organikEvaluations->count() > 0 ? 'Terkonfirmasi ' . $organikEvaluations->count() . ' Reviewer Organik BPS' : 'Belum dilakukan review organik' }}
                </p>
            </div>

            <!-- Card 3: Nilai Akhir Berbobot -->
            <div class="p-6 rounded-3xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-md shadow-blue-500/15">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-blue-100 uppercase tracking-wider">Nilai Akhir Berbobot</span>
                    <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-white">
                        <i data-lucide="award" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="text-3xl font-black">
                    {{ $finalCompositeScore !== null ? number_format($finalCompositeScore, 2) : '-' }}
                </div>
                <p class="text-xs text-blue-100 mt-1">
                    @if($currentActivity)
                        Bobot: Tim {{ $currentActivity->team_weight }}% &bull; Organik {{ $currentActivity->organik_weight }}%
                    @endif
                </p>
            </div>

        </div>

        <!-- 5 Criteria Progress Bars & Breakdown -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-6">
            <div>
                <h3 class="font-bold text-base text-slate-900">Rincian Nilai per Kriteria Utama</h3>
                <p class="text-xs text-slate-500">Rata-rata penilaian tim pada 5 pilar kompetensi lapangan</p>
            </div>

            <div class="space-y-4">
                
                <!-- C1 -->
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span>1. {{ $criteriaInfo['c1']['title'] }}</span>
                        <span class="text-blue-600">{{ $criteriaAverages['c1'] ?: '-' }} / 100</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div class="bg-blue-600 h-full rounded-full transition-all duration-500" style="width: {{ $criteriaAverages['c1'] }}%"></div>
                    </div>
                </div>

                <!-- C2 -->
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span>2. {{ $criteriaInfo['c2']['title'] }}</span>
                        <span class="text-purple-600">{{ $criteriaAverages['c2'] ?: '-' }} / 100</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div class="bg-purple-600 h-full rounded-full transition-all duration-500" style="width: {{ $criteriaAverages['c2'] }}%"></div>
                    </div>
                </div>

                <!-- C3 -->
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span>3. {{ $criteriaInfo['c3']['title'] }}</span>
                        <span class="text-emerald-600">{{ $criteriaAverages['c3'] ?: '-' }} / 100</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div class="bg-emerald-600 h-full rounded-full transition-all duration-500" style="width: {{ $criteriaAverages['c3'] }}%"></div>
                    </div>
                </div>

                <!-- C4 -->
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span>4. {{ $criteriaInfo['c4']['title'] }}</span>
                        <span class="text-amber-600">{{ $criteriaAverages['c4'] ?: '-' }} / 100</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div class="bg-amber-600 h-full rounded-full transition-all duration-500" style="width: {{ $criteriaAverages['c4'] }}%"></div>
                    </div>
                </div>

                <!-- C5 -->
                <div>
                    <div class="flex justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span>5. {{ $criteriaInfo['c5']['title'] }}</span>
                        <span class="text-cyan-600">{{ $criteriaAverages['c5'] ?: '-' }} / 100</span>
                    </div>
                    <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                        <div class="bg-cyan-600 h-full rounded-full transition-all duration-500" style="width: {{ $criteriaAverages['c5'] }}%"></div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Organik Feedback Card (If Available) -->
        @if($organikEvaluations->isNotEmpty())
            <div class="p-6 rounded-3xl bg-indigo-50/70 border border-indigo-100 space-y-3">
                <div class="flex items-center gap-2 text-xs font-bold text-indigo-900 uppercase tracking-wider">
                    <i data-lucide="shield-check" class="w-4 h-4 text-indigo-600"></i>
                    <span>Catatan / Rekomendasi Resmi Organik BPS ({{ $organikEvaluations->count() }} Review):</span>
                </div>
                <div class="space-y-2">
                    @foreach($organikEvaluations as $oEval)
                        <div class="p-4 rounded-2xl bg-white border border-indigo-100/80 space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-indigo-700">Catatan Evaluasi Resmi BPS #{{ $loop->iteration }}</span>
                                <span class="text-[10px] text-slate-400">{{ $oEval->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-indigo-900 leading-relaxed font-medium italic">
                                "{{ $oEval->comments }}"
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Team Constructive Comments List -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-4">
            <div>
                <h3 class="font-bold text-base text-slate-900">Catatan & Umpan Balik Tim Lapangan</h3>
                <p class="text-xs text-slate-500">Evaluasi naratif yang diberikan rekan tim untuk perbaikan kinerja bersama</p>
            </div>

            <div class="space-y-3">
                @forelse($teamEvaluations as $te)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-blue-700">
                                {{ $te->evaluation_type === 'pml_to_ppl' ? 'Ulasan dari Pemeriksa Lapangan (PML)' : ($te->evaluation_type === 'ppl_to_pml' ? 'Ulasan dari Petugas Pendata (PPL)' : 'Ulasan dari Rekan Tim (PPL)') }}
                            </span>
                            <span class="text-[10px] text-slate-400">{{ $te->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-700 italic bg-white p-3 rounded-xl border border-slate-100">
                            "{{ $te->comments }}"
                        </p>
                    </div>
                @empty
                    <p class="text-center py-8 text-xs text-slate-400">Belum ada evaluasi atau komentar yang masuk.</p>
                @endforelse
            </div>
        </div>
    @endif

</div>
@endsection
