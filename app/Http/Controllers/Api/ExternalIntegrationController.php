<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityProcessingOfficer;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ExternalIntegrationController extends Controller
{
    /**
     * GET /api/v1/external/health
     * Cek status koneksi & kesiapan API KINTRA BPS.
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'service' => 'KINTRA BPS Integration API',
            'version' => 'v1',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * GET /api/v1/external/activities
     * Daftar kegiatan sensus/survei beserta konfigurasi bobot dan tahap pengolahan.
     */
    public function activities(Request $request): JsonResponse
    {
        $query = Activity::withCount(['teams', 'evaluations'])
            ->orderBy('year', 'desc')
            ->orderBy('created_at', 'desc');

        if ($request->filled('year')) {
            $query->where('year', (int) $request->input('year'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $activities = $query->get()->map(fn(Activity $act) => [
            'id' => $act->id,
            'code' => $act->code,
            'name' => $act->name,
            'year' => $act->year,
            'start_date' => $act->start_date?->format('Y-m-d'),
            'end_date' => $act->end_date?->format('Y-m-d'),
            'is_active' => (bool) $act->is_active,
            'has_processing' => (bool) $act->has_processing,
            'team_weight' => $act->team_weight,
            'organik_weight' => $act->organik_weight,
            'teams_count' => $act->teams_count,
            'evaluations_count' => $act->evaluations_count,
        ]);

        return response()->json([
            'success' => true,
            'total' => $activities->count(),
            'data' => $activities,
        ]);
    }

    /**
     * GET /api/v1/external/officers
     * Master biodata mitra lengkap dengan Grade (A-E), rekomendasi survei, dan status flag.
     */
    public function officers(Request $request): JsonResponse
    {
        $gradeInfo = Officer::getGradeInfo();
        $query = Officer::query()->orderBy('name', 'asc');

        if ($request->filled('district')) {
            $query->where('district', $request->input('district'));
        }
        if ($request->filled('grade')) {
            $g = strtoupper((string) $request->input('grade'));
            if ($g === 'NONE') {
                $query->whereNull('grade');
            } else {
                $query->where('grade', $g);
            }
        }
        if ($request->input('status') === 'blacklisted') {
            $query->where('is_blacklisted', true);
        } elseif ($request->input('status') === 'recommended') {
            $query->where('is_recommended', true);
        } elseif ($request->input('status') === 'active') {
            $query->where('is_blacklisted', false);
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('sobat_id', 'like', "%{$s}%")
                  ->orWhere('village', 'like', "%{$s}%");
            });
        }

        $perPage = min(200, max(1, (int) $request->input('per_page', 50)));
        $paginated = $query->paginate($perPage);

        $items = $paginated->getCollection()->map(function (Officer $off) use ($gradeInfo) {
            $gMeta = $off->grade ? ($gradeInfo[$off->grade] ?? null) : null;
            return [
                'id' => $off->id,
                'sobat_id' => $off->sobat_id,
                'name' => $off->name,
                'email' => $off->email,
                'phone' => $off->phone,
                'district' => $off->district,
                'village' => $off->village,
                'grade' => $off->grade,
                'grade_title' => $gMeta['title'] ?? null,
                'grade_recommendation' => $gMeta['recommendation'] ?? null,
                'grade_notes' => $off->grade_notes,
                'is_recommended' => (bool) $off->is_recommended,
                'recommendation_reason' => $off->recommendation_reason,
                'is_blacklisted' => (bool) $off->is_blacklisted,
                'blacklist_reason' => $off->blacklist_reason,
            ];
        });

        return response()->json([
            'success' => true,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
            'data' => $items,
        ]);
    }

    /**
     * GET /api/v1/external/officers/{identifier}
     * Detail seorang mitra + riwayat kinerja lintas kegiatan berdasarkan ID, SOBAT ID, atau Email.
     */
    public function officerDetail(string $identifier): JsonResponse
    {
        $officer = Officer::where('id', $identifier)
            ->orWhere('sobat_id', $identifier)
            ->orWhere('email', strtolower(trim($identifier)))
            ->first();

        if (!$officer) {
            return response()->json([
                'success' => false,
                'message' => 'Mitra tidak ditemukan.',
            ], 404);
        }

        $gradeInfo = Officer::getGradeInfo();
        $gMeta = $officer->grade ? ($gradeInfo[$officer->grade] ?? null) : null;

        $evalsByActivity = Evaluation::with('activity')
            ->where('evaluatee_officer_id', $officer->id)
            ->get()
            ->groupBy('activity_id');

        $history = [];
        foreach ($evalsByActivity as $actEvals) {
            $act = $actEvals->first()?->activity;
            if (!$act) continue;

            $tEvals = $actEvals->where('evaluation_type', '!=', 'organik_review');
            $oEvals = $actEvals->where('evaluation_type', 'organik_review');
            $tScore = $tEvals->isNotEmpty() ? round($tEvals->avg('average_score'), 2) : null;
            $oScore = $oEvals->isNotEmpty() ? round($oEvals->avg('average_score'), 2) : null;

            $finalScore = ($tScore !== null && $oScore !== null)
                ? round(($tScore * ($act->team_weight / 100.0)) + ($oScore * ($act->organik_weight / 100.0)), 2)
                : ($tScore ?? $oScore);

            $history[] = [
                'activity_id' => $act->id,
                'activity_code' => $act->code,
                'activity_name' => $act->name,
                'year' => $act->year,
                'team_score' => $tScore,
                'organik_score' => $oScore,
                'final_score' => $finalScore,
                'score_gap' => ($tScore !== null && $oScore !== null) ? round($oScore - $tScore, 2) : null,
                'evaluations_count' => $actEvals->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'officer' => [
                    'id' => $officer->id,
                    'sobat_id' => $officer->sobat_id,
                    'name' => $officer->name,
                    'email' => $officer->email,
                    'phone' => $officer->phone,
                    'district' => $officer->district,
                    'village' => $officer->village,
                    'grade' => $officer->grade,
                    'grade_title' => $gMeta['title'] ?? null,
                    'grade_recommendation' => $gMeta['recommendation'] ?? null,
                    'is_recommended' => (bool) $officer->is_recommended,
                    'is_blacklisted' => (bool) $officer->is_blacklisted,
                ],
                'history' => $history,
            ],
        ]);
    }

    /**
     * GET /api/v1/external/recap/{activity}
     * Rekapitulasi nilai akhir, nilai tim, nilai organik, gap, dan grade untuk suatu kegiatan.
     */
    public function recap(Request $request, Activity $activity): JsonResponse
    {
        $teamWeight = $activity->team_weight / 100.0;
        $organikWeight = $activity->organik_weight / 100.0;

        $teams = ActivityTeam::with(['pml', 'members.ppl'])
            ->where('activity_id', $activity->id)
            ->get();

        $entries = [];
        foreach ($teams as $team) {
            $isCross = stripos((string) $team->district, 'lintas') !== false;
            if ($team->pml) {
                $entries['pml_' . $team->pml->id] = [
                    'officer' => $team->pml,
                    'role' => 'PML',
                    'district' => $isCross ? ($team->pml->district ?: $team->district) : $team->district,
                    'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                ];
            }
            foreach ($team->members as $m) {
                if ($m->ppl) {
                    $mRole = $m->member_role ?: 'PPL';
                    $entries[strtolower($mRole) . '_' . $m->ppl->id] = [
                        'officer' => $m->ppl,
                        'role' => $mRole,
                        'district' => $isCross ? ($m->ppl->district ?: $team->district) : $team->district,
                        'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                    ];
                }
            }
        }

        if ($activity->has_processing) {
            $procRows = ActivityProcessingOfficer::with('officer')
                ->where('activity_id', $activity->id)
                ->where('role_label', '!=', 'Penanggung Jawab Pengolahan')
                ->get();
            foreach ($procRows as $po) {
                if ($po->officer && !isset($entries['pengolahan_' . $po->officer->id])) {
                    $entries['pengolahan_' . $po->officer->id] = [
                        'officer' => $po->officer,
                        'role' => 'Pengolahan',
                        'district' => 'Kantor BPS (Tim Pengolahan)',
                        'team_name' => 'Tim Pengolahan',
                    ];
                }
            }
        }

        $evalsByEvaluatee = Evaluation::where('activity_id', $activity->id)
            ->get()
            ->groupBy('evaluatee_officer_id');

        $districtFilter = $request->input('district');
        $roleFilter = $request->input('role');
        $gradeFilter = $request->input('grade');

        $rows = [];
        foreach ($entries as $entry) {
            $off = $entry['officer'];
            if ($districtFilter && $entry['district'] !== $districtFilter) continue;
            if ($roleFilter && $entry['role'] !== $roleFilter) continue;
            if ($gradeFilter && $off->grade !== strtoupper($gradeFilter)) continue;

            $oEvals = $evalsByEvaluatee->get($off->id, collect());
            $tEvals = $oEvals->where('evaluation_type', '!=', 'organik_review');
            $orgEvals = $oEvals->where('evaluation_type', 'organik_review');

            $tScore = $tEvals->isNotEmpty() ? round($tEvals->avg('average_score'), 2) : null;
            $orgScore = $orgEvals->isNotEmpty() ? round($orgEvals->avg('average_score'), 2) : null;
            $finalScore = ($tScore !== null && $orgScore !== null)
                ? round(($tScore * $teamWeight) + ($orgScore * $organikWeight), 2)
                : ($tScore ?? $orgScore);

            $hasDraft = $oEvals->contains(fn($e) => ($e->status ?? 'final') === 'draft');

            $rows[] = [
                'officer_id' => $off->id,
                'sobat_id' => $off->sobat_id,
                'name' => $off->name,
                'email' => $off->email,
                'role' => $entry['role'],
                'district' => $entry['district'],
                'team_name' => $entry['team_name'],
                'team_score' => $tScore,
                'organik_score' => $orgScore,
                'score_gap' => ($tScore !== null && $orgScore !== null) ? round($orgScore - $tScore, 2) : null,
                'final_score' => $finalScore,
                'grade' => $off->grade,
                'is_recommended' => (bool) $off->is_recommended,
                'is_blacklisted' => (bool) $off->is_blacklisted,
                'eval_status' => $oEvals->isEmpty() ? 'belum' : ($hasDraft ? 'draft' : 'final'),
            ];
        }

        return response()->json([
            'success' => true,
            'activity' => [
                'id' => $activity->id,
                'name' => $activity->name,
                'year' => $activity->year,
                'team_weight' => $activity->team_weight,
                'organik_weight' => $activity->organik_weight,
            ],
            'total' => count($rows),
            'data' => $rows,
        ]);
    }

    /**
     * GET /api/v1/external/summary/{activity}
     * Ringkasan statistik 5 kriteria dan jumlah tim/evaluasi untuk dashboard web eksternal.
     */
    public function summary(Activity $activity): JsonResponse
    {
        $evaluations = Evaluation::where('activity_id', $activity->id)->get();
        $totalTeams = ActivityTeam::where('activity_id', $activity->id)->count();

        $criteriaAverages = [
            'c1_kualitas_data' => $evaluations->isNotEmpty() ? round($evaluations->avg('c1_score'), 2) : 0,
            'c2_ketepatan_waktu' => $evaluations->isNotEmpty() ? round($evaluations->avg('c2_score'), 2) : 0,
            'c3_kepatuhan_sop' => $evaluations->isNotEmpty() ? round($evaluations->avg('c3_score'), 2) : 0,
            'c4_sikap_etika' => $evaluations->isNotEmpty() ? round($evaluations->avg('c4_score'), 2) : 0,
            'c5_koordinasi' => $evaluations->isNotEmpty() ? round($evaluations->avg('c5_score'), 2) : 0,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'activity_id' => $activity->id,
                'activity_name' => $activity->name,
                'year' => $activity->year,
                'total_teams' => $totalTeams,
                'total_evaluations' => $evaluations->count(),
                'average_score' => $evaluations->isNotEmpty() ? round($evaluations->avg('average_score'), 2) : 0,
                'criteria_averages' => $criteriaAverages,
            ],
        ]);
    }

    /**
     * POST /api/v1/external/activities
     * Membuat kegiatan baru (atau memperbarui berdasarkan code jika code sudah ada).
     */
    public function createActivity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'year' => ['required', 'integer', 'min:2020', 'max:2050'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'team_weight' => ['nullable', 'integer', 'min:0', 'max:100'],
            'organik_weight' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'has_processing' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
        ]);

        $teamWeight = $validated['team_weight'] ?? 50;
        $organikWeight = $validated['organik_weight'] ?? (100 - $teamWeight);
        if (($teamWeight + $organikWeight) !== 100) {
            return response()->json([
                'success' => false,
                'message' => 'Total bobot team_weight dan organik_weight harus berjumlah 100.',
            ], 422);
        }

        $payload = [
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'year' => $validated['year'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'team_weight' => $teamWeight,
            'organik_weight' => $organikWeight,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'has_processing' => $request->boolean('has_processing'),
            'description' => $validated['description'] ?? null,
        ];

        $isNew = true;
        if (!empty($payload['code'])) {
            $existing = Activity::where('code', $payload['code'])->first();
            if ($existing) {
                $existing->update($payload);
                $activity = $existing;
                $isNew = false;
            } else {
                $activity = Activity::create($payload);
            }
        } else {
            $activity = Activity::create($payload);
        }

        AuditLogger::log(
            $isNew ? 'api.activity_created' : 'api.activity_updated',
            ($isNew ? 'Membuat' : 'Memperbarui') . " kegiatan '{$activity->name}' ({$activity->year}) melalui Integration API.",
            $activity
        );

        $allocationResult = null;
        if ($request->has('teams') || $request->has('processing')) {
            $allocationResult = $this->runAllocation($activity, $request->all());
        }

        return response()->json([
            'success' => true,
            'message' => $isNew ? 'Kegiatan baru berhasil dibuat.' : 'Kegiatan berhasil diperbarui berdasarkan kode.',
            'data' => [
                'id' => $activity->id,
                'code' => $activity->code,
                'name' => $activity->name,
                'year' => $activity->year,
                'is_active' => (bool) $activity->is_active,
                'has_processing' => (bool) $activity->has_processing,
                'team_weight' => $activity->team_weight,
                'organik_weight' => $activity->organik_weight,
                'allocation' => $allocationResult,
            ],
        ], $isNew ? 201 : 200);
    }

    /**
     * POST /api/v1/external/activities/{activity}/allocate
     * Alokasi tim lapangan (PML, PPL/Pengolahan) dan petugas pengolahan berdasarkan email mitra/organik.
     */
    public function allocateOfficers(Request $request, Activity $activity): JsonResponse
    {
        $request->validate([
            'teams' => ['nullable', 'array'],
            'teams.*.district' => ['required_with:teams', 'string', 'max:100'],
            'teams.*.team_name' => ['nullable', 'string', 'max:100'],
            'teams.*.pml_email' => ['required_with:teams', 'email'],
            'teams.*.pml_name' => ['nullable', 'string', 'max:255'],
            'teams.*.members' => ['nullable', 'array'],
            'teams.*.member_emails' => ['nullable', 'array'],
            'processing' => ['nullable', 'array'],
            'processing.supervisor_emails' => ['nullable', 'array'],
            'processing.supervisor_emails.*' => ['email'],
            'processing.officer_emails' => ['nullable', 'array'],
            'processing.officer_emails.*' => ['email'],
        ]);

        $result = $this->runAllocation($activity, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Alokasi petugas berhasil diproses.',
            'data' => $result,
        ]);
    }

    private function runAllocation(Activity $activity, array $input): array
    {
        $autoCreatedEmails = [];
        $teamsProcessed = 0;
        $membersAssigned = 0;
        $pjAssigned = 0;
        $procAssigned = 0;

        $resolveOrCreateByEmail = function (
            string $email,
            string $fallbackDistrict = '',
            ?string $fallbackName = null,
            ?string $sobatId = null
        ) use (&$autoCreatedEmails): ?Officer {
            $cleanEmail = strtolower(trim($email));
            if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
                return null;
            }

            $officer = Officer::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();
            if ($officer) {
                return $officer;
            }

            $user = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();
            if ($user) {
                return Officer::firstOrCreate(
                    ['email' => $cleanEmail],
                    [
                        'user_id' => $user->id,
                        'sobat_id' => $sobatId,
                        'name' => $user->name,
                        'phone' => $user->phone,
                        'district' => $user->district ?: $fallbackDistrict,
                        'village' => $user->village,
                    ]
                );
            }

            $name = trim((string) $fallbackName);
            if ($name === '') {
                $localPart = explode('@', $cleanEmail)[0];
                $name = ucwords(str_replace(['.', '_', '-'], ' ', $localPart));
            }

            $newUser = User::create([
                'name' => $name,
                'email' => $cleanEmail,
                'password' => Hash::make('123456'),
                'role' => 'mitra',
                'district' => $fallbackDistrict ?: null,
            ]);

            $newOfficer = Officer::create([
                'user_id' => $newUser->id,
                'sobat_id' => $sobatId,
                'name' => $name,
                'email' => $cleanEmail,
                'district' => $fallbackDistrict ?: null,
            ]);

            $autoCreatedEmails[] = $cleanEmail;
            return $newOfficer;
        };

        DB::transaction(function () use (
            $input,
            $activity,
            $resolveOrCreateByEmail,
            &$teamsProcessed,
            &$membersAssigned,
            &$pjAssigned,
            &$procAssigned
        ) {
            foreach (($input['teams'] ?? []) as $teamData) {
                if (empty($teamData['pml_email']) || empty($teamData['district'])) {
                    continue;
                }

                $pmlOfficer = $resolveOrCreateByEmail(
                    (string) $teamData['pml_email'],
                    (string) $teamData['district'],
                    $teamData['pml_name'] ?? null
                );
                if (!$pmlOfficer) {
                    continue;
                }

                $team = ActivityTeam::firstOrCreate(
                    [
                        'activity_id' => $activity->id,
                        'pml_officer_id' => $pmlOfficer->id,
                        'district' => $teamData['district'],
                    ],
                    [
                        'team_name' => !empty($teamData['team_name']) ? $teamData['team_name'] : ('Tim ' . $teamData['district']),
                    ]
                );
                $teamsProcessed++;

                $rawMembers = $teamData['members'] ?? $teamData['member_emails'] ?? [];
                foreach ($rawMembers as $memItem) {
                    $memEmail = is_array($memItem) ? ($memItem['email'] ?? '') : (string) $memItem;
                    $memName = is_array($memItem) ? ($memItem['name'] ?? null) : null;
                    $memSobat = is_array($memItem) ? ($memItem['sobat_id'] ?? null) : null;
                    $memDist = is_array($memItem) ? ($memItem['district'] ?? $teamData['district']) : $teamData['district'];
                    $memRoleRaw = is_array($memItem) ? strtolower((string) ($memItem['role'] ?? 'ppl')) : 'ppl';
                    $memRole = str_contains($memRoleRaw, 'olah') ? 'Pengolahan' : 'PPL';

                    if (!$memEmail) continue;
                    $memOfficer = $resolveOrCreateByEmail($memEmail, (string) $memDist, $memName, $memSobat);
                    if (!$memOfficer || $memOfficer->id === $pmlOfficer->id) {
                        continue;
                    }

                    ActivityTeamMember::updateOrCreate(
                        [
                            'activity_team_id' => $team->id,
                            'ppl_officer_id' => $memOfficer->id,
                        ],
                        [
                            'member_role' => $memRole,
                        ]
                    );
                    $membersAssigned++;
                }
            }

            if (!empty($input['processing'])) {
                if (!$activity->has_processing) {
                    $activity->update(['has_processing' => true]);
                }

                $supervisorIds = [];
                foreach (($input['processing']['supervisor_emails'] ?? []) as $supItem) {
                    $supEmail = is_array($supItem) ? ($supItem['email'] ?? '') : (string) $supItem;
                    $supName = is_array($supItem) ? ($supItem['name'] ?? null) : null;
                    $supOff = $resolveOrCreateByEmail($supEmail, 'Kantor BPS (Tim Pengolahan)', $supName);
                    if ($supOff) {
                        $supervisorIds[] = $supOff->id;
                        ActivityProcessingOfficer::updateOrCreate(
                            ['activity_id' => $activity->id, 'officer_id' => $supOff->id],
                            ['role_label' => 'Penanggung Jawab Pengolahan']
                        );
                        $pjAssigned++;
                    }
                }
                if (!empty($supervisorIds)) {
                    $activity->update(['processing_supervisor_officer_id' => $supervisorIds[0]]);
                }

                foreach (($input['processing']['officer_emails'] ?? []) as $procItem) {
                    $procEmail = is_array($procItem) ? ($procItem['email'] ?? '') : (string) $procItem;
                    $procName = is_array($procItem) ? ($procItem['name'] ?? null) : null;
                    $procOff = $resolveOrCreateByEmail($procEmail, 'Kantor BPS (Tim Pengolahan)', $procName);
                    if ($procOff && !in_array($procOff->id, $supervisorIds)) {
                        ActivityProcessingOfficer::updateOrCreate(
                            ['activity_id' => $activity->id, 'officer_id' => $procOff->id],
                            ['role_label' => 'Petugas Pengolahan']
                        );
                        $procAssigned++;
                    }
                }
            }

            AuditLogger::log(
                'api.activity_allocated',
                "Alokasi via API untuk {$activity->name}: {$teamsProcessed} tim, {$membersAssigned} anggota, {$pjAssigned} PJ Pengolahan, {$procAssigned} Petugas Pengolahan.",
                $activity
            );
        });

        return [
            'activity_id' => $activity->id,
            'teams_processed' => $teamsProcessed,
            'members_assigned' => $membersAssigned,
            'processing_supervisors_assigned' => $pjAssigned,
            'processing_officers_assigned' => $procAssigned,
            'auto_created_emails' => array_values(array_unique($autoCreatedEmails)),
        ];
    }
}
