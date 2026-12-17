<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityProcessingOfficer;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MitraDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $officer = $user->officer;

        if (!$officer) {
            // Auto link or create officer profile if missing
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

        // Years and active activities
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

        // Find this officer's roles in current activity:
        // 1. Is officer a PML?
        $pmlTeams = collect();
        // 2. Is officer a PPL?
        $pplMemberships = collect();

        $tasksToEvaluate = [];
        $completedEvaluationsCount = 0;
        $totalTasksCount = 0;

        // Scores received summary
        $scoresReceived = [];
        $organikFeedback = null;
        $teamAverageScore = null;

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

            // Fetch existing evaluations submitted by this user in this activity (keyed by target_type)
            $myEvaluations = Evaluation::where('activity_id', $currentActivity->id)
                ->where('evaluator_user_id', $user->id)
                ->get()
                ->keyBy(fn($e) => $e->evaluatee_officer_id . '_' . $e->evaluation_type);

            // 1. If user is PML: Must evaluate all PPL members in their teams
            foreach ($pmlTeams as $team) {
                foreach ($team->members as $member) {
                    $ppl = $member->ppl;
                    if ($ppl && $ppl->id !== $officer->id) {
                        $eval = $myEvaluations->get($ppl->id . '_pml_to_ppl');
                        $isCompleted = ($eval !== null);

                        $tasksToEvaluate[] = [
                            'target_officer' => $ppl,
                            'target_role' => ($member->member_role ?: 'PPL') === 'Pengolahan' ? 'Petugas Pengolahan' : 'PPL (Petugas Pendata Lapangan)',
                            'relation_type' => 'PML menilai anggota binaan',
                            'evaluation_type' => 'pml_to_ppl',
                            'district' => $team->district,
                            'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                            'is_completed' => $isCompleted,
                            'existing_evaluation' => $eval,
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
                    $eval = $myEvaluations->get($team->pml->id . '_ppl_to_pml');
                    $isCompleted = ($eval !== null);

                    $tasksToEvaluate[] = [
                        'target_officer' => $team->pml,
                        'target_role' => 'PML (Pengawas / Pemeriksa Lapangan)',
                        'relation_type' => 'Anggota tim menilai PML koordinator',
                        'evaluation_type' => 'ppl_to_pml',
                        'district' => $team->district,
                        'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                        'is_completed' => $isCompleted,
                        'existing_evaluation' => $eval,
                    ];
                }

                // B. PPL evaluates peer PPLs in the same team
                foreach ($team->members as $peerMember) {
                    $peerPpl = $peerMember->ppl;
                    if ($peerPpl && $peerPpl->id !== $officer->id) {
                        $eval = $myEvaluations->get($peerPpl->id . '_ppl_to_ppl');
                        $isCompleted = ($eval !== null);

                        $tasksToEvaluate[] = [
                            'target_officer' => $peerPpl,
                            'target_role' => ($peerMember->member_role ?: 'PPL') === 'Pengolahan' ? 'Rekan Pengolahan' : 'Rekan PPL (Peer Review)',
                            'relation_type' => 'Menilai rekan 1 tim',
                            'evaluation_type' => 'ppl_to_ppl',
                            'district' => $team->district,
                            'team_name' => $team->team_name ?: ('Tim ' . $team->district),
                            'is_completed' => $isCompleted,
                            'existing_evaluation' => $eval,
                        ];
                    }
                }
            }

            // 3. If activity has_processing and user is an allocated Petugas Pengolahan (Penilai Eksternal)
            $isExternalProcessing = $currentActivity->has_processing && ActivityProcessingOfficer::where('activity_id', $currentActivity->id)
                ->where('officer_id', $officer->id)
                ->where('role_label', '!=', 'Penanggung Jawab Pengolahan')
                ->exists();

            if ($isExternalProcessing) {
                $allActivityTeams = ActivityTeam::with(['pml', 'members.ppl'])
                    ->where('activity_id', $currentActivity->id)
                    ->get();

                foreach ($allActivityTeams as $actTeam) {
                    $tName = $actTeam->team_name ?: ('Tim ' . $actTeam->district);
                    if ($actTeam->pml && $actTeam->pml->id !== $officer->id) {
                        $eval = $myEvaluations->get($actTeam->pml->id . '_pengolahan_to_lapangan');
                        $tasksToEvaluate[] = [
                            'target_officer' => $actTeam->pml,
                            'target_role' => 'PML (Penilaian Kualitas Data Pengolahan)',
                            'relation_type' => 'Penilai Eksternal Pengolahan → Kualitas & Ketelitian Data',
                            'evaluation_type' => 'pengolahan_to_lapangan',
                            'district' => $actTeam->district,
                            'team_name' => $tName,
                            'is_completed' => ($eval !== null),
                            'existing_evaluation' => $eval,
                        ];
                    }
                    foreach ($actTeam->members as $m) {
                        $fieldOff = $m->ppl;
                        if ($fieldOff && $fieldOff->id !== $officer->id) {
                            $eval = $myEvaluations->get($fieldOff->id . '_pengolahan_to_lapangan');
                            $tasksToEvaluate[] = [
                                'target_officer' => $fieldOff,
                                'target_role' => ($m->member_role ?: 'PPL') . ' (Penilaian Kualitas Data Pengolahan)',
                                'relation_type' => 'Penilai Eksternal Pengolahan → Kualitas & Ketelitian Data',
                                'evaluation_type' => 'pengolahan_to_lapangan',
                                'district' => $actTeam->district,
                                'team_name' => $tName,
                                'is_completed' => ($eval !== null),
                                'existing_evaluation' => $eval,
                            ];
                        }
                    }
                }
            }

            // 4. If activity has_processing and user is a Penanggung Jawab Pengolahan (Supervisor)
            $isPjPengolahan = $currentActivity->has_processing && (
                (int) $currentActivity->processing_supervisor_officer_id === (int) $officer->id
                || ActivityProcessingOfficer::where('activity_id', $currentActivity->id)
                    ->where('officer_id', $officer->id)
                    ->where('role_label', 'Penanggung Jawab Pengolahan')
                    ->exists()
            );

            if ($isPjPengolahan) {
                $allocatedProcessing = ActivityProcessingOfficer::with('officer')
                    ->where('activity_id', $currentActivity->id)
                    ->where('role_label', '!=', 'Penanggung Jawab Pengolahan')
                    ->get();

                foreach ($allocatedProcessing as $po) {
                    $procOff = $po->officer;
                    if ($procOff && $procOff->id !== $officer->id) {
                        $eval = $myEvaluations->get($procOff->id . '_pj_to_pengolahan');
                        $tasksToEvaluate[] = [
                            'target_officer' => $procOff,
                            'target_role' => 'Petugas Pengolahan',
                            'relation_type' => 'Penanggung Jawab Pengolahan → Menilai Petugas Pengolahan',
                            'evaluation_type' => 'pj_to_pengolahan',
                            'district' => 'Kantor BPS (Tim Pengolahan)',
                            'team_name' => 'Tim Pengolahan',
                            'is_completed' => ($eval !== null),
                            'existing_evaluation' => $eval,
                        ];
                    }
                }
            }

            // Deduplicate tasks by target officer ID & evaluation type
            $uniqueTasks = [];
            foreach ($tasksToEvaluate as $task) {
                $uniqueKey = $task['target_officer']->id . '_' . $task['evaluation_type'];
                $uniqueTasks[$uniqueKey] = $task;
            }
            $tasksToEvaluate = array_values($uniqueTasks);
            $totalTasksCount = count($tasksToEvaluate);
            $completedEvaluationsCount = count(array_filter($tasksToEvaluate, fn($t) => $t['is_completed']));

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

        return view('mitra.dashboard', compact(
            'officer',
            'years',
            'selectedYear',
            'activities',
            'selectedActivityId',
            'currentActivity',
            'tasksToEvaluate',
            'completedEvaluationsCount',
            'totalTasksCount',
            'progressPercentage',
            'teamAverageScore',
            'organikFeedback'
        ));
    }
}
