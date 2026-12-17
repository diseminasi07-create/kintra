@extends('layouts.app')

@section('title', 'Profil Pengguna')
@section('page-title', 'Pengaturan Profil')
@section('page-subtitle', 'Kelola informasi identitas dan ubah password akun Anda')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        
        <!-- Header Profile Card -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5 pb-6 border-b border-slate-100">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-black text-2xl flex items-center justify-center shadow-md shadow-blue-500/20">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-slate-900">{{ $user->name }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $user->isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                        {{ $user->isAdmin() ? 'Organik / Admin BPS' : 'Mitra Petugas' }}
                    </span>
                </div>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>
                @if($user->district)
                    <p class="text-xs text-slate-400 flex items-center gap-1">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i>
                        <span>Kecamatan {{ $user->district }}, Desa {{ $user->village ?? '-' }}</span>
                    </p>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
            @csrf

            <div>
                <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <i data-lucide="user" class="w-4 h-4 text-blue-600"></i>
                    <span>Informasi Biodata</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Alamat Email (Akun Login)</label>
                        <input type="email" value="{{ $user->email }}" disabled 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-500 text-sm cursor-not-allowed">
                        <p class="text-[11px] text-slate-400 mt-1">* Email tidak dapat diubah sendiri demi integrasi data penugasan.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nomor Handphone / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none" placeholder="08xxxxxxxxxx">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kecamatan Domisili / Tugas</label>
                        <input type="text" name="district" value="{{ old('district', $user->district) }}" 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none" placeholder="Contoh: Blora">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Desa / Kelurahan</label>
                        <input type="text" name="village" value="{{ old('village', $user->village) }}" 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none" placeholder="Contoh: Tempelan">
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100">
                <h3 class="text-sm font-bold text-slate-900 mb-1 flex items-center gap-2">
                    <i data-lucide="key" class="w-4 h-4 text-blue-600"></i>
                    <span>Ubah Password</span>
                </h3>
                <p class="text-xs text-slate-500 mb-4">Kosongkan jika Anda tidak ingin mengganti password akun.</p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Password Saat Ini</label>
                        <input type="password" name="current_password" 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none" placeholder="••••••••">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Password Baru</label>
                        <input type="password" name="new_password" 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none" placeholder="Min. 6 karakter">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Konfirmasi Password Baru</label>
                        <input type="password" name="new_password_confirmation" 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none" placeholder="Ulangi password baru">
                    </div>
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow-sm transition flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan Profil</span>
                </button>
            </div>

        </form>

    </div>

</div>
@endsection
