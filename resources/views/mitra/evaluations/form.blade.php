@extends('layouts.app')

@section('title', 'Penilaian Kinerja - ' . $targetOfficer->name)
@section('page-title', 'Formulir Penilaian Kinerja Tim')
@section('page-subtitle', 'Evaluasi 5 kriteria utama dan berikan alasan umpan balik konstruktif')

@section('header-actions')
<a href="{{ route('mitra.dashboard', ['year' => $activity->year, 'activity_id' => $activity->id]) }}" 
   class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
    <span>Kembali ke Dashboard</span>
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

    <!-- Target Officer Profile Banner -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center font-black text-xl shadow-md {{ $targetRoleType === 'pml' ? 'bg-purple-600 text-white shadow-purple-500/20' : 'bg-emerald-600 text-white shadow-emerald-500/20' }}">
                {{ strtoupper(substr($targetOfficer->name, 0, 1)) }}
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-slate-900">{{ $targetOfficer->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $targetRoleType === 'pml' ? 'bg-purple-100 text-purple-700' : ($targetRoleType === 'pengolahan' ? 'bg-cyan-100 text-cyan-800' : 'bg-emerald-100 text-emerald-700') }}">
                        {{ $targetRoleType === 'pml' ? 'PML (Pemeriksa / Pengawas)' : ($targetRoleType === 'pengolahan' ? 'Petugas Pengolahan' : 'PPL (Petugas Pendata)') }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $targetOfficer->email }} &bull; Wilayah Kec. {{ $targetOfficer->district }}
                </p>
                <p class="text-xs font-semibold text-blue-600 mt-1">
                    Kegiatan: {{ $activity->name }} ({{ $activity->year }})
                </p>
            </div>
        </div>

        <!-- Live Score Calculation Box (Pastel) -->
        <div class="p-4 rounded-2xl bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100 text-center min-w-[160px]">
            <span class="text-[11px] font-bold text-blue-900 uppercase tracking-wider block">Nilai Rata-Rata</span>
            <span class="text-3xl font-black text-blue-700 mt-1 block" x-text="average"></span>
            <span class="mt-1 inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border" :class="getStrata(average).cls" x-text="getStrata(average).label"></span>
        </div>
    </div>

    <!-- Evaluation Form -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        
        <form method="POST" action="{{ route('mitra.evaluations.store', ['activity' => $activity, 'targetOfficer' => $targetOfficer, 'evaluationType' => $evaluationType]) }}" class="space-y-8">
            @csrf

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
                        <strong>Panduan Rubrik Penilaian:</strong> 
                        {{ $targetRoleType === 'pml' ? $criteriaInfo['c1']['pml_rubric'] : ($targetRoleType === 'pengolahan' ? ($criteriaInfo['c1']['pengolahan_rubric'] ?? $criteriaInfo['c1']['ppl_rubric']) : $criteriaInfo['c1']['ppl_rubric']) }}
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
                        <strong>Panduan Rubrik Penilaian:</strong> 
                        {{ $targetRoleType === 'pml' ? $criteriaInfo['c2']['pml_rubric'] : ($targetRoleType === 'pengolahan' ? ($criteriaInfo['c2']['pengolahan_rubric'] ?? $criteriaInfo['c2']['ppl_rubric']) : $criteriaInfo['c2']['ppl_rubric']) }}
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
                        <strong>Panduan Rubrik Penilaian:</strong> 
                        {{ $targetRoleType === 'pml' ? $criteriaInfo['c3']['pml_rubric'] : ($targetRoleType === 'pengolahan' ? ($criteriaInfo['c3']['pengolahan_rubric'] ?? $criteriaInfo['c3']['ppl_rubric']) : $criteriaInfo['c3']['ppl_rubric']) }}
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
                        <strong>Panduan Rubrik Penilaian:</strong> 
                        {{ $targetRoleType === 'pml' ? $criteriaInfo['c4']['pml_rubric'] : ($targetRoleType === 'pengolahan' ? ($criteriaInfo['c4']['pengolahan_rubric'] ?? $criteriaInfo['c4']['ppl_rubric']) : $criteriaInfo['c4']['ppl_rubric']) }}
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
                        <strong>Panduan Rubrik Penilaian:</strong> 
                        {{ $targetRoleType === 'pml' ? $criteriaInfo['c5']['pml_rubric'] : ($targetRoleType === 'pengolahan' ? ($criteriaInfo['c5']['pengolahan_rubric'] ?? $criteriaInfo['c5']['ppl_rubric']) : $criteriaInfo['c5']['ppl_rubric']) }}
                    </p>

                    <input type="range" x-model.number="c5" min="70" max="100" step="1" 
                           :class="getStrata(c5).accentCls"
                           class="w-full cursor-pointer">
                    @include('partials.score-strata', ['model' => 'c5'])
                </div>

            </div>

            <!-- Quick Tags / Alasan Evaluasi Cepat -->
            @php
                $selectedTags = old('quick_tags', $existingEval?->quick_tags ?? []);
                $isLocked = $existingEval && $existingEval->isFinal();
            @endphp

            @if($isLocked)
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center gap-3">
                    <i data-lucide="lock" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
                    <div>
                        <strong>Penilaian Terkunci (FINAL)</strong> &mdash; Penilaian Anda sudah difinalisasi dan terkunci. Hubungi Admin BPS jika membutuhkan perubahan.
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
                            const ta = document.getElementById('mitra-comments-textarea');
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
                    <span class="text-[11px] text-slate-400">Klik tag untuk menandai &amp; mengisi catatan</span>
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

            <!-- Comment Textarea -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                    Alasan / Komentar Penilaian Terhadap Petugas (Wajib Diisi)
                </label>
                <textarea id="mitra-comments-textarea" name="comments" rows="4" required minlength="5"
                          placeholder="Jelaskan alasan Anda memberikan nilai tersebut, aspek kerja yang menonjol, atau saran pengembangan untuk rekan/pengawas ini..."
                          class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">{{ old('comments', $existingEval ? $existingEval->comments : '') }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">Minimal 5 karakter. Komentar Anda akan sangat berguna sebagai evaluasi kerja tim.</p>
            </div>

            <!-- Submit Button (Draft vs Final) -->
            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-500">
                    Status:
                    @if($existingEval)
                        <span class="px-2 py-0.5 rounded-full font-extrabold text-[10px] {{ $existingEval->isDraft() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $existingEval->isDraft() ? 'DRAFT' : 'FINAL' }}
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-slate-100 text-slate-600">BARU</span>
                    @endif
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('mitra.dashboard', ['year' => $activity->year, 'activity_id' => $activity->id]) }}" 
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
                                class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                            <span>Finalisasi Nilai</span>
                        </button>
                    @endif
                </div>
            </div>

        </form>

    </div>

</div>
@endsection
