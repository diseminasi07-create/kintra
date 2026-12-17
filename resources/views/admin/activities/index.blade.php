@extends('layouts.app')

@section('title', 'Kegiatan Sensus & Survei')
@section('page-title', 'Kegiatan Sensus & Survei')
@section('page-subtitle', 'Kelola daftar kegiatan statistik BPS, status aktif, dan proporsi bobot nilai')

@section('header-actions')
<a href="{{ route('admin.activities.create') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
    <i data-lucide="plus" class="w-4 h-4"></i>
    <span>Tambah Kegiatan</span>
</a>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Filters & Search -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
        
        <form method="GET" action="{{ route('admin.activities.index') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <span class="text-xs font-bold text-slate-500 mr-1">Filter Tahun:</span>
            <a href="{{ route('admin.activities.index') }}" 
               class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ !$selectedYear ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
            @foreach($years as $yr)
                <a href="{{ route('admin.activities.index', ['year' => $yr]) }}" 
                   class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $selectedYear == $yr ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $yr }}
                </a>
            @endforeach
        </form>

        <span class="text-xs text-slate-400">Total: <strong>{{ $activities->total() }}</strong> kegiatan terdaftar</span>

    </div>

    <!-- Table of Activities -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-6 py-4">Nama Kegiatan</th>
                        <th class="px-6 py-4">Tahun</th>
                        <th class="px-6 py-4">Bobot Penilaian</th>
                        <th class="px-6 py-4">Tim & Evaluasi</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($activities as $act)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-6 py-4 font-medium">
                                <div class="font-bold text-sm text-slate-900">{{ $act->name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $act->code ?: '-' }}</div>
                                @if($act->description)
                                    <p class="text-slate-500 text-[11px] mt-0.5 line-clamp-1">{{ $act->description }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-100 font-bold text-slate-700 text-xs">
                                    {{ $act->year }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                        <span>Tim: <strong>{{ $act->team_weight }}%</strong></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-slate-600">
                                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                        <span>Organik: <strong>{{ $act->organik_weight }}%</strong></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                <div><strong>{{ $act->teams_count }}</strong> Tim Lapangan</div>
                                <div class="text-slate-400">{{ $act->evaluations_count }} Evaluasi Masuk</div>
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('admin.activities.toggle', $act) }}">
                                    @csrf
                                    <button type="submit" 
                                            title="Klik untuk ubah status"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition {{ $act->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $act->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $act->is_active ? 'Aktif' : 'Non-Aktif' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.activities.edit', $act) }}" 
                                       class="p-2 rounded-xl text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition" title="Edit Kegiatan">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </a>

                                    <form method="POST" action="{{ route('admin.activities.destroy', $act) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kegiatan ini? Seluruh data tim dan nilai terkait akan terhapus.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-xl text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus Kegiatan">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <i data-lucide="calendar-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p>Belum ada kegiatan yang terdaftar.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($activities->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $activities->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
