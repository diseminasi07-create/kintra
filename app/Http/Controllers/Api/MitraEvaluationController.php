<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MitraEvaluationController extends Controller
{
    /**
     * Get Mitra Dashboard with all pending and completed evaluation tasks
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = Auth::user();
        $officer = $user->officer;

        if (!$officer) {
            $officer = Officer::firstOrCreate(
                ['email' => $user->email],
                [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'district' => $user->district,
                    'village' => $user->village,
                ]
            );
        }

        $years = Activity::select('year')->distinct()->orderBy('year', 'desc')->pluck('year')->toArray();
        if (empty($years)) {
            $years = [(int)date('Y')];
        }

        $selectedYear = (int)$request->input('year', $years[0]);
        $activities = Activity::where('year', $selectedYear)->orderBy('created_at', 'desc')->get();

        $selectedActivityId = $request->input('activity_id');
        $currentActivity = null;

        if ($selectedActivityId) {
            $currentActivity = $activities->firstWhere('id', (int)$selectedActivityId);
        }

        if (!$currentActivity && $activities->isNotEmpty()) {
            $currentActivity = $activities->firstWhere('is_active', true) ?? $activities->first();
        }

        $tasksToEvaluate = [];
        $completedEvaluationsCount = 0;
        $totalTasksCount = 0;
        $teamAverageScore = null;
        $organikFeedback = null;

        if ($currentActivity && $officer) {
            // PML assignments in current activity
            $pmlTeams = ActivityTeam::with(['members.ppl'])
                ->where('activity_id', $currentActivity->id)
                ->where('pml_officer_id', $officer->id)
                ->get();

            // PPL assignments in current activity
            $pplMemberships = ActivityTeamMember::with(['team.pml', 'team.members.ppl'])
                ->whereHas('team', function ($q) use ($currentActivity) {
                    $q->where('activity_id', $currentActivity->id);
                })
                ->where('ppl_officer_id', $officer->id)
                ->get();

            // Fetch existing evaluations submitted by this user in this activity
            $myEvaluations = Evaluation::where('activity_id', $currentActivity->id)
                ->where('evaluator_user_id', $user->id)
                ->get()
                ->keyBy('evaluatee_officer_id');

            // 1. If user is PML: Must evaluate all PPL members in their teams
            foreach ($pmlTeams as $team) {
                foreach ($team->members as $member) {
                    $ppl = $member->ppl;
                    if ($ppl && $ppl->id !== $officer->id) {
                        $eval = $myEvaluations->get($ppl->id);
                        $isCompleted = ($eval !== null);
                        if ($isCompleted) $completedEvaluationsCount++;
                        $totalTasksCount++;

                        $tasksToEvaluate[] = [
                            'target_officer_id' => $ppl->id,
                            'target_officer_name' => $ppl->name,
                            'target_officer_phone' => $ppl->phone,
                            'target_role' => 'PPL (Petugas Pendata Lapangan)',
                            'relation_type' => 'PML menilai PPL binaan',
                            'evaluation_type' => 'pml_to_ppl',
                            'district' => $team->district,
                            'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                            'is_completed' => $isCompleted,
                            'average_score' => $eval ? (float)$eval->average_score : null,
                            'comments' => $eval ? $eval->comments : null,
                            'updated_at' => $eval ? $eval->updated_at->toIso8601String() : null,
                        ];
                    }
                }
            }

            // 2. If user is PPL:
            foreach ($pplMemberships as $membership) {
                $team = $membership->team;
                if (!$team) continue;

                // A. PPL evaluates their PML supervisor
                if ($team->pml && $team->pml->id !== $officer->id) {
                    $eval = $myEvaluations->get($team->pml->id);
                    $isCompleted = ($eval !== null);
                    if ($isCompleted) $completedEvaluationsCount++;
                    $totalTasksCount++;

                    $tasksToEvaluate[] = [
                        'target_officer_id' => $team->pml->id,
                        'target_officer_name' => $team->pml->name,
                        'target_officer_phone' => $team->pml->phone,
                        'target_role' => 'PML (Pengawas / Pemeriksa Lapangan)',
                        'relation_type' => 'PPL menilai PML koordinator',
                        'evaluation_type' => 'ppl_to_pml',
                        'district' => $team->district,
                        'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                        'is_completed' => $isCompleted,
                        'average_score' => $eval ? (float)$eval->average_score : null,
                        'comments' => $eval ? $eval->comments : null,
                        'updated_at' => $eval ? $eval->updated_at->toIso8601String() : null,
                    ];
                }

                // B. PPL evaluates peer PPLs in the same team
                foreach ($team->members as $peerMember) {
                    $peerPpl = $peerMember->ppl;
                    if ($peerPpl && $peerPpl->id !== $officer->id) {
                        $eval = $myEvaluations->get($peerPpl->id);
                        $isCompleted = ($eval !== null);
                        if ($isCompleted) $completedEvaluationsCount++;
                        $totalTasksCount++;

                        $tasksToEvaluate[] = [
                            'target_officer_id' => $peerPpl->id,
                            'target_officer_name' => $peerPpl->name,
                            'target_officer_phone' => $peerPpl->phone,
                            'target_role' => 'Rekan PPL (Peer Review)',
                            'relation_type' => 'PPL menilai rekan 1 tim',
                            'evaluation_type' => 'ppl_to_ppl',
                            'district' => $team->district,
                            'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                            'is_completed' => $isCompleted,
                            'average_score' => $eval ? (float)$eval->average_score : null,
                            'comments' => $eval ? $eval->comments : null,
                            'updated_at' => $eval ? $eval->updated_at->toIso8601String() : null,
                        ];
                    }
                }
            }

            // Deduplicate tasks
            $uniqueTasks = [];
            foreach ($tasksToEvaluate as $task) {
                $uniqueKey = $task['target_officer_id'] . '_' . $task['evaluation_type'];
                $uniqueTasks[$uniqueKey] = $task;
            }
            $tasksToEvaluate = array_values($uniqueTasks);

            // Scores received by this officer
            $receivedEvals = Evaluation::where('activity_id', $currentActivity->id)
                ->where('evaluatee_officer_id', $officer->id)
                ->get();

            $teamReceived = $receivedEvals->where('evaluation_type', '!=', 'organik_review');
            if ($teamReceived->isNotEmpty()) {
                $teamAverageScore = round($teamReceived->avg('average_score'), 2);
            }

            $organikFeedback = $receivedEvals->firstWhere('evaluation_type', 'organik_review');
        }

        $progressPercentage = ($totalTasksCount > 0) ? round(($completedEvaluationsCount / $totalTasksCount) * 100) : 100;

        return response()->json([
            'success' => true,
            'data' => [
                'officer' => $officer,
                'years' => $years,
                'selected_year' => $selectedYear,
                'activities' => $activities,
                'current_activity' => $currentActivity,
                'tasks' => $tasksToEvaluate,
                'completed_count' => $completedEvaluationsCount,
                'total_count' => $totalTasksCount,
                'progress_percentage' => $progressPercentage,
                'team_average_score' => $teamAverageScore,
                'has_organik_feedback' => ($organikFeedback !== null),
            ],
        ]);
    }

    /**
     * Get evaluation form details with rubrics and existing evaluation values
     */
    public function getEvaluationDetail(Activity $activity, Officer $targetOfficer, string $evaluationType): JsonResponse
    {
        $user = Auth::user();
        $myOfficer = $user->officer;

        if (!$myOfficer || $myOfficer->id === $targetOfficer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menilai diri sendiri.',
            ], 422);
        }

        if (!in_array($evaluationType, ['pml_to_ppl', 'ppl_to_pml', 'ppl_to_ppl'])) {
            return response()->json([
                'success' => false,
                'message' => 'Tipe penilaian tidak valid.',
            ], 422);
        }

        $existingEval = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', $user->id)
            ->where('evaluatee_officer_id', $targetOfficer->id)
            ->where('evaluation_type', $evaluationType)
            ->first();

        $criteriaInfo = Evaluation::getCriteriaInfo();
        $targetRoleType = ($evaluationType === 'ppl_to_pml') ? 'pml' : 'ppl';

        return response()->json([
            'success' => true,
            'data' => [
                'activity' => $activity,
                'target_officer' => $targetOfficer,
                'evaluation_type' => $evaluationType,
                'target_role_type' => $targetRoleType,
                'criteria' => $criteriaInfo,
                'existing_evaluation' => $existingEval ? [
                    'id' => $existingEval->id,
                    'c1_score' => (float)$existingEval->c1_score,
                    'c2_score' => (float)$existingEval->c2_score,
                    'c3_score' => (float)$existingEval->c3_score,
                    'c4_score' => (float)$existingEval->c4_score,
                    'c5_score' => (float)$existingEval->c5_score,
                    'average_score' => (float)$existingEval->average_score,
                    'comments' => $existingEval->comments,
                    'updated_at' => $existingEval->updated_at->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    /**
     * Save evaluation scores
     */
    public function storeEvaluation(Request $request, Activity $activity, Officer $targetOfficer, string $evaluationType): JsonResponse
    {
        $user = Auth::user();
        $myOfficer = $user->officer;

        if (!$myOfficer || $myOfficer->id === $targetOfficer->id) {
            return response()->json([
                'success' => false,
                'message' => 'Operasi tidak diperbolehkan.',
            ], 422);
        }

        $validated = $request->validate([
            'c1_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c2_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c3_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c4_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c5_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'comments' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'c1_score.required' => 'Nilai Kualitas dan Akurasi Data wajib diisi.',
            'c1_score.min' => 'Nilai kriteria 1 minimal 70.',
            'c1_score.max' => 'Nilai kriteria 1 maksimal 100.',
            'c2_score.required' => 'Nilai Ketepatan Waktu dan Target wajib diisi.',
            'c2_score.min' => 'Nilai kriteria 2 minimal 70.',
            'c2_score.max' => 'Nilai kriteria 2 maksimal 100.',
            'c3_score.required' => 'Nilai Kepatuhan SOP wajib diisi.',
            'c3_score.min' => 'Nilai kriteria 3 minimal 70.',
            'c3_score.max' => 'Nilai kriteria 3 maksimal 100.',
            'c4_score.required' => 'Nilai Sikap Kerja dan Etika wajib diisi.',
            'c4_score.min' => 'Nilai kriteria 4 minimal 70.',
            'c4_score.max' => 'Nilai kriteria 4 maksimal 100.',
            'c5_score.required' => 'Nilai Keaktifan Koordinasi wajib diisi.',
            'c5_score.min' => 'Nilai kriteria 5 minimal 70.',
            'c5_score.max' => 'Nilai kriteria 5 maksimal 100.',
            'comments.required' => 'Alasan atau komentar penilaian wajib diisi.',
            'comments.min' => 'Komentar minimal 5 karakter.',
        ]);

        $averageScore = round((
            $validated['c1_score'] +
            $validated['c2_score'] +
            $validated['c3_score'] +
            $validated['c4_score'] +
            $validated['c5_score']
        ) / 5, 2);

        $evaluation = Evaluation::updateOrCreate(
            [
                'activity_id' => $activity->id,
                'evaluator_user_id' => $user->id,
                'evaluatee_officer_id' => $targetOfficer->id,
                'evaluation_type' => $evaluationType,
            ],
            [
                'evaluator_officer_id' => $myOfficer->id,
                'c1_score' => $validated['c1_score'],
                'c2_score' => $validated['c2_score'],
                'c3_score' => $validated['c3_score'],
                'c4_score' => $validated['c4_score'],
                'c5_score' => $validated['c5_score'],
                'average_score' => $averageScore,
                'comments' => $validated['comments'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Penilaian untuk {$targetOfficer->name} berhasil disimpan (Nilai Rata-rata: {$averageScore}).",
            'data' => [
                'evaluation' => $evaluation,
                'average_score' => $averageScore,
            ],
        ]);
    }

    /**
     * Get scores received by the authenticated officer
     */
    public function myScores(Request $request): JsonResponse
    {
        $user = Auth::user();
        $officer = $user->officer;

        $years = Activity::select('year')->distinct()->orderBy('year', 'desc')->pluck('year')->toArray();
        if (empty($years)) {
            $years = [(int)date('Y')];
        }

        $selectedYear = (int)$request->input('year', $years[0]);
        $activities = Activity::where('year', $selectedYear)->orderBy('created_at', 'desc')->get();

        $selectedActivityId = $request->input('activity_id');
        $currentActivity = null;

        if ($selectedActivityId) {
            $currentActivity = $activities->firstWhere('id', (int)$selectedActivityId);
        }

        if (!$currentActivity && $activities->isNotEmpty()) {
            $currentActivity = $activities->firstWhere('is_active', true) ?? $activities->first();
        }

        $teamEvaluations = collect();
        $organikEvaluations = collect();
        $criteriaAverages = ['c1' => 0, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 0];
        $teamAverageScore = null;
        $organikAverageScore = null;
        $finalCompositeScore = null;

        if ($currentActivity && $officer) {
            $allEvals = Evaluation::where('activity_id', $currentActivity->id)
                ->where('evaluatee_officer_id', $officer->id)
                ->get();

            $teamEvaluations = $allEvals->where('evaluation_type', '!=', 'organik_review');
            $organikEvaluations = $allEvals->where('evaluation_type', 'organik_review');

            if ($teamEvaluations->isNotEmpty()) {
                $teamAverageScore = round($teamEvaluations->avg('average_score'), 2);
                $criteriaAverages['c1'] = round($teamEvaluations->avg('c1_score'), 2);
                $criteriaAverages['c2'] = round($teamEvaluations->avg('c2_score'), 2);
                $criteriaAverages['c3'] = round($teamEvaluations->avg('c3_score'), 2);
                $criteriaAverages['c4'] = round($teamEvaluations->avg('c4_score'), 2);
                $criteriaAverages['c5'] = round($teamEvaluations->avg('c5_score'), 2);
            }

            if ($organikEvaluations->isNotEmpty()) {
                $organikAverageScore = round($organikEvaluations->avg('average_score'), 2);
            }

            $teamWeight = $currentActivity->team_weight / 100.0;
            $organikWeight = $currentActivity->organik_weight / 100.0;

            if ($teamAverageScore !== null && $organikAverageScore !== null) {
                $finalCompositeScore = round(($teamAverageScore * $teamWeight) + ($organikAverageScore * $organikWeight), 2);
            } elseif ($teamAverageScore !== null) {
                $finalCompositeScore = $teamAverageScore;
            } elseif ($organikAverageScore !== null) {
                $finalCompositeScore = $organikAverageScore;
            }
        }

        $isPublished = $currentActivity ? (bool)$currentActivity->show_scores_to_mitra : false;
        $criteriaInfo = Evaluation::getCriteriaInfo();

        return response()->json([
            'success' => true,
            'data' => [
                'officer' => $officer,
                'years' => $years,
                'selected_year' => $selectedYear,
                'activities' => $activities,
                'current_activity' => $currentActivity,
                'is_published' => $isPublished,
                'criteria_averages' => $criteriaAverages,
                'team_average_score' => $teamAverageScore,
                'organik_average_score' => $organikAverageScore,
                'final_composite_score' => $finalCompositeScore,
                'team_evaluations_count' => $teamEvaluations->count(),
                'organik_evaluations_count' => $organikEvaluations->count(),
                'criteria_info' => $criteriaInfo,
            ],
        ]);
    }
}
