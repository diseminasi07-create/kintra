<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Filter by Year and Activity
        $years = Activity::select('year')->distinct()->orderBy('year', 'desc')->pluck('year')->toArray();
        if (empty($years)) {
            $years = [date('Y')];
        }

        $selectedYear = $request->input('year', $years[0]);
        $activities = Activity::where('year', $selectedYear)->orderBy('created_at', 'desc')->get();

        $selectedActivityId = $request->input('activity_id');
        if (!$selectedActivityId && $activities->isNotEmpty()) {
            // Pick active activity first, or first in list
            $active = $activities->firstWhere('is_active', true) ?? $activities->first();
            $selectedActivityId = $active->id;
        }

        $currentActivity = Activity::find($selectedActivityId);

        // Stats
        $totalOfficers = Officer::count();
        $totalUsers = User::count();
        $totalActivities = Activity::count();

        $totalTeams = 0;
        $totalEvaluations = 0;
        $expectedEvaluations = 0;
        $evaluationProgress = 0;
        $averageScore = 0;
        $criteriaAverages = [
            'c1' => 0, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 0
        ];
        $lowestCriterion = null;
        $teamGapStats = [];
        $gapAnomalyCount = 0;
        $priorityTeams = [];
        $activityTrend = [];
        $districtStats = [];
        $topOfficers = [];
        $recentEvaluations = [];

        if ($currentActivity) {
            $teams = ActivityTeam::with(['pml', 'members.ppl'])
                ->where('activity_id', $currentActivity->id)
                ->get();

            $totalTeams = $teams->count();

            // Calculate expected evaluation slots in this activity:
            // For each team:
            // - PML evaluates all PPLs: count(PPLs)
            // - Each PPL evaluates PML: count(PPLs)
            // - Each PPL evaluates other PPLs: count(PPLs) * (count(PPLs) - 1)
            foreach ($teams as $t) {
                $pplCount = $t->members->count();
                $expectedEvaluations += ($pplCount * 2) + ($pplCount * ($pplCount - 1));
            }

            $evaluations = Evaluation::select([
                    'id',
                    'activity_id',
                    'evaluator_user_id',
                    'evaluator_officer_id',
                    'evaluatee_officer_id',
                    'evaluation_type',
                    'c1_score',
                    'c2_score',
                    'c3_score',
                    'c4_score',
                    'c5_score',
                    'average_score',
                ])
                ->where('activity_id', $currentActivity->id)
                ->get();

            $totalEvaluations = $evaluations->count();
            $teamEvaluationsCount = $evaluations->where('evaluation_type', '!=', 'organik_review')->count();
            
            if ($expectedEvaluations > 0) {
                $evaluationProgress = min(100, round(($teamEvaluationsCount / $expectedEvaluations) * 100, 1));
            }

            if ($totalEvaluations > 0) {
                $averageScore = round($evaluations->avg('average_score'), 2);
                $criteriaAverages['c1'] = round($evaluations->avg('c1_score'), 2);
                $criteriaAverages['c2'] = round($evaluations->avg('c2_score'), 2);
                $criteriaAverages['c3'] = round($evaluations->avg('c3_score'), 2);
                $criteriaAverages['c4'] = round($evaluations->avg('c4_score'), 2);
                $criteriaAverages['c5'] = round($evaluations->avg('c5_score'), 2);

                $criteriaInfo = Evaluation::getCriteriaInfo();
                $minKey = array_keys($criteriaAverages, min($criteriaAverages))[0];
                $lowestCriterion = [
                    'key' => $minKey,
                    'title' => $criteriaInfo[$minKey]['title'] ?? strtoupper($minKey),
                    'score' => $criteriaAverages[$minKey],
                ];
            }

            // Build fast O(1) lookup set for evaluations in this activity
            $evalLookup = [];
            $evalsByEvaluatee = [];
            foreach ($evaluations as $e) {
                if ($e->evaluator_officer_id) {
                    $key = $e->evaluator_officer_id . '_' . $e->evaluatee_officer_id . '_' . $e->evaluation_type;
                    $evalLookup[$key] = true;
                }
                $evalsByEvaluatee[$e->evaluatee_officer_id][] = $e->average_score;
            }

            // Comprehensive District Stats (Target vs Realization)
            // Supports both single-district teams and cross-district ("Lintas Kecamatan") PML teams
            $districtBuckets = [];
            $ensureBucket = function (string $dName) use (&$districtBuckets) {
                if (!isset($districtBuckets[$dName])) {
                    $districtBuckets[$dName] = [
                        'team_ids' => [],
                        'officer_ids' => [],
                        'target' => 0,
                        'completed' => 0,
                        'pending_evaluators' => [],
                    ];
                }
            };

            foreach ($teams as $team) {
                $isCrossDistrict = stripos((string) $team->district, 'lintas') !== false;
                $teamLabel = $team->team_name ?: ('Tim ' . $team->district);
                $pmlId = $team->pml_officer_id;
                $pplMembers = $team->members;
                $pplIds = $pplMembers->pluck('ppl_officer_id')->filter()->values();
                $pplCount = $pplIds->count();

                if ($pplCount === 0 && !$isCrossDistrict && $team->district) {
                    $ensureBucket($team->district);
                    $districtBuckets[$team->district]['team_ids'][$team->id] = true;
                    if ($pmlId) $districtBuckets[$team->district]['officer_ids'][$pmlId] = true;
                    continue;
                }

                // 1. PML evaluates each PPL (attributed to PPL's district if cross-district)
                if ($pmlId && $pplCount > 0) {
                    $pmlPendingByDist = [];
                    foreach ($pplMembers as $member) {
                        $pplId = $member->ppl_officer_id;
                        if (!$pplId) continue;
                        $targetDist = $isCrossDistrict ? ($member->ppl?->district ?: $team->district) : $team->district;
                        if (!$targetDist) continue;
                        $ensureBucket($targetDist);
                        $districtBuckets[$targetDist]['team_ids'][$team->id] = true;
                        $districtBuckets[$targetDist]['officer_ids'][$pmlId] = true;
                        $districtBuckets[$targetDist]['officer_ids'][$pplId] = true;
                        $districtBuckets[$targetDist]['target']++;

                        if (isset($evalLookup[$pmlId . '_' . $pplId . '_pml_to_ppl'])) {
                            $districtBuckets[$targetDist]['completed']++;
                        } else {
                            $pmlPendingByDist[$targetDist] = ($pmlPendingByDist[$targetDist] ?? 0) + 1;
                        }
                    }
                    if ($team->pml) {
                        foreach ($pmlPendingByDist as $dName => $cnt) {
                            $districtBuckets[$dName]['pending_evaluators'][] = [
                                'name' => $team->pml->name,
                                'role' => 'PML',
                                'team_name' => $teamLabel,
                                'pending_count' => $cnt,
                                'total_tasks' => $pplCount,
                            ];
                        }
                    }
                }

                // 2. Each PPL evaluates PML + peer PPLs
                foreach ($pplMembers as $member) {
                    $pplId = $member->ppl_officer_id;
                    if (!$pplId) continue;

                    $targetDist = $isCrossDistrict ? ($member->ppl?->district ?: $team->district) : $team->district;
                    if (!$targetDist) continue;
                    $ensureBucket($targetDist);
                    $districtBuckets[$targetDist]['team_ids'][$team->id] = true;
                    $districtBuckets[$targetDist]['officer_ids'][$pplId] = true;
                    if ($pmlId) $districtBuckets[$targetDist]['officer_ids'][$pmlId] = true;

                    $pplTasksCount = ($pmlId ? 1 : 0) + ($pplCount - 1);
                    $districtBuckets[$targetDist]['target'] += $pplTasksCount;
                    $pplPendingCount = 0;

                    if ($pmlId) {
                        if (isset($evalLookup[$pplId . '_' . $pmlId . '_ppl_to_pml'])) {
                            $districtBuckets[$targetDist]['completed']++;
                        } else {
                            $pplPendingCount++;
                        }
                    }

                    foreach ($pplIds as $peerId) {
                        if ($peerId == $pplId) continue;
                        if (isset($evalLookup[$pplId . '_' . $peerId . '_ppl_to_ppl'])) {
                            $districtBuckets[$targetDist]['completed']++;
                        } else {
                            $pplPendingCount++;
                        }
                    }

                    if ($pplPendingCount > 0 && $member->ppl) {
                        $districtBuckets[$targetDist]['pending_evaluators'][] = [
                            'name' => $member->ppl->name,
                            'role' => 'PPL',
                            'team_name' => $teamLabel,
                            'pending_count' => $pplPendingCount,
                            'total_tasks' => $pplTasksCount,
                        ];
                    }
                }
            }

            ksort($districtBuckets);
            $districtProgress = [];
            $totalDistrictTarget = 0;
            $totalDistrictCompleted = 0;

            foreach ($districtBuckets as $districtName => $bucket) {
                $uniqueOfficers = array_keys($bucket['officer_ids']);
                $districtScores = [];
                foreach ($uniqueOfficers as $oid) {
                    if (isset($evalsByEvaluatee[$oid])) {
                        $districtScores = array_merge($districtScores, $evalsByEvaluatee[$oid]);
                    }
                }
                $avgScore = count($districtScores) > 0 ? round(array_sum($districtScores) / count($districtScores), 2) : 0;
                $districtTarget = $bucket['target'];
                $districtCompleted = $bucket['completed'];
                $remaining = max(0, $districtTarget - $districtCompleted);
                $teamCount = count($bucket['team_ids']);
                $percentage = $districtTarget > 0 ? min(100, round(($districtCompleted / $districtTarget) * 100, 1)) : ($teamCount === 0 ? 0 : 100);
                $isComplete = ($districtTarget > 0 && $districtCompleted >= $districtTarget);

                $totalDistrictTarget += $districtTarget;
                $totalDistrictCompleted += $districtCompleted;

                $districtProgress[] = [
                    'name' => $districtName,
                    'teams' => $teamCount,
                    'officers' => count($uniqueOfficers),
                    'target' => $districtTarget,
                    'completed' => $districtCompleted,
                    'remaining' => $remaining,
                    'percentage' => $percentage,
                    'is_complete' => $isComplete,
                    'avg_score' => $avgScore,
                    'total_evals' => count($districtScores),
                    'pending_evaluators' => $bucket['pending_evaluators'],
                ];
            }

            // Summary stats for districts
            $districtSummary = [
                'total' => count($districtProgress),
                'completed' => count(array_filter($districtProgress, fn($d) => $d['is_complete'])),
                'in_progress' => count(array_filter($districtProgress, fn($d) => !$d['is_complete'] && $d['completed'] > 0)),
                'not_started' => count(array_filter($districtProgress, fn($d) => $d['target'] > 0 && $d['completed'] === 0)),
                'incomplete' => count(array_filter($districtProgress, fn($d) => !$d['is_complete'])),
                'overall_target' => $totalDistrictTarget,
                'overall_completed' => $totalDistrictCompleted,
                'overall_percentage' => $totalDistrictTarget > 0 ? min(100, round(($totalDistrictCompleted / $totalDistrictTarget) * 100, 1)) : 0,
            ];

            // Backward compatibility
            $districtStats = $districtProgress;

            // Recent evaluations
            $recentEvaluations = Evaluation::with(['evaluatorUser', 'evaluatorOfficer', 'evaluateeOfficer'])
                ->where('activity_id', $currentActivity->id)
                ->latest()
                ->take(6)
                ->get();

            // Top Officers (Rankings) - Eager loaded in 1 query
            $topEvals = Evaluation::where('activity_id', $currentActivity->id)
                ->select('evaluatee_officer_id', DB::raw('AVG(average_score) as final_avg'), DB::raw('COUNT(*) as total_reviews'))
                ->groupBy('evaluatee_officer_id')
                ->orderBy('final_avg', 'desc')
                ->take(5)
                ->get();

            $topOfficerIds = $topEvals->pluck('evaluatee_officer_id')->filter()->unique();
            $officersMap = Officer::whereIn('id', $topOfficerIds)->get()->keyBy('id');

            foreach ($topEvals as $top) {
                $off = $officersMap->get($top->evaluatee_officer_id);
                if ($off) {
                    $topOfficers[] = [
                        'officer' => $off,
                        'score' => round($top->final_avg, 2),
                        'reviews' => $top->total_reviews,
                    ];
                }
            }

            // Per-Team Gap (Nilai Tim vs Rekomendasi Organik) & Priority Incomplete Teams
            $evalsByEvaluateeModels = $evaluations->groupBy('evaluatee_officer_id');
            foreach ($teams as $team) {
                $pplIds = $team->members->pluck('ppl_officer_id')->filter()->values();
                $pplCount = $pplIds->count();
                $pmlId = $team->pml_officer_id;

                // Priority incomplete check per team
                $teamTarget = 0;
                $teamDone = 0;
                if ($pplCount > 0) {
                    if ($pmlId) {
                        $teamTarget += $pplCount;
                        foreach ($pplIds as $pid) {
                            if (isset($evalLookup[$pmlId . '_' . $pid . '_pml_to_ppl'])) $teamDone++;
                        }
                    }
                    foreach ($pplIds as $pid) {
                        if ($pmlId) {
                            $teamTarget++;
                            if (isset($evalLookup[$pid . '_' . $pmlId . '_ppl_to_pml'])) $teamDone++;
                        }
                        foreach ($pplIds as $peerId) {
                            if ($peerId == $pid) continue;
                            $teamTarget++;
                            if (isset($evalLookup[$pid . '_' . $peerId . '_ppl_to_ppl'])) $teamDone++;
                        }
                    }
                }
                if ($teamTarget > 0 && $teamDone < $teamTarget) {
                    $priorityTeams[] = [
                        'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                        'district' => $team->district,
                        'pml_name' => $team->pml?->name ?? '-',
                        'completed' => $teamDone,
                        'target' => $teamTarget,
                        'remaining' => $teamTarget - $teamDone,
                        'percentage' => round(($teamDone / $teamTarget) * 100, 1),
                    ];
                }

                // Team gap calculation across all officers in this team (PML + PPLs)
                $memberOfficerIds = $pplIds->when($pmlId, fn($c) => $c->push($pmlId))->unique();
                $teamScoresList = [];
                $organikScoresList = [];
                $teamAnomalyCount = 0;

                foreach ($memberOfficerIds as $oid) {
                    $oEvals = $evalsByEvaluateeModels->get($oid, collect());
                    $tEvals = $oEvals->where('evaluation_type', '!=', 'organik_review');
                    $orgEvals = $oEvals->where('evaluation_type', 'organik_review');

                    $tScore = $tEvals->isNotEmpty() ? $tEvals->avg('average_score') : null;
                    $oScore = $orgEvals->isNotEmpty() ? $orgEvals->avg('average_score') : null;

                    if ($tScore !== null) $teamScoresList[] = $tScore;
                    if ($oScore !== null) $organikScoresList[] = $oScore;
                    if ($tScore !== null && $oScore !== null && abs($oScore - $tScore) >= 10) {
                        $teamAnomalyCount++;
                    }
                }

                if (!empty($teamScoresList) || !empty($organikScoresList)) {
                    $avgT = !empty($teamScoresList) ? round(array_sum($teamScoresList) / count($teamScoresList), 2) : null;
                    $avgO = !empty($organikScoresList) ? round(array_sum($organikScoresList) / count($organikScoresList), 2) : null;
                    $gap = ($avgT !== null && $avgO !== null) ? round($avgO - $avgT, 2) : null;
                    if ($gap !== null || $teamAnomalyCount > 0) {
                        $teamGapStats[] = [
                            'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                            'district' => $team->district,
                            'pml_name' => $team->pml?->name ?? '-',
                            'avg_team' => $avgT,
                            'avg_organik' => $avgO,
                            'gap' => $gap,
                            'abs_gap' => $gap !== null ? abs($gap) : 0,
                            'anomaly_count' => $teamAnomalyCount,
                        ];
                    }
                }
            }

            usort($priorityTeams, fn($a, $b) => $b['remaining'] <=> $a['remaining']);
            $priorityTeams = array_slice($priorityTeams, 0, 6);

            usort($teamGapStats, fn($a, $b) => $b['abs_gap'] <=> $a['abs_gap']);
            $gapAnomalyCount = array_sum(array_column($teamGapStats, 'anomaly_count'));
            $teamGapStats = array_slice($teamGapStats, 0, 6);
        } else {
            $districtProgress = [];
            $districtSummary = [
                'total' => 0,
                'completed' => 0,
                'in_progress' => 0,
                'not_started' => 0,
                'incomplete' => 0,
                'overall_target' => 0,
                'overall_completed' => 0,
                'overall_percentage' => 0,
            ];
        }

        // Cross-activity / multi-year performance trend (1 aggregated SQL query)
        $trendAggs = DB::table('evaluations')
            ->select(
                'activity_id',
                DB::raw('COUNT(*) as eval_count'),
                DB::raw('AVG(average_score) as avg_overall'),
                DB::raw("AVG(CASE WHEN evaluation_type != 'organik_review' THEN average_score END) as avg_team"),
                DB::raw("AVG(CASE WHEN evaluation_type = 'organik_review' THEN average_score END) as avg_organik")
            )
            ->groupBy('activity_id')
            ->get()
            ->keyBy('activity_id');

        $trendActivities = Activity::select(['id', 'name', 'code', 'year', 'start_date'])
            ->orderBy('year', 'asc')
            ->orderBy('start_date', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->filter(fn($a) => isset($trendAggs[$a->id]) && $trendAggs[$a->id]->eval_count > 0)
            ->take(-8);

        foreach ($trendActivities as $act) {
            $agg = $trendAggs[$act->id];
            $activityTrend[] = [
                'label' => ($act->code ?: $act->name) . ' (' . $act->year . ')',
                'name' => $act->name,
                'year' => $act->year,
                'avg_overall' => round((float) $agg->avg_overall, 2),
                'avg_team' => $agg->avg_team !== null ? round((float) $agg->avg_team, 2) : null,
                'avg_organik' => $agg->avg_organik !== null ? round((float) $agg->avg_organik, 2) : null,
            ];
        }

        return view('admin.dashboard', compact(
            'years',
            'selectedYear',
            'activities',
            'selectedActivityId',
            'currentActivity',
            'totalOfficers',
            'totalUsers',
            'totalActivities',
            'totalTeams',
            'totalEvaluations',
            'expectedEvaluations',
            'evaluationProgress',
            'averageScore',
            'criteriaAverages',
            'lowestCriterion',
            'teamGapStats',
            'gapAnomalyCount',
            'priorityTeams',
            'activityTrend',
            'districtStats',
            'districtProgress',
            'districtSummary',
            'recentEvaluations',
            'topOfficers'
        ));
    }
}
