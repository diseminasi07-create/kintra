@extends('layouts.app')

@section('title', 'Biodata Petugas')
@section('page-title', 'Master Biodata Petugas')
@section('page-subtitle', 'Kelola data seluruh mitra pendata (PPL) dan pemeriksa (PML) serta import massal')

@section('header-actions')
<div class="flex items-center gap-2">
    <!-- Download Template Button -->
    <a href="{{ route('admin.officers.template') }}" 
       class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1.5"
       title="Unduh contoh format file Excel (.xlsx)">
        <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
        <span class="hidden sm:inline">Template</span> .xlsx
    </a>

    <!-- Import Button (Alpine Modal Trigger) -->
    <button @click="$dispatch('open-import-modal')" 
            class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200 text-emerald-800 font-bold text-xs transition flex items-center gap-1.5">
        <i data-lucide="upload-cloud" class="w-4 h-4 text-emerald-600"></i>
        <span>Import Petugas (.xlsx)</span>
    </button>

    <!-- Export Button -->
    <a href="{{ route('admin.officers.export', request()->query()) }}" 
       class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-xs"
       title="Export Data Petugas ke Excel (.xlsx)">
        <i data-lucide="download" class="w-4 h-4"></i>
        <span>Export Excel</span>
    </a>

    <!-- Add Officer Button -->
    <a href="{{ route('admin.officers.create') }}" 
       class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
        <i data-lucide="user-plus" class="w-4 h-4"></i>
        <span>Tambah Petugas</span>
    </a>
</div>
@endsection

