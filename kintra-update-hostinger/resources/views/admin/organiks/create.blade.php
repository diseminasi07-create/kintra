@extends('layouts.app')

@section('title', 'Tambah Pegawai Organik BPS')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <!-- Back & Title -->
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.organiks.index') }}" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 transition shadow-xs">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Tambah Pegawai Organik BPS</h1>
            <p class="text-xs text-slate-500">Daftarkan akun pegawai organik baru untuk akses penilaian & pengawasan mitra.</p>
        </div>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        <form method="POST" action="{{ route('admin.organiks.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Lengkap & Gelar <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required placeholder="Contoh: Ahmad Fadli, S.Tr.Stat."
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-3 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition @error('name') border-rose-300 ring-2 ring-rose-100 @enderror">
                @error('name')
                    <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nip" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">NIP (18 Digit)</label>
                    <input type="text" name="nip" id="nip" value="{{ old('nip') }}" placeholder="199001012015011001"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-3 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition @error('nip') border-rose-300 ring-2 ring-rose-100 @enderror">
                    @error('nip')
                        <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email BPS <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required placeholder="nama@bps.go.id"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-3 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition @error('email') border-rose-300 ring-2 ring-rose-100 @enderror">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="position" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Jabatan / Tim Kerja BPS</label>
                    <input type="text" name="position" id="position" value="{{ old('position', 'Statistisi Ahli Pertama') }}" placeholder="Contoh: Ketua Tim Sensus Pertanian"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-3 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nomor HP / WhatsApp</label>
                    <input type="text" name="phone" id="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-3 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Hak Akses / Peran <span class="text-rose-500">*</span></label>
                    <select name="role" id="role" required class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 bg-slate-50/50 focus:bg-white outline-none focus:border-blue-500 focus:ring-3 focus:ring-blue-100">
                        <option value="organik" {{ old('role', 'organik') === 'organik' ? 'selected' : '' }}>Pegawai Organik BPS (Penilai Mitra)</option>
                        <option value="viewer" {{ old('role') === 'viewer' ? 'selected' : '' }}>Viewer / Pimpinan (Hanya Lihat &amp; Ekspor)</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Administrator Utama (Full Access)</option>
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password Awal</label>
                    <input type="password" name="password" id="password" placeholder="Default: 123456"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-3 focus:ring-blue-100 outline-none bg-slate-50/50 focus:bg-white transition">
                    <p class="mt-1 text-[11px] text-slate-400">Kosongkan untuk menggunakan password default <strong>123456</strong>.</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.organiks.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Simpan Pegawai</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
