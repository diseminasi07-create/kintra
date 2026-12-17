@extends('layouts.app')

@section('title', 'Seleksi Mitra Kepka 2027 - KINTRA BPS')
@section('page_title', 'Seleksi Mitra Kepka 2027')
@section('page_subtitle', 'Penjaringan 500 mitra terpilih berdasarkan kuota proporsional per kecamatan dari basis SE 2026.')

@section('header_actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.kepka2027.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition">
            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
            <span>Ekspor Excel</span>
        </a>
        <a href="{{ route('admin.kepka2027.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-sm font-semibold shadow-xs transition">
            <i data-lucide="download" class="w-4 h-4"></i>
            <span>CSV</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $canOperate = !auth()->user()->isViewer();
    $districtQuotasJson = collect($districtQuotas)->keyBy('district_key')->toJson();
    $pastFlagMapJson = collect($pastFlagMap)->toJson();
@endphp

<div x-data="kepka2027Page({{ $districtQuotasJson }}, {{ $pastFlagMapJson }})" class="space-y-6">

    {{-- Flash / Warning Banners --}}
    @if(session('warning'))
        <div class="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 flex items-start gap-3 text-amber-900 shadow-xs">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('warning') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 flex items-start gap-3 text-rose-900 shadow-xs">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
            <div class="text-sm">
                <p class="font-semibold mb-1">Terdapat kesalahan pengisian:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @if(($overallSummary['full_districts'] ?? 0) > 0)
        <div class="rounded-2xl border border-amber-200 bg-amber-50/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-amber-900">
            <div class="flex items-center gap-2.5 text-sm">
                <i data-lucide="bell-ring" class="w-4 h-4 text-amber-600 shrink-0"></i>
                <span>
                    <strong>Peringatan Kuota Kecamatan:</strong>
                    Terdapat <strong>{{ $overallSummary['full_districts'] }}</strong> kecamatan yang kuotanya sudah terpenuhi atau melebihi batas proporsional.
                </span>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">
                Total Ditawarkan: {{ $overallSummary['total_offered'] }} / {{ $overallSummary['total_quota'] }}
            </span>
        </div>
    @endif

    {{-- Baseline Activity & Global Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mitra SE 2026</span>
                <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($overallSummary['total_se2026'] ?? 0) }}</div>
            <p class="mt-1 text-xs text-slate-500 truncate" title="{{ $baselineActivity?->name ?? 'Semua Mitra Terdaftar' }}">
                Basis: {{ $baselineActivity?->name ?? 'Semua Mitra Terdaftar' }}
            </p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Target Kuota</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="target" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold text-slate-900">{{ number_format($overallSummary['total_quota'] ?? $totalQuota) }}</div>
            <p class="mt-1 text-xs text-slate-500">Proporsional {{ count($districtQuotas) }} kecamatan</p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sudah Ditawarkan</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold text-emerald-700">{{ number_format($overallSummary['total_offered'] ?? 0) }}</div>
            <p class="mt-1 text-xs text-slate-500">
                {{ ($overallSummary['total_quota'] ?? 0) > 0 ? round(($overallSummary['total_offered'] / $overallSummary['total_quota']) * 100, 1) : 0 }}% dari target kuota
            </p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sisa Kuota</span>
                <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                </span>
            </div>
            @php $sisaGlobal = $overallSummary['remaining'] ?? 0; @endphp
            <div class="mt-3 text-2xl font-bold {{ $sisaGlobal < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ number_format($sisaGlobal) }}
            </div>
            <p class="mt-1 text-xs text-slate-500">
                {{ $sisaGlobal < 0 ? 'Melebihi target global' : 'Kuota tersedia' }}
            </p>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kecamatan Penuh</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold text-amber-700">{{ number_format($overallSummary['full_districts'] ?? 0) }}</div>
            <p class="mt-1 text-xs text-slate-500">Sudah terflag: {{ number_format($overallSummary['total_flagged'] ?? 0) }} mitra</p>
        </div>
    </div>

    {{-- Proportional Quota per Kecamatan --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Kuota Proporsional per Kecamatan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Klik kartu kecamatan untuk memfilter daftar mitra. Dihitung proporsional terhadap jumlah mitra SE 2026.</p>
            </div>
            @if($districtFilter)
                <a href="{{ route('admin.kepka2027.index', request()->except('district', 'page')) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    Reset Filter Kecamatan ({{ $districtFilter }})
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
            @forelse($districtQuotas as $dq)
                @php
                    $isSelected = $districtFilter === $dq['district_key'];
                    $pct = $dq['quota'] > 0 ? min(100, round(($dq['offered'] / $dq['quota']) * 100)) : ($dq['offered'] > 0 ? 100 : 0);
                    $barColor = $dq['is_over'] ? 'bg-rose-500' : ($dq['is_full'] ? 'bg-amber-500' : 'bg-blue-600');
                    $cardBorder = $isSelected
                        ? 'border-blue-500 ring-2 ring-blue-100 bg-blue-50/30'
                        : ($dq['is_over']
                            ? 'border-rose-200 bg-rose-50/30 hover:border-rose-300'
                            : ($dq['is_full']
                                ? 'border-amber-200 bg-amber-50/30 hover:border-amber-300'
                                : 'border-slate-200/80 hover:border-blue-300 bg-white'));
                @endphp
                <a href="{{ route('admin.kepka2027.index', array_merge(request()->except('page'), ['district' => $isSelected ? '' : $dq['district_key']])) }}"
                   class="block rounded-2xl border p-3.5 transition {{ $cardBorder }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="text-xs font-bold text-slate-800 leading-tight truncate" title="{{ $dq['district'] }}">
                            {{ $dq['district'] }}
                        </div>
                        @if($dq['is_over'])
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Melebihi</span>
                        @elseif($dq['is_full'])
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Penuh</span>
                        @endif
                    </div>

                    <div class="mt-2.5 flex items-baseline justify-between text-xs">
                        <span class="text-slate-500">SE2026: <strong class="text-slate-700">{{ $dq['se2026_count'] }}</strong></span>
                        <span class="font-semibold {{ $dq['is_over'] ? 'text-rose-700' : ($dq['is_full'] ? 'text-amber-700' : 'text-blue-700') }}">
                            {{ $dq['offered'] }} / {{ $dq['quota'] }}
                        </span>
                    </div>

                    <div class="mt-2 w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                    </div>

                    <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Sisa: <strong class="{{ $dq['remaining'] < 0 ? 'text-rose-600' : 'text-slate-700' }}">{{ $dq['remaining'] }}</strong></span>
                        <span>Terflag: {{ $dq['flagged'] }}</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full text-center py-6 text-sm text-slate-500">
                    Belum ada data kecamatan mitra.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Filter & Search Bar --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
        <form method="GET" action="{{ route('admin.kepka2027.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Cari Mitra</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Nama, SOBAT ID, email, kecamatan..."
                           class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Kecamatan</label>
                <select name="district" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districtQuotas as $dq)
                        <option value="{{ $dq['district_key'] }}" @selected($districtFilter === $dq['district_key'])>
                            {{ $dq['district'] }} ({{ $dq['offered'] }}/{{ $dq['quota'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Flag Kepka 2027</label>
                <select name="kepka_flag" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">Semua Flag</option>
                    <option value="unflagged" @selected($flagFilter === 'unflagged')>Belum Diflag</option>
                    @foreach($kepkaFlags as $key => $meta)
                        <option value="{{ $key }}" @selected($flagFilter === $key)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Status Penawaran</label>
                <select name="offered_status" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">Semua Status</option>
                    <option value="offered" @selected($offeredFilter === 'offered')>Masuk Kuota Ditawarkan</option>
                    <option value="reserve" @selected($offeredFilter === 'reserve')>Daftar Cadangan</option>
                    <option value="not_offered" @selected($offeredFilter === 'not_offered')>Belum Ditawarkan</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Urutkan</label>
                <div class="flex gap-2">
                    <select name="sort" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                        <option value="avg_desc" @selected($sort === 'avg_desc')>Nilai Akhir Tertinggi</option>
                        <option value="name_asc" @selected($sort === 'name_asc')>Nama A-Z</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition shrink-0">
                        Filter
                    </button>
                </div>
            </div>

            @if($activities2026->isNotEmpty())
                <div class="lg:col-span-6 pt-2 border-t border-slate-100 flex flex-wrap items-center gap-3 text-xs text-slate-600">
                    <span class="font-semibold text-slate-500">Basis Kegiatan Proporsi SE 2026:</span>
                    <select name="baseline_activity_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs bg-slate-50">
                        @foreach($activities2026 as $act)
                            <option value="{{ $act->id }}" @selected($baselineActivity && $baselineActivity->id === $act->id)>
                                {{ $act->name }} ({{ $act->year }})
                            </option>
                        @endforeach
                    </select>
                    <span class="text-slate-400">Target Kuota Total: <strong class="text-slate-700">{{ $totalQuota }}</strong></span>
                </div>
            @endif
        </form>
    </div>

    {{-- Officers Table --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Mitra &amp; Wilayah</th>
                        <th class="px-4 py-3.5">Nilai Akhir &amp; Grade</th>
                        <th class="px-4 py-3.5">Riwayat Flag Penilaian</th>
                        <th class="px-4 py-3.5">Flag Kepka 2027</th>
                        <th class="px-4 py-3.5">Keterangan</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($officers as $officer)
                        @php
                            $rawDistrict = trim((string) $officer->district);
                            $cleanDistrict = strtoupper(trim((string) preg_replace('/^\(\d+\)\s*/', '', $rawDistrict)));
                            $dKey = $cleanDistrict === ''
                                ? 'Tanpa Kecamatan'
                                : ($cleanDistrict === 'UB' ? 'WONOSOBO' : $cleanDistrict);
                            $dQuota = $districtQuotas[$dKey] ?? null;
                            $pastFlags = $pastFlagMap[$officer->id] ?? [];
                            $kepkaMeta = $officer->kepka_2027_flag ? ($kepkaFlags[$officer->kepka_2027_flag] ?? null) : null;
                            $gradeMeta = $officer->grade ? ($gradeInfo[$officer->grade] ?? null) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 align-top">
                                <div class="font-semibold text-slate-900">{{ $officer->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span>SOBAT: {{ $officer->sobat_id ?: '-' }}</span>
                                    <span>&bull;</span>
                                    <span class="font-medium text-slate-700">{{ $dKey }}</span>
                                    @if($dQuota)
                                        <span class="text-[11px] px-1.5 py-0.5 rounded-md {{ $dQuota['is_over'] ? 'bg-rose-100 text-rose-700' : ($dQuota['is_full'] ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                            Kuota {{ $dQuota['offered'] }}/{{ $dQuota['quota'] }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-4 align-top">
                                <div class="flex items-center gap-2">
                                    <span class="text-base font-bold text-slate-900">
                                        {{ $officer->avg_score !== null ? number_format((float) $officer->avg_score, 1) : '-' }}
                                    </span>
                                    <span class="text-xs text-slate-400">/ 100</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium">
                                        Rata-rata {{ (int) $officer->eval_count }} penilaian
                                    </span>
                                    @if($gradeMeta)
                                        <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold {{ $gradeMeta['badge_class'] ?? 'bg-blue-100 text-blue-700' }}">
                                            Grade {{ $officer->grade }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-4 align-top max-w-xs">
                                @if(empty($pastFlags))
                                    <span class="text-xs text-slate-400 italic">Belum ada riwayat flag</span>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($pastFlags as $pf)
                                            @php
                                                $pfColor = match($pf['flag']) {
                                                    'rekomendasi_baik' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                    'blacklist' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                    default => 'bg-blue-50 text-blue-700 border-blue-200',
                                                };
                                                $pfLabel = match($pf['flag']) {
                                                    'rekomendasi_baik' => 'Rekomendasi Baik',
                                                    'blacklist' => 'Blacklist',
                                                    default => 'Reguler/Netral',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-lg border font-medium {{ $pfColor }}"
                                                  title="{{ $pf['activity'] }}{{ $pf['notes'] ? ' - ' . $pf['notes'] : '' }}">
                                                {{ $pfLabel }} ({{ $pf['count'] }})
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-4 align-top">
                                @if($kepkaMeta)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-semibold {{ $kepkaMeta['badge'] }}">
                                        <span>{{ $kepkaMeta['label'] }}</span>
                                    </span>
                                    <div class="mt-1.5">
                                        @if($officer->kepka_2027_offered)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                                <i data-lucide="check" class="w-3 h-3"></i> Masuk Kuota Ditawarkan
                                            </span>
                                        @elseif($officer->kepka_2027_reserve)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md">
                                                <i data-lucide="bookmark" class="w-3 h-3"></i> Cadangan Kepka 2027
                                            </span>
                                        @else
                                            <span class="text-[11px] text-slate-400">Tidak dihitung ke kuota</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum diflag</span>
                                @endif
                            </td>

                            <td class="px-4 py-4 align-top max-w-xs">
                                @if($officer->kepka_2027_reason)
                                    <p class="text-xs text-slate-700 leading-relaxed">{{ $officer->kepka_2027_reason }}</p>
                                    @if($officer->kepka2027UpdatedBy)
                                        <p class="text-[11px] text-slate-400 mt-1">
                                            Oleh {{ $officer->kepka2027UpdatedBy->name }}
                                            @if($officer->kepka_2027_updated_at)
                                                &bull; {{ $officer->kepka_2027_updated_at->format('d M Y H:i') }}
                                            @endif
                                        </p>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 align-top text-right">
                                @if($canOperate)
                                    <button type="button"
                                            @click="openModal({
                                                id: {{ $officer->id }},
                                                name: @js($officer->name),
                                                sobat_id: @js($officer->sobat_id ?: '-'),
                                                district: @js($dKey),
                                                total_score: {{ (float) $officer->total_score }},
                                                avg_score: {{ (float) $officer->avg_score }},
                                                eval_count: {{ (int) $officer->eval_count }},
                                                grade: @js($officer->grade),
                                                flag: @js($officer->kepka_2027_flag ?? ''),
                                                reason: @js($officer->kepka_2027_reason ?? ''),
                                                offered: {{ $officer->kepka_2027_offered ? 'true' : 'false' }},
                                                reserve: {{ $officer->kepka_2027_reserve ? 'true' : 'false' }},
                                                action_url: @js(route('admin.kepka2027.store', $officer))
                                            })"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $kepkaMeta ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs' }}">
                                        <i data-lucide="flag" class="w-3.5 h-3.5"></i>
                                        <span>{{ $kepkaMeta ? 'Ubah Flag' : 'Nilai / Flag 2027' }}</span>
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">Read-only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                Tidak ada data mitra yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($officers->hasPages())
            <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $officers->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Flag Kepka 2027 --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         @keydown.escape.window="modalOpen = false">
        <div @click.outside="modalOpen = false"
             class="w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Flag Seleksi Mitra Kepka 2027</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="form.name + ' (' + form.sobat_id + ') • ' + form.district"></p>
                </div>
                <button type="button" @click="modalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form :action="form.action_url" method="POST" class="p-6 space-y-5 overflow-y-auto">
                @csrf
                <input type="hidden" name="quota" value="{{ $totalQuota }}">
                @if($baselineActivity)
                    <input type="hidden" name="baseline_activity_id" value="{{ $baselineActivity->id }}">
                @endif

                {{-- Quota Warning inside Modal --}}
                <template x-if="currentDistrictQuota && currentDistrictQuota.is_full && !form.initial_offered">
                    <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 flex items-start gap-2.5 text-amber-900 text-xs">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                        <div>
                            <strong>Peringatan Kuota Kecamatan Penuh!</strong>
                            Kuota Kecamatan <strong x-text="form.district"></strong> sudah terpenuhi
                            (<span x-text="currentDistrictQuota.offered"></span>/<span x-text="currentDistrictQuota.quota"></span> mitra ditawarkan).
                            Menambahkan penawaran baru akan melebihi kuota proporsional kecamatan ini.
                        </div>
                    </div>
                </template>

                {{-- Score & Past Flags Summary --}}
                <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="text-slate-500">Nilai Akhir (Rata-rata):</span>
                            <strong class="text-slate-900 text-sm ml-1" x-text="form.eval_count > 0 ? Number(form.avg_score).toFixed(1) : '-'"></strong>
                            <span class="text-slate-500 ml-1">(dari <span x-text="form.eval_count"></span> penilaian)</span>
                        </div>
                        <template x-if="form.grade">
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-semibold" x-text="'Grade ' + form.grade"></span>
                        </template>
                    </div>
                    <div class="text-xs">
                        <span class="text-slate-500 block mb-1">Flag yang Pernah Diisikan:</span>
                        <template x-if="currentPastFlags.length === 0">
                            <span class="text-slate-400 italic">Belum pernah memiliki flag evaluasi sebelumnya.</span>
                        </template>
                        <div class="flex flex-wrap gap-1.5" x-show="currentPastFlags.length > 0">
                            <template x-for="(pf, idx) in currentPastFlags" :key="idx">
                                <span class="px-2 py-0.5 rounded-lg border text-[11px] font-medium bg-white border-slate-200 text-slate-700"
                                      x-text="(pf.flag === 'rekomendasi_baik' ? 'Rekomendasi Baik' : (pf.flag === 'blacklist' ? 'Blacklist' : 'Reguler/Netral')) + ' (' + pf.count + 'x) - ' + pf.activity">
                                </span>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- 6 Flag Options --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2.5">
                        Pilih Flag Kelayakan Kepka 2027 <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($kepkaFlags as $key => $meta)
                            <label class="cursor-pointer rounded-2xl border p-3 transition flex items-start gap-2.5"
                                   :class="form.flag === '{{ $key }}' ? 'border-blue-500 ring-2 ring-blue-100 bg-blue-50/40' : 'border-slate-200 hover:border-slate-300 bg-white'">
                                <input type="radio" name="kepka_2027_flag" value="{{ $key }}"
                                       x-model="form.flag"
                                       @change="syncOfferedDefault('{{ $key }}')"
                                       required
                                       class="mt-1 text-blue-600 focus:ring-blue-500">
                                <div class="min-w-0">
                                    <span class="inline-block text-xs font-bold px-2 py-0.5 rounded-full border {{ $meta['badge'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                    <p class="text-[11px] text-slate-500 mt-1 leading-snug">{{ $meta['description'] }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Offered & Reserve Toggles --}}
                <div class="rounded-2xl border border-slate-200 p-3.5 bg-slate-50/60 space-y-3">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="hidden" name="kepka_2027_offered" value="0">
                        <input type="checkbox" name="kepka_2027_offered" value="1" x-model="form.offered"
                               @change="if (form.offered) form.reserve = false"
                               class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <div class="text-xs">
                            <span class="font-bold text-slate-800 block">Hitung sebagai Mitra Ditawarkan Kepka 2027 (Mengisi Kuota Kecamatan)</span>
                            <span class="text-slate-500">Centang jika mitra ini termasuk dalam daftar 500 mitra yang ditawarkan untuk Kepka 2027.</span>
                        </div>
                    </label>
                    <div class="border-t border-slate-200/80 pt-3">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="hidden" name="kepka_2027_reserve" value="0">
                            <input type="checkbox" name="kepka_2027_reserve" value="1" x-model="form.reserve"
                                   @change="if (form.reserve) form.offered = false"
                                   class="mt-0.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <div class="text-xs">
                                <span class="font-bold text-amber-900 block">Jadikan sebagai Mitra Cadangan Kepka 2027</span>
                                <span class="text-slate-500">Centang jika mitra ini disiapkan sebagai cadangan (tidak mengisi kuota 500 mitra utama).</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Optional Reason --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Keterangan / Alasan Penilaian Kepka 2027 <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <textarea name="kepka_2027_reason" rows="3" x-model="form.reason"
                              placeholder="Tuliskan keterangan kelayakan, catatan kinerja, atau alasan penawaran Kepka 2027 (opsional)..."
                              class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"></textarea>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs">
                        Simpan Flag Kepka 2027
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function kepka2027Page(districtQuotas, pastFlagMap) {
    return {
        modalOpen: false,
        districtQuotas: districtQuotas || {},
        pastFlagMap: pastFlagMap || {},
        form: {
            id: null,
            name: '',
            sobat_id: '',
            district: '',
            total_score: 0,
            avg_score: 0,
            eval_count: 0,
            grade: '',
            flag: '',
            reason: '',
            offered: false,
            reserve: false,
            initial_offered: false,
            action_url: ''
        },
        get currentDistrictQuota() {
            return this.districtQuotas[this.form.district] || null;
        },
        get currentPastFlags() {
            return this.pastFlagMap[this.form.id] || [];
        },
        openModal(data) {
            this.form = {
                ...data,
                initial_offered: !!data.offered
            };
            this.modalOpen = true;
        },
        syncOfferedDefault(flagKey) {
            if (flagKey === 'ditawarkan_2027') {
                this.form.offered = true;
                this.form.reserve = false;
            } else if (flagKey === 'kurang' || flagKey === 'blacklist') {
                this.form.offered = false;
                this.form.reserve = false;
            }
        }
    };
}
</script>
@endsection
