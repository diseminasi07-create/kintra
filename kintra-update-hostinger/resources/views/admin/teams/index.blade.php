@extends('layouts.app')

@section('title', 'Penugasan Tim Lapangan')
@section('page-title', 'Penugasan Tim Lapangan')
@section('page-subtitle', 'Kelola struktur tim, penetapan PML sebagai koordinator, dan anggota PPL per kegiatan')

@section('header-actions')
<!-- Year & Activity Filter Bar -->
<form method="GET" action="{{ route('admin.teams.index') }}" class="flex items-center gap-2">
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
<div class="space-y-6" 
     x-data="{ 
         importModal: false, 
         addTeamModal: false, 
         editTeamModal: false,
         processingModal: false,
         processingSearchQuery: '',
         pjProcessingSearchQuery: '',
         editTeamId: null,
         editDistrict: '',
         editTeamName: '',
         editPmlValue: '',
         editPmlLabel: '',
         editPmlSearchQuery: '',
         editMemberRole: 'PPL',
         editPplIds: [],
         editPplSearchQuery: '',
         editPplDistrictFilter: '',
         addMemberModal: false, 
         selectedTeamId: null, 
         selectedTeamName: '', 
         existingMemberIds: [], 
         pmlId: null, 
         searchMemberQuery: '',
         pmlSearchQuery: '',
         selectedPmlValue: '',
         selectedPmlLabel: '',
         createPplSearchQuery: '',
         createPplDistrictFilter: '',
         addMemberDistrictFilter: '',
         selectedDistrictOption: '',
         customDistrict: '',
         openAddMember(teamId, teamName, memberIds, pmlOfficerId) {
             this.selectedTeamId = teamId;
             this.selectedTeamName = teamName;
             this.existingMemberIds = memberIds || [];
             this.pmlId = pmlOfficerId;
             this.searchMemberQuery = '';
             this.addMemberDistrictFilter = '';
             this.addMemberModal = true;
             this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
         },
         openEditTeam(teamId, district, teamName, pmlOfficerId, pmlName, memberIds, memberRole) {
             this.editTeamId = teamId;
             this.editDistrict = district || '';
             this.editTeamName = teamName || '';
             this.editPmlValue = pmlOfficerId ? ('officer:' + pmlOfficerId) : '';
             this.editPmlLabel = pmlName || '';
             this.editPmlSearchQuery = '';
             this.editMemberRole = memberRole || 'PPL';
             this.editPplIds = (memberIds || []).map(id => String(id));
             this.editPplSearchQuery = '';
             this.editPplDistrictFilter = '';
             this.editTeamModal = true;
             this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
         }
     }" 
     @open-import-modal.window="importModal = true">

    <!-- Top Action Bar -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <h3 class="font-bold text-sm text-slate-900">
                Kegiatan: <span class="text-blue-600">{{ $currentActivity ? $currentActivity->name : 'Pilih Kegiatan' }}</span>
            </h3>
            <p class="text-xs text-slate-400">Total Tim: <strong>{{ $teams->count() }}</strong> tim penugasan lapangan</p>
        </div>

        @if($currentActivity)
            <div class="flex items-center gap-2">
                <!-- Download Template -->
                <a href="{{ route('admin.teams.template') }}" 
                   class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1.5"
                   title="Unduh contoh file penugasan .xlsx">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                    <span class="hidden sm:inline">Template Penugasan</span> .xlsx
                </a>

                <!-- Import Button -->
                <button @click="importModal = true" 
                        class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200 text-emerald-800 font-bold text-xs transition flex items-center gap-1.5">
                    <i data-lucide="upload-cloud" class="w-4 h-4 text-emerald-600"></i>
                    <span>Import Jabatan (.xlsx)</span>
                </button>

                <!-- Add Team Button -->
                <button @click="addTeamModal = true" 
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Tim Baru</span>
                </button>
            </div>
        @endif
    </div>

    <!-- Penilai Eksternal: Petugas Pengolahan (Validasi Kualitas Data) -->
    @if($currentActivity && $currentActivity->has_processing)
        <div class="bg-gradient-to-r from-cyan-50/90 via-white to-blue-50/60 rounded-3xl p-5 border border-cyan-200/80 shadow-xs space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-cyan-600 text-white flex items-center justify-center flex-shrink-0 shadow-xs">
                        <i data-lucide="monitor-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-bold text-sm text-slate-900">Petugas Pengolahan (Penilai Eksternal Kualitas Data)</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-cyan-100 text-cyan-800 border border-cyan-200">
                                {{ $processingOfficers->count() }} Petugas Dialokasikan
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Petugas pengolahan/entri yang dialokasikan di sini dapat menilai <strong>seluruh petugas lapangan</strong> pada kegiatan ini terkait kualitas, ketelitian, dan konsistensi data.
                        </p>
                    </div>
                </div>
                <button type="button" @click="processingModal = true; $nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); })"
                        class="px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 flex-shrink-0 self-start sm:self-center">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Kelola Petugas Pengolahan</span>
                </button>
            </div>

            @php
                $pjList = $processingSupervisors->pluck('officer')->filter();
                if ($pjList->isEmpty() && $currentActivity->processingSupervisor) {
                    $pjList = collect([$currentActivity->processingSupervisor]);
                }
            @endphp
            @if($pjList->isNotEmpty())
                <div class="p-3 rounded-2xl bg-indigo-50/80 border border-indigo-200 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-600 text-white">Penanggung Jawab Pengolahan ({{ $pjList->count() }} Orang)</span>
                        <span class="text-[11px] text-indigo-700 font-semibold hidden sm:inline">Menilai kinerja seluruh Petugas Pengolahan</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($pjList as $pjOff)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white border border-indigo-200 text-xs font-semibold text-slate-900">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                <span>{{ $pjOff->name }}</span>
                                <span class="text-[10px] text-slate-400">({{ $pjOff->email }})</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($processingOfficers->isNotEmpty())
                <div class="flex flex-wrap gap-2 pt-1">
                    @foreach($processingOfficers as $po)
                        @if($po->officer)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-cyan-200 text-xs font-semibold text-slate-800 shadow-2xs">
                                <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
                                <span>{{ $po->officer->name }}</span>
                                <span class="text-[10px] text-slate-400">({{ $po->officer->email }})</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="p-3 rounded-2xl bg-amber-50/70 border border-amber-200 text-xs text-amber-800 font-medium">
                    Belum ada Petugas Pengolahan yang dialokasikan. Klik <strong>Kelola Petugas Pengolahan</strong> untuk memilih petugas entri/pengolahan.
                </div>
            @endif
        </div>
    @endif

    <!-- Teams Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($teams as $team)
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs hover:shadow-md transition p-5 flex flex-col justify-between space-y-4">
                
                <div>
                    <!-- Team Header -->
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-50 text-blue-700 border border-blue-100">
                                Kec. {{ $team->district }}
                            </span>
                            <h4 class="text-base font-bold text-slate-900 mt-1">{{ $team->team_name ?: ('Tim ' . $team->district) }}</h4>
                        </div>
                        
                        <div class="flex items-center gap-1">
                            @php
                                $firstRole = $team->members->first()?->member_role ?: 'PPL';
                            @endphp
                            <button type="button"
                                    @click="openEditTeam({{ $team->id }}, '{{ addslashes($team->district) }}', '{{ addslashes($team->team_name ?: '') }}', {{ $team->pml_officer_id ?: 'null' }}, '{{ addslashes($team->pml?->name ?? '') }}', {{ json_encode($team->members->pluck('ppl_officer_id')->toArray()) }}, '{{ $firstRole }}')"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition" title="Edit Tim">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.teams.destroy', $team) }}" onsubmit="return confirm('Hapus tim ini? Evaluasi yang terhubung dengan tim ini akan terhapus.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg text-slate-300 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus Tim">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- PML Info Card (Pastel Indigo) -->
                    <div class="mt-3.5 p-3 rounded-2xl {{ $team->pml && $team->pml->is_blacklisted ? 'bg-rose-50/80 border border-rose-200' : 'bg-indigo-50/70 border border-indigo-100' }}">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <div class="flex items-center gap-2 text-[11px] font-bold {{ $team->pml && $team->pml->is_blacklisted ? 'text-rose-900' : 'text-indigo-900' }} uppercase tracking-wider">
                                <span class="w-2 h-2 rounded-full {{ $team->pml && $team->pml->is_blacklisted ? 'bg-rose-600' : 'bg-indigo-600' }}"></span>
                                <span>PML (Pemeriksa / Pengawas)</span>
                            </div>
                            @if($team->pml && $team->pml->is_blacklisted)
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-rose-200 text-rose-800" title="{{ $team->pml->blacklist_reason ?: 'Ditandai Blacklist' }}">
                                    ⚠️ BLACKLIST
                                </span>
                            @endif
                        </div>
                        <p class="text-xs font-bold text-slate-900">{{ $team->pml ? $team->pml->name : '(Belum Ditentukan)' }}</p>
                        <p class="text-[10px] text-slate-500 truncate">{{ $team->pml ? $team->pml->email : '-' }}</p>
                    </div>

                    <!-- PPL Members List (Pastel Green Accent) -->
                    <div class="mt-3.5 space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <span>Anggota PPL (Pendata)</span>
                            <div class="flex items-center gap-2">
                                <span class="text-emerald-700 font-extrabold">{{ $team->members->count() }} Orang</span>
                                <button type="button" 
                                        @click="openAddMember({{ $team->id }}, '{{ addslashes($team->team_name ?: ('Tim ' . $team->district)) }}', {{ json_encode($team->members->pluck('ppl_officer_id')->toArray()) }}, {{ $team->pml_officer_id ?: 'null' }})" 
                                        class="w-5 h-5 rounded-md bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white border border-emerald-200 hover:border-emerald-600 flex items-center justify-center transition shadow-2xs"
                                        title="Tambah Anggota Tim">
                                    <i data-lucide="plus" class="w-3.5 h-3.5 stroke-[2.5]"></i>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-1.5 max-h-48 overflow-y-auto custom-scrollbar pr-1">
                            @forelse($team->members as $member)
                                <div class="p-2 rounded-xl {{ $member->ppl && $member->ppl->is_blacklisted ? 'bg-rose-50/80 border border-rose-200' : 'bg-slate-50 border border-slate-100' }} flex items-center justify-between text-xs group">
                                    <div class="min-w-0 pr-2">
                                        <div class="flex items-center gap-1.5">
                                            <p class="font-semibold text-slate-800 truncate">{{ $member->ppl ? $member->ppl->name : '-' }}</p>
                                            @if($member->ppl && $member->ppl->is_blacklisted)
                                                <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-rose-200 text-rose-800" title="{{ $member->ppl->blacklist_reason ?: 'Ditandai Blacklist' }}">
                                                    ⚠️ BLACKLIST
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[10px] text-slate-400 truncate">{{ $member->ppl ? $member->ppl->email : '-' }}</p>
                                    </div>
                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        @php $mRole = $member->member_role ?: 'PPL'; @endphp
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold {{ $mRole === 'Pengolahan' ? 'bg-cyan-100 text-cyan-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $mRole }}
                                        </span>
                                        <form method="POST" action="{{ route('admin.teams.members.destroy', $member) }}" onsubmit="return confirm('Hapus petugas ini dari anggota tim?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-0.5 rounded text-slate-300 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus dari Tim">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="py-3 text-center">
                                    <p class="text-[11px] text-slate-400 mb-2">Belum ada anggota PPL dalam tim ini.</p>
                                    <button type="button" 
                                            @click="openAddMember({{ $team->id }}, '{{ addslashes($team->team_name ?: ('Tim ' . $team->district)) }}', {{ json_encode($team->members->pluck('ppl_officer_id')->toArray()) }}, {{ $team->pml_officer_id ?: 'null' }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 text-xs font-bold transition">
                                        <i data-lucide="plus" class="w-3.5 h-3.5 stroke-[2.5]"></i>
                                        <span>Tambah Anggota Tim</span>
                                    </button>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Footer Summary -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Total Personil: <strong>{{ $team->members->count() + 1 }}</strong> Orang</span>
                    <span class="text-blue-600 font-semibold">Tersinkronisasi</span>
                </div>

            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200/80 p-8">
                <i data-lucide="network" class="w-12 h-12 mx-auto mb-3 text-slate-300"></i>
                <h4 class="text-base font-bold text-slate-800 mb-1">Belum Ada Tim Lapangan</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mb-4">
                    Unggah penugasan petugas menggunakan file Excel atau tambahkan tim baru secara manual.
                </p>
                @if($currentActivity)
                    <div class="flex items-center justify-center gap-2">
                        <button @click="importModal = true" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                            Import Jabatan (.xlsx)
                        </button>
                    </div>
                @endif
            </div>
        @endforelse
    </div>

    <!-- Modal Import Penugasan (.xlsx) -->
    @if($currentActivity)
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
                                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Import Jabatan & Penugasan Tim</h3>
                                <p class="text-xs text-slate-500">Target Kegiatan: {{ $currentActivity->name }}</p>
                            </div>
                        </div>
                        <button @click="importModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.teams.import') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="activity_id" value="{{ $currentActivity->id }}">

                        <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 text-xs text-emerald-900 space-y-2">
                            <p class="font-bold flex items-center gap-1.5">
                                <i data-lucide="info" class="w-4 h-4 text-emerald-600"></i>
                                <span>Format Kolom Spreadsheet (.xlsx):</span>
                            </p>
                            <p class="text-slate-600 leading-relaxed">
                                Baris pertama harus berisi kolom: <strong>Kecamatan</strong>, <strong>Email_PPL</strong>, <strong>Email_PML</strong>, dan opsional <strong>Peran</strong> (<code>PPL</code> atau <code>Pengolahan</code>).
                                Kolom <strong>Kecamatan</strong> dapat diisi nama kecamatan standar (mis. <code>(090) WONOSOBO</code>), <code>Lintas Kecamatan</code>, atau <code>Kantor BPS (Tim Pengolahan)</code>.
                                Email PML dapat menggunakan email Mitra maupun Pegawai Organik BPS.
                            </p>
                            <a href="{{ route('admin.teams.template') }}" class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:text-emerald-900 underline">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Unduh Template Format .xlsx Penugasan</span>
                            </a>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Pilih File Spreadsheet Penugasan (.xlsx)</label>
                            <input type="file" name="file" required accept=".xlsx, .xls, .csv"
                                   class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 file:cursor-pointer cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="importModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                                <i data-lucide="upload" class="w-4 h-4"></i>
                                <span>Proses Import Penugasan</span>
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

        <!-- Modal Tambah Tim Manual -->
        <div x-show="addTeamModal" 
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="addTeamModal" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" 
                     @click="addTeamModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="addTeamModal" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-3xl p-6 sm:p-8 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-100">
                    
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                                <i data-lucide="users-round" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Buat Tim Penugasan Baru</h3>
                                <p class="text-xs text-slate-500">{{ $currentActivity->name }}</p>
                            </div>
                        </div>
                        <button @click="addTeamModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.teams.store') }}" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="activity_id" value="{{ $currentActivity->id }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kecamatan Tugas</label>
                                <select name="district" required
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                                    <option value="">-- Pilih Kecamatan Tugas --</option>
                                    <option value="Lintas Kecamatan">Lintas Kecamatan (PML Lintas Wilayah)</option>
                                    <option value="Kantor BPS (Tim Pengolahan)">Kantor BPS (Tim Pengolahan)</option>
                                    @foreach($districtOptions as $distOpt)
                                        <option value="{{ $distOpt }}">{{ $distOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Tim (Opsional)</label>
                                <input type="text" name="team_name" placeholder="Contoh: Tim Sensus Blora 01"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Pilih PML / Pembina Tim (Organik BPS atau Mitra)</label>
                                <span x-show="selectedPmlLabel" x-cloak class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold" x-text="'Terpilih: ' + selectedPmlLabel"></span>
                            </div>
                            <input type="hidden" name="pml_officer_id" :value="selectedPmlValue" required>
                            <div class="relative mb-2">
                                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" x-model="pmlSearchQuery" placeholder="Cari nama, NIP, email, atau kecamatan PML/Organik..."
                                       class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                            </div>
                            <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50/50 custom-scrollbar">
                                @foreach($organicUsers as $org)
                                    <button type="button"
                                            x-show="!pmlSearchQuery || '{{ strtolower(addslashes($org->name . ' ' . $org->email . ' ' . ($org->nip ?? '') . ' ' . ($org->position ?? ''))) }}'.includes(pmlSearchQuery.toLowerCase())"
                                            @click="selectedPmlValue = 'user:{{ $org->id }}'; selectedPmlLabel = '{{ addslashes($org->name) }} (Organik)'"
                                            :class="selectedPmlValue === 'user:{{ $org->id }}' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-800 border-slate-200/70 hover:border-indigo-300 hover:bg-indigo-50/40'"
                                            class="w-full text-left flex items-center justify-between gap-2 p-2.5 rounded-lg border transition text-xs">
                                        <div class="min-w-0">
                                            <span class="font-bold" :class="selectedPmlValue === 'user:{{ $org->id }}' ? 'text-white' : 'text-slate-800'">{{ $org->name }}</span>
                                            <span class="text-[10px] ml-1" :class="selectedPmlValue === 'user:{{ $org->id }}' ? 'text-indigo-100' : 'text-slate-400'">({{ $org->email }})</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <span x-show="selectedPmlValue === 'user:{{ $org->id }}'" x-cloak class="text-white font-black text-xs">✓</span>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold" :class="selectedPmlValue === 'user:{{ $org->id }}' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-800'">Organik BPS</span>
                                        </div>
                                    </button>
                                @endforeach
                                @foreach($allOfficers as $off)
                                    <button type="button"
                                            x-show="!pmlSearchQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . ($off->district ?? ''))) }}'.includes(pmlSearchQuery.toLowerCase())"
                                            @click="selectedPmlValue = 'officer:{{ $off->id }}'; selectedPmlLabel = '{{ addslashes($off->name) }} (Mitra)'"
                                            :class="selectedPmlValue === 'officer:{{ $off->id }}' ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : ($off->is_blacklisted ? 'bg-rose-50/70 text-slate-800 border-rose-200 hover:border-rose-300' : 'bg-white text-slate-800 border-slate-200/70 hover:border-blue-300 hover:bg-blue-50/40')"
                                            class="w-full text-left flex items-center justify-between gap-2 p-2.5 rounded-lg border transition text-xs">
                                        <div class="min-w-0">
                                            <span class="font-semibold" :class="selectedPmlValue === 'officer:{{ $off->id }}' ? 'text-white' : 'text-slate-800'">{{ $off->name }}</span>
                                            @if($off->is_blacklisted)
                                                <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-rose-200 text-rose-900 ml-1">⚠️ BLACKLIST</span>
                                            @endif
                                            <span class="text-[10px] ml-1" :class="selectedPmlValue === 'officer:{{ $off->id }}' ? 'text-blue-100' : 'text-slate-400'">({{ $off->email }}) &bull; Kec. {{ $off->district }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <span x-show="selectedPmlValue === 'officer:{{ $off->id }}'" x-cloak class="text-white font-black text-xs">✓</span>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold" :class="selectedPmlValue === 'officer:{{ $off->id }}' ? 'bg-white/20 text-white' : 'bg-purple-100 text-purple-800'">Mitra</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Peran Anggota Tim</label>
                            <select name="member_role" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white mb-3">
                                <option value="PPL">PPL (Petugas Pendata Lapangan)</option>
                                <option value="Pengolahan">Petugas Pengolahan (Editing/Coding/Entri)</option>
                            </select>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Anggota Tim (Dapat Pilih Lebih dari Satu)</label>
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 mb-2">
                                <div class="sm:col-span-7 relative">
                                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                    <input type="text" x-model="createPplSearchQuery" placeholder="Cari nama, email, atau kecamatan..."
                                           class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                                </div>
                                <div class="sm:col-span-5">
                                    <select x-model="createPplDistrictFilter"
                                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                                        <option value="">Semua Kecamatan</option>
                                        @foreach($districtOptions as $distOpt)
                                            <option value="{{ $distOpt }}">{{ $distOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50/50 custom-scrollbar">
                                @foreach($allOfficers as $off)
                                    <label x-show="(!createPplDistrictFilter || '{{ addslashes($off->district ?? '') }}' === createPplDistrictFilter) && (!createPplSearchQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . ($off->district ?? ''))) }}'.includes(createPplSearchQuery.toLowerCase()))"
                                           class="flex items-center gap-2 p-2 rounded-lg hover:bg-white cursor-pointer transition text-xs {{ $off->is_blacklisted ? 'bg-rose-50/60 border border-rose-200/60' : '' }}">
                                        <input type="checkbox" name="ppl_officer_ids[]" value="{{ $off->id }}" class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="font-medium text-slate-800">{{ $off->name }}</span>
                                            @if($off->is_blacklisted)
                                                <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-rose-200 text-rose-800">
                                                    ⚠️ BLACKLIST
                                                </span>
                                            @endif
                                            <span class="text-[10px] text-slate-400">({{ $off->email }}) &bull; Kec. {{ $off->district }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="addTeamModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Simpan Tim</span>
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>

        <!-- Modal Edit Tim Penugasan -->
        <div x-show="editTeamModal" 
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editTeamModal"
                     class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"
                     @click="editTeamModal = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div x-show="editTeamModal"
                     class="inline-block align-bottom bg-white rounded-3xl p-6 sm:p-8 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-100">

                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i data-lucide="edit-3" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Edit Tim Penugasan</h3>
                                <p class="text-xs text-slate-500">{{ $currentActivity->name }}</p>
                            </div>
                        </div>
                        <button @click="editTeamModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <form method="POST" :action="'{{ url('admin/teams') }}/' + editTeamId" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kecamatan Tugas</label>
                                <select name="district" x-model="editDistrict" required
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                                    <option value="">-- Pilih Kecamatan Tugas --</option>
                                    <option value="Lintas Kecamatan">Lintas Kecamatan (PML Lintas Wilayah)</option>
                                    <option value="Kantor BPS (Tim Pengolahan)">Kantor BPS (Tim Pengolahan)</option>
                                    @foreach($districtOptions as $distOpt)
                                        <option value="{{ $distOpt }}">{{ $distOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Tim (Opsional)</label>
                                <input type="text" name="team_name" x-model="editTeamName" placeholder="Contoh: Tim Pengolahan 01"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Pilih PML / Pembina Tim (Organik BPS atau Mitra)</label>
                                <span x-show="editPmlLabel" x-cloak class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold" x-text="'Terpilih: ' + editPmlLabel"></span>
                            </div>
                            <input type="hidden" name="pml_officer_id" :value="editPmlValue" required>
                            <div class="relative mb-2">
                                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" x-model="editPmlSearchQuery" placeholder="Cari nama, NIP, email, atau kecamatan PML/Organik..."
                                       class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                            </div>
                            <div class="max-h-40 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50/50 custom-scrollbar">
                                @foreach($organicUsers as $org)
                                    <button type="button"
                                            x-show="!editPmlSearchQuery || '{{ strtolower(addslashes($org->name . ' ' . $org->email . ' ' . ($org->nip ?? '') . ' ' . ($org->position ?? ''))) }}'.includes(editPmlSearchQuery.toLowerCase())"
                                            @click="editPmlValue = 'user:{{ $org->id }}'; editPmlLabel = '{{ addslashes($org->name) }} (Organik)'"
                                            :class="editPmlValue === 'user:{{ $org->id }}' ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs' : 'bg-white text-slate-800 border-slate-200/70 hover:border-indigo-300 hover:bg-indigo-50/40'"
                                            class="w-full text-left flex items-center justify-between gap-2 p-2.5 rounded-lg border transition text-xs">
                                        <div class="min-w-0">
                                            <span class="font-bold" :class="editPmlValue === 'user:{{ $org->id }}' ? 'text-white' : 'text-slate-800'">{{ $org->name }}</span>
                                            <span class="text-[10px] ml-1" :class="editPmlValue === 'user:{{ $org->id }}' ? 'text-indigo-100' : 'text-slate-400'">({{ $org->email }})</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <span x-show="editPmlValue === 'user:{{ $org->id }}'" x-cloak class="text-white font-black text-xs">✓</span>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold" :class="editPmlValue === 'user:{{ $org->id }}' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-800'">Organik BPS</span>
                                        </div>
                                    </button>
                                @endforeach
                                @foreach($allOfficers as $off)
                                    <button type="button"
                                            x-show="!editPmlSearchQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . ($off->district ?? ''))) }}'.includes(editPmlSearchQuery.toLowerCase())"
                                            @click="editPmlValue = 'officer:{{ $off->id }}'; editPmlLabel = '{{ addslashes($off->name) }} (Mitra)'"
                                            :class="editPmlValue === 'officer:{{ $off->id }}' ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : ($off->is_blacklisted ? 'bg-rose-50/70 text-slate-800 border-rose-200 hover:border-rose-300' : 'bg-white text-slate-800 border-slate-200/70 hover:border-blue-300 hover:bg-blue-50/40')"
                                            class="w-full text-left flex items-center justify-between gap-2 p-2.5 rounded-lg border transition text-xs">
                                        <div class="min-w-0">
                                            <span class="font-semibold" :class="editPmlValue === 'officer:{{ $off->id }}' ? 'text-white' : 'text-slate-800'">{{ $off->name }}</span>
                                            @if($off->is_blacklisted)
                                                <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-rose-200 text-rose-900 ml-1">⚠️ BLACKLIST</span>
                                            @endif
                                            <span class="text-[10px] ml-1" :class="editPmlValue === 'officer:{{ $off->id }}' ? 'text-blue-100' : 'text-slate-400'">({{ $off->email }}) &bull; Kec. {{ $off->district }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-shrink-0">
                                            <span x-show="editPmlValue === 'officer:{{ $off->id }}'" x-cloak class="text-white font-black text-xs">✓</span>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold" :class="editPmlValue === 'officer:{{ $off->id }}' ? 'bg-white/20 text-white' : 'bg-purple-100 text-purple-800'">Mitra</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Peran Anggota Tim</label>
                            <select name="member_role" x-model="editMemberRole" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white mb-3">
                                <option value="PPL">PPL (Petugas Pendata Lapangan)</option>
                                <option value="Pengolahan">Petugas Pengolahan (Editing/Coding/Entri)</option>
                            </select>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Anggota Tim</label>
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 mb-2">
                                <div class="sm:col-span-7 relative">
                                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                    <input type="text" x-model="editPplSearchQuery" placeholder="Cari nama, email, atau kecamatan..."
                                           class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                                </div>
                                <div class="sm:col-span-5">
                                    <select x-model="editPplDistrictFilter"
                                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none bg-white">
                                        <option value="">Semua Kecamatan</option>
                                        @foreach($districtOptions as $distOpt)
                                            <option value="{{ $distOpt }}">{{ $distOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50/50 custom-scrollbar">
                                @foreach($allOfficers as $off)
                                    <label x-show="(!editPplDistrictFilter || '{{ addslashes($off->district ?? '') }}' === editPplDistrictFilter) && (!editPplSearchQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . ($off->district ?? ''))) }}'.includes(editPplSearchQuery.toLowerCase()))"
                                           class="flex items-center gap-2 p-2 rounded-lg hover:bg-white cursor-pointer transition text-xs {{ $off->is_blacklisted ? 'bg-rose-50/60 border border-rose-200/60' : '' }}">
                                        <input type="checkbox" name="ppl_officer_ids[]" value="{{ $off->id }}" x-model="editPplIds" class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="font-medium text-slate-800">{{ $off->name }}</span>
                                            @if($off->is_blacklisted)
                                                <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-rose-200 text-rose-800">⚠️ BLACKLIST</span>
                                            @endif
                                            <span class="text-[10px] text-slate-400">({{ $off->email }}) &bull; Kec. {{ $off->district }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="editTeamModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Anggota Tim (PPL) -->
        <div x-show="addMemberModal" 
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true">
            
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="addMemberModal" 
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" 
                     @click="addMemberModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="addMemberModal" 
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
                                <i data-lucide="user-plus" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Tambah Anggota Tim (PPL)</h3>
                                <p class="text-xs text-slate-500" x-text="selectedTeamName"></p>
                            </div>
                        </div>
                        <button @click="addMemberModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <form method="POST" :action="'{{ url('admin/teams') }}/' + selectedTeamId + '/members'" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Peran Anggota yang Ditambahkan</label>
                            <select name="member_role" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none bg-white mb-3">
                                <option value="PPL">PPL (Petugas Pendata Lapangan)</option>
                                <option value="Pengolahan">Petugas Pengolahan (Editing/Coding/Entri)</option>
                            </select>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Cari &amp; Pilih Petugas Anggota</label>
                            
                            <!-- Search & Kecamatan Filter -->
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 mb-2.5">
                                <div class="sm:col-span-7 relative">
                                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                    <input type="text" 
                                           x-model="searchMemberQuery"
                                           placeholder="Cari nama, email, atau kecamatan..." 
                                           class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none">
                                </div>
                                <div class="sm:col-span-5">
                                    <select x-model="addMemberDistrictFilter"
                                            class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none bg-white">
                                        <option value="">Semua Kecamatan</option>
                                        @foreach($districtOptions as $distOpt)
                                            <option value="{{ $distOpt }}">{{ $distOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-2xl p-2 space-y-1 bg-slate-50/50 custom-scrollbar">
                                @foreach($allOfficers as $off)
                                    <label x-show="(!addMemberDistrictFilter || '{{ addslashes($off->district ?? '') }}' === addMemberDistrictFilter) && (!searchMemberQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . $off->district)) }}'.includes(searchMemberQuery.toLowerCase())) && !existingMemberIds.includes({{ $off->id }}) && pmlId != {{ $off->id }}"
                                           class="flex items-center gap-2.5 p-2.5 rounded-xl hover:bg-white cursor-pointer transition text-xs border border-transparent hover:border-slate-200 {{ $off->is_blacklisted ? 'bg-rose-50/60 border-rose-200/60' : '' }}">
                                        <input type="checkbox" name="ppl_officer_ids[]" value="{{ $off->id }}" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-slate-800 truncate">{{ $off->name }}</span>
                                                @if($off->is_blacklisted)
                                                    <span class="px-1.5 py-0.2 rounded text-[8px] font-extrabold bg-rose-200 text-rose-800">
                                                        ⚠️ BLACKLIST
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-[10px] text-slate-400 truncate">{{ $off->email }} &bull; Kec. {{ $off->district }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1.5">* Petugas yang sudah menjadi PML atau anggota dalam tim ini disembunyikan otomatis.</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="addMemberModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                                <i data-lucide="user-plus" class="w-4 h-4"></i>
                                <span>Tambahkan ke Tim</span>
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

        <!-- Modal Alokasi Petugas Pengolahan (Penilai Eksternal Kualitas Data) -->
        @if($currentActivity->has_processing)
            @php
                $allocatedProcessingIds = $processingOfficers->pluck('officer_id')->toArray();
                $allocatedProcessingUserIds = $processingOfficers->map(fn($po) => $po->officer?->user_id)->filter()->toArray();
                $allocatedPjIds = $processingSupervisors->pluck('officer_id')->toArray();
                if ($currentActivity->processing_supervisor_officer_id && !in_array($currentActivity->processing_supervisor_officer_id, $allocatedPjIds)) {
                    $allocatedPjIds[] = $currentActivity->processing_supervisor_officer_id;
                }
                $allocatedPjUserIds = $processingSupervisors->map(fn($po) => $po->officer?->user_id)->filter()->toArray();
                if ($currentActivity->processingSupervisor?->user_id && !in_array($currentActivity->processingSupervisor->user_id, $allocatedPjUserIds)) {
                    $allocatedPjUserIds[] = $currentActivity->processingSupervisor->user_id;
                }
            @endphp
            <div x-show="processingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="processingModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="processingModal = false"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                    <div x-show="processingModal" class="inline-block align-bottom bg-white rounded-3xl p-6 sm:p-8 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-100">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                                    <i data-lucide="monitor-check" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Alokasi Petugas Pengolahan (Penilai Eksternal)</h3>
                                    <p class="text-xs text-slate-500">{{ $currentActivity->name }}</p>
                                </div>
                            </div>
                            <button @click="processingModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                                <i data-lucide="x" class="w-5 h-5"></i>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('admin.teams.processing.sync', $currentActivity) }}" class="mt-5 space-y-4">
                            @csrf

                            <!-- Penanggung Jawab Pengolahan (Multi-Select) -->
                            <div class="p-3.5 rounded-2xl bg-indigo-50/60 border border-indigo-200/80 space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-indigo-950 uppercase tracking-wider">Penanggung Jawab Pengolahan (Bisa Lebih dari 1)</label>
                                    <span class="text-[10px] text-indigo-700 font-semibold">{{ count($allocatedPjIds) }} terpilih</span>
                                </div>
                                <div class="relative">
                                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                    <input type="text" x-model="pjProcessingSearchQuery" placeholder="Cari Penanggung Jawab (Organik BPS atau Mitra)..."
                                           class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-indigo-200 bg-white text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
                                </div>
                                <div class="max-h-36 overflow-y-auto border border-indigo-100 rounded-xl p-1.5 space-y-1 bg-white custom-scrollbar">
                                    @foreach($organicUsers as $org)
                                        <label x-show="!pjProcessingSearchQuery || '{{ strtolower(addslashes($org->name . ' ' . $org->email . ' ' . ($org->nip ?? ''))) }}'.includes(pjProcessingSearchQuery.toLowerCase())"
                                               class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50/70 hover:bg-indigo-50 cursor-pointer transition text-xs">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" name="processing_supervisor_selections[]" value="user:{{ $org->id }}"
                                                       {{ in_array($org->id, $allocatedPjUserIds) ? 'checked' : '' }}
                                                       class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                                <span class="truncate font-semibold text-slate-800">{{ $org->name }} <span class="text-[10px] text-slate-400">({{ $org->email }})</span></span>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-100 text-indigo-800 flex-shrink-0">Organik</span>
                                        </label>
                                    @endforeach
                                    @foreach($allOfficers as $off)
                                        @if(!$off->user_id || !in_array($off->user_id, $organicUsers->pluck('id')->toArray()))
                                            <label x-show="!pjProcessingSearchQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . ($off->district ?? ''))) }}'.includes(pjProcessingSearchQuery.toLowerCase())"
                                                   class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50/70 hover:bg-blue-50 cursor-pointer transition text-xs">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <input type="checkbox" name="processing_supervisor_selections[]" value="officer:{{ $off->id }}"
                                                           {{ in_array($off->id, $allocatedPjIds) ? 'checked' : '' }}
                                                           class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                                    <span class="truncate font-semibold text-slate-800">{{ $off->name }} <span class="text-[10px] text-slate-400">({{ $off->email }})</span></span>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-purple-100 text-purple-800 flex-shrink-0">Mitra</span>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Daftar Petugas Pengolahan (Penilai Eksternal Kualitas Data)</label>
                                <div class="relative mb-2">
                                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                    <input type="text" x-model="processingSearchQuery" placeholder="Cari nama, email, atau kecamatan petugas pengolahan (Organik/Mitra)..."
                                           class="w-full pl-9 pr-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:border-cyan-500 focus:ring-2 focus:ring-cyan-100 outline-none">
                                </div>

                                <div class="max-h-56 overflow-y-auto border border-slate-200 rounded-2xl p-2 space-y-1 bg-slate-50/50 custom-scrollbar">
                                @foreach($organicUsers as $org)
                                    <label x-show="!processingSearchQuery || '{{ strtolower(addslashes($org->name . ' ' . $org->email . ' ' . ($org->nip ?? ''))) }}'.includes(processingSearchQuery.toLowerCase())"
                                           class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-white hover:bg-cyan-50/40 border border-slate-200/70 cursor-pointer transition text-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <input type="checkbox" name="processing_selections[]" value="user:{{ $org->id }}"
                                                   {{ in_array($org->id, $allocatedProcessingUserIds) ? 'checked' : '' }}
                                                   class="w-4 h-4 rounded text-cyan-600 focus:ring-cyan-500 border-slate-300">
                                            <div class="min-w-0">
                                                <span class="font-bold text-slate-800 block truncate">{{ $org->name }}</span>
                                                <span class="text-[10px] text-slate-400 truncate block">{{ $org->email }}</span>
                                            </div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-indigo-100 text-indigo-800 flex-shrink-0">Organik BPS</span>
                                    </label>
                                @endforeach
                                @foreach($allOfficers as $off)
                                    @if(!$off->user_id || !in_array($off->user_id, $organicUsers->pluck('id')->toArray()))
                                        <label x-show="!processingSearchQuery || '{{ strtolower(addslashes($off->name . ' ' . $off->email . ' ' . ($off->district ?? ''))) }}'.includes(processingSearchQuery.toLowerCase())"
                                               class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-white hover:bg-cyan-50/40 border border-slate-200/70 cursor-pointer transition text-xs">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <input type="checkbox" name="processing_selections[]" value="officer:{{ $off->id }}"
                                                       {{ in_array($off->id, $allocatedProcessingIds) ? 'checked' : '' }}
                                                       class="w-4 h-4 rounded text-cyan-600 focus:ring-cyan-500 border-slate-300">
                                                <div class="min-w-0">
                                                    <span class="font-semibold text-slate-800 block truncate">{{ $off->name }}</span>
                                                    <span class="text-[10px] text-slate-400 truncate block">{{ $off->email }} &bull; Kec. {{ $off->district }}</span>
                                                </div>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-cyan-100 text-cyan-800 flex-shrink-0">Mitra</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                            </div>

                            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                                <button type="button" @click="processingModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Batal</button>
                                <button type="submit" class="px-5 py-2.5 bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5">
                                    <i data-lucide="save" class="w-4 h-4"></i>
                                    <span>Simpan Alokasi Pengolahan</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endif

</div>
@endsection
