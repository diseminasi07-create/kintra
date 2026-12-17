<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityProcessingOfficer;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Officer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $years = Activity::select('year')->distinct()->orderBy('year', 'desc')->pluck('year')->toArray();
        if (empty($years)) {
            $years = [date('Y')];
        }

        $selectedYear = $request->input('year', $years[0]);
        $activities = Activity::where('year', $selectedYear)->orderBy('created_at', 'desc')->get();

        $selectedActivityId = $request->input('activity_id');
        if (!$selectedActivityId && $activities->isNotEmpty()) {
            $active = $activities->firstWhere('is_active', true) ?? $activities->first();
            $selectedActivityId = $active->id;
        }

        $currentActivity = Activity::with('processingSupervisor')->find($selectedActivityId);

        $teams = collect();
        if ($currentActivity) {
            $teams = ActivityTeam::with(['pml', 'members.ppl'])
                ->where('activity_id', $currentActivity->id)
                ->orderBy('district', 'asc')
                ->get();
        }

        $allOfficers = Officer::select(['id', 'user_id', 'name', 'email', 'district', 'is_blacklisted'])
            ->orderBy('name', 'asc')
            ->get();
        $organicUsers = User::select(['id', 'name', 'email', 'nip', 'position'])
            ->whereIn('role', ['admin', 'organik'])
            ->orderBy('name', 'asc')
            ->get();
        $processingOfficers = $currentActivity
            ? ActivityProcessingOfficer::with('officer')
                ->where('activity_id', $currentActivity->id)
                ->where('role_label', '!=', 'Penanggung Jawab Pengolahan')
                ->get()
            : collect();
        $processingSupervisors = $currentActivity
            ? ActivityProcessingOfficer::with('officer')
                ->where('activity_id', $currentActivity->id)
                ->where('role_label', 'Penanggung Jawab Pengolahan')
                ->get()
            : collect();
        $districtOptions = collect([
            '(010) WADASLINTANG',
            '(011) KLEDUNG',
            '(020) KEPIL',
            '(030) SAPURAN',
            '(031) KALIBAWANG',
            '(040) KALIWIRO',
            '(050) LEKSONO',
            '(051) SUKOHARJO',
            '(060) SELOMERTO',
            '(070) KALIKAJAR',
            '(080) KERTEK',
            '(090) WONOSOBO',
            '(100) WATUMALANG',
            '(110) MOJOTENGAH',
            '(120) GARUNG',
            '(130) KEJAJAR',
        ]);

        return view('admin.teams.index', compact(
            'years',
            'selectedYear',
            'activities',
            'selectedActivityId',
            'currentActivity',
            'teams',
            'allOfficers',
            'organicUsers',
            'processingOfficers',
            'processingSupervisors',
            'districtOptions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'activity_id' => ['required', 'exists:activities,id'],
            'district' => ['required', 'string', 'max:100'],
            'team_name' => ['nullable', 'string', 'max:100'],
            'pml_officer_id' => ['required', 'string'],
            'ppl_officer_ids' => ['required', 'array', 'min:1'],
            'ppl_officer_ids.*' => ['exists:officers,id'],
            'member_role' => ['nullable', 'in:PPL,Pengolahan'],
        ], [
            'district.required' => 'Kecamatan wajib diisi.',
            'pml_officer_id.required' => 'Petugas PML / Pembina tim wajib dipilih.',
            'ppl_officer_ids.required' => 'Pilih minimal 1 petugas sebagai anggota tim.',
        ]);

        $resolvedPmlOfficerId = $this->resolvePmlOfficerId($validated['pml_officer_id'], $validated['district']);
        if (!$resolvedPmlOfficerId) {
            return back()->withInput()->withErrors(['pml_officer_id' => 'Petugas PML / Pembina tim tidak ditemukan.']);
        }
        $validated['pml_officer_id'] = $resolvedPmlOfficerId;

        // Validate PML is not in PPL list
        if (in_array($validated['pml_officer_id'], $validated['ppl_officer_ids'])) {
            return back()->withInput()->withErrors(['ppl_officer_ids' => 'Petugas PML tidak boleh dipilih sebagai anggota PPL dalam tim yang sama.']);
        }

        // Check duplicate PPL assignment across teams in the same activity
        $alreadyAssigned = ActivityTeamMember::whereHas('team', fn($q) => $q->where('activity_id', $validated['activity_id']))
            ->whereIn('ppl_officer_id', $validated['ppl_officer_ids'])
            ->with('ppl')
            ->first();
        if ($alreadyAssigned) {
            return back()->withInput()->withErrors(['ppl_officer_ids' => "Petugas {$alreadyAssigned->ppl?->name} sudah terdaftar sebagai PPL di tim lain pada kegiatan ini."]);
        }

        DB::transaction(function () use ($validated) {
            $team = ActivityTeam::create([
                'activity_id' => $validated['activity_id'],
                'district' => $validated['district'],
                'team_name' => $validated['team_name'] ?: 'Tim ' . $validated['district'],
                'pml_officer_id' => $validated['pml_officer_id'],
            ]);

            foreach ($validated['ppl_officer_ids'] as $pplId) {
                ActivityTeamMember::firstOrCreate([
                    'activity_team_id' => $team->id,
                    'ppl_officer_id' => $pplId,
                ], [
                    'member_role' => $validated['member_role'] ?? 'PPL',
                ]);
            }

            AuditLogger::log('team.created', "Membuat tim lapangan '{$team->team_name}' di Kec. {$team->district}.", $team);
        });

        return back()->with('success', 'Tim penugasan lapangan berhasil dibuat.');
    }

    private function resolvePmlOfficerId(string $selection, string $district): ?int
    {
        if (str_starts_with($selection, 'user:')) {
            $userId = (int) substr($selection, 5);
            $user = User::find($userId);
            if (!$user) {
                return null;
            }
            $officer = Officer::firstOrCreate(
                ['email' => strtolower(trim($user->email))],
                [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'district' => $user->district ?: $district,
                    'village' => $user->village,
                ]
            );
            if (!$officer->user_id) {
                $officer->update(['user_id' => $user->id]);
            }
            return $officer->id;
        }

        $officerId = str_starts_with($selection, 'officer:') ? (int) substr($selection, 8) : (int) $selection;
        return Officer::where('id', $officerId)->value('id');
    }

    public function syncProcessingOfficers(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'processing_supervisor_selections' => ['nullable', 'array'],
            'processing_supervisor_selections.*' => ['string'],
            'processing_selections' => ['nullable', 'array'],
            'processing_selections.*' => ['string'],
        ]);

        $supervisorIds = [];
        foreach (($validated['processing_supervisor_selections'] ?? []) as $sel) {
            $oid = $this->resolvePmlOfficerId((string) $sel, 'Kantor BPS (Tim Pengolahan)');
            if ($oid) {
                $supervisorIds[] = $oid;
            }
        }
        $supervisorIds = array_values(array_unique($supervisorIds));

        $resolvedOfficerIds = [];
        foreach (($validated['processing_selections'] ?? []) as $sel) {
            $oid = $this->resolvePmlOfficerId((string) $sel, 'Kantor BPS (Tim Pengolahan)');
            if ($oid && !in_array($oid, $supervisorIds)) {
                $resolvedOfficerIds[] = $oid;
            }
        }
        $resolvedOfficerIds = array_values(array_unique($resolvedOfficerIds));

        $allIds = array_values(array_unique(array_merge($supervisorIds, $resolvedOfficerIds)));

        DB::transaction(function () use ($activity, $supervisorIds, $resolvedOfficerIds, $allIds) {
            $activity->update([
                'processing_supervisor_officer_id' => $supervisorIds[0] ?? null,
            ]);

            ActivityProcessingOfficer::where('activity_id', $activity->id)
                ->whereNotIn('officer_id', $allIds)
                ->delete();

            foreach ($supervisorIds as $sid) {
                ActivityProcessingOfficer::updateOrCreate(
                    ['activity_id' => $activity->id, 'officer_id' => $sid],
                    ['role_label' => 'Penanggung Jawab Pengolahan']
                );
            }

            foreach ($resolvedOfficerIds as $oid) {
                ActivityProcessingOfficer::updateOrCreate(
                    ['activity_id' => $activity->id, 'officer_id' => $oid],
                    ['role_label' => 'Petugas Pengolahan']
                );
            }

            AuditLogger::log(
                'activity.processing_updated',
                "Memperbarui " . count($supervisorIds) . " Penanggung Jawab & " . count($resolvedOfficerIds) . " Petugas Pengolahan untuk kegiatan {$activity->name}.",
                $activity
            );
        });

        return back()->with('success', 'Berhasil menyimpan ' . count($supervisorIds) . ' Penanggung Jawab & ' . count($resolvedOfficerIds) . ' Petugas Pengolahan.');
    }

    public function update(Request $request, ActivityTeam $team)
    {
        $validated = $request->validate([
            'district' => ['required', 'string', 'max:100'],
            'team_name' => ['nullable', 'string', 'max:100'],
            'pml_officer_id' => ['required', 'string'],
            'ppl_officer_ids' => ['required', 'array', 'min:1'],
            'ppl_officer_ids.*' => ['exists:officers,id'],
            'member_role' => ['nullable', 'in:PPL,Pengolahan'],
        ]);

        $resolvedPmlOfficerId = $this->resolvePmlOfficerId($validated['pml_officer_id'], $validated['district']);
        if (!$resolvedPmlOfficerId) {
            return back()->withInput()->withErrors(['pml_officer_id' => 'Petugas PML / Pembina tim tidak ditemukan.']);
        }
        $validated['pml_officer_id'] = $resolvedPmlOfficerId;

        if (in_array($validated['pml_officer_id'], $validated['ppl_officer_ids'])) {
            return back()->withInput()->withErrors(['ppl_officer_ids' => 'Petugas PML tidak boleh dipilih sebagai anggota dalam tim yang sama.']);
        }

        $memberRole = $validated['member_role'] ?? 'PPL';

        DB::transaction(function () use ($team, $validated, $memberRole) {
            $team->update([
                'district' => $validated['district'],
                'team_name' => $validated['team_name'] ?: 'Tim ' . $validated['district'],
                'pml_officer_id' => $validated['pml_officer_id'],
            ]);

            // Sync members
            $team->members()->delete();
            foreach ($validated['ppl_officer_ids'] as $pplId) {
                ActivityTeamMember::create([
                    'activity_team_id' => $team->id,
                    'ppl_officer_id' => $pplId,
                    'member_role' => $memberRole,
                ]);
            }

            AuditLogger::log('team.updated', "Memperbarui tim '{$team->team_name}' (Kec. {$team->district}).", $team);
        });

        return back()->with('success', 'Data tim dan anggota penugasan berhasil diperbarui.');
    }

    public function destroy(ActivityTeam $team)
    {
        $team->delete();
        return back()->with('success', 'Tim penugasan berhasil dihapus.');
    }

    /**
     * Add member(s) to an existing team
     */
    public function addMember(Request $request, ActivityTeam $team)
    {
        $validated = $request->validate([
            'ppl_officer_ids' => ['required', 'array', 'min:1'],
            'ppl_officer_ids.*' => ['exists:officers,id'],
            'member_role' => ['nullable', 'in:PPL,Pengolahan'],
        ], [
            'ppl_officer_ids.required' => 'Pilih minimal 1 petugas anggota untuk ditambahkan.',
        ]);

        if (in_array($team->pml_officer_id, $validated['ppl_officer_ids'])) {
            return back()->with('error', 'Petugas PML tidak dapat ditambahkan sebagai anggota tim.');
        }

        $memberRole = $validated['member_role'] ?? 'PPL';
        $addedCount = 0;
        foreach ($validated['ppl_officer_ids'] as $pplId) {
            $member = ActivityTeamMember::firstOrCreate([
                'activity_team_id' => $team->id,
                'ppl_officer_id' => $pplId,
            ], [
                'member_role' => $memberRole,
            ]);
            if ($member->wasRecentlyCreated) {
                $addedCount++;
            }
        }

        return back()->with('success', "Berhasil menambahkan {$addedCount} anggota ke dalam tim.");
    }

    /**
     * Remove a member from a team
     */
    public function removeMember(ActivityTeamMember $member)
    {
        $member->delete();
        return back()->with('success', 'Anggota tim berhasil dihapus dari penugasan.');
    }

    /**
     * Download Template XLSX for Team & Role Assignments Import
     */
    public function downloadTemplate()
    {
        $headers = ['Kecamatan', 'Email_PPL', 'Email_PML', 'Peran'];
        $sampleData = [
            ['(090) WONOSOBO', 'mitra.ppl1@bps.go.id', 'pml.wonosobo@bps.go.id', 'PPL'],
            ['(080) KERTEK', 'mitra.ppl2@bps.go.id', 'organik.pembina@bps.go.id', 'PPL'],
            ['Lintas Kecamatan', 'mitra.ppl3@bps.go.id', 'organik.lintas@bps.go.id', 'PPL'],
            ['Kantor BPS (Tim Pengolahan)', 'mitra.olah1@bps.go.id', 'organik.pengolahan@bps.go.id', 'Pengolahan'],
        ];

        return ExcelHelper::downloadXlsx('template_import_penugasan_tim.xlsx', $headers, $sampleData, 'Penugasan Tim');
    }

    /**
     * Import Team & Role Assignments from XLSX/CSV for specific activity
     */
    public function import(Request $request)
    {
        $request->validate([
            'activity_id' => ['required', 'exists:activities,id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Silakan pilih file spreadsheet (.xlsx / .csv) penugasan.',
            'activity_id.required' => 'Pilih kegiatan target import terlebih dahulu.',
        ]);

        $activityId = $request->input('activity_id');
        $file = $request->file('file');
        $rows = ExcelHelper::readFileToArray($file->getRealPath());

        if (count($rows) <= 1) {
            return back()->with('error', 'File kosong atau hanya berisi baris header.');
        }

        $headerRow = array_map('strtolower', array_map('trim', $rows[0]));
        $districtIdx = array_search('kecamatan', $headerRow);
        $pplIdx = array_search('email_ppl', $headerRow);
        if ($pplIdx === false) {
            $pplIdx = array_search('email ppl', $headerRow);
        }
        $pmlIdx = array_search('email_pml', $headerRow);
        if ($pmlIdx === false) {
            $pmlIdx = array_search('email pml', $headerRow);
        }
        $roleIdx = array_search('peran', $headerRow);
        if ($roleIdx === false) {
            $roleIdx = array_search('role', $headerRow);
        }

        if ($districtIdx === false || $pplIdx === false || $pmlIdx === false) {
            return back()->with('error', 'Format kolom header tidak sesuai. Kolom wajib: Kecamatan, Email_PPL, Email_PML. Silakan unduh template yang disediakan.');
        }

        $officerCache = Officer::all()->keyBy(function ($item) {
            return strtolower(trim($item->email));
        });

        $teamAssignmentsCount = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            // Group by PML and District to assemble teams
            $teamGroups = [];

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $district = trim($row[$districtIdx] ?? '');
                $pplEmail = strtolower(trim($row[$pplIdx] ?? ''));
                $pmlEmail = strtolower(trim($row[$pmlIdx] ?? ''));

                if (empty($district) || empty($pplEmail) || empty($pmlEmail)) {
                    continue;
                }

                $pmlOfficer = $officerCache->get($pmlEmail);
                if (!$pmlOfficer) {
                    $orgUser = User::whereRaw('LOWER(email) = ?', [$pmlEmail])->whereIn('role', ['admin', 'organik'])->first();
                    if ($orgUser) {
                        $pmlOfficer = Officer::firstOrCreate(
                            ['email' => strtolower(trim($orgUser->email))],
                            [
                                'user_id' => $orgUser->id,
                                'name' => $orgUser->name,
                                'phone' => $orgUser->phone,
                                'district' => $orgUser->district ?: $district,
                                'village' => $orgUser->village,
                            ]
                        );
                        $officerCache->put($pmlEmail, $pmlOfficer);
                    }
                }
                if (!$pmlOfficer) {
                    $errors[] = "Baris " . ($i + 1) . ": PML dengan email '{$pmlEmail}' belum terdaftar di Master Biodata Petugas maupun Pegawai Organik.";
                    continue;
                }

                $pplOfficer = $officerCache->get($pplEmail);
                if (!$pplOfficer) {
                    $errors[] = "Baris " . ($i + 1) . ": PPL dengan email '{$pplEmail}' belum terdaftar di Master Biodata Petugas.";
                    continue;
                }

                if ($pplOfficer->id === $pmlOfficer->id) {
                    $errors[] = "Baris " . ($i + 1) . ": Petugas '{$pplEmail}' tidak bisa menjadi PPL dan PML dalam tim yang sama.";
                    continue;
                }

                if ($pplOfficer->is_blacklisted || $pmlOfficer->is_blacklisted) {
                    $errors[] = "Baris " . ($i + 1) . ": Peringatan petugas berstatus Blacklist ({$pplEmail} / {$pmlEmail}).";
                }

                $alreadyInOtherTeam = ActivityTeamMember::whereHas('team', fn($q) => $q->where('activity_id', $activityId)->where('pml_officer_id', '!=', $pmlOfficer->id))
                    ->where('ppl_officer_id', $pplOfficer->id)
                    ->exists();
                if ($alreadyInOtherTeam) {
                    $errors[] = "Baris " . ($i + 1) . ": PPL '{$pplEmail}' sudah tergabung di tim lain pada kegiatan ini (dilewati).";
                    continue;
                }

                $groupKey = $district . '||' . $pmlOfficer->id;
                if (!isset($teamGroups[$groupKey])) {
                    $teamGroups[$groupKey] = [
                        'district' => $district,
                        'pml_id' => $pmlOfficer->id,
                        'members' => [],
                    ];
                }

                $rawRole = $roleIdx !== false ? strtolower(trim($row[$roleIdx] ?? '')) : 'ppl';
                $memberRole = str_contains($rawRole, 'olah') ? 'Pengolahan' : 'PPL';
                $teamGroups[$groupKey]['members'][$pplOfficer->id] = $memberRole;
            }

            foreach ($teamGroups as $group) {
                // Find or create team for this activity and PML
                $team = ActivityTeam::firstOrCreate(
                    [
                        'activity_id' => $activityId,
                        'pml_officer_id' => $group['pml_id'],
                    ],
                    [
                        'district' => $group['district'],
                        'team_name' => 'Tim ' . $group['district'],
                    ]
                );

                foreach ($group['members'] as $pplId => $mRole) {
                    ActivityTeamMember::updateOrCreate([
                        'activity_team_id' => $team->id,
                        'ppl_officer_id' => $pplId,
                    ], [
                        'member_role' => $mRole,
                    ]);
                    $teamAssignmentsCount++;
                }
            }

            DB::commit();

            $msg = "Import penugasan selesai. Berhasil menetapkan {$teamAssignmentsCount} penugasan anggota tim.";
            if (!empty($errors)) {
                $msg .= " Catatan Peringatan: " . implode(' | ', array_slice($errors, 0, 3));
            }

            return back()->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat import penugasan: ' . $e->getMessage());
        }
    }
}
