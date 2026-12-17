@extends('layouts.app')

@section('title', 'Tambah Kegiatan Baru')
@section('page-title', 'Tambah Kegiatan Sensus / Survei')
@section('page-subtitle', 'Buat kegiatan baru untuk memfasilitasi penilaian kinerja petugas lapangan')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs">
        
        <form method="POST" action="{{ route('admin.activities.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Kegiatan Sensus/Survei</label>
                    <input type="text" name="name" value="{{ old('name') }}" required 
                           placeholder="Contoh: Sensus Ekonomi 2026, Susenas Maret 2026"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kode Kegiatan (Opsional)</label>
                    <input type="text" name="code" value="{{ old('code') }}" 
                           placeholder="Contoh: SE2026"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tahun Kegiatan</label>
                    <input type="number" name="year" value="{{ old('year', date('Y')) }}" required min="2020" max="2050"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Mulai (Opsional)</label>
                    <input type="date" name="start_date" value="{{ old('start_date') }}" 
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Selesai (Opsional)</label>
                    <input type="date" name="end_date" value="{{ old('end_date') }}" 
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                </div>
            </div>

            <!-- Bobot Nilai (Pastel Highlight) -->
            <div class="p-5 rounded-2xl bg-gradient-to-br from-blue-50/70 to-indigo-50/50 border border-blue-100 space-y-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="sliders" class="w-4 h-4 text-blue-600"></i>
                    <h4 class="text-xs font-extrabold text-blue-900 uppercase tracking-wider">Konfigurasi Bobot Penilaian Gabungan</h4>
                </div>
                <p class="text-xs text-slate-600">Tentukan persentase kontribusi nilai tim lapangan vs nilai rekomendasi organik BPS (Total wajib 100%).</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bobot Nilai Tim Lapangan (%)</label>
                        <input type="number" name="team_weight" id="team_weight" value="{{ old('team_weight', 50) }}" min="0" max="100" required 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-bold text-blue-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bobot Nilai Organik BPS (%)</label>
                        <input type="number" name="organik_weight" id="organik_weight" value="{{ old('organik_weight', 50) }}" min="0" max="100" required 
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-bold text-indigo-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Deskripsi / Catatan Kegiatan</label>
                <textarea name="description" rows="3" 
                          placeholder="Penjelasan singkat mengenai ruang lingkup kegiatan sensus/survei ini..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">{{ old('description') }}</textarea>
            </div>

            <div class="space-y-2.5">
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <label for="is_active" class="text-xs font-bold text-slate-700 cursor-pointer">
                        Aktifkan kegiatan ini sekarang (Petugas dapat langsung mengisi evaluasi)
                    </label>
                </div>

                <div class="p-4 rounded-2xl bg-cyan-50/60 border border-cyan-200/80 flex items-start gap-2.5">
                    <input type="checkbox" name="has_processing" id="has_processing" value="1" {{ old('has_processing', false) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-cyan-400 text-cyan-600 focus:ring-cyan-500 mt-0.5">
                    <div>
                        <label for="has_processing" class="text-xs font-bold text-cyan-950 cursor-pointer block">
                            Kegiatan Ini Memiliki Tahap Pengolahan (Penilai Eksternal Kualitas Data)
                        </label>
                        <p class="text-[11px] text-cyan-800/80 mt-0.5">
                            Jika dicentang, Anda dapat mengalokasikan <strong>Petugas Pengolahan / Entri</strong> yang bertugas menilai kualitas, ketelitian, dan konsistensi data seluruh petugas lapangan pada kegiatan ini.
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.activities.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Simpan Kegiatan</span>
                </button>
            </div>

        </form>

    </div>
</div>
@endsection
