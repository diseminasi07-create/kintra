@extends('layouts.app')

@section('title', 'Penilaian Mitra oleh Pegawai Organik')
@section('page-title', 'Penilaian & Rekomendasi Mitra')
@section('page-subtitle', 'Pilih kegiatan sensus/survei dan berikan penilaian serta flag rekomendasi atau blacklist pada mitra')

@section('content')
<div class="space-y-6">

    <!-- Activity & Filter Card -->
    <!-- Activity & Filter Card -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.evaluations.index') }}" class="space-y-4">
            
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <!-- Activity Selector -->
                <div class="sm:col-span-6 lg:col-span-4">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span>Pilih Kegiatan Sensus / Survei</span>
                    </label>
                    <div class="relative">
                        <select name="activity_id" onchange="this.form.submit()" 
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white appearance-none cursor-pointer">
                            @forelse($activities as $act)
                                <option value="{{ $act->id }}" {{ $selectedActivity && $selectedActivity->id == $act->id ? 'selected' : '' }}>
                                    [{{ $act->year }}] {{ $act->name }} ({{ $act->status === 'active' ? 'Aktif' : 'Selesai' }})
                                </option>
                            @empty
                                <option value="">Belum ada kegiatan terdaftar</option>
                            @endforelse
                        </select>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-3.5 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Filter Kecamatan -->
                <div class="sm:col-span-6 lg:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>Filter Kecamatan</span>
                    </label>
                    <div class="relative">
                        <select name="district" onchange="this.form.submit()" 
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white appearance-none cursor-pointer">
                            <option value="">Semua Kecamatan</option>
                            @foreach($districts as $dist)
                                <option value="{{ $dist }}" {{ $districtFilter === $dist ? 'selected' : '' }}>
                                    Kec. {{ $dist }}
                                </option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-3.5 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Filter Peran (PML / PPL) -->
                <div class="sm:col-span-6 lg:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <i data-lucide="user-check" class="w-3.5 h-3.5 text-purple-600"></i>
                        <span>Peran Petugas</span>
                    </label>
                    <div class="relative">
                        <select name="role" onchange="this.form.submit()" 
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white appearance-none cursor-pointer">
                            <option value="">Semua Peran</option>
                            <option value="PML" {{ $roleFilter === 'PML' ? 'selected' : '' }}>👔 PML (Pengawas)</option>
                            <option value="PPL" {{ $roleFilter === 'PPL' ? 'selected' : '' }}>📋 PPL (Pendata)</option>
                            <option value="Pengolahan" {{ $roleFilter === 'Pengolahan' ? 'selected' : '' }}>🖥️ Pengolahan</option>
                        </select>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-3.5 pointer-events-none"></i>
                    </div>
                </div>

                <!-- Flag Filter -->
                <div class="sm:col-span-6 lg:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                        <i data-lucide="flag" class="w-3.5 h-3.5 text-amber-600"></i>
                        <span>Status Flag BPS</span>
                    </label>
                    <div class="relative">
                        <select name="flag" onchange="this.form.submit()" 
                                class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white appearance-none cursor-pointer">
                            <option value="">Semua Status Mitra</option>
                            <option value="rekomendasi" {{ $flagFilter === 'rekomendasi' ? 'selected' : '' }}>🌟 Flag Rekomendasi Baik</option>
                            <option value="blacklist" {{ $flagFilter === 'blacklist' ? 'selected' : '' }}>⛔ Flag Blacklist</option>
                        </select>
                        <i data-lucide="filter" class="w-4 h-4 text-slate-400 absolute right-3 top-3.5 pointer-events-none"></i>
                    </div>
                </div>
            </div>

            <!-- Bottom Row: Search & Reset -->
            <div class="flex flex-col sm:flex-row items-center gap-3 pt-2 border-t border-slate-100">
                <div class="relative flex-1 w-full">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama mitra, email, SOBAT ID, atau wilayah..."
                           class="w-full pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-3.5"></i>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 flex-1 sm:flex-none">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        <span>Cari</span>
                    </button>
                    @if($selectedActivity)
                        <a href="{{ route('admin.evaluations.export', array_merge(['activity' => $selectedActivity->id], request()->query())) }}" 
                           class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center justify-center gap-1.5"
                           title="Export data mitra dan nilai ke format XLSX">
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                            <span>Export XLSX</span>
                        </a>
                    @endif
                    @if($districtFilter || $roleFilter || $flagFilter || $search)
                        <a href="{{ route('admin.evaluations.index', ['activity_id' => $selectedActivity?->id]) }}" 
                           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition flex items-center justify-center gap-1">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            <span>Reset Filter</span>
                        </a>
                    @endif
                </div>
            </div>

        </form>
    </div>

    @if($selectedActivity)
        <!-- Activity Header Banner -->
        <div class="bg-gradient-to-r from-blue-600 via-indigo-600 to-indigo-700 rounded-3xl p-6 text-white shadow-md flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white uppercase tracking-wider">
                        Tahun {{ $selectedActivity->year }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $selectedActivity->status === 'active' ? 'bg-emerald-400/30 text-emerald-100 border border-emerald-300/30' : 'bg-slate-400/30 text-slate-200' }}">
                        {{ $selectedActivity->status === 'active' ? 'Kegiatan Berjalan' : 'Selesai' }}
                    </span>
                </div>
                <h3 class="text-xl font-black">{{ $selectedActivity->name }}</h3>
                <p class="text-xs text-blue-100 mt-1 max-w-2xl">{{ $selectedActivity->description ?? 'Periode sensus dan survei Badan Pusat Statistik.' }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.evaluations.export', array_merge(['activity' => $selectedActivity->id], request()->query())) }}" 
                   class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 border border-emerald-400">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <div class="flex items-center gap-3 bg-white/10 backdrop-blur-md px-4 py-2.5 rounded-2xl border border-white/20">
                    <div class="text-right">
                        <span class="text-[10px] uppercase tracking-wider text-blue-200 font-bold block">Total Mitra</span>
                        <span class="text-lg font-black text-white block">{{ $officers->total() }} Petugas</span>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-white">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Officers Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-xs text-slate-500 uppercase font-bold tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-6 py-4">Mitra Petugas</th>
                            <th class="px-6 py-4">SOBAT ID & Wilayah</th>
                            <th class="px-6 py-4">Status Flag BPS</th>
                            <th class="px-6 py-4">Penilaian Anda</th>
                            <th class="px-6 py-4">Total Evaluasi</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($officers as $officer)
                            @php
                                $myScore = $myEvaluations[$officer->id] ?? null;
                                $organikCount = isset($allOrganikEvaluations[$officer->id]) ? $allOrganikEvaluations[$officer->id]->count() : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-500 to-indigo-600 text-white font-bold flex items-center justify-center text-sm shadow-xs flex-shrink-0">
                                            {{ strtoupper(substr($officer->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-slate-900">{{ $officer->name }}</span>
                                                @php
                                                    $isPml = $pmlOfficerIds->contains($officer->id);
                                                    $isPpl = $pplOfficerIds->contains($officer->id);
                                                    $isPengolahan = isset($pengolahanOfficerIds) && $pengolahanOfficerIds->contains($officer->id);
                                                @endphp
                                                @if($isPml && ($isPpl || $isPengolahan))
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-purple-100 text-purple-700 border border-purple-200">
                                                        👔 PML &amp; {{ $isPengolahan ? 'Pengolahan' : 'PPL' }}
                                                    </span>
                                                @elseif($isPml)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-100 text-indigo-700 border border-indigo-200">
                                                        👔 PML (Pengawas)
                                                    </span>
                                                @elseif($isPengolahan)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-cyan-100 text-cyan-800 border border-cyan-200">
                                                        🖥️ Pengolahan
                                                    </span>
                                                @elseif($isPpl)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-blue-100 text-blue-700 border border-blue-200">
                                                        📋 PPL (Pendata)
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-xs text-slate-400 block mt-0.5">{{ $officer->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-mono text-xs text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-100 font-bold block w-fit">
                                        {{ $officer->sobat_id ?? '-' }}
                                    </span>
                                    <span class="text-xs text-slate-500 mt-1 block">Kec. {{ $officer->district }}, Desa {{ $officer->village ?? '-' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    @if($officer->is_blacklisted)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200 shadow-2xs">
                                            <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                                            <span>⛔ Blacklist</span>
                                        </span>
                                    @elseif($officer->is_recommended)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-2xs">
                                            <i data-lucide="star" class="w-3.5 h-3.5 fill-emerald-600 text-emerald-600"></i>
                                            <span>🌟 Rekomendasi Baik</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            <span>📋 Standar / Netral</span>
                                        </span>
                                    @endif
                                    @if($officer->grade)
                                        @php $gradeMap = \App\Models\Officer::getGradeInfo(); $gm = $gradeMap[$officer->grade] ?? null; @endphp
                                        @if($gm)
                                            <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $gm['badge_class'] }}" title="{{ $gm['title'] }} — {{ $gm['recommendation'] }}">
                                                Grade {{ $officer->grade }} ({{ $gm['short'] }})
                                            </span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($myScore)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 font-extrabold text-xs">
                                            <i data-lucide="check-circle" class="w-3.5 h-3.5 text-indigo-600"></i>
                                            <span>Skor: {{ number_format($myScore, 2) }}</span>
                                        </span>
                                    @else
                                        <span class="text-xs text-amber-600 font-semibold bg-amber-50 px-2.5 py-1 rounded-xl border border-amber-200">
                                            Belum Dinilai
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs text-slate-700 font-bold bg-slate-100 px-2 py-0.5 rounded-lg">
                                        {{ $organikCount }} Review Organik
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.evaluations.create', array_merge(['activity' => $selectedActivity, 'officer' => $officer], request()->query())) }}" 
                                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        <span>{{ $myScore ? 'Ubah Penilaian & Flag' : 'Beri Nilai & Flag' }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                                            <i data-lucide="user-x" class="w-6 h-6"></i>
                                        </div>
                                        <p class="font-semibold text-sm text-slate-600">Tidak ada mitra ditemukan</p>
                                        <p class="text-xs text-slate-400">Silakan pilih kegiatan lain atau ubah kata kunci pencarian.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($officers->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $officers->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="bg-white rounded-3xl p-12 text-center border border-slate-200/80 shadow-xs">
            <p class="text-slate-500 font-semibold">Silakan tambahkan kegiatan sensus/survei terlebih dahulu di menu Kegiatan.</p>
        </div>
    @endif

</div>
@endsection
