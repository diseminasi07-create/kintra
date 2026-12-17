@extends('layouts.app')

@section('title', 'Seleksi Mitra Kepka 2027 - KINTRA BPS')
@section('page-title', 'Seleksi Mitra Kepka 2027')
@section('page-subtitle', 'Penjaringan mitra terpilih berdasarkan kuota proporsional per kecamatan dari basis SE 2026.')

@section('header-actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.kepka2027.template') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100/90 hover:bg-slate-200/80 text-slate-700 text-xs font-semibold transition-all duration-200 hover:-translate-y-0.5"
           title="Unduh template Excel (.xlsx) untuk import penilaian Kepka 2027 (FK: email)">
            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
            <span>Template .xlsx</span>
        </a>
        @if(!auth()->user()->isViewer())
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-kepka-import'))"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200/80 text-sky-800 text-xs font-semibold transition-all duration-200 hover:-translate-y-0.5">
                <i data-lucide="table" class="w-4 h-4 text-sky-600"></i>
                <span>Import / Copas Excel</span>
            </button>
        @endif
        <a href="{{ route('admin.kepka2027.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-all duration-200 hover:-translate-y-0.5">
            <i data-lucide="download" class="w-4 h-4"></i>
            <span>Ekspor Excel</span>
        </a>
        <a href="{{ route('admin.kepka2027.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition-all duration-200 hover:-translate-y-0.5">
            <span>CSV</span>
        </a>
    </div>
@endsection

@section('content')
@php
    $canOperate = !auth()->user()->isViewer();
    $isSuperAdmin = auth()->user()->role === 'admin';
    $districtQuotasJson = collect($districtQuotas)->toJson();
    $summaryJson = collect($overallSummary)->toJson();
