@extends('layouts.app')

@section('title', 'Evaluasi Organik BPS - ' . $officer->name)
@section('page-title', 'Form Penilaian & Flag Mitra')
@section('page-subtitle', 'Berikan penilaian kinerja dan tetapkan status flag (Rekomendasi Baik / Blacklist / Netral)')

@section('header-actions')
@php
    $backUrl = $returnUrl ?: route('admin.evaluations.index', array_merge(['activity_id' => $activity->id], request()->except(['_token', 'c1_score', 'c2_score', 'c3_score', 'c4_score', 'c5_score', 'comments', 'flag_type', 'reason_note', 'return_url'])));
@endphp
<a href="{{ $backUrl }}" 
   class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
    <span>Kembali ke Daftar Mitra</span>
</a>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-6" 
     x-data="{
        c1: {{ old('c1_score', $existingEval ? $existingEval->c1_score : 85) }},
        c2: {{ old('c2_score', $existingEval ? $existingEval->c2_score : 85) }},
        c3: {{ old('c3_score', $existingEval ? $existingEval->c3_score : 85) }},
        c4: {{ old('c4_score', $existingEval ? $existingEval->c4_score : 85) }},
        c5: {{ old('c5_score', $existingEval ? $existingEval->c5_score : 85) }},
        flagType: '{{ old('flag_type', $existingEval ? $existingEval->flag_type : ($officer->is_blacklisted ? 'blacklist' : ($officer->is_recommended ? 'rekomendasi_baik' : ''))) }}',
        grade: '{{ old('grade', $existingEval?->grade ?? $officer->grade ?? '') }}',
        fisikScore: 4.5,
        telatenScore: 4.5,
        loyalScore: 4.5,
        integrityViolation: false,
        get suggestedGrade() {
            const avg = (parseFloat(this.fisikScore) + parseFloat(this.telatenScore) + parseFloat(this.loyalScore)) / 3;
            if (this.integrityViolation || avg < 3.0) return 'E';
            if (avg >= 4.5 && this.fisikScore >= 4.2 && this.telatenScore >= 4.2) return 'A';
            if (this.fisikScore >= 4.2 && this.loyalScore >= 4.2 && this.telatenScore < 4.2) return 'B';
            if (this.telatenScore >= 4.2 && this.fisikScore < 4.2) return 'C';
            if (avg >= 4.5) return 'A';
            if (avg >= 3.0 && avg < 4.0) return 'D';
            return this.telatenScore > this.fisikScore ? 'C' : 'B';
        },
        applySuggestedGrade() {
            this.grade = this.suggestedGrade;
        },
        get average() {
            let total = parseFloat(this.c1 || 0) + parseFloat(this.c2 || 0) + parseFloat(this.c3 || 0) + parseFloat(this.c4 || 0) + parseFloat(this.c5 || 0);
            return (total / 5).toFixed(2);
        },
        getStrata(val) {
            const v = parseFloat(val || 0);
            if (v <= 75) return { label: 'Kurang', cls: 'bg-rose-100 text-rose-800 border-rose-200', inputCls: 'bg-rose-50 border-rose-300 text-rose-700', accentCls: 'accent-rose-600' };
            if (v <= 81) return { label: 'Cukup', cls: 'bg-amber-100 text-amber-800 border-amber-200', inputCls: 'bg-amber-50 border-amber-300 text-amber-700', accentCls: 'accent-amber-600' };
            if (v <= 87) return { label: 'Cukup Baik', cls: 'bg-sky-100 text-sky-800 border-sky-200', inputCls: 'bg-sky-50 border-sky-300 text-sky-700', accentCls: 'accent-sky-600' };
            if (v <= 93) return { label: 'Baik', cls: 'bg-blue-100 text-blue-800 border-blue-200', inputCls: 'bg-blue-50 border-blue-300 text-blue-700', accentCls: 'accent-blue-600' };
            return { label: 'Sangat Baik', cls: 'bg-emerald-100 text-emerald-800 border-emerald-200', inputCls: 'bg-emerald-50 border-emerald-300 text-emerald-700', accentCls: 'accent-emerald-600' };
        }
     }">

    <!-- Target Officer Profile & Context -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 to-blue-600 text-white font-black text-xl flex items-center justify-center shadow-md shadow-indigo-500/20">
                {{ strtoupper(substr($officer->name, 0, 1)) }}
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-xl font-bold text-slate-900">{{ $officer->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $roleInActivity }}
                    </span>
                    @if($officer->is_blacklisted)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                            ⛔ SAAT INI BLACKLIST
                        </span>
                    @elseif($officer->is_recommended)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            🌟 SAAT INI DIREKOMENDASIKAN
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $officer->email }} &bull; SOBAT ID: <span class="font-mono font-bold text-slate-700">{{ $officer->sobat_id ?? '-' }}</span> &bull; Kec. {{ $officer->district }}, Desa {{ $officer->village ?? '-' }}
                </p>
                <p class="text-xs font-semibold text-blue-600 mt-1">
                    Kegiatan: {{ $activity->name }} ({{ $activity->year }})
                </p>
            </div>
        </div>

        <!-- Live Score Calculation Box (Pastel) -->
        <div class="p-4 rounded-2xl bg-gradient-to-br from-indigo-50 to-blue-50 border border-indigo-100 text-center min-w-[160px]">
            <span class="text-[11px] font-bold text-indigo-900 uppercase tracking-wider block">Nilai Rata-Rata</span>
            <span class="text-3xl font-black text-indigo-700 mt-1 block" x-text="average"></span>
            <span class="mt-1 inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border" :class="getStrata(average).cls" x-text="getStrata(average).label"></span>
        </div>
    </div>

    <!-- Context of Other Organik Reviews (For consideration / review) -->
    @if($otherOrganikEvaluations->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 border border-indigo-200/80 shadow-xs space-y-3 bg-gradient-to-r from-indigo-50/40 via-white to-blue-50/30">
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-extrabold text-indigo-900 uppercase tracking-wider flex items-center gap-1.5">
                    <i data-lucide="shield-check" class="w-4 h-4 text-indigo-600"></i>
                    <span>Bahan Pertimbangan: Penilaian Organik BPS Lainnya ({{ $otherOrganikEvaluations->count() }} Pegawai)</span>
                </h4>
                <span class="text-xs font-bold text-indigo-700">Rata-rata: {{ number_format($otherOrganikEvaluations->avg('average_score'), 2) }}</span>
            </div>
            <div class="space-y-2">
                @foreach($otherOrganikEvaluations as $oEval)
                    <div class="p-3 rounded-2xl bg-white border border-indigo-100 space-y-1.5 text-xs shadow-2xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $oEval->evaluatorUser ? $oEval->evaluatorUser->name : 'Pegawai Organik BPS' }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800">Reviewer Organik</span>
                                @if($oEval->flag_type === 'blacklist' || $oEval->is_blacklist_recommendation)
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200">
                                        ⛔ Flag Blacklist
                                    </span>
                                @elseif($oEval->flag_type === 'rekomendasi_baik' || $oEval->is_recommended)
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        🌟 Flag Rekomendasi Baik
                                    </span>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-extrabold text-xs">
                                Skor: {{ number_format($oEval->average_score, 2) }}
                            </span>
                        </div>
                        <p class="text-slate-600 italic bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                            "{{ $oEval->comments }}"
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Context of Team Evaluations Received -->
    @if($teamEvaluations->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <i data-lucide="users" class="w-4 h-4 text-blue-600"></i>
                    <span>Referensi Hasil Penilaian Tim Lapangan ({{ $teamEvaluations->count() }} Penilai)</span>
                </h4>
                <span class="text-xs font-bold text-blue-700">Rata-rata Tim: {{ number_format($teamEvaluations->avg('average_score'), 2) }}</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                @foreach($teamEvaluations as $te)
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="font-bold text-slate-800">{{ $te->evaluatorOfficer ? $te->evaluatorOfficer->name : 'Anggota Tim' }}</span>
                            <span class="text-[10px] text-slate-400 block">({{ $te->evaluation_type === 'pml_to_ppl' ? 'PML' : ($te->evaluation_type === 'ppl_to_pml' ? 'PPL Pembina' : 'Rekan PPL') }})</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-blue-100 text-blue-800 font-bold text-xs">{{ $te->average_score }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Evaluation Form -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        
        <form method="POST" action="{{ route('admin.evaluations.store', array_merge(['activity' => $activity, 'officer' => $officer], request()->except(['_token', 'c1_score', 'c2_score', 'c3_score', 'c4_score', 'c5_score', 'comments', 'flag_type', 'reason_note', 'return_url']))) }}" class="space-y-8">
            @csrf

            @if($returnUrl)
                <input type="hidden" name="return_url" value="{{ $returnUrl }}">
            @endif
            @foreach(request()->except(['_token', 'c1_score', 'c2_score', 'c3_score', 'c4_score', 'c5_score', 'comments', 'flag_type', 'reason_note', 'return_url']) as $paramKey => $paramVal)
                @if(is_string($paramVal) || is_numeric($paramVal))
                    <input type="hidden" name="{{ $paramKey }}" value="{{ $paramVal }}">
                @endif
            @endforeach

            <!-- 5 Criteria Cards with Rubrics & Sliders -->
            <div class="space-y-6">
                
                <!-- Criteria 1: Kualitas dan Akurasi Data -->
                <div class="p-5 rounded-3xl bg-slate-50/70 border border-slate-100 space-y-3 hover:border-blue-200 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="text-[11px] font-extrabold text-blue-600 uppercase tracking-wider">Kriteria 1</span>
                            <h4 class="text-sm font-bold text-slate-900">{{ $criteriaInfo['c1']['title'] }}</h4>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border" :class="getStrata(c1).cls" x-text="getStrata(c1).label"></span>
                            <input type="number" name="c1_score" x-model.number="c1" min="70" max="100" required
                                   :class="getStrata(c1).inputCls"
                                   class="w-20 px-3 py-1.5 rounded-xl border text-sm font-black text-center focus:ring-2 outline-none transition">
                            <span class="text-xs text-slate-400">/ 100</span>
                        </div>
                    </div>
                    
                    <p class="text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-100">
                        <strong>Panduan Rubrik ({{ $roleInActivity }}):</strong> 
                        {{ $roleInActivity === 'PML' ? $criteriaInfo['c1']['pml_rubric'] : ($roleInActivity === 'Pengolahan' ? ($criteriaInfo['c1']['pengolahan_rubric'] ?? $criteriaInfo['c1']['ppl_rubric']) : $criteriaInfo['c1']['ppl_rubric']) }}
                    </p>

                    <input type="range" x-model.number="c1" min="70" max="100" step="1" 
                           :class="getStrata(c1).accentCls"
                           class="w-full cursor-pointer">
                    @include('partials.score-strata', ['model' => 'c1'])
                </div>

                <!-- Criteria 2: Ketepatan Waktu dan Output -->
                <div class="p-5 rounded-3xl bg-slate-50/70 border border-slate-100 space-y-3 hover:border-purple-200 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="text-[11px] font-extrabold text-purple-600 uppercase tracking-wider">Kriteria 2</span>
                            <h4 class="text-sm font-bold text-slate-900">{{ $criteriaInfo['c2']['title'] }}</h4>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border" :class="getStrata(c2).cls" x-text="getStrata(c2).label"></span>
                            <input type="number" name="c2_score" x-model.number="c2" min="70" max="100" required
                                   :class="getStrata(c2).inputCls"
                                   class="w-20 px-3 py-1.5 rounded-xl border text-sm font-black text-center focus:ring-2 outline-none transition">
                            <span class="text-xs text-slate-400">/ 100</span>
                        </div>
                    </div>
                    
                    <p class="text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-100">
                        <strong>Panduan Rubrik ({{ $roleInActivity }}):</strong> 
                        {{ $roleInActivity === 'PML' ? $criteriaInfo['c2']['pml_rubric'] : ($roleInActivity === 'Pengolahan' ? ($criteriaInfo['c2']['pengolahan_rubric'] ?? $criteriaInfo['c2']['ppl_rubric']) : $criteriaInfo['c2']['ppl_rubric']) }}
                    </p>

                    <input type="range" x-model.number="c2" min="70" max="100" step="1" 
                           :class="getStrata(c2).accentCls"
                           class="w-full cursor-pointer">
                    @include('partials.score-strata', ['model' => 'c2'])
                </div>

                <!-- Criteria 3: Kepatuhan SOP -->
                <div class="p-5 rounded-3xl bg-slate-50/70 border border-slate-100 space-y-3 hover:border-emerald-200 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="text-[11px] font-extrabold text-emerald-600 uppercase tracking-wider">Kriteria 3</span>
                            <h4 class="text-sm font-bold text-slate-900">{{ $criteriaInfo['c3']['title'] }}</h4>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border" :class="getStrata(c3).cls" x-text="getStrata(c3).label"></span>
                            <input type="number" name="c3_score" x-model.number="c3" min="70" max="100" required
                                   :class="getStrata(c3).inputCls"
                                   class="w-20 px-3 py-1.5 rounded-xl border text-sm font-black text-center focus:ring-2 outline-none transition">
                            <span class="text-xs text-slate-400">/ 100</span>
                        </div>
                    </div>
                    
                    <p class="text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-100">
                        <strong>Panduan Rubrik ({{ $roleInActivity }}):</strong> 
                        {{ $roleInActivity === 'PML' ? $criteriaInfo['c3']['pml_rubric'] : ($roleInActivity === 'Pengolahan' ? ($criteriaInfo['c3']['pengolahan_rubric'] ?? $criteriaInfo['c3']['ppl_rubric']) : $criteriaInfo['c3']['ppl_rubric']) }}
                    </p>

                    <input type="range" x-model.number="c3" min="70" max="100" step="1" 
                           :class="getStrata(c3).accentCls"
                           class="w-full cursor-pointer">
                    @include('partials.score-strata', ['model' => 'c3'])
                </div>

                <!-- Criteria 4: Sikap Kerja, Etika & Komunikasi -->
                <div class="p-5 rounded-3xl bg-slate-50/70 border border-slate-100 space-y-3 hover:border-amber-200 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="text-[11px] font-extrabold text-amber-600 uppercase tracking-wider">Kriteria 4</span>
                            <h4 class="text-sm font-bold text-slate-900">{{ $criteriaInfo['c4']['title'] }}</h4>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border" :class="getStrata(c4).cls" x-text="getStrata(c4).label"></span>
                            <input type="number" name="c4_score" x-model.number="c4" min="70" max="100" required
                                   :class="getStrata(c4).inputCls"
                                   class="w-20 px-3 py-1.5 rounded-xl border text-sm font-black text-center focus:ring-2 outline-none transition">
                            <span class="text-xs text-slate-400">/ 100</span>
                        </div>
                    </div>
                    
                    <p class="text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-100">
                        <strong>Panduan Rubrik ({{ $roleInActivity }}):</strong> 
                        {{ $roleInActivity === 'PML' ? $criteriaInfo['c4']['pml_rubric'] : ($roleInActivity === 'Pengolahan' ? ($criteriaInfo['c4']['pengolahan_rubric'] ?? $criteriaInfo['c4']['ppl_rubric']) : $criteriaInfo['c4']['ppl_rubric']) }}
                    </p>

                    <input type="range" x-model.number="c4" min="70" max="100" step="1" 
                           :class="getStrata(c4).accentCls"
                           class="w-full cursor-pointer">
                    @include('partials.score-strata', ['model' => 'c4'])
                </div>

                <!-- Criteria 5: Keaktifan Koordinasi & Problem Solving -->
                <div class="p-5 rounded-3xl bg-slate-50/70 border border-slate-100 space-y-3 hover:border-cyan-200 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <span class="text-[11px] font-extrabold text-cyan-600 uppercase tracking-wider">Kriteria 5</span>
                            <h4 class="text-sm font-bold text-slate-900">{{ $criteriaInfo['c5']['title'] }}</h4>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border" :class="getStrata(c5).cls" x-text="getStrata(c5).label"></span>
                            <input type="number" name="c5_score" x-model.number="c5" min="70" max="100" required
                                   :class="getStrata(c5).inputCls"
                                   class="w-20 px-3 py-1.5 rounded-xl border text-sm font-black text-center focus:ring-2 outline-none transition">
                            <span class="text-xs text-slate-400">/ 100</span>
                        </div>
                    </div>
                    
                    <p class="text-xs text-slate-500 bg-white p-3 rounded-xl border border-slate-100">
                        <strong>Panduan Rubrik ({{ $roleInActivity }}):</strong> 
                        {{ $roleInActivity === 'PML' ? $criteriaInfo['c5']['pml_rubric'] : ($roleInActivity === 'Pengolahan' ? ($criteriaInfo['c5']['pengolahan_rubric'] ?? $criteriaInfo['c5']['ppl_rubric']) : $criteriaInfo['c5']['ppl_rubric']) }}
                    </p>

                    <input type="range" x-model.number="c5" min="70" max="100" step="1" 
                           :class="getStrata(c5).accentCls"
                           class="w-full cursor-pointer">
                    @include('partials.score-strata', ['model' => 'c5'])
                </div>

            </div>

            <!-- FLAG SELECTION SECTION (Wajib: Rekomendasi Baik, Reguler/Netral, Blacklist) -->
            <div class="p-6 rounded-3xl bg-gradient-to-br from-slate-50 to-blue-50/40 border border-slate-200/80 space-y-4">
                <div>
                    <span class="text-[11px] font-extrabold text-indigo-600 uppercase tracking-wider block">Status Flag Kinerja BPS (Wajib) <span class="text-rose-500">*</span></span>
                    <h3 class="text-base font-bold text-slate-900 mt-0.5">Tentukan Rekomendasi / Flag untuk Petugas Ini</h3>
                    <p class="text-xs text-slate-500">Wajib pilih salah satu flag kinerja untuk panduan rekrutmen kegiatan BPS selanjutnya.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    
                    <!-- Flag Rekomendasi Baik -->
                    <label :class="flagType === 'rekomendasi_baik' ? 'bg-emerald-100/90 border-emerald-500 ring-2 ring-emerald-400/50' : 'bg-emerald-50/40 border-emerald-200/80 hover:bg-emerald-50 hover:border-emerald-300'"
                           class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition shadow-2xs">
                        <input type="radio" name="flag_type" value="rekomendasi_baik" x-model="flagType" required class="sr-only">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                                <i data-lucide="star" class="w-4 h-4 fill-emerald-600 text-emerald-600"></i>
                            </div>
                            <span :class="flagType === 'rekomendasi_baik' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-400 border border-emerald-200'"
                                  class="w-4 h-4 rounded-full flex items-center justify-center text-[10px]">✓</span>
                        </div>
                        <span class="font-bold text-sm text-emerald-950">🌟 Rekomendasi Baik</span>
                        <span class="text-xs text-emerald-800/80 mt-1">Mitra berkinerja unggul, sangat direkomendasikan &amp; diprioritaskan di kegiatan berikutnya.</span>
                    </label>

                    <!-- Flag Standar / Netral -->
                    <label :class="flagType === 'netral' ? 'bg-blue-100/90 border-blue-500 ring-2 ring-blue-400/50' : 'bg-blue-50/40 border-blue-200/80 hover:bg-blue-50 hover:border-blue-300'"
                           class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition shadow-2xs">
                        <input type="radio" name="flag_type" value="netral" x-model="flagType" required class="sr-only">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center font-bold">
                                <i data-lucide="check" class="w-4 h-4 text-blue-600"></i>
                            </div>
                            <span :class="flagType === 'netral' ? 'bg-blue-600 text-white' : 'bg-white text-blue-400 border border-blue-200'"
                                  class="w-4 h-4 rounded-full flex items-center justify-center text-[10px]">✓</span>
                        </div>
                        <span class="font-bold text-sm text-blue-950">📋 Reguler / Netral</span>
                        <span class="text-xs text-blue-800/80 mt-1">Kinerja reguler sesuai SOP standar tanpa catatan khusus.</span>
                    </label>

                    <!-- Flag Blacklist -->
                    <label :class="flagType === 'blacklist' ? 'bg-rose-100/90 border-rose-500 ring-2 ring-rose-400/50' : 'bg-rose-50/40 border-rose-200/80 hover:bg-rose-50 hover:border-rose-300'"
                           class="relative flex flex-col p-4 rounded-2xl border cursor-pointer transition shadow-2xs">
                        <input type="radio" name="flag_type" value="blacklist" x-model="flagType" required class="sr-only">
                        <div class="flex items-center justify-between mb-2">
                            <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold">
                                <i data-lucide="shield-alert" class="w-4 h-4 text-rose-600"></i>
                            </div>
                            <span :class="flagType === 'blacklist' ? 'bg-rose-600 text-white' : 'bg-white text-rose-400 border border-rose-200'"
                                  class="w-4 h-4 rounded-full flex items-center justify-center text-[10px]">✓</span>
                        </div>
                        <span class="font-bold text-sm text-rose-950">⛔ Blacklist BPS</span>
                        <span class="text-xs text-rose-800/80 mt-1">Pelanggaran berat / indisipliner / reka data. Peringatan internal bagi organik BPS.</span>
                    </label>

                </div>

                <!-- Contextual Reason Field (Wajib Diisi) -->
                <div class="pt-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        <span x-text="flagType === 'rekomendasi_baik' ? 'Catatan Keunggulan / Rekomendasi Mitra' : (flagType === 'blacklist' ? 'Alasan Penandaan Blacklist Internal' : 'Alasan / Keterangan Status Flag')"></span>
                        <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="reason_note" required minlength="3"
                           :placeholder="flagType === 'rekomendasi_baik' ? 'Contoh: Mitra sangat teliti, cekatan, dan cepat menyelesaikan target dengan akurat' : (flagType === 'blacklist' ? 'Contoh: Terbukti manipulasi data dan mangkir dari pengawasan' : 'Contoh: Kinerja sesuai standar SOP tanpa kendala berarti')"
                           value="{{ old('reason_note', $existingEval ? ($existingEval->flag_type === 'blacklist' ? $existingEval->blacklist_reason : $existingEval->recommendation_reason) : ($officer->is_blacklisted ? $officer->blacklist_reason : $officer->recommendation_reason)) }}"
                           :class="flagType === 'rekomendasi_baik' ? 'bg-emerald-50/70 border-emerald-300 focus:border-emerald-500 focus:ring-emerald-100' : (flagType === 'blacklist' ? 'bg-rose-50/70 border-rose-300 focus:border-rose-500 focus:ring-rose-100' : 'bg-blue-50/70 border-blue-300 focus:border-blue-500 focus:ring-blue-100')"
                           class="w-full px-4 py-2.5 rounded-xl border text-xs focus:ring-2 outline-none transition">
                </div>
            </div>

            <!-- GRADE PETUGAS SECTION (Grade A - E) -->
            <div class="p-6 rounded-3xl bg-gradient-to-br from-indigo-50/50 to-slate-50 border border-indigo-200/70 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-extrabold text-indigo-600 uppercase tracking-wider block">Klasifikasi Spesialisasi &amp; Grade Mitra</span>
                        <h3 class="text-base font-bold text-slate-900 mt-0.5">Tetapkan Grade Petugas (A – E)</h3>
                        <p class="text-xs text-slate-500">Menentukan kecocokan penugasan survei/sensus berdasarkan ketangguhan fisik, ketelatenan instrumen, dan integritas.</p>
                    </div>
                    <div x-show="grade" x-cloak class="flex items-center gap-2">
                        <span class="px-3 py-1 rounded-full bg-indigo-600 text-white text-xs font-extrabold" x-text="'Terpilih: Grade ' + grade"></span>
                        <button type="button" @click="grade = ''" class="text-[11px] text-slate-400 hover:text-rose-600 underline">Reset</button>
                    </div>
                </div>

                <!-- Optional Sub-Score Helper (1.0 - 5.0) -->
                <div class="p-4 rounded-2xl bg-white border border-indigo-100 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-700">Kalkulator Bantu Grade (Skala 1.0 – 5.0)</span>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500">Saran Sistem: <strong class="text-indigo-700" x-text="'Grade ' + suggestedGrade"></strong></span>
                            <button type="button" @click="applySuggestedGrade()" class="px-3 py-1 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition">
                                Terapkan Grade <span x-text="suggestedGrade"></span>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <label class="font-semibold text-slate-600 block mb-1">Fisik &amp; Daya Jelajah: <strong class="text-blue-700" x-text="fisikScore"></strong></label>
                            <input type="range" x-model.number="fisikScore" min="1" max="5" step="0.1" class="w-full accent-blue-600">
                        </div>
                        <div>
                            <label class="font-semibold text-slate-600 block mb-1">Ketelatenan Instrumen: <strong class="text-indigo-700" x-text="telatenScore"></strong></label>
                            <input type="range" x-model.number="telatenScore" min="1" max="5" step="0.1" class="w-full accent-indigo-600">
                        </div>
                        <div>
                            <label class="font-semibold text-slate-600 block mb-1">Loyalitas &amp; Kerahasiaan: <strong class="text-emerald-700" x-text="loyalScore"></strong></label>
                            <input type="range" x-model.number="loyalScore" min="1" max="5" step="0.1" class="w-full accent-emerald-600">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                        <input type="checkbox" x-model="integrityViolation" class="rounded border-rose-300 text-rose-600">
                        <span>Terdapat flag pelanggaran integritas data / SOP berat (otomatis Grade E)</span>
                    </label>
                </div>

                <!-- 5 Grade Selection Cards -->
                <div class="grid grid-cols-1 gap-2.5">
                    @foreach($gradeInfo as $gCode => $gData)
                        <label :class="grade === '{{ $gCode }}' ? '{{ $gData['card_active'] }}' : 'bg-white border-slate-200 hover:border-indigo-200'"
                               class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl border cursor-pointer transition shadow-2xs">
                            <input type="radio" name="grade" value="{{ $gCode }}" x-model="grade" class="sr-only">
                            <div class="flex items-start gap-3">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-black border {{ $gData['badge_class'] }} flex-shrink-0">
                                    Grade {{ $gCode }}
                                </span>
                                <div class="space-y-0.5">
                                    <div class="font-bold text-sm text-slate-900">{{ $gData['title'] }}</div>
                                    <p class="text-xs text-slate-600">{{ $gData['description'] }}</p>
                                    <p class="text-[11px] text-slate-500">
                                        <span class="font-semibold text-slate-700">Kriteria:</span> {{ $gData['criteria'] }} &bull;
                                        <span class="font-semibold text-indigo-700">Rekomendasi:</span> {{ $gData['recommendation'] }}
                                    </p>
                                </div>
                            </div>
                            <span :class="grade === '{{ $gCode }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-400'"
                                  class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] flex-shrink-0 self-end sm:self-center">✓</span>
                        </label>
                    @endforeach
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penetapan Grade / Rekomendasi Survei (Opsional):</label>
                    <input type="text" name="grade_notes"
                           value="{{ old('grade_notes', $existingEval?->grade_notes ?? $officer->grade_notes) }}"
                           placeholder="Contoh: Sangat cocok untuk Susenas Kor atau Wilkerstat medan perbukitan..."
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none bg-white">
                </div>
            </div>

            <!-- Quick Tags / Alasan Evaluasi Cepat -->
            @php
                $selectedTags = old('quick_tags', $existingEval?->quick_tags ?? []);
                $isLocked = $existingEval && $existingEval->isFinal() && !Auth::user()->canUnlockFinalEvaluation();
            @endphp

            @if($isLocked)
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center gap-3">
                    <i data-lucide="lock" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
                    <div>
                        <strong>Penilaian Terkunci (FINAL)</strong> &mdash; Penilaian ini telah difinalisasi pada {{ $existingEval->finalized_at?->format('d M Y H:i') ?? '-' }}. Hubungi Admin BPS jika membutuhkan pembukaan kunci untuk revisi.
                    </div>
                </div>
            @endif

            <div class="p-5 rounded-3xl bg-slate-50/80 border border-slate-200/70 space-y-3"
                 x-data="{
                    selectedTags: @js(array_values($selectedTags)),
                    toggleTag(tag) {
                        if (this.selectedTags.includes(tag)) {
                            this.selectedTags = this.selectedTags.filter(t => t !== tag);
                        } else {
                            this.selectedTags.push(tag);
                            const ta = document.getElementById('organik-comments-textarea');
                            if (ta && !ta.value.includes(tag)) {
                                ta.value = (ta.value.trim() ? ta.value.trim() + '; ' : '') + tag;
                            }
                        }
                    }
                 }">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Quick Tags / Alasan Evaluasi Cepat (Opsional)
                    </label>
                    <span class="text-[11px] text-slate-400">Klik tag untuk menandai &amp; menambahkan ke catatan</span>
                </div>

                <div class="space-y-2">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($quickTags['positive'] ?? [] as $tag)
                            <button type="button" @click="toggleTag('{{ $tag }}')"
                                    :class="selectedTags.includes('{{ $tag }}') ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-emerald-700 border-emerald-200 hover:bg-emerald-50'"
                                    class="px-2.5 py-1 rounded-full border text-[11px] font-bold transition">
                                + {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($quickTags['improvement'] ?? [] as $tag)
                            <button type="button" @click="toggleTag('{{ $tag }}')"
                                    :class="selectedTags.includes('{{ $tag }}') ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-amber-700 border-amber-200 hover:bg-amber-50'"
                                    class="px-2.5 py-1 rounded-full border text-[11px] font-bold transition">
                                ! {{ $tag }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <template x-for="tag in selectedTags" :key="tag">
                    <input type="hidden" name="quick_tags[]" :value="tag">
                </template>
            </div>

            <!-- Comment / Justification Textarea -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Catatan Deskripsi Evaluasi Kinerja (Wajib Diisi)
                </label>
                <textarea id="organik-comments-textarea" name="comments" rows="4" required minlength="5"
                          placeholder="Tuliskan catatan konfirmasi, hasil uji petik/spotcheck, atau alasan evaluasi organik terhadap petugas ini..."
                          class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">{{ old('comments', $existingEval ? $existingEval->comments : '') }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">Minimal 5 karakter. Catatan ini tersimpan sebagai rekaman resmi evaluasi BPS.</p>
            </div>

            <!-- Submit Button (Draft vs Final) -->
            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-500">
                    Status Saat Ini:
                    @if($existingEval)
                        <span class="px-2 py-0.5 rounded-full font-extrabold text-[10px] {{ $existingEval->isDraft() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $existingEval->isDraft() ? 'DRAFT' : 'FINAL' }}
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-slate-100 text-slate-600">BARU</span>
                    @endif
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="{{ $backUrl }}" 
                       class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                        Batal
                    </a>
                    @if(!$isLocked)
                        <button type="submit" name="action_type" value="draft"
                                class="px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
                            <i data-lucide="file-edit" class="w-4 h-4"></i>
                            <span>Simpan Draft</span>
                        </button>
                        <button type="submit" name="action_type" value="final"
                                class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                            <span>Finalisasi &amp; Simpan</span>
                        </button>
                    @endif
                </div>
            </div>

        </form>

    </div>

</div>
@endsection

