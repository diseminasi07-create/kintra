@extends('layouts.app')

@section('title', 'Audit Log Sistem')
@section('page-title', 'Audit Log Aktivitas')
@section('page-subtitle', 'Rekaman perubahan nilai, status finalisasi, flag mitra, dan data penting sistem')

@section('content')
<div class="space-y-6">

    <!-- Filter Bar -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari deskripsi, aksi, atau nama pengguna..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
            </div>

            <div class="sm:col-span-4">
                <select name="action" onchange="this.form.submit()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    <option value="">Semua Jenis Aksi</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ $actionFilter === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition w-full">
                    Filter
                </button>
                @if($search || $actionFilter)
                    <a href="{{ route('admin.audit-logs.index') }}" class="p-2.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Reset">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Audit Log Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-5 py-4">Waktu</th>
                        <th class="px-5 py-4">Pengguna</th>
                        <th class="px-5 py-4">Aksi</th>
                        <th class="px-5 py-4">Deskripsi Perubahan</th>
                        <th class="px-5 py-4">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-500">
                                <div class="font-semibold text-slate-700">{{ $log->created_at?->format('d M Y') }}</div>
                                <div class="text-[10px]">{{ $log->created_at?->format('H:i:s') }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-slate-900">{{ $log->user?->name ?? 'Sistem' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->user?->role_label ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 max-w-md">
                                <p class="leading-relaxed">{{ $log->description }}</p>
                                @if($log->old_values || $log->new_values)
                                    <div class="mt-1 text-[10px] text-slate-400 font-mono truncate" title="{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values]) }}">
                                        @if($log->old_values) Sebelum: {{ json_encode($log->old_values) }} &rarr; @endif
                                        @if($log->new_values) Sesudah: {{ json_encode($log->new_values) }} @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-[11px] font-mono text-slate-400">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                <i data-lucide="history" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p>Belum ada catatan aktivitas audit log.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
