@extends('layouts.app')

@section('title', 'Data Pegawai Organik BPS')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-xs font-bold uppercase tracking-wider">Internal BPS</span>
                <span class="text-xs text-slate-400">&bull;</span>
                <span class="text-xs font-semibold text-slate-500">Penilai & Pengawas Kegiatan</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Data Pegawai Organik BPS</h1>
            <p class="text-sm text-slate-500 mt-0.5">Daftar staf/pegawai organik BPS yang dapat login dan melakukan penilaian serta rekomendasi/blacklist terhadap mitra.</p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <button @click="$dispatch('open-import-modal')" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-xs transition flex items-center gap-2">
                <i data-lucide="upload" class="w-4 h-4 text-slate-500"></i>
                <span>Import Excel</span>
            </button>

            <a href="{{ route('admin.organiks.template') }}" class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-xs transition flex items-center gap-1.5" title="Download Template Excel">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                <span>Template</span>
            </a>

            <a href="{{ route('admin.organiks.export', request()->query()) }}" class="px-3.5 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50/80 hover:bg-emerald-100 text-emerald-800 font-bold text-xs shadow-xs transition flex items-center gap-1.5" title="Export Data Pegawai Organik ke Excel (.xlsx)">
                <i data-lucide="download" class="w-4 h-4 text-emerald-600"></i>
                <span>Export Excel</span>
            </a>

            <a href="{{ route('admin.organiks.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm shadow-blue-500/20 transition flex items-center gap-2">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Tambah Pegawai Organik</span>
            </a>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.organiks.index') }}" class="w-full flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:w-80">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" 
                       name="search" 
                       value="{{ request('search') }}" 
                       placeholder="Cari nama, NIP, email, jabatan..." 
                       class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition">
            </div>

            <div class="w-full sm:w-48">
                <select name="role" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-slate-50/50 focus:bg-white outline-none">
                    <option value="">Semua Peran / Hak Akses</option>
                    <option value="organik" {{ request('role') === 'organik' ? 'selected' : '' }}>Pegawai Organik</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrator Utama</option>
                </select>
            </div>

            @if(request()->hasAny(['search', 'role']))
                <a href="{{ route('admin.organiks.index') }}" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition flex items-center gap-1">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </a>
            @endif
        </form>

        <div class="text-xs text-slate-500 font-semibold whitespace-nowrap">
            Total: <span class="font-bold text-slate-900">{{ $staffs->total() }}</span> Pegawai
        </div>
    </div>

    <!-- Table of Organic Staff -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4">Nama & NIP Pegawai</th>
                        <th class="py-3.5 px-4">Email BPS & Kontak</th>
                        <th class="py-3.5 px-4">Jabatan / Tim Kerja</th>
                        <th class="py-3.5 px-4 text-center">Hak Akses</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($staffs as $index => $staff)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-bold">
                                {{ $staffs->firstItem() + $index }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shadow-xs flex-shrink-0">
                                        {{ strtoupper(substr($staff->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 text-sm">{{ $staff->name }}</div>
                                        <div class="text-[11px] text-slate-400 font-medium">
                                            {{ $staff->nip ? 'NIP. ' . $staff->nip : 'NIP belum diisi' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $staff->email }}</div>
                                <div class="text-[11px] text-slate-400">{{ $staff->phone ?: '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                    <i data-lucide="briefcase" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>{{ $staff->position ?: 'Pegawai Organik BPS' }}</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($staff->role === 'admin')
                                    <span class="px-2.5 py-1 rounded-full bg-purple-100 border border-purple-200 text-purple-700 font-bold text-[11px] inline-flex items-center gap-1">
                                        <i data-lucide="shield-check" class="w-3 h-3 text-purple-600"></i>
                                        <span>Administrator</span>
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-bold text-[11px] inline-flex items-center gap-1">
                                        <i data-lucide="user-check" class="w-3 h-3 text-blue-600"></i>
                                        <span>Pegawai Organik</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.organiks.reset-password', $staff->id) }}" onsubmit="return confirm('Reset password akun {{ $staff->email }} ke default: 123456?')">
                                        @csrf
                                        <button type="submit" class="p-2 rounded-xl text-slate-500 hover:text-amber-700 hover:bg-amber-50 transition" title="Reset Password ke 123456">
                                            <i data-lucide="key" class="w-4 h-4"></i>
                                        </button>
                                    </form>

                                    <a href="{{ route('admin.organiks.edit', $staff->id) }}" class="p-2 rounded-xl text-slate-500 hover:text-blue-700 hover:bg-blue-50 transition" title="Edit Data">
                                        <i data-lucide="edit" class="w-4 h-4"></i>
                                    </a>

                                    @if(Auth::id() !== $staff->id)
                                        <form method="POST" action="{{ route('admin.organiks.destroy', $staff->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun pegawai {{ $staff->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus Pegawai">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-3 text-slate-400">
                                    <i data-lucide="users" class="w-6 h-6"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-600">Tidak ada data pegawai organik ditemukan.</p>
                                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau tambahkan pegawai baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffs->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $staffs->links() }}
            </div>
        @endif
    </div>

</div>

<!-- Modal Import Excel -->
<div x-data="{ open: false }" 
     @open-import-modal.window="open = true" 
     x-show="open" 
     x-cloak 
     class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div @click.away="open = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2 text-slate-900 font-extrabold text-base">
                <i data-lucide="file-spreadsheet" class="w-5 h-5 text-emerald-600"></i>
                <span>Import Pegawai Organik</span>
            </div>
            <button @click="open = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <p class="text-xs text-slate-500">Unggah file format <strong>.xlsx</strong> atau <strong>.csv</strong> sesuai dengan template yang telah disediakan.</p>

        <form method="POST" action="{{ route('admin.organiks.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">File Spreadsheet</label>
                <input type="file" name="file" required accept=".xlsx,.xls,.csv" 
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-200 rounded-2xl p-1 bg-slate-50/50">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" @click="open = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <span>Proses Import</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
