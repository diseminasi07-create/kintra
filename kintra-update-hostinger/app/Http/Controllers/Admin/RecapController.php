<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityProcessingOfficer;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Services\AuditLogger;
use App\Services\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecapController extends Controller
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

        $currentActivity = Activity::find($selectedActivityId);
        $districtFilter = $request->input('district');
        $teamFilter = $request->input('team_id');
        $roleFilter = $request->input('role');
        $scoreRangeFilter = $request->input('score_range');
        $evalStatusFilter = $request->input('eval_status');
        $gradeFilter = $request->input('grade');
        $search = $request->input('search');

        $recapData = [];
        $districts = [];
        $teamsList = collect();
        $gradeInfo = Officer::getGradeInfo();

        if ($currentActivity) {
            $built = $this->buildRecapData($currentActivity, $request);
            $recapData = $built['recapData'];
            $districts = $built['districts'];
            $teamsList = $built['teamsList'];
        }

        return view('admin.recap.index', compact(
            'years',
            'selectedYear',
            'activities',
            'selectedActivityId',
            'currentActivity',
            'districts',
            'teamsList',
            'districtFilter',
            'teamFilter',
            'roleFilter',
            'scoreRangeFilter',
            'evalStatusFilter',
            'gradeFilter',
            'gradeInfo',
            'search',
            'recapData'
        ));
    }

    private function buildRecapData(Activity $activity, Request $request): array
    {
        $districtFilter = $request->input('district');
        $teamFilter = $request->input('team_id');
        $roleFilter = $request->input('role');
        $scoreRangeFilter = $request->input('score_range');
        $evalStatusFilter = $request->input('eval_status');
        $gradeFilter = $request->input('grade');
        $search = $request->input('search');

        $organikWeight = $activity->organik_weight / 100.0;
        $teamWeight = $activity->team_weight / 100.0;

        $teams = ActivityTeam::with(['pml', 'members.ppl'])
            ->where('activity_id', $activity->id)
            ->orderBy('district')
            ->orderBy('team_name')
            ->get();

        $districtSet = collect();
        $teamsList = $teams->map(fn($t) => [
            'id' => $t->id,
            'label' => ($t->team_name ?: ('Tim ' . $t->district)) . ' (' . $t->district . ')',
        ]);

        $officerEntries = [];
        foreach ($teams as $team) {
            $isCrossDistrict = stripos((string) $team->district, 'lintas') !== false;
            $teamLabel = $team->team_name ?: ('Tim ' . $team->district);
            if (!$isCrossDistrict && $team->district) {
                $districtSet->push($team->district);
            }

            if ($team->pml) {
                $pmlKey = 'pml_' . $team->pml->id;
                $pmlDistrict = $isCrossDistrict ? ($team->pml->district ?: $team->district) : $team->district;
                if ($pmlDistrict && !$isCrossDistrict) {
                    $districtSet->push($pmlDistrict);
                }
                if (!isset($officerEntries[$pmlKey])) {
                    $officerEntries[$pmlKey] = [
                        'officer' => $team->pml,
                        'role' => 'PML',
                        'districts' => $pmlDistrict ? [$pmlDistrict] : [],
                        'team_names' => [$teamLabel],
                        'team_ids' => [(string) $team->id],
                    ];
                } else {
                    if ($pmlDistrict && !in_array($pmlDistrict, $officerEntries[$pmlKey]['districts'])) {
                        $officerEntries[$pmlKey]['districts'][] = $pmlDistrict;
                    }
                    if (!in_array($teamLabel, $officerEntries[$pmlKey]['team_names'])) {
                        $officerEntries[$pmlKey]['team_names'][] = $teamLabel;
                    }
                    $officerEntries[$pmlKey]['team_ids'][] = (string) $team->id;
                }
            }
            foreach ($team->members as $member) {
                if ($member->ppl) {
                    $memberRole = $member->member_role ?: 'PPL';
                    $pplKey = strtolower($memberRole) . '_' . $member->ppl->id;
                    $pplDistrict = $isCrossDistrict ? ($member->ppl->district ?: $team->district) : $team->district;
                    if ($pplDistrict) {
                        $districtSet->push($pplDistrict);
                    }
                    if (!isset($officerEntries[$pplKey])) {
                        $officerEntries[$pplKey] = [
                            'officer' => $member->ppl,
                            'role' => $memberRole,
                            'districts' => $pplDistrict ? [$pplDistrict] : [],
                            'team_names' => [$teamLabel],
                            'team_ids' => [(string) $team->id],
                        ];
                    } else {
                        if ($pplDistrict && !in_array($pplDistrict, $officerEntries[$pplKey]['districts'])) {
                            $officerEntries[$pplKey]['districts'][] = $pplDistrict;
                        }
                        if (!in_array($teamLabel, $officerEntries[$pplKey]['team_names'])) {
                            $officerEntries[$pplKey]['team_names'][] = $teamLabel;
                        }
                        $officerEntries[$pplKey]['team_ids'][] = (string) $team->id;
                    }
                }
            }
        }

        // Include allocated Petugas Pengolahan (Penilai Eksternal) in Recap if not already in a team
        if ($activity->has_processing) {
            $procOfficers = ActivityProcessingOfficer::with('officer')
                ->where('activity_id', $activity->id)
                ->where('role_label', '!=', 'Penanggung Jawab Pengolahan')
                ->get();
            foreach ($procOfficers as $po) {
                if (!$po->officer) continue;
                $procKey = 'pengolahan_' . $po->officer->id;
                $procDist = 'Kantor BPS (Tim Pengolahan)';
                $districtSet->push($procDist);
                if (!isset($officerEntries[$procKey])) {
                    $officerEntries[$procKey] = [
                        'officer' => $po->officer,
                        'role' => 'Pengolahan',
                        'districts' => [$procDist],
                        'team_names' => ['Tim Pengolahan'],
                        'team_ids' => ['processing'],
                    ];
                }
            }
        }

        $districts = $districtSet->filter()->unique()->sort()->values();

        // Normalize display strings for district & team_name
        foreach ($officerEntries as $k => $e) {
            $officerEntries[$k]['district'] = count($e['districts']) > 1
                ? implode(', ', $e['districts'])
                : ($e['districts'][0] ?? '-');
            $officerEntries[$k]['team_name'] = implode(' | ', $e['team_names']);
            $officerEntries[$k]['team_id'] = $e['team_ids'][0] ?? null;
        }

        $evaluations = Evaluation::with(['evaluatorUser:id,name'])
            ->select([
                'id',
                'activity_id',
                'evaluator_user_id',
                'evaluatee_officer_id',
                'evaluation_type',
                'c1_score',
                'c2_score',
                'c3_score',
                'c4_score',
                'c5_score',
                'average_score',
                'comments',
                'status',
            ])
            ->where('activity_id', $activity->id)
            ->get();

        $evalsByEvaluatee = $evaluations->groupBy('evaluatee_officer_id');
        $currentUserId = Auth::id();
        $recapData = [];

        foreach ($officerEntries as $entry) {
            $officer = $entry['officer'];
            $role = $entry['role'];

            if ($districtFilter && !in_array($districtFilter, $entry['districts'])) continue;
            if ($teamFilter && !in_array((string) $teamFilter, $entry['team_ids'])) continue;
            if ($roleFilter && $role !== $roleFilter) continue;
            if ($gradeFilter === 'none' && $officer->grade !== null) continue;
            if (in_array($gradeFilter, ['A', 'B', 'C', 'D', 'E']) && $officer->grade !== $gradeFilter) continue;
            if ($search) {
                $matchName = stripos($officer->name, $search) !== false;
                $matchEmail = stripos($officer->email, $search) !== false;
                $matchVillage = stripos((string) $officer->village, $search) !== false;
                $matchSobat = stripos((string) $officer->sobat_id, $search) !== false;
                if (!$matchName && !$matchEmail && !$matchVillage && !$matchSobat) continue;
            }

            $officerEvals = $evalsByEvaluatee->get($officer->id, collect());
            $teamEvals = $officerEvals->where('evaluation_type', '!=', 'organik_review');
            $organikEvals = $officerEvals->where('evaluation_type', 'organik_review');
            $myOrganikEval = $organikEvals->firstWhere('evaluator_user_id', $currentUserId);

            $teamScore = $teamEvals->isNotEmpty() ? round($teamEvals->avg('average_score'), 2) : null;
            $organikScore = $organikEvals->isNotEmpty() ? round($organikEvals->avg('average_score'), 2) : null;
            $scoreGap = ($teamScore !== null && $organikScore !== null) ? round($organikScore - $teamScore, 2) : null;
            $absGap = $scoreGap !== null ? abs($scoreGap) : null;
            $isGapAnomaly = $absGap !== null && $absGap >= 10;

            $criteriaAvgs = null;
            $lowestCriterion = null;
            if ($officerEvals->isNotEmpty()) {
                $criteriaAvgs = [
                    'c1' => round($officerEvals->avg('c1_score'), 2),
                    'c2' => round($officerEvals->avg('c2_score'), 2),
                    'c3' => round($officerEvals->avg('c3_score'), 2),
                    'c4' => round($officerEvals->avg('c4_score'), 2),
                    'c5' => round($officerEvals->avg('c5_score'), 2),
                ];
                $minKey = array_keys($criteriaAvgs, min($criteriaAvgs))[0];
                $criteriaLabels = ['c1' => 'Kualitas Data', 'c2' => 'Target Waktu', 'c3' => 'Kepatuhan SOP', 'c4' => 'Etika & Komunikasi', 'c5' => 'Koordinasi'];
                $lowestCriterion = [
                    'key' => $minKey,
                    'label' => $criteriaLabels[$minKey] ?? strtoupper($minKey),
                    'score' => $criteriaAvgs[$minKey],
                ];
            }

            $hasDraftEval = $officerEvals->contains(fn($e) => ($e->status ?? 'final') === 'draft');
            $allFinalEval = $officerEvals->isNotEmpty() && !$hasDraftEval;
            $evalStatus = $officerEvals->isEmpty() ? 'belum' : ($hasDraftEval ? 'draft' : 'final');

            if ($evalStatusFilter && $evalStatus !== $evalStatusFilter) continue;

            if ($teamScore !== null && $organikScore !== null) {
                $finalScore = round(($teamScore * $teamWeight) + ($organikScore * $organikWeight), 2);
            } elseif ($teamScore !== null) {
                $finalScore = $teamScore;
            } elseif ($organikScore !== null) {
                $finalScore = $organikScore;
            } else {
                $finalScore = null;
            }

            if ($scoreRangeFilter === '>=90' && ($finalScore === null || $finalScore < 90)) continue;
            if ($scoreRangeFilter === '80-89' && ($finalScore === null || $finalScore < 80 || $finalScore >= 90)) continue;
            if ($scoreRangeFilter === '<80' && ($finalScore === null || $finalScore >= 80)) continue;
            if ($scoreRangeFilter === 'gap_anomaly' && !$isGapAnomaly) continue;

            $organikComments = $organikEvals->map(function ($ev) {
                $name = $ev->evaluatorUser ? $ev->evaluatorUser->name : 'Organik';
                return "[{$name}]: {$ev->comments}";
            })->implode(' | ');

            $recapData[] = [
                'officer' => $officer,
                'role' => $role,
                'district' => $entry['district'],
                'team_name' => $entry['team_name'],
                'team_id' => $entry['team_id'],
                'team_eval_count' => $teamEvals->count(),
                'team_count' => $teamEvals->count(),
                'team_score' => $teamScore,
                'organik_evals' => $organikEvals,
                'organik_count' => $organikEvals->count(),
                'my_organik_eval' => $myOrganikEval,
                'organik_score' => $organikScore,
                'score_gap' => $scoreGap,
                'abs_gap' => $absGap,
                'is_gap_anomaly' => $isGapAnomaly,
                'criteria_avgs' => $criteriaAvgs,
                'lowest_criterion' => $lowestCriterion,
                'eval_status' => $evalStatus,
                'has_draft' => $hasDraftEval,
                'all_final' => $allFinalEval,
                'final_score' => $finalScore,
                'team_evaluations' => $teamEvals,
                'organik_comments' => $organikComments ?: null,
            ];
        }

        usort($recapData, function ($a, $b) {
            if ($a['final_score'] === null && $b['final_score'] === null) return 0;
            if ($a['final_score'] === null) return 1;
            if ($b['final_score'] === null) return -1;
            return $b['final_score'] <=> $a['final_score'];
        });

        return compact('recapData', 'districts', 'teamsList');
    }

    public function finalizeOfficer(Activity $activity, Officer $officer)
    {
        $updated = Evaluation::where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->where('status', 'draft')
            ->update([
                'status' => 'final',
                'finalized_at' => now(),
                'finalized_by' => Auth::id(),
            ]);

        AuditLogger::log(
            'evaluation.bulk_finalized',
            "Finalisasi {$updated} penilaian untuk {$officer->name} pada kegiatan {$activity->name}.",
            $officer,
            ['status' => 'draft'],
            ['status' => 'final', 'count' => $updated]
        );

        return back()->with('success', "Berhasil memfinalisasi {$updated} penilaian untuk {$officer->name}.");
    }

    public function unlockOfficer(Activity $activity, Officer $officer)
    {
        $updated = Evaluation::where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->where('status', 'final')
            ->update([
                'status' => 'draft',
                'finalized_at' => null,
                'finalized_by' => null,
            ]);

        AuditLogger::log(
            'evaluation.unlocked',
            "Membuka kunci {$updated} penilaian untuk {$officer->name} pada kegiatan {$activity->name} menjadi Draft.",
            $officer,
            ['status' => 'final'],
            ['status' => 'draft', 'count' => $updated]
        );

        return back()->with('success', "Berhasil membuka kunci {$updated} penilaian {$officer->name} menjadi Draft.");
    }

    public function detail(Activity $activity, Officer $officer)
    {
        $evaluations = Evaluation::with(['evaluatorUser', 'evaluatorOfficer', 'finalizedBy'])
            ->where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->get();

        $criteriaInfo = Evaluation::getCriteriaInfo();

        // Criteria breakdown & lowest criterion for this officer in this activity
        $criteriaBreakdown = null;
        $lowestCriterion = null;
        if ($evaluations->isNotEmpty()) {
            $criteriaBreakdown = [
                'c1' => round($evaluations->avg('c1_score'), 2),
                'c2' => round($evaluations->avg('c2_score'), 2),
                'c3' => round($evaluations->avg('c3_score'), 2),
                'c4' => round($evaluations->avg('c4_score'), 2),
                'c5' => round($evaluations->avg('c5_score'), 2),
            ];
            $minKey = array_keys($criteriaBreakdown, min($criteriaBreakdown))[0];
            $lowestCriterion = [
                'key' => $minKey,
                'title' => $criteriaInfo[$minKey]['title'] ?? strtoupper($minKey),
                'score' => $criteriaBreakdown[$minKey],
            ];
        }

        // Cross-activity / multi-year performance trend for this officer
        $allOfficerEvals = Evaluation::with('activity')
            ->where('evaluatee_officer_id', $officer->id)
            ->get()
            ->groupBy('activity_id');

        $historicalTrend = [];
        foreach ($allOfficerEvals as $actId => $actEvals) {
            $act = $actEvals->first()?->activity;
            if (!$act) continue;

            $tEvals = $actEvals->where('evaluation_type', '!=', 'organik_review');
            $oEvals = $actEvals->where('evaluation_type', 'organik_review');
            $tScore = $tEvals->isNotEmpty() ? round($tEvals->avg('average_score'), 2) : null;
            $oScore = $oEvals->isNotEmpty() ? round($oEvals->avg('average_score'), 2) : null;

            if ($tScore !== null && $oScore !== null) {
                $fScore = round(($tScore * ($act->team_weight / 100.0)) + ($oScore * ($act->organik_weight / 100.0)), 2);
            } else {
                $fScore = $tScore ?? $oScore;
            }

            $historicalTrend[] = [
                'activity_id' => $act->id,
                'year' => $act->year,
                'name' => $act->name,
                'code' => $act->code ?: $act->name,
                'team_score' => $tScore,
                'organik_score' => $oScore,
                'final_score' => $fScore,
                'gap' => ($tScore !== null && $oScore !== null) ? round($oScore - $tScore, 2) : null,
                'eval_count' => $actEvals->count(),
                'sort_key' => sprintf('%04d_%06d', $act->year, $act->id),
            ];
        }
        usort($historicalTrend, fn($a, $b) => $a['sort_key'] <=> $b['sort_key']);

        return view('admin.recap.detail', compact(
            'activity',
            'officer',
            'evaluations',
            'criteriaInfo',
            'criteriaBreakdown',
            'lowestCriterion',
            'historicalTrend'
        ));
    }

    public function exportXlsx(Request $request, Activity $activity)
    {
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '512M');
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $level = $request->input('level', 'akhir'); // 'akhir' | 'kecamatan' | 'tim'
        $format = $request->input('format', 'xlsx'); // 'xlsx' | 'csv'

        $built = $this->buildRecapData($activity, $request);
        $recapData = $built['recapData'];

        $data = [];
        $no = 1;

        if ($level === 'kecamatan') {
            $headers = ['No', 'Kecamatan', 'Jml Petugas', 'Rata-rata Nilai Tim', 'Rata-rata Nilai Organik', 'Selisih (Gap)', 'Rata-rata Nilai Akhir'];
            $grouped = collect($recapData)->groupBy('district');
            foreach ($grouped as $district => $rows) {
                $tAvg = $rows->whereNotNull('team_score')->avg('team_score');
                $oAvg = $rows->whereNotNull('organik_score')->avg('organik_score');
                $fAvg = $rows->whereNotNull('final_score')->avg('final_score');
                $gap = ($tAvg !== null && $oAvg !== null) ? round($oAvg - $tAvg, 2) : '-';
                $data[] = [
                    $no++,
                    $district,
                    $rows->count(),
                    $tAvg !== null ? round($tAvg, 2) : '-',
                    $oAvg !== null ? round($oAvg, 2) : '-',
                    $gap,
                    $fAvg !== null ? round($fAvg, 2) : '-',
                ];
            }
            $sheetTitle = 'Rekap Per Kecamatan';
            $baseName = 'Rekap_Kecamatan_';
        } elseif ($level === 'tim') {
            $headers = ['No', 'Kecamatan', 'Nama Tim', 'Jml Anggota', 'Rata-rata Nilai Tim', 'Rata-rata Nilai Organik', 'Selisih (Gap)', 'Rata-rata Nilai Akhir'];
            $grouped = collect($recapData)->groupBy('team_id');
            foreach ($grouped as $rows) {
                $first = $rows->first();
                $tAvg = $rows->whereNotNull('team_score')->avg('team_score');
                $oAvg = $rows->whereNotNull('organik_score')->avg('organik_score');
                $fAvg = $rows->whereNotNull('final_score')->avg('final_score');
                $gap = ($tAvg !== null && $oAvg !== null) ? round($oAvg - $tAvg, 2) : '-';
                $data[] = [
                    $no++,
                    $first['district'],
                    $first['team_name'],
                    $rows->count(),
                    $tAvg !== null ? round($tAvg, 2) : '-',
                    $oAvg !== null ? round($oAvg, 2) : '-',
                    $gap,
                    $fAvg !== null ? round($fAvg, 2) : '-',
                ];
            }
            $sheetTitle = 'Rekap Per Tim';
            $baseName = 'Rekap_Tim_';
        } else {
            $headers = [
                'No',
                'Nama Petugas',
                'Email',
                'SOBAT ID',
                'Kecamatan',
                'Desa',
                'Peran (Jabatan)',
                'Nama Tim',
                'Jml Penilai Tim',
                'Rata-rata Nilai Tim',
                'Nilai Rekomendasi Organik',
                'Selisih (Gap)',
                'Nilai Akhir Berbobot',
                'Grade',
                'Status Penilaian',
                'Catatan / Alasan Organik',
            ];
            foreach ($recapData as $row) {
                $officer = $row['officer'];
                $data[] = [
                    $no++,
                    $officer->name,
                    $officer->email,
                    $officer->sobat_id ?? '-',
                    $row['district'],
                    $officer->village ?? '-',
                    $row['role'],
                    $row['team_name'],
                    $row['team_eval_count'],
                    $row['team_score'] !== null ? $row['team_score'] : '-',
                    $row['organik_score'] !== null ? $row['organik_score'] : '-',
                    $row['score_gap'] !== null ? $row['score_gap'] : '-',
                    $row['final_score'] !== null ? $row['final_score'] : '-',
                    $officer->grade ? ('Grade ' . $officer->grade) : '-',
                    strtoupper($row['eval_status']),
                    $row['organik_comments'] ?: '-',
                ];
            }
            $sheetTitle = 'Rekap Nilai Akhir';
            $baseName = 'Rekap_Nilai_';
        }

        $safeAct = str_replace(' ', '_', $activity->name);
        if ($format === 'csv') {
            $filename = $baseName . $safeAct . '_' . date('Ymd_His') . '.csv';
            return ExcelHelper::downloadCsv($filename, $headers, $data);
        }

        $filename = $baseName . $safeAct . '_' . date('Ymd_His') . '.xlsx';
        return ExcelHelper::downloadXlsx($filename, $headers, $data, $sheetTitle);
    }

    public function printView(Request $request, Activity $activity)
    {
        $level = $request->input('level', 'akhir'); // 'akhir' | 'kecamatan' | 'tim'
        $built = $this->buildRecapData($activity, $request);
        $recapData = $built['recapData'];

        $groupedSummary = [];
        if ($level === 'kecamatan') {
            foreach (collect($recapData)->groupBy('district') as $district => $rows) {
                $tAvg = $rows->whereNotNull('team_score')->avg('team_score');
                $oAvg = $rows->whereNotNull('organik_score')->avg('organik_score');
                $fAvg = $rows->whereNotNull('final_score')->avg('final_score');
                $groupedSummary[] = [
                    'label' => 'Kecamatan ' . $district,
                    'sublabel' => '-',
                    'count' => $rows->count(),
                    'team_score' => $tAvg !== null ? round($tAvg, 2) : null,
                    'organik_score' => $oAvg !== null ? round($oAvg, 2) : null,
                    'gap' => ($tAvg !== null && $oAvg !== null) ? round($oAvg - $tAvg, 2) : null,
                    'final_score' => $fAvg !== null ? round($fAvg, 2) : null,
                ];
            }
        } elseif ($level === 'tim') {
            foreach (collect($recapData)->groupBy('team_id') as $rows) {
                $first = $rows->first();
                $tAvg = $rows->whereNotNull('team_score')->avg('team_score');
                $oAvg = $rows->whereNotNull('organik_score')->avg('organik_score');
                $fAvg = $rows->whereNotNull('final_score')->avg('final_score');
                $groupedSummary[] = [
                    'label' => $first['team_name'],
                    'sublabel' => 'Kec. ' . $first['district'],
                    'count' => $rows->count(),
                    'team_score' => $tAvg !== null ? round($tAvg, 2) : null,
                    'organik_score' => $oAvg !== null ? round($oAvg, 2) : null,
                    'gap' => ($tAvg !== null && $oAvg !== null) ? round($oAvg - $tAvg, 2) : null,
                    'final_score' => $fAvg !== null ? round($fAvg, 2) : null,
                ];
            }
        }

        return view('admin.recap.print', compact('activity', 'recapData', 'level', 'groupedSummary'));
    }
}
