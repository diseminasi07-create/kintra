@extends('layouts.app')

@section('title', 'Rekapitulasi & Penilaian')
@section('page-title', 'Rekapitulasi & Penilaian Petugas')
@section('page-subtitle', 'Matriks evaluasi kinerja 360-derajat tim lapangan dan rekomendasi organik BPS')

@section('header-actions')
<!-- Year & Activity Filter Bar -->
<form method="GET" action="{{ route('admin.recap.index') }}" class="flex items-center gap-2">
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

    <!-- Top Action Bar & Weight Breakdown & Mitra Visibility Toggle -->
    @if($currentActivity)
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-sm text-slate-900">{{ $currentActivity->name }}</h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                        {{ $currentActivity->year }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $currentActivity->show_scores_to_mitra ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $currentActivity->show_scores_to_mitra ? 'Nilai Dibuka untuk Mitra' : 'Nilai Ditutup dari Mitra' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500">
                    Formula Nilai Akhir: (Nilai Tim &times; <strong>{{ $currentActivity->team_weight }}%</strong>) + (Nilai Organik &times; <strong>{{ $currentActivity->organik_weight }}%</strong>)
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(Auth::user()->isStrictAdmin())
                    <!-- Toggle Score Visibility for Mitra -->
                    <form method="POST" action="{{ route('admin.activities.toggle-scores', $currentActivity) }}">
                        @csrf
                        <button type="submit" 
                                title="{{ $currentActivity->show_scores_to_mitra ? 'Klik untuk menutup nilai dari tampilan Mitra' : 'Klik untuk mempublikasikan nilai ke akun Mitra' }}"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 {{ $currentActivity->show_scores_to_mitra ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                            <i data-lucide="{{ $currentActivity->show_scores_to_mitra ? 'eye-off' : 'eye' }}" class="w-4 h-4"></i>
                            <span>{{ $currentActivity->show_scores_to_mitra ? 'Tutup Akses Nilai Mitra' : 'Buka / Publikasikan Nilai ke Mitra' }}</span>
                        </button>
                    </form>
                @endif

                @php
                    $exportQuery = request()->only(['district', 'team_id', 'role', 'score_range', 'eval_status', 'grade', 'search']);
                @endphp

                <!-- Cetak / PDF Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" @click.away="open = false"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1.5">
                        <i data-lucide="printer" class="w-4 h-4 text-slate-600"></i>
                        <span>Cetak / PDF</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                    </button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-1.5 w-52 bg-white rounded-2xl shadow-lg border border-slate-200 py-1.5 z-30 text-xs">
                        <a href="{{ route('admin.recap.print', array_merge(['activity' => $currentActivity, 'level' => 'akhir'], $exportQuery)) }}" target="_blank" class="block px-4 py-2 hover:bg-slate-50 font-semibold text-slate-700">Cetak Rekap Nilai Akhir</a>
                        <a href="{{ route('admin.recap.print', array_merge(['activity' => $currentActivity, 'level' => 'kecamatan'], $exportQuery)) }}" target="_blank" class="block px-4 py-2 hover:bg-slate-50 font-semibold text-slate-700">Cetak Rekap Per Kecamatan</a>
                        <a href="{{ route('admin.recap.print', array_merge(['activity' => $currentActivity, 'level' => 'tim'], $exportQuery)) }}" target="_blank" class="block px-4 py-2 hover:bg-slate-50 font-semibold text-slate-700">Cetak Rekap Per Tim</a>
                    </div>
                </div>

                <!-- Ekspor Excel / CSV Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" @click.away="open = false"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Ekspor Laporan</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                    </button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-1.5 w-60 bg-white rounded-2xl shadow-lg border border-slate-200 py-1.5 z-30 text-xs">
                        <p class="px-4 py-1 text-[10px] font-bold text-slate-400 uppercase">Excel (.xlsx)</p>
                        <a href="{{ route('admin.recap.export', array_merge(['activity' => $currentActivity, 'level' => 'akhir', 'format' => 'xlsx'], $exportQuery)) }}" class="block px-4 py-2 hover:bg-emerald-50 font-semibold text-slate-700">Rekap Nilai Akhir (.xlsx)</a>
                        <a href="{{ route('admin.recap.export', array_merge(['activity' => $currentActivity, 'level' => 'kecamatan', 'format' => 'xlsx'], $exportQuery)) }}" class="block px-4 py-2 hover:bg-emerald-50 font-semibold text-slate-700">Rekap Per Kecamatan (.xlsx)</a>
                        <a href="{{ route('admin.recap.export', array_merge(['activity' => $currentActivity, 'level' => 'tim', 'format' => 'xlsx'], $exportQuery)) }}" class="block px-4 py-2 hover:bg-emerald-50 font-semibold text-slate-700">Rekap Per Tim (.xlsx)</a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <p class="px-4 py-1 text-[10px] font-bold text-slate-400 uppercase">CSV (.csv)</p>
                        <a href="{{ route('admin.recap.export', array_merge(['activity' => $currentActivity, 'level' => 'akhir', 'format' => 'csv'], $exportQuery)) }}" class="block px-4 py-2 hover:bg-blue-50 font-semibold text-slate-700">Rekap Nilai Akhir (.csv)</a>
                        <a href="{{ route('admin.recap.export', array_merge(['activity' => $currentActivity, 'level' => 'kecamatan', 'format' => 'csv'], $exportQuery)) }}" class="block px-4 py-2 hover:bg-blue-50 font-semibold text-slate-700">Rekap Per Kecamatan (.csv)</a>
                        <a href="{{ route('admin.recap.export', array_merge(['activity' => $currentActivity, 'level' => 'tim', 'format' => 'csv'], $exportQuery)) }}" class="block px-4 py-2 hover:bg-blue-50 font-semibold text-slate-700">Rekap Per Tim (.csv)</a>
                    </div>
                </div>
            </div>

        </div>
    @endif

    <!-- Multi-Filter & Search Bar -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.recap.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            <input type="hidden" name="activity_id" value="{{ $selectedActivityId }}">

            <div class="lg:col-span-3 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}" placeholder="Nama, email, SOBAT ID, desa..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
            </div>

            <div class="lg:col-span-2">
                <select name="district" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ $districtFilter == $d ? 'selected' : '' }}>Kec. {{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="team_id" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Semua Tim Lapangan</option>
                    @foreach($teamsList as $tm)
                        <option value="{{ $tm['id'] }}" {{ (string)$teamFilter === (string)$tm['id'] ? 'selected' : '' }}>{{ $tm['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-1">
                <select name="role" onchange="this.form.submit()" class="w-full px-2.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Jabatan</option>
                    <option value="PML" {{ $roleFilter == 'PML' ? 'selected' : '' }}>PML</option>
                    <option value="PPL" {{ $roleFilter == 'PPL' ? 'selected' : '' }}>PPL</option>
                    <option value="Pengolahan" {{ $roleFilter == 'Pengolahan' ? 'selected' : '' }}>Pengolahan</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <select name="score_range" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Semua Rentang Skor</option>
                    <option value=">=90" {{ $scoreRangeFilter == '>=90' ? 'selected' : '' }}>Sangat Baik (&ge; 90)</option>
                    <option value="80-89" {{ $scoreRangeFilter == '80-89' ? 'selected' : '' }}>Baik (80 - 89.99)</option>
                    <option value="<80" {{ $scoreRangeFilter == '<80' ? 'selected' : '' }}>Perlu Pembinaan (&lt; 80)</option>
                    <option value="gap_anomaly" {{ $scoreRangeFilter == 'gap_anomaly' ? 'selected' : '' }}>Anomali Gap (&ge; 10)</option>
                </select>
            </div>

            <div class="lg:col-span-2 flex items-center gap-1.5">
                <select name="eval_status" onchange="this.form.submit()" class="w-full px-2.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Status</option>
                    <option value="final" {{ $evalStatusFilter == 'final' ? 'selected' : '' }}>Final</option>
                    <option value="draft" {{ $evalStatusFilter == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="belum" {{ $evalStatusFilter == 'belum' ? 'selected' : '' }}>Belum Dinilai</option>
                </select>
                <select name="grade" onchange="this.form.submit()" class="w-full px-2.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Grade</option>
                    <option value="A" {{ ($gradeFilter ?? '') === 'A' ? 'selected' : '' }}>Grade A</option>
                    <option value="B" {{ ($gradeFilter ?? '') === 'B' ? 'selected' : '' }}>Grade B</option>
                    <option value="C" {{ ($gradeFilter ?? '') === 'C' ? 'selected' : '' }}>Grade C</option>
                    <option value="D" {{ ($gradeFilter ?? '') === 'D' ? 'selected' : '' }}>Grade D</option>
                    <option value="E" {{ ($gradeFilter ?? '') === 'E' ? 'selected' : '' }}>Grade E</option>
                    <option value="none" {{ ($gradeFilter ?? '') === 'none' ? 'selected' : '' }}>Belum</option>
                </select>
                <button type="submit" class="px-3 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition flex-shrink-0">
                    Filter
                </button>
                @if($search || $districtFilter || $teamFilter || $roleFilter || $scoreRangeFilter || $evalStatusFilter || ($gradeFilter ?? ''))
                    <a href="{{ route('admin.recap.index', ['year' => $selectedYear, 'activity_id' => $selectedActivityId]) }}" class="p-2.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition flex-shrink-0" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Matrix Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-5 py-4">Petugas</th>
                        <th class="px-5 py-4">Jabatan</th>
                        <th class="px-5 py-4">Wilayah & Tim</th>
                        <th class="px-5 py-4 text-center">Nilai Tim (Lapangan)</th>
                        <th class="px-5 py-4 text-center">Rekomendasi Organik</th>
                        <th class="px-5 py-4 text-center">Selisih (Gap)</th>
                        <th class="px-5 py-4 text-center">Nilai Akhir</th>
                        <th class="px-5 py-4 text-center">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recapData as $row)
                        @php
                            $off = $row['officer'];
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition {{ $off->is_blacklisted ? 'bg-rose-50/30' : '' }}">
                            <!-- Officer Name & Email & Blacklist Indicator -->
                            <td class="px-5 py-4 font-medium">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs {{ $off->is_blacklisted ? 'bg-rose-100 text-rose-700' : ($row['role'] === 'PML' ? 'bg-purple-100 text-purple-800' : 'bg-emerald-100 text-emerald-800') }}">
                                        {{ strtoupper(substr($off->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-sm text-slate-900">{{ $off->name }}</span>
                                            @if($off->grade && isset($gradeInfo[$off->grade]))
                                                @php $gm = $gradeInfo[$off->grade]; @endphp
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold border {{ $gm['badge_class'] }}" title="{{ $gm['title'] }} — {{ $gm['recommendation'] }}">
                                                    Grade {{ $off->grade }}
                                                </span>
                                            @endif
                                            @if($off->is_blacklisted)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200" title="Alasan: {{ $off->blacklist_reason ?: 'Ditandai Blacklist' }}">
                                                    BLACKLIST (BPS)
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400">{{ $off->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Role Badge -->
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $row['role'] === 'PML' ? 'bg-purple-50 text-purple-700 border border-purple-200/60' : ($row['role'] === 'Pengolahan' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200/60' : 'bg-emerald-50 text-emerald-700 border border-emerald-200/60') }}">
                                    {{ $row['role'] }}
                                </span>
                            </td>

                            <!-- District & Team -->
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">Kec. {{ $row['district'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $row['team_name'] }}</div>
                            </td>

                            <!-- Team Score -->
                            <td class="px-5 py-4 text-center">
                                @if($row['team_score'] !== null)
                                    <div>
                                        <span class="text-sm font-extrabold text-slate-900">{{ number_format($row['team_score'], 2) }}</span>
                                        <div class="text-[10px] text-slate-400">({{ $row['team_eval_count'] }} penilai)</div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic text-[11px]">Belum dinilai</span>
                                @endif
                            </td>

                            <!-- Organik Recommendation Score -->
                            <td class="px-5 py-4 text-center">
                                @if($row['organik_score'] !== null)
                                    <div>
                                        <span class="px-2.5 py-1 rounded-xl bg-indigo-50 border border-indigo-200/70 text-indigo-700 text-sm font-extrabold">
                                            {{ number_format($row['organik_score'], 2) }}
                                        </span>
                                        <div class="text-[10px] text-indigo-600 font-semibold mt-1">
                                            {{ $row['organik_count'] }} Review Organik
                                        </div>
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/60">
                                        Belum Direview
                                    </span>
                                @endif
                            </td>

                            <!-- Gap Indicator (Organik - Tim) -->
                            <td class="px-5 py-4 text-center">
                                @if($row['score_gap'] !== null)
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-black {{ $row['is_gap_anomaly'] ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-100 text-slate-700' }}"
                                          title="Selisih Rekomendasi Organik dikurangi Nilai Tim">
                                        {{ $row['score_gap'] > 0 ? '+' : '' }}{{ number_format($row['score_gap'], 2) }}
                                    </span>
                                    @if($row['is_gap_anomaly'])
                                        <div class="text-[9px] font-extrabold text-rose-600 mt-1">Anomali (&ge;10)</div>
                                    @endif
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>

                            <!-- Final Composite Score -->
                            <td class="px-5 py-4 text-center">
                                @if($row['final_score'] !== null)
                                    <span class="px-3 py-1 rounded-2xl font-black text-sm {{ $row['final_score'] >= 90 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($row['final_score'] >= 80 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-700') }}">
                                        {{ number_format($row['final_score'], 2) }}
                                    </span>
                                    @if($row['lowest_criterion'])
                                        <div class="text-[10px] text-slate-400 mt-1" title="Kriteria terendah: {{ $row['lowest_criterion']['label'] }} ({{ $row['lowest_criterion']['score'] }})">
                                            Terendah: {{ $row['lowest_criterion']['label'] }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>

                            <!-- Status Draft / Final -->
                            <td class="px-5 py-4 text-center">
                                @if($row['eval_status'] === 'final')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">FINAL</span>
                                @elseif($row['eval_status'] === 'draft')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">DRAFT</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">BELUM</span>
                                @endif
                            </td>

                            <!-- Action Buttons -->
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    
                                    @if(Auth::user()->canEvaluateOrganik())
                                        <!-- Input / Edit Organik Review Button -->
                                        <a href="{{ route('admin.evaluations.create', ['activity' => $currentActivity, 'officer' => $off, 'return_url' => url()->full()]) }}" 
                                           class="px-3 py-1.5 rounded-xl border font-bold text-xs transition flex items-center gap-1 {{ $row['my_organik_eval'] ? 'bg-indigo-50 hover:bg-indigo-100 border-indigo-200 text-indigo-700' : 'bg-blue-600 hover:bg-blue-700 border-blue-600 text-white shadow-2xs' }}"
                                           title="Beri / Ubah Nilai & Rekomendasi Organik BPS Anda">
                                            <i data-lucide="award" class="w-3.5 h-3.5"></i>
                                            <span>{{ $row['my_organik_eval'] ? 'Ubah Review Saya' : ($row['organik_count'] > 0 ? '+ Tambah Review' : 'Nilai Organik') }}</span>
                                        </a>

                                        @if($row['has_draft'])
                                            <form method="POST" action="{{ route('admin.recap.finalize', ['activity' => $currentActivity, 'officer' => $off]) }}">
                                                @csrf
                                                <button type="submit" class="p-2 rounded-xl text-emerald-600 hover:bg-emerald-50 transition" title="Finalisasi seluruh Draft penilaian petugas ini">
                                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @elseif($row['all_final'] && Auth::user()->canUnlockFinalEvaluation())
                                            <form method="POST" action="{{ route('admin.recap.unlock', ['activity' => $currentActivity, 'officer' => $off]) }}">
                                                @csrf
                                                <button type="submit" class="p-2 rounded-xl text-amber-600 hover:bg-amber-50 transition" title="Buka kunci Final menjadi Draft (Khusus Admin)">
                                                    <i data-lucide="unlock" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif

                                    <!-- Detail Modal Trigger / Page -->
                                    <a href="{{ route('admin.recap.detail', ['activity' => $currentActivity, 'officer' => $off]) }}" 
                                       class="p-2 rounded-xl text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition" title="Lihat Rincian Penilaian">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                <i data-lucide="clipboard-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p>Tidak ada data penugasan atau petugas yang ditemukan pada kegiatan ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