@endphp

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<style>
    @keyframes kepkaFadeSlideUp {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .kepka-animate-in {
        animation: kepkaFadeSlideUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    .kepka-card-hover {
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, border-color 0.25s ease;
    }
    .kepka-card-hover:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px -12px rgba(15, 23, 42, 0.12);
    }
    .dataTables_wrapper .dataTables_length select {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.35rem 0.75rem;
        font-size: 0.8125rem;
        outline: none;
        background: #f8fafc;
        color: #334155;
    }
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        font-size: 0.8125rem;
        color: #64748b;
        padding-top: 1rem;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 0.75rem !important;
        padding: 0.35rem 0.75rem !important;
        border: 1px solid transparent !important;
        transition: all 0.2s ease;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #3b82f6 !important;
        color: #fff !important;
        border-color: #3b82f6 !important;
        box-shadow: 0 4px 10px -2px rgba(59, 130, 246, 0.3);
    }
    table.dataTable.no-footer { border-bottom: 1px solid #f1f5f9; }
    table.dataTable tbody td {
        padding: 1rem 0.9rem !important;
        vertical-align: top;
    }
    table.dataTable tbody tr {
        transition: background-color 0.18s ease;
    }
    table.dataTable tbody tr:hover {
        background-color: rgba(240, 249, 255, 0.55) !important;
    }
    .excel-grid-table th, .excel-grid-table td {
        border: 1px solid #cbd5e1;
    }
    .excel-grid-input {
        width: 100%;
        padding: 0.4rem 0.55rem;
        font-size: 0.75rem;
        background: transparent;
        outline: none;
    }
    .excel-grid-input:focus {
        background: #eff6ff;
        box-shadow: inset 0 0 0 1.5px #3b82f6;
    }
</style>

<div x-data="kepka2027Page({{ $districtQuotasJson }}, {{ $summaryJson }}, {{ $totalQuota }})"
     @open-kepka-import.window="importModalOpen = true"
     class="space-y-8 pb-8">

    {{-- AJAX Toast / Warning Banners --}}
    <template x-if="toastSuccess">
        <div x-transition.duration.300ms
             class="rounded-2xl border border-emerald-200 bg-emerald-50/90 px-5 py-4 flex items-center justify-between gap-3 text-emerald-900 shadow-xs">
            <div class="flex items-center gap-3 text-sm font-medium">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </span>
                <span x-text="toastSuccess"></span>
            </div>
            <button type="button" @click="toastSuccess = ''" class="text-emerald-700 hover:text-emerald-900 text-sm font-bold px-2">&times;</button>
        </div>
    </template>

    <template x-if="toastWarning">
        <div x-transition.duration.300ms
             class="rounded-2xl border border-amber-200 bg-amber-50/90 px-5 py-4 flex items-center justify-between gap-3 text-amber-900 shadow-xs">
            <div class="flex items-center gap-3 text-sm font-medium">
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
                <span x-text="toastWarning"></span>
            </div>
            <button type="button" @click="toastWarning = ''" class="text-amber-700 hover:text-amber-900 text-sm font-bold px-2">&times;</button>
        </div>
    </template>

    <template x-if="(summary.full_districts || 0) > 0">
        <div class="kepka-animate-in rounded-2xl border border-amber-200/80 bg-gradient-to-r from-amber-50/90 to-orange-50/60 px-5 py-4 flex flex-wrap items-center justify-between gap-3 text-amber-900">
            <div class="flex items-center gap-3 text-sm">
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <i data-lucide="bell-ring" class="w-4 h-4 animate-pulse"></i>
                </span>
                <span>
                    <strong>Peringatan Kuota Kecamatan:</strong>
                    Terdapat <strong x-text="summary.full_districts"></strong> kecamatan yang kuotanya sudah terpenuhi atau melebihi batas proporsional.
                </span>
            </div>
            <span class="text-xs font-semibold px-3 py-1.5 rounded-full bg-white/80 border border-amber-200 text-amber-800"
                  x-text="'Total Ditawarkan: ' + summary.total_offered + ' / ' + summary.total_quota"></span>
        </div>
    </template>

    {{-- Global Summary Cards (Pastel & Spacious) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5">
        <div class="kepka-animate-in kepka-card-hover bg-gradient-to-br from-white to-sky-50/60 rounded-3xl border border-slate-200/70 p-6 shadow-xs" style="animation-delay: 0.03s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Mitra SE 2026</span>
                <span class="w-9 h-9 rounded-2xl bg-sky-100/80 text-sky-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4 text-3xl font-extrabold text-slate-800 tracking-tight" x-text="Number(summary.total_se2026 || 0).toLocaleString('id-ID')"></div>
            <p class="mt-1.5 text-xs text-slate-500 truncate" title="{{ $baselineActivity?->name ?? 'Semua Mitra Terdaftar' }}">
                Basis: {{ $baselineActivity?->name ?? 'Semua Mitra Terdaftar' }}
            </p>
        </div>

        <div class="kepka-animate-in kepka-card-hover bg-gradient-to-br from-white to-indigo-50/60 rounded-3xl border border-slate-200/70 p-6 shadow-xs" style="animation-delay: 0.06s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Target Kuota</span>
                <div class="flex items-center gap-2">
                    @if($isSuperAdmin)
                        <button type="button" @click="openQuotaModal()"
                                class="text-[11px] font-bold px-2.5 py-1 rounded-xl bg-indigo-100/80 hover:bg-indigo-200/80 text-indigo-700 transition"
                                title="Edit Kuota per Kecamatan (Khusus Admin)">
                            Edit
                        </button>
                    @endif
                    <span class="w-9 h-9 rounded-2xl bg-indigo-100/80 text-indigo-600 flex items-center justify-center">
                        <i data-lucide="target" class="w-4 h-4"></i>
                    </span>
                </div>
            </div>
            <div class="mt-4 text-3xl font-extrabold text-slate-800 tracking-tight" x-text="Number(summary.total_quota || totalQuota).toLocaleString('id-ID')"></div>
            <p class="mt-1.5 text-xs text-slate-500">Proporsional {{ count($districtQuotas) }} kecamatan</p>
        </div>

        <div class="kepka-animate-in kepka-card-hover bg-gradient-to-br from-white to-emerald-50/60 rounded-3xl border border-slate-200/70 p-6 shadow-xs" style="animation-delay: 0.09s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sudah Ditawarkan</span>
                <span class="w-9 h-9 rounded-2xl bg-emerald-100/80 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4 text-3xl font-extrabold text-emerald-700 tracking-tight" x-text="Number(summary.total_offered || 0).toLocaleString('id-ID')"></div>
            <p class="mt-1.5 text-xs text-slate-500"
               x-text="(summary.total_quota > 0 ? ((summary.total_offered / summary.total_quota) * 100).toFixed(1) : 0) + '% dari target kuota'"></p>
        </div>

        <div class="kepka-animate-in kepka-card-hover bg-gradient-to-br from-white to-violet-50/50 rounded-3xl border border-slate-200/70 p-6 shadow-xs" style="animation-delay: 0.12s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sisa Kuota</span>
                <span class="w-9 h-9 rounded-2xl bg-violet-100/80 text-violet-600 flex items-center justify-center">
                    <i data-lucide="pie-chart" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4 text-3xl font-extrabold tracking-tight"
                 :class="(summary.remaining || 0) < 0 ? 'text-rose-600' : 'text-slate-800'"
                 x-text="Number(summary.remaining || 0).toLocaleString('id-ID')"></div>
            <p class="mt-1.5 text-xs text-slate-500" x-text="(summary.remaining || 0) < 0 ? 'Melebihi target global' : 'Kuota tersedia'"></p>
        </div>

        <div class="kepka-animate-in kepka-card-hover bg-gradient-to-br from-white to-amber-50/60 rounded-3xl border border-slate-200/70 p-6 shadow-xs" style="animation-delay: 0.15s">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kecamatan Penuh</span>
                <span class="w-9 h-9 rounded-2xl bg-amber-100/80 text-amber-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="mt-4 text-3xl font-extrabold text-amber-700 tracking-tight" x-text="Number(summary.full_districts || 0).toLocaleString('id-ID')"></div>
            <p class="mt-1.5 text-xs text-slate-500" x-text="'Sudah terflag: ' + Number(summary.total_flagged || 0).toLocaleString('id-ID') + ' mitra'"></p>
        </div>
    </div>

    {{-- Proportional Quota per Kecamatan --}}
    <div class="kepka-animate-in bg-white rounded-3xl border border-slate-200/70 p-6 md:p-7 shadow-xs" style="animation-delay: 0.18s">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-base font-bold text-slate-800">Kuota Proporsional per Kecamatan</h2>
                <p class="text-xs text-slate-500 mt-1">Klik kartu kecamatan untuk memfilter daftar mitra secara langsung tanpa reload halaman.</p>
            </div>
            <button type="button" x-show="filters.district !== ''" x-transition @click="setDistrict('')"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                <span>Reset Filter (<span x-text="filters.district"></span>)</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <template x-for="(dq, key) in districtQuotas" :key="key">
                <button type="button" @click="setDistrict(filters.district === dq.district_key ? '' : dq.district_key)"
                        class="kepka-card-hover text-left block rounded-2xl border p-4 w-full"
                        :class="filters.district === dq.district_key
                            ? 'border-blue-400 ring-2 ring-blue-100 bg-sky-50/50'
                            : (dq.is_over
                                ? 'border-rose-200 bg-rose-50/40 hover:border-rose-300'
                                : (dq.is_full
                                    ? 'border-amber-200 bg-amber-50/40 hover:border-amber-300'
                                    : 'border-slate-200/70 hover:border-sky-300 bg-slate-50/30 hover:bg-white'))">
                    <div class="flex items-start justify-between gap-2">
                        <div class="text-xs font-bold text-slate-800 leading-tight truncate" x-text="dq.district"></div>
                        <template x-if="dq.is_over">
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Melebihi</span>
                        </template>
                        <template x-if="!dq.is_over && dq.is_full">
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Penuh</span>
                        </template>
                    </div>

                    <div class="mt-3 flex items-baseline justify-between text-xs">
                        <span class="text-slate-500">SE2026: <strong class="text-slate-700" x-text="dq.se2026_count"></strong></span>
                        <span class="font-bold"
                              :class="dq.is_over ? 'text-rose-700' : (dq.is_full ? 'text-amber-700' : 'text-sky-700')"
                              x-text="dq.offered + ' / ' + dq.quota"></span>
                    </div>

                    <div class="mt-2.5 w-full h-2 rounded-full bg-slate-200/60 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-700 ease-out"
                             :class="dq.is_over ? 'bg-rose-400' : (dq.is_full ? 'bg-amber-400' : 'bg-sky-500')"
                             :style="'width: ' + (dq.quota > 0 ? Math.min(100, Math.round((dq.offered / dq.quota) * 100)) : (dq.offered > 0 ? 100 : 0)) + '%'"></div>
                    </div>

                    <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Sisa: <strong :class="dq.remaining < 0 ? 'text-rose-600' : 'text-slate-700'" x-text="dq.remaining"></strong></span>
                        <span>Terflag: <span x-text="dq.flagged"></span></span>
                    </div>
                </button>
            </template>
        </div>
    </div>

    {{-- Clean Search + Smooth Expandable Filter Panel --}}
    <div class="kepka-animate-in bg-white rounded-3xl border border-slate-200/70 p-5 md:p-6 shadow-xs" style="animation-delay: 0.21s">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-xl">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="filters.search" @input.debounce.350ms="reloadTable(true)"
                       placeholder="Cari nama mitra, SOBAT ID, email, atau kecamatan..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus:bg-white text-sm focus:border-sky-400 focus:ring-2 focus:ring-sky-100 outline-none transition">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" @click="filterExpanded = !filterExpanded"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl border text-xs font-bold transition-all duration-200"
                        :class="filterExpanded ? 'bg-sky-50 border-sky-200 text-sky-800 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-700'">
                    <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                    <span>Filter Lanjutan</span>
                    <template x-if="activeFilterCount > 0">
                        <span class="px-2 py-0.5 rounded-full bg-sky-600 text-white text-[10px] font-bold" x-text="activeFilterCount"></span>
                    </template>
                    <svg class="w-4 h-4 transition-transform duration-300" :class="filterExpanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <button type="button" x-show="activeFilterCount > 0 || filters.search !== ''" x-transition @click="resetAllFilters()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>
            </div>
        </div>

        {{-- Expandable Body with Smooth Transition --}}
        <div x-show="filterExpanded"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.99]"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.99]"
             class="pt-5 mt-5 border-t border-slate-100">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Kecamatan</label>
                    <select x-model="filters.district" @change="reloadTable(true)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50/50 focus:bg-white focus:border-sky-400 focus:ring-2 focus:ring-sky-100 outline-none transition">
                        <option value="">Semua Kecamatan</option>
                        <template x-for="(dq, key) in districtQuotas" :key="key">
                            <option :value="dq.district_key" x-text="dq.district + ' (' + dq.offered + '/' + dq.quota + ')'"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Flag Kepka 2027</label>
                    <select x-model="filters.kepka_flag" @change="reloadTable(true)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50/50 focus:bg-white focus:border-sky-400 focus:ring-2 focus:ring-sky-100 outline-none transition">
                        <option value="">Semua Flag</option>
                        <option value="unflagged">Belum Diflag</option>
                        @foreach($kepkaFlags as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Status Penawaran</label>
                    <select x-model="filters.offered_status" @change="reloadTable(true)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50/50 focus:bg-white focus:border-sky-400 focus:ring-2 focus:ring-sky-100 outline-none transition">
                        <option value="">Semua Status</option>
                        <option value="offered">Masuk Kuota Ditawarkan</option>
                        <option value="reserve">Daftar Cadangan</option>
                        <option value="not_offered">Belum Ditawarkan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Urutkan Default</label>
                    <select x-model="filters.sort" @change="reloadTable(true)"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50/50 focus:bg-white focus:border-sky-400 focus:ring-2 focus:ring-sky-100 outline-none transition">
                        <option value="avg_desc">Nilai Akhir Tertinggi</option>
                        <option value="name_asc">Nama A-Z</option>
                    </select>
                </div>
            </div>

            @if($activities2026->isNotEmpty())
                <form method="GET" action="{{ route('admin.kepka2027.index') }}" class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3 text-xs text-slate-600">
                    <span class="font-semibold text-slate-500">Basis Kegiatan Proporsi SE 2026:</span>
                    <select name="baseline_activity_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-slate-50">
                        @foreach($activities2026 as $act)
                            <option value="{{ $act->id }}" @selected($baselineActivity && $baselineActivity->id === $act->id)>
                                {{ $act->name }} ({{ $act->year }})
                            </option>
                        @endforeach
                    </select>
                    <span class="text-slate-400">Target Kuota Total: <strong class="text-slate-700" x-text="totalQuota"></strong></span>
                </form>
            @endif
        </div>
    </div>

    {{-- Yajra DataTables --}}
    <div class="kepka-animate-in bg-white rounded-3xl border border-slate-200/70 shadow-xs p-6 overflow-x-auto" style="animation-delay: 0.24s">
        <table id="kepkaTable" class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <th class="px-4 py-4">Mitra &amp; Wilayah</th>
                    <th class="px-4 py-4">Nilai Akhir &amp; Grade</th>
                    <th class="px-4 py-4">Riwayat Flag</th>
                    <th class="px-4 py-4">Flag Kepka 2027</th>
                    <th class="px-4 py-4">Pemberi Nilai</th>
                    <th class="px-4 py-4">Sanggahan</th>
                    <th class="px-4 py-4">Keterangan</th>
                    <th class="px-4 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100"></tbody>
        </table>
    </div>

    {{-- Modal Edit Kuota per Kecamatan (Khusus Admin) --}}
    @if($isSuperAdmin)
        <div x-show="quotaEditModalOpen" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
             @keydown.escape.window="quotaEditModalOpen = false">
            <div @click.outside="quotaEditModalOpen = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="w-full max-w-3xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-indigo-50/70">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Edit Kuota per Kecamatan (Kepka 2027)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Khusus Administrator. Ubah kuota masing-masing kecamatan pada tabel di bawah.</p>
                    </div>
                    <button type="button" @click="quotaEditModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form @submit.prevent="submitQuotaUpdate()" class="p-6 space-y-4 overflow-y-auto flex-1">
                    <template x-if="quotaError">
                        <div class="rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 font-medium" x-text="quotaError"></div>
                    </template>

                    {{-- Excel Paste Area & Quick Proportional Reset Bar --}}
                    <div @paste.prevent="handleQuotaPaste($event, null)"
                         tabindex="0"
                         class="rounded-2xl border-2 border-dashed border-indigo-300 bg-indigo-50/50 px-4 py-3 text-xs text-indigo-900 space-y-2 focus:outline-none focus:border-indigo-500">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <strong>Copas Langsung dari Excel:</strong> Klik di kotak ini atau di sel kolom <strong>Kuota Kecamatan</strong> lalu tekan <strong>Ctrl + V</strong>.
                                <span class="block text-[11px] text-indigo-700 mt-0.5">Mendukung paste <strong>1 kolom angka kuota</strong> (berurutan ke bawah) atau <strong>2 kolom (Kecamatan | Kuota)</strong>.</span>
                            </div>
                            <div class="text-slate-700 bg-white px-3 py-1.5 rounded-xl border border-indigo-200">
                                Total Kuota: <strong class="text-indigo-700 text-sm" x-text="quotaModalTotal"></strong> mitra
                            </div>
                        </div>
                        <div class="pt-2 border-t border-indigo-200/70 flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-700">Reset Proporsional SE 2026:</span>
                            <input type="number" min="1" max="20000" x-model.number="quotaInput"
                                   class="w-24 px-2.5 py-1 rounded-lg border border-slate-200 bg-white font-bold text-slate-800 text-center outline-none focus:border-indigo-400">
                            <button type="button" @click="resetQuotaProportional()" :disabled="savingQuota"
                                    class="px-3 py-1 rounded-lg bg-white border border-indigo-200 hover:bg-indigo-100 text-indigo-700 font-bold transition">
                                Hitung Ulang Proporsional
                            </button>
                        </div>
                    </div>

                    {{-- Excel-like District Quota Table --}}
                    <div class="overflow-x-auto rounded-xl border border-slate-300 max-h-[46vh]">
                        <table class="w-full text-left text-xs border-collapse excel-grid-table bg-white">
                            <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 z-10">
                                <tr class="bg-slate-200/70 text-[10px] text-slate-500 text-center">
                                    <th class="w-9 py-1">#</th>
                                    <th class="py-1">A</th>
                                    <th class="py-1">B</th>
                                    <th class="py-1">C</th>
                                    <th class="py-1 w-40">D</th>
                                </tr>
                                <tr>
                                    <th class="px-2 py-2 text-center bg-slate-100"></th>
                                    <th class="px-3 py-2">Kecamatan</th>
                                    <th class="px-3 py-2 text-center">Mitra SE 2026</th>
                                    <th class="px-3 py-2 text-center">Sudah Ditawarkan</th>
                                    <th class="px-3 py-2 text-right">Kuota Kecamatan (Edit / Paste)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(dq, key, idx) in districtQuotas" :key="key">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-2 py-1.5 text-center text-slate-400 bg-slate-50 font-mono" x-text="idx + 1"></td>
                                        <td class="px-3 py-1.5 font-bold text-slate-800" x-text="dq.district"></td>
                                        <td class="px-3 py-1.5 text-center text-slate-600" x-text="dq.se2026_count"></td>
                                        <td class="px-3 py-1.5 text-center">
                                            <span class="px-2 py-0.5 rounded-full font-semibold"
                                                  :class="dq.offered > (districtQuotaInputs[key] ?? dq.quota) ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700'"
                                                  x-text="dq.offered"></span>
                                        </td>
                                        <td class="p-0 bg-indigo-50/20">
                                            <input type="number" min="0" max="10000" required
                                                   x-model.number="districtQuotaInputs[key]"
                                                   @paste="handleQuotaPaste($event, key)"
                                                   class="excel-grid-input text-right font-bold text-slate-800">
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-100 font-bold text-slate-800">
                                    <td class="px-2 py-2.5 text-center text-slate-400 font-mono">&Sigma;</td>
                                    <td class="px-3 py-2.5">Total Keseluruhan</td>
                                    <td class="px-3 py-2.5 text-center" x-text="summary.total_se2026"></td>
                                    <td class="px-3 py-2.5 text-center text-emerald-700" x-text="summary.total_offered"></td>
                                    <td class="px-3 py-2.5 text-right text-indigo-700 text-sm" x-text="quotaModalTotal"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="quotaEditModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                            Batal
                        </button>
                        <button type="submit" :disabled="savingQuota"
                                class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold shadow-xs">
                            <span x-text="savingQuota ? 'Menyimpan...' : 'Simpan Kuota Kecamatan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Flag Kepka 2027 (AJAX) --}}
    <div x-show="modalOpen" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
         @keydown.escape.window="modalOpen = false">
        <div @click.outside="modalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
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

            <form @submit.prevent="submitFlagForm()" class="p-6 space-y-5 overflow-y-auto">
                <template x-if="formError">
                    <div class="rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 font-medium" x-text="formError"></div>
                </template>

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
                        <template x-if="!form.past_flags || form.past_flags.length === 0">
                            <span class="text-slate-400 italic">Belum pernah memiliki flag evaluasi sebelumnya.</span>
                        </template>
                        <div class="flex flex-wrap gap-1.5" x-show="form.past_flags && form.past_flags.length > 0">
                            <template x-for="(pf, idx) in form.past_flags" :key="idx">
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
                            <label class="cursor-pointer rounded-2xl border p-3 transition-all flex items-start gap-2.5"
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

                {{-- Offered & Reserve Toggles (hidden & disabled when blacklist) --}}
                <div x-show="form.flag !== 'blacklist'" x-transition
                     class="rounded-2xl border border-slate-200 p-3.5 bg-slate-50/60 space-y-3">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" x-model="form.offered"
                               :disabled="form.flag === 'blacklist'"
                               @change="if (form.offered) form.reserve = false"
                               class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <div class="text-xs">
                            <span class="font-bold text-slate-800 block">Hitung sebagai Mitra Ditawarkan Kepka 2027 (Mengisi Kuota Kecamatan)</span>
                            <span class="text-slate-500">Centang jika mitra ini termasuk dalam daftar kuota mitra yang ditawarkan untuk Kepka 2027.</span>
                        </div>
                    </label>
                    <div class="border-t border-slate-200/80 pt-3">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" x-model="form.reserve"
                                   :disabled="form.flag === 'blacklist'"
                                   @change="if (form.reserve) form.offered = false"
                                   class="mt-0.5 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <div class="text-xs">
                                <span class="font-bold text-amber-900 block">Jadikan sebagai Mitra Cadangan Kepka 2027</span>
                                <span class="text-slate-500">Centang jika mitra ini disiapkan sebagai cadangan (tidak mengisi kuota utama).</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Optional Reason --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Keterangan / Alasan Penilaian Kepka 2027 <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                    </label>
                    <textarea rows="3" x-model="form.reason"
                              placeholder="Tuliskan keterangan kelayakan, catatan kinerja, atau alasan penawaran Kepka 2027 (opsional)..."
                              class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"></textarea>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-semibold shadow-xs">
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Flag Kepka 2027'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Input Sanggahan (AJAX) --}}
    <div x-show="objectionModalOpen" x-cloak
         x-transition.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
         @keydown.escape.window="objectionModalOpen = false">
        <div @click.outside="objectionModalOpen = false"
             class="w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-amber-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Input Sanggahan Kepka 2027</h3>
                    <p class="text-xs text-slate-600 mt-0.5" x-text="objForm.name + ' • ' + objForm.district"></p>
                </div>
                <button type="button" @click="objectionModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form @submit.prevent="submitObjectionForm()" class="p-6 space-y-4 overflow-y-auto">
                <template x-if="objError">
                    <div class="rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 font-medium" x-text="objError"></div>
                </template>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        Seharusnya Flag / Status Apa? <span class="text-rose-500">*</span>
                    </label>
                    <select x-model="objForm.proposed_flag"
                            @change="if (objForm.proposed_flag === 'blacklist') objForm.proposed_status = 'none'"
                            required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                        <option value="">-- Pilih Flag Usulan Sanggahan --</option>
                        @foreach($kepkaFlags as $key => $meta)
                            <option value="{{ $key }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="objForm.proposed_flag !== 'blacklist'" x-transition>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        Usulan Status Kuota
                    </label>
                    <select x-model="objForm.proposed_status" :disabled="objForm.proposed_flag === 'blacklist'"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                        <option value="offered">Masuk Kuota Ditawarkan (Utama)</option>
                        <option value="reserve">Jadikan Cadangan Kepka 2027</option>
                        <option value="none">Tidak Masuk Kuota / Tolak</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Alasan / Isi Sanggahan <span class="text-rose-500">*</span>
                    </label>
                    <textarea rows="3" required x-model="objForm.reason"
                              placeholder="Jelaskan alasan sanggahan dan bukti/catatan kinerja mitra..."
                              class="w-full px-3.5 py-2.5 rounded-2xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"></textarea>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="objectionModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                        Batal
                    </button>
                    <button type="submit" :disabled="submittingObj"
                            class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:opacity-60 text-white text-sm font-semibold shadow-xs">
                        <span x-text="submittingObj ? 'Mengirim...' : 'Kirim Sanggahan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Daftar Sanggahan --}}
    <div x-show="objectionsListModalOpen" x-cloak
         x-transition.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
         @keydown.escape.window="objectionsListModalOpen = false">
        <div @click.outside="objectionsListModalOpen = false"
             class="w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-rose-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Daftar Sanggahan Mitra</h3>
                    <p class="text-xs text-slate-600 mt-0.5"
                       x-text="objListData.officer_name + ' • ' + objListData.district + ' (Status saat ini: ' + objListData.current_flag_label + ')'"></p>
                </div>
                <button type="button" @click="objectionsListModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-3">
                <template x-if="loadingObjList">
                    <div class="text-center py-8 text-sm text-slate-500">Memuat daftar sanggahan...</div>
                </template>
                <template x-if="!loadingObjList && objListData.objections.length === 0">
                    <div class="text-center py-8 text-sm text-slate-500">Belum ada sanggahan untuk mitra ini.</div>
                </template>
                <template x-for="item in objListData.objections" :key="item.id">
                    <div class="rounded-2xl border border-slate-200 p-4 bg-slate-50/60 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-bold text-slate-900" x-text="item.user_name"></span>
                                <span class="text-xs text-slate-400 ml-1" x-text="item.user_email ? '(' + item.user_email + ')' : ''"></span>
                            </div>
                            <span class="text-[11px] text-slate-400" x-text="item.created_at"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="text-slate-500">Usulan Flag:</span>
                            <span class="px-2 py-0.5 rounded-full border font-semibold" :class="item.proposed_flag_badge" x-text="item.proposed_flag_label"></span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-200/70 text-slate-700 font-medium" x-text="item.proposed_status_text"></span>
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed bg-white rounded-xl p-3 border border-slate-100" x-text="item.reason"></p>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal Import & Copas Tabel Mirip Excel --}}
    <div x-show="importModalOpen" x-cloak
         x-transition.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
         @keydown.escape.window="importModalOpen = false">
        <div @click.outside="importModalOpen = false"
             class="w-full max-w-6xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-sky-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Import &amp; Input Cepat Kepka 2027 (FK: Email)</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Copy-paste langsung baris dari Excel ke tabel di bawah, atau upload file <code>.xlsx</code>.</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200 text-xs font-bold">
                        <button type="button" @click="importTab = 'grid'"
                                :class="importTab === 'grid' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition">
                            Tabel Copas Excel
                        </button>
                        <button type="button" @click="importTab = 'file'"
                                :class="importTab === 'file' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-lg transition">
                            Upload File .xlsx
                        </button>
                    </div>
                    <button type="button" @click="importModalOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <div class="p-6 overflow-y-auto flex-1 space-y-4">
                <template x-if="importError">
                    <div class="rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 font-medium" x-text="importError"></div>
                </template>

                {{-- TAB 1: Spreadsheet-like Copas Table --}}
                <div x-show="importTab === 'grid'" class="space-y-3">
                    <div @paste.prevent="handleExcelPaste($event)"
                         tabindex="0"
                         class="rounded-2xl border-2 border-dashed border-sky-300 bg-sky-50/50 px-4 py-3 text-xs text-sky-900 flex flex-wrap items-center justify-between gap-2 focus:outline-none focus:border-sky-500">
                        <div>
                            <strong>Area Paste Cepat dari Excel:</strong> Klik di kotak ini (atau di sel tabel manapun) lalu tekan <strong>Ctrl + V</strong> untuk menempel banyak baris sekaligus dari Excel/Google Sheets.
                            <span class="block text-[11px] text-sky-700 mt-0.5">Urutan kolom: <code>email | nama_mitra | kecamatan | flag_kepka_2027 | masuk_kuota_ditawarkan | cadangan | keterangan</code></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="addGridRow()" class="px-2.5 py-1.5 rounded-lg bg-white border border-sky-200 hover:bg-sky-100 text-sky-800 font-bold text-[11px]">
                                + Baris
                            </button>
                            <button type="button" @click="clearGridRows()" class="px-2.5 py-1.5 rounded-lg bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 font-bold text-[11px]">
                                Bersihkan
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-300 max-h-[48vh]">
                        <table class="w-full border-collapse excel-grid-table text-xs bg-white">
                            <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 z-10">
                                <tr>
                                    <th class="px-2 py-2 w-9 text-center">#</th>
                                    <th class="px-2 py-2 min-w-[190px]">email <span class="text-rose-500">*</span></th>
                                    <th class="px-2 py-2 min-w-[140px]">nama_mitra</th>
                                    <th class="px-2 py-2 min-w-[110px]">kecamatan</th>
                                    <th class="px-2 py-2 min-w-[175px]">flag_kepka_2027</th>
                                    <th class="px-2 py-2 w-24 text-center">ditawarkan</th>
                                    <th class="px-2 py-2 w-24 text-center">cadangan</th>
                                    <th class="px-2 py-2 min-w-[180px]">keterangan</th>
                                    <th class="px-2 py-2 w-10 text-center"></th>
                                </tr>
                            </thead>
                            <tbody @paste="handleExcelPaste($event)">
                                <template x-for="(row, idx) in gridRows" :key="idx">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-2 py-1 text-center text-slate-400 bg-slate-50 font-mono" x-text="idx + 1"></td>
                                        <td class="p-0"><input type="text" x-model="row.email" placeholder="email@contoh.com" class="excel-grid-input"></td>
                                        <td class="p-0"><input type="text" x-model="row.nama_mitra" placeholder="(opsional)" class="excel-grid-input"></td>
                                        <td class="p-0"><input type="text" x-model="row.kecamatan" placeholder="(opsional)" class="excel-grid-input"></td>
                                        <td class="p-0">
                                            <select x-model="row.flag_kepka_2027" class="excel-grid-input">
                                                @foreach($kepkaFlags as $key => $meta)
                                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="p-0">
                                            <select x-model="row.masuk_kuota_ditawarkan" class="excel-grid-input text-center">
                                                <option value="YA">YA</option>
                                                <option value="TIDAK">TIDAK</option>
                                            </select>
                                        </td>
                                        <td class="p-0">
                                            <select x-model="row.cadangan" class="excel-grid-input text-center">
                                                <option value="TIDAK">TIDAK</option>
                                                <option value="YA">YA</option>
                                            </select>
                                        </td>
                                        <td class="p-0"><input type="text" x-model="row.keterangan" placeholder="Keterangan..." class="excel-grid-input"></td>
                                        <td class="px-1 py-1 text-center">
                                            <button type="button" @click="removeGridRow(idx)" class="text-rose-500 hover:text-rose-700 font-bold px-1">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="pt-2 flex items-center justify-between gap-3">
                        <span class="text-xs text-slate-500">Total baris terisi email: <strong x-text="gridRows.filter(r => r.email && r.email.trim() !== '').length"></strong></span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="importModalOpen = false"
                                    class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                                Batal
                            </button>
                            <button type="button" @click="submitGridImport()" :disabled="importing"
                                    class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-semibold shadow-xs">
                                <span x-text="importing ? 'Menyimpan...' : 'Simpan Semua Baris'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: Upload File XLSX --}}
                <form x-show="importTab === 'file'" @submit.prevent="submitImportForm()" class="space-y-4">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 space-y-1.5">
                        <p>1. Unduh format file lewat tombol <a href="{{ route('admin.kepka2027.template') }}" class="text-emerald-700 font-bold underline">Download Template .xlsx</a>.</p>
                        <p>2. Isi kolom <code>email</code>, <code>flag_kepka_2027</code>, <code>masuk_kuota_ditawarkan</code> (YA/TIDAK), <code>cadangan</code> (YA/TIDAK), dan <code>keterangan</code>.</p>
                        <p>3. Email yang tidak ditemukan di master KINTRA akan ditampilkan pada modal <strong>Lolos tetapi Blacklist</strong> dan dapat di-export ke Excel.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Pilih File (.xlsx / .xls / .csv)</label>
                        <input type="file" id="kepkaImportFile" accept=".xlsx,.xls,.csv"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="importModalOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-semibold">
                            Batal
                        </button>
                        <button type="submit" :disabled="importing"
                                class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold shadow-xs">
                            <span x-text="importing ? 'Mengimpor...' : 'Proses Import File'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Mitra Tidak Ditemukan (Lolos tetapi Blacklist) --}}
    <div x-show="notFoundModalOpen" x-cloak
         x-transition.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
         @keydown.escape.window="notFoundModalOpen = false">
        <div @click.outside="notFoundModalOpen = false"
             class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-rose-50">
                <div>
                    <h3 class="text-base font-bold text-rose-900">Mitra Tidak Ditemukan (Lolos tetapi Blacklist)</h3>
                    <p class="text-xs text-rose-700 mt-0.5">
                        Ditemukan <strong x-text="notFoundRows.length"></strong> email yang tidak terdaftar di master KINTRA. Mitra ini dianggap lolos tetapi berstatus Blacklist.
                    </p>
                </div>
                <button type="button" @click="notFoundModalOpen = false" class="p-1.5 rounded-xl text-rose-400 hover:text-rose-700 hover:bg-rose-100">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto flex-1">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase">
                            <th class="px-3 py-2.5">Baris</th>
                            <th class="px-3 py-2.5">Email</th>
                            <th class="px-3 py-2.5">Nama (Excel)</th>
                            <th class="px-3 py-2.5">Kecamatan</th>
                            <th class="px-3 py-2.5">Status Hasil</th>
                            <th class="px-3 py-2.5">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(nf, i) in notFoundRows" :key="i">
                            <tr>
                                <td class="px-3 py-2.5 text-slate-500" x-text="nf.row"></td>
                                <td class="px-3 py-2.5 font-semibold text-slate-900" x-text="nf.email"></td>
                                <td class="px-3 py-2.5 text-slate-700" x-text="nf.nama_mitra"></td>
                                <td class="px-3 py-2.5 text-slate-600" x-text="nf.kecamatan"></td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-semibold text-[11px]" x-text="nf.status_hasil"></span>
                                </td>
                                <td class="px-3 py-2.5 text-slate-600" x-text="nf.keterangan"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-3">
                <span class="text-xs text-slate-500">Simpan daftar ini ke Excel agar dapat ditindaklanjuti.</span>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.kepka2027.export-not-found') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Export XLSX Tidak Ditemukan</span>
                    </a>
                    <button type="button" @click="notFoundModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-semibold">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
function kepka2027Page(initialDistrictQuotas, initialSummary, initialQuota) {
    const emptyGridRow = () => ({
        email: '',
        nama_mitra: '',
        kecamatan: '',
        flag_kepka_2027: 'ditawarkan_2027',
        masuk_kuota_ditawarkan: 'YA',
        cadangan: 'TIDAK',
        keterangan: ''
    });

    return {
        districtQuotas: initialDistrictQuotas || {},
        summary: initialSummary || {},
        totalQuota: initialQuota || 500,
        filterExpanded: false,
        filters: {
            search: @js($search),
            district: @js($districtFilter),
            kepka_flag: @js($flagFilter),
            offered_status: @js($offeredFilter),
            sort: @js($sort),
        },
        toastSuccess: '',
        toastWarning: '',
        quotaEditModalOpen: false,
        quotaInput: initialQuota || 500,
        districtQuotaInputs: {},
        savingQuota: false,
        quotaError: '',
        modalOpen: false,
        submitting: false,
        formError: '',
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
            past_flags: [],
            action_url: ''
        },
        objectionModalOpen: false,
        submittingObj: false,
        objError: '',
        objForm: {
            id: null,
            name: '',
            district: '',
            proposed_flag: '',
            proposed_status: 'none',
            reason: '',
            store_url: ''
        },
        objectionsListModalOpen: false,
        loadingObjList: false,
        objListData: {
            officer_name: '',
            district: '',
            current_flag_label: '',
            objections: []
        },
        importModalOpen: false,
        importTab: 'grid',
        importing: false,
        importError: '',
        gridRows: [emptyGridRow(), emptyGridRow(), emptyGridRow()],
        notFoundModalOpen: false,
        notFoundRows: [],
        dt: null,

        get activeFilterCount() {
            let c = 0;
            if (this.filters.district) c++;
            if (this.filters.kepka_flag) c++;
            if (this.filters.offered_status) c++;
            if (this.filters.sort && this.filters.sort !== 'avg_desc') c++;
            return c;
        },

        resetAllFilters() {
            this.filters.search = '';
            this.filters.district = '';
            this.filters.kepka_flag = '';
            this.filters.offered_status = '';
            this.filters.sort = 'avg_desc';
            this.reloadTable(true);
        },

        init() {
            const self = this;
            window.kepkaOpenModal = (data) => self.openModal(data);
            window.kepkaOpenObjectionForm = (data) => self.openObjectionModal(data);
            window.kepkaOpenObjectionsList = (officerId) => self.openObjectionsList(officerId);

            this.dt = $('#kepkaTable').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 20,
                lengthMenu: [[10, 20, 50, 100], [10, 20, 50, 100]],
                order: [],
                searching: false,
                ajax: {
                    url: @js(route('admin.kepka2027.data')),
                    data: function (d) {
                        d.custom_search = self.filters.search;
                        d.district = self.filters.district;
                        d.kepka_flag = self.filters.kepka_flag;
                        d.offered_status = self.filters.offered_status;
                        d.sort = self.filters.sort;
                        d.quota = self.totalQuota;
                        d.baseline_activity_id = @js($baselineActivity?->id);
                    }
                },
                columns: [
                    { data: 'mitra_info', name: 'mitra_info' },
                    { data: 'nilai_grade', name: 'nilai_grade' },
                    { data: 'riwayat_flag', name: 'riwayat_flag', orderable: false, searchable: false },
                    { data: 'flag_kepka', name: 'flag_kepka', orderable: false, searchable: false },
                    { data: 'pemberi_nilai', name: 'pemberi_nilai', orderable: false, searchable: false },
                    { data: 'sanggahan', name: 'sanggahan' },
                    { data: 'keterangan', name: 'keterangan', orderable: false, searchable: false },
                    { data: 'aksi', name: 'aksi', orderable: false, searchable: false, className: 'text-right' }
                ],
                language: {
                    processing: 'Memuat data mitra...',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    zeroRecords: 'Tidak ada data mitra yang sesuai dengan filter.',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ mitra',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ total mitra)',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Berikutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        },

        reloadTable(resetPaging = false) {
            if (this.dt) {
                this.dt.ajax.reload(null, resetPaging);
            }
        },

        setDistrict(dKey) {
            this.filters.district = dKey;
            this.reloadTable(true);
        },

        get currentDistrictQuota() {
            return this.districtQuotas[this.form.district] || null;
        },

        get quotaModalTotal() {
            return Object.values(this.districtQuotaInputs || {}).reduce((acc, v) => acc + (parseInt(v, 10) || 0), 0);
        },

        openQuotaModal() {
            this.quotaError = '';
            const map = {};
            Object.keys(this.districtQuotas || {}).forEach((k) => {
                map[k] = Number(this.districtQuotas[k].quota || 0);
            });
            this.districtQuotaInputs = map;
            this.quotaInput = this.totalQuota;
            this.quotaEditModalOpen = true;
        },

        handleQuotaPaste(event, startKey) {
            const text = (event.clipboardData || window.clipboardData)?.getData('text');
            if (!text) return;
            const lines = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n').filter(l => l.trim() !== '');
            if (!lines.length) return;
            if (lines.length === 1 && !lines[0].includes('\t') && startKey !== null) {
                return; // Normal single-number paste into one input
            }

            event.preventDefault();
            const keys = Object.keys(this.districtQuotas || {});
            const normalizeDist = (val) => {
                const clean = String(val || '').replace(/^\(\d+\)\s*/, '').trim().toUpperCase();
                return clean === 'UB' ? 'WONOSOBO' : clean;
            };

            let startIndex = startKey ? keys.indexOf(startKey) : 0;
            if (startIndex < 0) startIndex = 0;

            let rowOffset = 0;
            lines.forEach((line, idx) => {
                const cols = line.split('\t').map(c => c.trim());
                if (cols.length >= 2) {
                    const distName = normalizeDist(cols[0]);
                    const num = parseInt(String(cols[cols.length - 1]).replace(/[^\d]/g, ''), 10);
                    if (idx === 0 && isNaN(num)) return; // Skip header row
                    if (!isNaN(num) && keys.includes(distName)) {
                        this.districtQuotaInputs[distName] = num;
                    }
                } else {
                    const num = parseInt(String(cols[0]).replace(/[^\d]/g, ''), 10);
                    if (idx === 0 && isNaN(num)) return; // Skip header row
                    if (!isNaN(num) && keys[startIndex + rowOffset]) {
                        this.districtQuotaInputs[keys[startIndex + rowOffset]] = num;
                        rowOffset++;
                    }
                }
            });
        },

        async resetQuotaProportional() {
            this.savingQuota = true;
            this.quotaError = '';
            try {
                const res = await fetch(@js(route('admin.kepka2027.quota')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        reset_to_proportional: true,
                        total_quota: this.quotaInput,
                        baseline_activity_id: @js($baselineActivity?->id)
                    })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.quotaError = json.message || 'Gagal menghitung ulang kuota.';
                    return;
                }
                this.totalQuota = json.total_quota;
                if (json.summary) this.summary = json.summary;
                if (json.districts) {
                    this.districtQuotas = json.districts;
                    const map = {};
                    Object.keys(json.districts).forEach((k) => {
                        map[k] = Number(json.districts[k].quota || 0);
                    });
                    this.districtQuotaInputs = map;
                }
                this.toastSuccess = json.message;
                this.reloadTable(false);
            } catch (e) {
                this.quotaError = 'Terjadi kesalahan jaringan.';
            } finally {
                this.savingQuota = false;
            }
        },

        async submitQuotaUpdate() {
            this.savingQuota = true;
            this.quotaError = '';
            try {
                const res = await fetch(@js(route('admin.kepka2027.quota')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        district_quotas: this.districtQuotaInputs,
                        baseline_activity_id: @js($baselineActivity?->id)
                    })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.quotaError = json.message || 'Gagal memperbarui kuota.';
                    return;
                }
                this.totalQuota = json.total_quota;
                if (json.summary) this.summary = json.summary;
                if (json.districts) this.districtQuotas = json.districts;
                this.toastSuccess = json.message;
                this.quotaEditModalOpen = false;
                this.reloadTable(false);
            } catch (e) {
                this.quotaError = 'Terjadi kesalahan jaringan.';
            } finally {
                this.savingQuota = false;
            }
        },

        openModal(data) {
            this.formError = '';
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
        },

        async submitFlagForm() {
            this.submitting = true;
            this.formError = '';
            try {
                const res = await fetch(this.form.action_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        kepka_2027_flag: this.form.flag,
                        kepka_2027_reason: this.form.reason,
                        kepka_2027_offered: this.form.offered ? 1 : 0,
                        kepka_2027_reserve: this.form.reserve ? 1 : 0,
                        quota: this.totalQuota,
                        baseline_activity_id: @js($baselineActivity?->id)
                    })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.formError = json.message || 'Gagal menyimpan data.';
                    return;
                }
                if (json.summary) this.summary = json.summary;
                if (json.districts) this.districtQuotas = json.districts;
                this.toastSuccess = json.message || 'Berhasil disimpan.';
                this.toastWarning = json.warning || '';
                this.modalOpen = false;
                this.reloadTable(false);
            } catch (e) {
                this.formError = 'Terjadi kesalahan jaringan saat menyimpan.';
            } finally {
                this.submitting = false;
            }
        },

        openObjectionModal(data) {
            this.objError = '';
            this.objForm = {
                id: data.id,
                name: data.name,
                district: data.district,
                proposed_flag: '',
                proposed_status: 'none',
                reason: '',
                store_url: data.store_url
            };
            this.objectionModalOpen = true;
        },

        async submitObjectionForm() {
            this.submittingObj = true;
            this.objError = '';
            try {
                const res = await fetch(this.objForm.store_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        proposed_flag: this.objForm.proposed_flag,
                        proposed_status: this.objForm.proposed_status,
                        reason: this.objForm.reason
                    })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.objError = json.message || 'Gagal mengirim sanggahan.';
                    return;
                }
                this.toastSuccess = json.message || 'Sanggahan berhasil dikirim.';
                this.objectionModalOpen = false;
                this.reloadTable(false);
            } catch (e) {
                this.objError = 'Terjadi kesalahan jaringan saat mengirim sanggahan.';
            } finally {
                this.submittingObj = false;
            }
        },

        async openObjectionsList(officerId) {
            this.objectionsListModalOpen = true;
            this.loadingObjList = true;
            this.objListData = { officer_name: '', district: '', current_flag_label: '', objections: [] };
            try {
                const url = @js(url('admin/kepka-2027')) + '/' + officerId + '/objections';
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    this.objListData = await res.json();
                }
            } finally {
                this.loadingObjList = false;
            }
        },

        addGridRow() {
            this.gridRows.push(emptyGridRow());
        },

        removeGridRow(idx) {
            if (this.gridRows.length > 1) {
                this.gridRows.splice(idx, 1);
            } else {
                this.gridRows = [emptyGridRow()];
            }
        },

        clearGridRows() {
            this.gridRows = [emptyGridRow(), emptyGridRow(), emptyGridRow()];
        },

        handleExcelPaste(event) {
            const text = (event.clipboardData || window.clipboardData)?.getData('text');
            if (!text || (!text.includes('\t') && !text.includes('\n'))) {
                return;
            }
            event.preventDefault();
            const lines = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n').filter(l => l.trim() !== '');
            if (!lines.length) return;

            const parsed = [];
            lines.forEach((line, idx) => {
                const cols = line.split('\t').map(c => c.trim());
                if (idx === 0 && (cols[0] || '').toLowerCase() === 'email') {
                    return;
                }
                const flagVal = (cols[3] || '').trim() || 'ditawarkan_2027';
                const offVal = ((cols[4] || '').toUpperCase() === 'TIDAK' || cols[4] === '0') ? 'TIDAK' : (cols[4] ? 'YA' : 'YA');
                const resVal = ((cols[5] || '').toUpperCase() === 'YA' || cols[5] === '1') ? 'YA' : 'TIDAK';

                parsed.push({
                    email: cols[0] || '',
                    nama_mitra: cols[1] || '',
                    kecamatan: cols[2] || '',
                    flag_kepka_2027: flagVal,
                    masuk_kuota_ditawarkan: offVal,
                    cadangan: resVal,
                    keterangan: cols[6] || ''
                });
            });

            if (parsed.length > 0) {
                this.gridRows = parsed;
            }
        },

        async submitGridImport() {
            const validRows = this.gridRows.filter(r => r.email && r.email.trim() !== '');
            if (!validRows.length) {
                this.importError = 'Isi atau paste minimal 1 baris data dengan kolom email.';
                return;
            }
            this.importing = true;
            this.importError = '';
            try {
                const res = await fetch(@js(route('admin.kepka2027.import')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        rows: validRows,
                        quota: this.totalQuota,
                        baseline_activity_id: @js($baselineActivity?->id)
                    })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.importError = json.message || 'Gagal menyimpan data.';
                    return;
                }
                if (json.summary) this.summary = json.summary;
                if (json.districts) this.districtQuotas = json.districts;
                this.toastSuccess = json.message || 'Import berhasil.';
                this.importModalOpen = false;
                this.clearGridRows();
                this.reloadTable(false);

                if (json.not_found_count && json.not_found_count > 0) {
                    this.notFoundRows = json.not_found_rows || [];
                    this.notFoundModalOpen = true;
                }
            } catch (e) {
                this.importError = 'Terjadi kesalahan jaringan saat menyimpan data.';
            } finally {
                this.importing = false;
            }
        },

        async submitImportForm() {
            const fileInput = document.getElementById('kepkaImportFile');
            if (!fileInput || !fileInput.files.length) {
                this.importError = 'Pilih file terlebih dahulu.';
                return;
            }
            this.importing = true;
            this.importError = '';
            const fd = new FormData();
            fd.append('file', fileInput.files[0]);
            fd.append('quota', this.totalQuota);
            @if($baselineActivity)
                fd.append('baseline_activity_id', '{{ $baselineActivity->id }}');
            @endif

            try {
                const res = await fetch(@js(route('admin.kepka2027.import')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: fd
                });
                const json = await res.json();
                if (!res.ok) {
                    this.importError = json.message || 'Gagal mengimpor file.';
                    return;
                }
                if (json.summary) this.summary = json.summary;
                if (json.districts) this.districtQuotas = json.districts;
                this.toastSuccess = json.message || 'Import berhasil.';
                this.importModalOpen = false;
                fileInput.value = '';
                this.reloadTable(false);

                if (json.not_found_count && json.not_found_count > 0) {
                    this.notFoundRows = json.not_found_rows || [];
                    this.notFoundModalOpen = true;
                }
            } catch (e) {
                this.importError = 'Terjadi kesalahan jaringan saat mengimpor file.';
            } finally {
                this.importing = false;
            }
        }
    };
}
</script>
@endsection
