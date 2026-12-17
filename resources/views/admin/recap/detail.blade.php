@extends('layouts.app')

@section('title', 'Rincian Penilaian - ' . $officer->name)
@section('page-title', 'Rincian Evaluasi Petugas')
@section('page-subtitle', 'Detail perolehan skor 5 kriteria dan catatan evaluasi dari tim lapangan & organik')

@section('header-actions')
<a href="{{ route('admin.recap.index', ['year' => $activity->year, 'activity_id' => $activity->id]) }}" 
   class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
    <i data-lucide="arrow-left" class="w-4 h-4"></i>
    <span>Kembali ke Rekap</span>
</a>
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Officer Profile Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-black text-xl flex items-center justify-center shadow-md shadow-blue-500/20">
                {{ strtoupper(substr($officer->name, 0, 1)) }}
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-xl font-bold text-slate-900">{{ $officer->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                        {{ $officer->email }}
                    </span>
                    @if($officer->grade)
                        @php $gradeMap = \App\Models\Officer::getGradeInfo(); $gm = $gradeMap[$officer->grade] ?? null; @endphp
                        @if($gm)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border {{ $gm['badge_class'] }}" title="{{ $gm['recommendation'] }}">
                                {{ $gm['title'] }}
                            </span>
                        @endif
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kecamatan {{ $officer->district }}, Desa {{ $officer->village ?? '-' }} &bull; {{ $activity->name }} ({{ $activity->year }})
                </p>
            </div>
        </div>

        <a href="{{ route('admin.evaluations.create', ['activity' => $activity, 'officer' => $officer, 'return_url' => url()->full()]) }}" 
           class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
            <i data-lucide="award" class="w-4 h-4"></i>
            <span>Beri / Ubah Nilai Organik BPS</span>
        </a>
    </div>

    <!-- Breakdown Rata-Rata 5 Kriteria & Penanda Terendah -->
    @if($criteriaBreakdown)
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Breakdown Rata-Rata 5 Kriteria</h3>
                    <p class="text-xs text-slate-500">Akumulasi seluruh penilaian masuk pada kegiatan ini</p>
                </div>
                @if($lowestCriterion)
                    <span class="px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold flex items-center gap-1.5 self-start sm:self-auto">
                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                        <span>Fokus Pembinaan: {{ $lowestCriterion['title'] }} ({{ number_format($lowestCriterion['score'], 2) }})</span>
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach($criteriaBreakdown as $key => $val)
                    @php
                        $isLowest = $lowestCriterion && $lowestCriterion['key'] === $key;
                    @endphp
                    <div class="p-3.5 rounded-2xl border {{ $isLowest ? 'bg-rose-50/70 border-rose-200' : 'bg-slate-50 border-slate-100' }} text-center">
                        <span class="text-[11px] font-bold {{ $isLowest ? 'text-rose-700' : 'text-slate-500' }} block truncate" title="{{ $criteriaInfo[$key]['title'] ?? strtoupper($key) }}">
                            {{ strtoupper($key) }} &bull; {{ $criteriaInfo[$key]['title'] ?? $key }}
                        </span>
                        <span class="text-xl font-black {{ $isLowest ? 'text-rose-700' : 'text-slate-900' }} mt-1 block">
                            {{ number_format($val, 2) }}
                        </span>
                        @if($isLowest)
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[9px] font-extrabold uppercase">Terendah</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Riwayat / Tren Kinerja Lintas Kegiatan & Tahun -->
    @if(!empty($historicalTrend))
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Riwayat &amp; Tren Kinerja Lintas Kegiatan / Tahun</h3>
                    <p class="text-xs text-slate-500">Rekam jejak nilai mitra pada seluruh kegiatan yang pernah diikuti</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">{{ count($historicalTrend) }} Kegiatan</span>
            </div>

            @if(count($historicalTrend) > 1)
                <div class="h-52">
                    <canvas id="officerHistoryChart"></canvas>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px]">
                        <tr>
                            <th class="px-4 py-2.5">Tahun</th>
                            <th class="px-4 py-2.5">Kegiatan</th>
                            <th class="px-4 py-2.5 text-center">Nilai Tim</th>
                            <th class="px-4 py-2.5 text-center">Nilai Organik</th>
                            <th class="px-4 py-2.5 text-center">Selisih (Gap)</th>
                            <th class="px-4 py-2.5 text-center">Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($historicalTrend as $hist)
                            <tr class="{{ $hist['activity_id'] === $activity->id ? 'bg-blue-50/40 font-semibold' : '' }}">
                                <td class="px-4 py-2.5">{{ $hist['year'] }}</td>
                                <td class="px-4 py-2.5">
                                    {{ $hist['name'] }}
                                    @if($hist['activity_id'] === $activity->id)
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 text-[9px] font-bold">Aktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center">{{ $hist['team_score'] !== null ? number_format($hist['team_score'], 2) : '-' }}</td>
                                <td class="px-4 py-2.5 text-center">{{ $hist['organik_score'] !== null ? number_format($hist['organik_score'], 2) : '-' }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    @if($hist['gap'] !== null)
                                        <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold {{ abs($hist['gap']) >= 10 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $hist['gap'] > 0 ? '+' : '' }}{{ number_format($hist['gap'], 2) }}
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center font-extrabold text-slate-900">{{ $hist['final_score'] !== null ? number_format($hist['final_score'], 2) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Evaluations List Cards -->
    <div class="space-y-4">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
            <i data-lucide="messages-square" class="w-4 h-4 text-blue-600"></i>
            <span>Daftar Formulir Penilaian Masuk ({{ $evaluations->count() }})</span>
        </h3>

        @forelse($evaluations as $eval)
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                
                <!-- Evaluator Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center text-xs font-bold {{ $eval->evaluation_type === 'organik_review' ? 'bg-indigo-100 text-indigo-700' : ($eval->evaluation_type === 'pml_to_ppl' ? 'bg-purple-100 text-purple-700' : (in_array($eval->evaluation_type, ['pengolahan_to_lapangan', 'pj_to_pengolahan']) ? 'bg-cyan-100 text-cyan-800' : 'bg-emerald-100 text-emerald-700')) }}">
                            {{ $eval->evaluation_type === 'organik_review' ? 'BPS' : ($eval->evaluation_type === 'pml_to_ppl' ? 'PML' : ($eval->evaluation_type === 'pengolahan_to_lapangan' ? 'OLH' : ($eval->evaluation_type === 'pj_to_pengolahan' ? 'PJP' : 'PPL'))) }}
                        </div>
                        <div>
                            <div class="font-bold text-sm text-slate-900">
                                Penilai: {{ $eval->evaluatorOfficer ? $eval->evaluatorOfficer->name : ($eval->evaluatorUser->name . ' (Pegawai Organik BPS)') }}
                            </div>
                            <div class="text-[11px] text-slate-400">
                                Tipe: 
                                <strong class="text-slate-600">
                                    @if($eval->evaluation_type === 'organik_review')
                                        Rekomendasi / Konfirmasi Organik BPS
                                    @elseif($eval->evaluation_type === 'pml_to_ppl')
                                        PML Supervisi Lapangan
                                    @elseif($eval->evaluation_type === 'ppl_to_pml')
                                        PPL terhadap PML Pembina
                                    @elseif($eval->evaluation_type === 'pengolahan_to_lapangan')
                                        Penilai Eksternal Pengolahan (Kualitas &amp; Ketelitian Data)
                                    @elseif($eval->evaluation_type === 'pj_to_pengolahan')
                                        Penanggung Jawab Pengolahan menilai Petugas Pengolahan
                                    @else
                                        Rekan PPL (Peer Review Tim)
                                    @endif
                                </strong>
                                &bull; {{ $eval->created_at->format('d M Y, H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="text-right flex items-center gap-2">
                        @if(($eval->status ?? 'final') === 'draft')
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">DRAFT</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">FINAL</span>
                        @endif
                        <div>
                            <span class="text-xs text-slate-400">Skor Rata-Rata:</span>
                            <span class="ml-1 px-3 py-1 rounded-xl text-sm font-black bg-blue-50 text-blue-700 border border-blue-100">
                                {{ number_format($eval->average_score, 2) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 5 Criteria Score Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-center">
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block truncate" title="1. Kualitas dan Akurasi Data">1. Kualitas Data</span>
                        <span class="text-base font-extrabold text-slate-900 mt-0.5 block">{{ $eval->c1_score }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block truncate" title="2. Ketepatan Waktu dan Target">2. Target Waktu</span>
                        <span class="text-base font-extrabold text-slate-900 mt-0.5 block">{{ $eval->c2_score }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block truncate" title="3. Kepatuhan SOP">3. Kepatuhan SOP</span>
                        <span class="text-base font-extrabold text-slate-900 mt-0.5 block">{{ $eval->c3_score }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 block truncate" title="4. Sikap Kerja dan Etika">4. Etika & Komunikasi</span>
                        <span class="text-base font-extrabold text-slate-900 mt-0.5 block">{{ $eval->c4_score }}</span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 col-span-2 sm:col-span-1">
                        <span class="text-[10px] font-bold text-slate-400 block truncate" title="5. Koordinasi dan Solusi">5. Koordinasi</span>
                        <span class="text-base font-extrabold text-slate-900 mt-0.5 block">{{ $eval->c5_score }}</span>
                    </div>
                </div>

                <!-- Comments / Justifications -->
                <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-100 text-xs space-y-2">
                    @if(!empty($eval->quick_tags))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($eval->quick_tags as $tag)
                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">
                                    # {{ $tag }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <div>
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Alasan / Catatan Penilai:</p>
                        <p class="text-slate-700 leading-relaxed italic">
                            "{{ $eval->comments }}"
                        </p>
                    </div>
                </div>

            </div>
        @empty
            <div class="p-12 text-center bg-white rounded-3xl border border-slate-200/80 text-slate-400 text-xs">
                Belum ada formulir penilaian yang masuk untuk petugas ini.
            </div>
        @endforelse
    </div>

</div>
@endsection

@if(!empty($historicalTrend) && count($historicalTrend) > 1)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('officerHistoryChart');
    if (!ctx) return;
    const histData = @json($historicalTrend);
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: histData.map(h => `${h.code} (${h.year})`),
            datasets: [
                {
                    label: 'Nilai Akhir',
                    data: histData.map(h => h.final_score),
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    borderWidth: 2.5,
                    tension: 0.3,
                    fill: true,
                    spanGaps: true
                },
                {
                    label: 'Nilai Tim',
                    data: histData.map(h => h.team_score),
                    borderColor: '#059669',
                    borderWidth: 2,
                    borderDash: [4, 4],
                    tension: 0.3,
                    spanGaps: true
                },
                {
                    label: 'Nilai Organik',
                    data: histData.map(h => h.organik_score),
                    borderColor: '#7C3AED',
                    borderWidth: 2,
                    tension: 0.3,
                    spanGaps: true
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
});
</script>
@endpush
@endif