@section('content')
<div class="space-y-6" x-data="{ importModal: false }" @open-import-modal.window="importModal = true">

    <!-- Filters & Search Bar -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.officers.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            
            <div class="sm:col-span-5 md:col-span-3 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}" placeholder="Nama, email, SOBAT ID, desa..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
            </div>

            <div class="sm:col-span-4 md:col-span-3">
                <select name="district" onchange="this.form.submit()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Semua Kecamatan</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ $district == $d ? 'selected' : '' }}>Kecamatan {{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3 md:col-span-2">
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif / Normal</option>
                    <option value="recommended" {{ $status === 'recommended' ? 'selected' : '' }}>Rekomendasi Baik</option>
                    <option value="blacklisted" {{ $status === 'blacklisted' ? 'selected' : '' }}>Blacklist BPS</option>
                </select>
            </div>

            <div class="sm:col-span-6 md:col-span-2">
                <select name="assignment" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Status Penugasan</option>
                    <option value="assigned" {{ ($assignment ?? '') === 'assigned' ? 'selected' : '' }}>Sudah Masuk Tim</option>
                    <option value="unassigned" {{ ($assignment ?? '') === 'unassigned' ? 'selected' : '' }}>Belum Ada Tim</option>
                </select>
            </div>

            <div class="sm:col-span-6 md:col-span-2 flex items-center gap-2">
                <select name="grade" onchange="this.form.submit()" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                    <option value="">Semua Grade</option>
                    <option value="A" {{ ($grade ?? '') === 'A' ? 'selected' : '' }}>Grade A (Elite)</option>
                    <option value="B" {{ ($grade ?? '') === 'B' ? 'selected' : '' }}>Grade B (Fisik)</option>
                    <option value="C" {{ ($grade ?? '') === 'C' ? 'selected' : '' }}>Grade C (Telaten)</option>
                    <option value="D" {{ ($grade ?? '') === 'D' ? 'selected' : '' }}>Grade D (Standar)</option>
                    <option value="E" {{ ($grade ?? '') === 'E' ? 'selected' : '' }}>Grade E (Evaluasi)</option>
                    <option value="none" {{ ($grade ?? '') === 'none' ? 'selected' : '' }}>Belum Digrad</option>
                </select>
                <button type="submit" class="px-3 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs transition flex-shrink-0">
                    Filter
                </button>
                @if($search || $district || $status || ($assignment ?? '') || ($grade ?? ''))
                    <a href="{{ route('admin.officers.index') }}" class="p-2.5 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition flex-shrink-0" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- Officers Table -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-100 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-6 py-4">Petugas</th>
                        <th class="px-6 py-4">Status (Internal BPS)</th>
                        <th class="px-6 py-4">Wilayah Domisili</th>
                        <th class="px-6 py-4">No. HP / WA</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($officers as $officer)
                        <tr class="hover:bg-slate-50/60 transition {{ $officer->is_blacklisted ? 'bg-rose-50/30' : '' }}">
                            <td class="px-6 py-4 font-medium">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl font-bold flex items-center justify-center text-xs flex-shrink-0 {{ $officer->is_blacklisted ? 'bg-rose-100 text-rose-700' : 'bg-gradient-to-tr from-blue-100 to-indigo-100 text-blue-800' }}">
                                        {{ strtoupper(substr($officer->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-sm text-slate-900">{{ $officer->name }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $officer->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($officer->is_blacklisted)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200" title="{{ $officer->blacklist_reason ?: 'Ditandai Blacklist' }}">
                                            <i data-lucide="shield-alert" class="w-3 h-3 text-rose-600"></i>
                                            <span>BLACKLIST</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                            <i data-lucide="check-circle-2" class="w-3 h-3 text-emerald-600"></i>
                                            <span>Aktif</span>
                                        </span>
                                    @endif

                                    @if($officer->grade && isset($gradeInfo[$officer->grade]))
                                        @php $gm = $gradeInfo[$officer->grade]; @endphp
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $gm['badge_class'] }}"
                                              title="{{ $gm['title'] }} — Rekomendasi: {{ $gm['recommendation'] }}">
                                            Grade {{ $officer->grade }} ({{ $gm['short'] }})
                                        </span>
                                    @endif
                                </div>
                                @if($officer->is_blacklisted && $officer->blacklist_reason)
                                    <p class="text-[10px] text-rose-600 mt-0.5 italic max-w-[200px] truncate" title="{{ $officer->blacklist_reason }}">
                                        "{{ $officer->blacklist_reason }}"
                                    </p>
                                @elseif($officer->grade_notes)
                                    <p class="text-[10px] text-slate-500 mt-0.5 italic max-w-[200px] truncate" title="{{ $officer->grade_notes }}">
                                        {{ $officer->grade_notes }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">Kec. {{ $officer->district ?: '-' }}</div>
                                <div class="text-slate-400 text-[11px]">Desa {{ $officer->village ?: '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                {{ $officer->phone ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    
                                    <!-- Toggle Blacklist Button -->
                                    <form method="POST" action="{{ route('admin.officers.toggle-blacklist', $officer) }}" onsubmit="return confirm('{{ $officer->is_blacklisted ? 'Hapus status blacklist untuk petugas ' . $officer->name . '?' : 'Tandai petugas ' . $officer->name . ' sebagai Blacklist (Internal BPS)?' }}');">
                                        @csrf
                                        <button type="submit" 
                                                class="p-2 rounded-xl transition {{ $officer->is_blacklisted ? 'text-rose-600 bg-rose-50 hover:bg-rose-100' : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50' }}" 
                                                title="{{ $officer->is_blacklisted ? 'Batalkan Status Blacklist' : 'Tandai Blacklist (Internal BPS)' }}">
                                            <i data-lucide="{{ $officer->is_blacklisted ? 'shield-off' : 'shield-alert' }}" class="w-4 h-4"></i>
                                        </button>
                                    </form>

                                    <!-- Reset Password to 123456 -->
                                    <form method="POST" action="{{ route('admin.officers.reset-password', $officer) }}" onsubmit="return confirm('Reset password akun {{ $officer->email }} ke default 123456?');">
                                        @csrf
                                        <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition" title="Reset Password ke default 123456">
                                            <i data-lucide="key-round" class="w-4 h-4"></i>
                                        </button>
                                    </form>

                                    <!-- Edit -->
                                    <a href="{{ route('admin.officers.edit', $officer) }}" 
                                       class="p-2 rounded-xl text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition" title="Edit Petugas">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </a>

                                    <!-- Delete -->
                                    <form method="POST" action="{{ route('admin.officers.destroy', $officer) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus petugas {{ $officer->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus Petugas">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                <i data-lucide="user-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                                <p>Tidak ada data petugas yang sesuai dengan pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($officers->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $officers->links() }}
            </div>
        @endif

    </div>

    <!-- Modal Import Petugas (Pastel) -->
    <div x-show="importModal" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="importModal" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" 
                 @click="importModal = false"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="importModal" 
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom bg-white rounded-3xl p-6 sm:p-8 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100">
                
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <i data-lucide="file-up" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Import Master Petugas</h3>
                            <p class="text-xs text-slate-500">Format file spreadsheet: .xlsx, .xls, .csv</p>
                        </div>
                    </div>
                    <button @click="importModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.officers.import') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf

                    <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 text-xs text-emerald-900 space-y-2">
                        <p class="font-bold flex items-center gap-1.5">
                            <i data-lucide="info" class="w-4 h-4 text-emerald-600"></i>
                            <span>Aturan Kolom Excel (.xlsx):</span>
                        </p>
                        <p class="text-slate-600 leading-relaxed">
                            Kolom wajib pada baris pertama: <strong>Email</strong>, <strong>Nama</strong>, <strong>Kecamatan</strong>, <strong>Desa</strong> (Opsional: <strong>No_HP</strong>).
                            Sistem akan otomatis membuatkan akun login dengan password default <strong>123456</strong>.
                        </p>
                        <a href="{{ route('admin.officers.template') }}" class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:text-emerald-900 underline">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Unduh Template Format .xlsx di Sini</span>
                        </a>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Pilih File Spreadsheet (.xlsx)</label>
                        <input type="file" name="file" required accept=".xlsx, .xls, .csv"
                               class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 file:cursor-pointer cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="importModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                            <i data-lucide="upload" class="w-4 h-4"></i>
                            <span>Mulai Import Data</span>
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

</div>
@endsection
