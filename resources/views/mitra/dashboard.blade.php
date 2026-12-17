@extends('layouts.app')

@section('title', 'Tugas Penilaian Tim')
@section('page-title', 'Tugas Penilaian Lapangan')
@section('page-subtitle', 'Isi evaluasi kinerja untuk koordinator PML dan rekan tim PPL Anda')

@section('header-actions')
<!-- Year & Activity Filter Bar -->
<form method="GET" action="{{ route('mitra.dashboard') }}" class="flex items-center gap-2">
    <select name="year" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-xs">
        @foreach($years as $yr)
            <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
        @endforeach
    </select>

    <select name="activity_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-100 shadow-xs max-w-[200px] truncate">
        @forelse($activities as $act)
            <option value="{{ $act->id }}" {{ $selectedActivityId == $act->id ? 'selected' : '' }}>
                {{ $act->name }}
            </option>
        @empty
            <option value="">(Belum Ada Kegiatan)</option>
        @endforelse
    </select>
</form>
@endsection

@section('content')
<div class="space-y-6">

    <!-- Activity & Officer Profile Banner (Pastel Gradient) -->
    <div class="bg-gradient-to-r from-blue-500 via-indigo-600 to-sky-500 rounded-3xl p-6 sm:p-8 text-white shadow-lg shadow-blue-500/15">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-white/20 backdrop-blur-md text-white uppercase tracking-wider">
                    {{ $currentActivity ? $currentActivity->name : 'Kegiatan BPS' }} &bull; {{ $selectedYear }}
                </span>
                <h2 class="text-2xl font-black tracking-tight">Halo, {{ $officer->name }}!</h2>
                <p class="text-blue-100 text-xs">
                    Wilayah Tugas: <strong>Kecamatan {{ $officer->district }}</strong>, Desa {{ $officer->village ?? '-' }}
                </p>
            </div>

            <!-- Mini Progress Card -->
            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/20 text-center min-w-[180px]">
                <span class="text-[11px] font-bold text-blue-100 uppercase tracking-wider block">Progres Penilaian</span>
                <div class="text-2xl font-black mt-0.5">{{ $completedEvaluationsCount }} / {{ $totalTasksCount }}</div>
                <div class="w-full bg-black/20 h-1.5 rounded-full mt-2 overflow-hidden">
                    <div class="bg-emerald-300 h-full rounded-full transition-all" style="width: {{ $progressPercentage }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Instruction Card (Pastel Blue) -->
    <div class="p-5 rounded-3xl bg-blue-50/70 border border-blue-100 text-xs text-blue-900 flex items-start gap-3.5">
        <div class="w-8 h-8 rounded-xl bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-700 mt-0.5">
            <i data-lucide="info" class="w-4 h-4"></i>
        </div>
        <div class="space-y-1">
            <p class="font-bold text-sm">Petunjuk Pengisian Penilaian:</p>
            <p class="text-slate-600 leading-relaxed">
                Silakan berikan penilaian objektif (skala <strong>70 - 100</strong>) pada 5 kriteria kinerja untuk setiap petugas tim Anda di bawah ini.
                Penilaian wajib disertai komentar/alasan evaluasi untuk membantu peningkatan kualitas pendataan BPS.
            </p>
        </div>
    </div>

    <!-- Tasks Grid -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-base text-slate-900 flex items-center gap-2">
                <i data-lucide="list-checks" class="w-5 h-5 text-blue-600"></i>
                <span>Daftar Formulir Penilaian Tim Anda ({{ count($tasksToEvaluate) }})</span>
            </h3>
            <span class="text-xs text-slate-400 font-semibold">{{ $completedEvaluationsCount }} Selesai</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($tasksToEvaluate as $task)
                @php
                    $target = $task['target_officer'];
                    $isDone = $task['is_completed'];
                    $eval = $task['existing_evaluation'];
                @endphp
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs hover:shadow-md transition p-5 flex flex-col justify-between space-y-4">
                    
                    <div>
                        <!-- Header Target & Role -->
                        <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl flex items-center justify-center font-bold text-sm {{ str_contains($task['evaluation_type'], 'to_pml') ? 'bg-purple-100 text-purple-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ strtoupper(substr($target->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-sm text-slate-900 truncate">{{ $target->name }}</h4>
                                    <p class="text-[11px] text-slate-400 truncate">{{ $target->email }}</p>
                                </div>
                            </div>

                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isDone ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $isDone ? 'Sudah Dinilai' : 'Belum Dinilai' }}
                            </span>
                        </div>

                        <!-- Relation & Team Context -->
                        <div class="mt-3.5 space-y-2 text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-slate-400 font-bold uppercase tracking-wider">Peran yang Dinilai:</span>
                                    <span class="font-bold text-blue-700">{{ $task['target_role'] }}</span>
                                </div>
                                <div class="text-slate-500 text-[11px]">
                                    Wilayah: <strong>Kec. {{ $task['district'] }}</strong> ({{ $task['team_name'] }})
                                </div>
                            </div>

                            @if($isDone && $eval)
                                <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100 flex items-center justify-between">
                                    <span class="text-emerald-900 font-semibold text-[11px]">Nilai yang Anda Berikan:</span>
                                    <span class="text-sm font-black text-emerald-700">{{ $eval->average_score }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="pt-2 border-t border-slate-100">
                        <a href="{{ route('mitra.evaluations.create', ['activity' => $currentActivity, 'targetOfficer' => $target, 'evaluationType' => $task['evaluation_type']]) }}" 
                           class="w-full py-2.5 px-4 rounded-xl font-bold text-xs transition flex items-center justify-center gap-2 {{ $isDone ? 'bg-slate-100 hover:bg-slate-200 text-slate-700' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs' }}">
                            <i data-lucide="{{ $isDone ? 'edit-2' : 'edit-3' }}" class="w-4 h-4"></i>
                            <span>{{ $isDone ? 'Ubah Penilaian' : 'Isi Penilaian Sekarang' }}</span>
                        </a>
                    </div>

                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200/80 p-8">
                    <i data-lucide="check-circle-2" class="w-12 h-12 mx-auto mb-3 text-emerald-400"></i>
                    <h4 class="text-base font-bold text-slate-800 mb-1">Tidak Ada Antrean Penilaian</h4>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto">
                        Anda belum terdaftar dalam struktur tim pada kegiatan ini, atau seluruh penilaian tim telah selesai diisi.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
