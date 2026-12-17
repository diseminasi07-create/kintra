<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminEvaluationController extends Controller
{
    /**
     * Admin Dashboard Summary
     */
    public function dashboard(): JsonResponse
    {
        $activitiesCount = Activity::count();
        $officersCount = Officer::count();
        $organikCount = User::whereIn('role', ['admin', 'organik'])->count();
        $evaluationsCount = Evaluation::count();
        $blacklistedCount = Officer::where('is_blacklisted', true)->count();
        $recommendedCount = Officer::where('is_recommended', true)->count();

        $recentActivities = Activity::orderBy('created_at', 'desc')->take(5)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'activities_count' => $activitiesCount,
                'officers_count' => $officersCount,
                'organik_count' => $organikCount,
                'evaluations_count' => $evaluationsCount,
                'blacklisted_count' => $blacklistedCount,
                'recommended_count' => $recommendedCount,
                'recent_activities' => $recentActivities,
            ],
        ]);
    }

    /**
     * Get list of organic staff (BPS)
     */
    public function organicStaff(Request $request): JsonResponse
    {
        $search = $request->input('search');
        $query = User::whereIn('role', ['admin', 'organik'])->orderBy('name', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        $staffs = $query->get(['id', 'name', 'nip', 'email', 'position', 'phone', 'role']);

        return response()->json([
            'success' => true,
            'data' => $staffs,
        ]);
    }

    /**
     * Get Mitras assigned to an activity for organic evaluation
     */
    public function mitrasByActivity(Activity $activity, Request $request): JsonResponse
    {
        $pmlOfficerIds = ActivityTeam::where('activity_id', $activity->id)->pluck('pml_officer_id')->filter()->unique();
        $pplOfficerIds = ActivityTeamMember::whereHas('team', function ($q) use ($activity) {
            $q->where('activity_id', $activity->id);
        })->pluck('ppl_officer_id')->filter()->unique();

        $allOfficerIds = $pmlOfficerIds->merge($pplOfficerIds)->unique();

        // Get unique districts for this activity
        $districts = Officer::whereIn('id', $allOfficerIds)
            ->whereNotNull('district')
            ->where('district', '!=', '')
            ->distinct()
            ->orderBy('district', 'asc')
            ->pluck('district');

        $query = Officer::whereIn('id', $allOfficerIds);

        if ($request->input('district')) {
            $query->where('district', $request->input('district'));
        }

        if ($request->input('role') === 'PML') {
            $query->whereIn('id', $pmlOfficerIds);
        } elseif ($request->input('role') === 'PPL') {
            $query->whereIn('id', $pplOfficerIds);
        }

        if ($request->input('flag') === 'rekomendasi') {
            $query->where('is_recommended', true);
        } elseif ($request->input('flag') === 'blacklist') {
            $query->where('is_blacklisted', true);
        }

        if ($request->input('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('sobat_id', 'like', "%{$s}%")
                  ->orWhere('district', 'like', "%{$s}%");
            });
        }

        $officers = $query->orderBy('name', 'asc')->get();

        $myEvaluations = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', Auth::id())
            ->where('evaluation_type', 'organik_review')
            ->pluck('average_score', 'evaluatee_officer_id');

        $data = $officers->map(function ($officer) use ($myEvaluations, $pmlOfficerIds, $pplOfficerIds) {
            $isPml = $pmlOfficerIds->contains($officer->id);
            $isPpl = $pplOfficerIds->contains($officer->id);
            $roleStr = ($isPml && $isPpl) ? 'PML & PPL' : ($isPml ? 'PML' : 'PPL');

            return [
                'id' => $officer->id,
                'name' => $officer->name,
                'sobat_id' => $officer->sobat_id,
                'email' => $officer->email,
                'district' => $officer->district,
                'village' => $officer->village,
                'role_in_activity' => $roleStr,
                'is_blacklisted' => (bool)$officer->is_blacklisted,
                'blacklist_reason' => $officer->blacklist_reason,
                'is_recommended' => (bool)$officer->is_recommended,
                'recommendation_reason' => $officer->recommendation_reason,
                'my_score' => $myEvaluations[$officer->id] ?? null,
                'has_evaluated_by_me' => isset($myEvaluations[$officer->id]),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'activity' => $activity,
                'districts' => $districts,
                'mitras' => $data,
            ],
        ]);
    }

    /**
     * Get recap matrix and officer performance rankings for an activity
     */
    public function recap(Activity $activity): JsonResponse
    {
        $pmlOfficerIds = ActivityTeam::where('activity_id', $activity->id)->pluck('pml_officer_id')->filter()->unique()->toArray();
        $pplOfficerIds = ActivityTeamMember::whereHas('team', function ($q) use ($activity) {
            $q->where('activity_id', $activity->id);
        })->pluck('ppl_officer_id')->filter()->unique()->toArray();


        $allOfficerIds = array_unique(array_merge($pmlOfficerIds, $pplOfficerIds));
        $officers = Officer::whereIn('id', $allOfficerIds)->get();

        $evaluations = Evaluation::where('activity_id', $activity->id)->get();

        $teamWeight = $activity->team_weight / 100.0;
        $organikWeight = $activity->organik_weight / 100.0;

        $results = [];

        foreach ($officers as $officer) {
            $isPml = in_array($officer->id, $pmlOfficerIds);
            $isPpl = in_array($officer->id, $pplOfficerIds);
            $roleStr = ($isPml && $isPpl) ? 'PML & PPL' : ($isPml ? 'PML' : 'PPL');

            $officerEvals = $evaluations->where('evaluatee_officer_id', $officer->id);
            $teamEvals = $officerEvals->where('evaluation_type', '!=', 'organik_review');
            $organikEval = $officerEvals->firstWhere('evaluation_type', 'organik_review');

            $teamScore = $teamEvals->isNotEmpty() ? round($teamEvals->avg('average_score'), 2) : null;
            $organikScore = $organikEval ? (float)$organikEval->average_score : null;

            $finalScore = null;
            if ($teamScore !== null && $organikScore !== null) {
                $finalScore = round(($teamScore * $teamWeight) + ($organikScore * $organikWeight), 2);
            } elseif ($teamScore !== null) {
                $finalScore = $teamScore;
            } elseif ($organikScore !== null) {
                $finalScore = $organikScore;
            }

            $results[] = [
                'officer_id' => $officer->id,
                'officer_name' => $officer->name,
                'sobat_id' => $officer->sobat_id,
                'officer_phone' => $officer->phone,
                'district' => $officer->district,
                'village' => $officer->village,
                'role' => $roleStr,
                'team_evaluations_count' => $teamEvals->count(),
                'team_score' => $teamScore,
                'organik_score' => $organikScore,
                'final_score' => $finalScore,
                'is_blacklisted' => (bool)$officer->is_blacklisted,
                'blacklist_reason' => $officer->blacklist_reason,
                'is_recommended' => (bool)$officer->is_recommended,
                'recommendation_reason' => $officer->recommendation_reason,
                'has_organik_reviewed' => ($organikEval !== null),
                'flag_type' => $organikEval ? $organikEval->flag_type : ($officer->is_blacklisted ? 'blacklist' : ($officer->is_recommended ? 'rekomendasi_baik' : 'netral')),
            ];
        }

        usort($results, function ($a, $b) {
            return ($b['final_score'] ?? 0) <=> ($a['final_score'] ?? 0);
        });

        $rank = 1;
        foreach ($results as &$item) {
            $item['rank'] = $item['final_score'] !== null ? $rank++ : '-';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'activity' => $activity,
                'recap' => $results,
            ],
        ]);
    }

    /**
     * Get Organik Review Form for an officer
     */
    public function getOrganikEvaluation(Activity $activity, Officer $officer): JsonResponse
    {
        $existingEval = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', Auth::id())
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', 'organik_review')
            ->first();

        $otherOrganikEvaluations = Evaluation::with('evaluatorUser:id,name,nip,position')
            ->where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', 'organik_review')
            ->where('evaluator_user_id', '!=', Auth::id())
            ->get();

        $isPml = $officer->pmlTeams()->where('activity_id', $activity->id)->exists();
        $isPpl = $officer->pplTeamMemberships()->whereHas('team', function ($q) use ($activity) {
            $q->where('activity_id', $activity->id);
        })->exists();

        $roleInActivity = $isPml ? 'PML' : ($isPpl ? 'PPL' : 'Petugas Lapangan');

        $teamEvaluations = Evaluation::where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', '!=', 'organik_review')
            ->get(['id', 'c1_score', 'c2_score', 'c3_score', 'c4_score', 'c5_score', 'average_score', 'comments', 'evaluation_type']);

        $criteriaInfo = Evaluation::getCriteriaInfo();

        return response()->json([
            'success' => true,
            'data' => [
                'activity' => $activity,
                'officer' => $officer,
                'role_in_activity' => $roleInActivity,
                'criteria' => $criteriaInfo,
                'existing_evaluation' => $existingEval ? [
                    'c1_score' => (float)$existingEval->c1_score,
                    'c2_score' => (float)$existingEval->c2_score,
                    'c3_score' => (float)$existingEval->c3_score,
                    'c4_score' => (float)$existingEval->c4_score,
                    'c5_score' => (float)$existingEval->c5_score,
                    'average_score' => (float)$existingEval->average_score,
                    'comments' => $existingEval->comments,
                    'flag_type' => $existingEval->flag_type ?? 'netral',
                    'is_recommended' => (bool)$existingEval->is_recommended,
                    'recommendation_reason' => $existingEval->recommendation_reason,
                    'is_blacklist_recommendation' => (bool)$existingEval->is_blacklist_recommendation,
                    'blacklist_reason' => $existingEval->blacklist_reason,
                ] : null,
                'other_organik_evaluations' => $otherOrganikEvaluations,
                'team_evaluations' => $teamEvaluations,
            ],
        ]);
    }

    /**
     * Submit Organik Review with Flag (Rekomendasi Baik, Blacklist, Netral)
     */
    public function storeOrganikEvaluation(Request $request, Activity $activity, Officer $officer): JsonResponse
    {
        $validated = $request->validate([
            'c1_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c2_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c3_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c4_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c5_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'comments' => ['required', 'string', 'min:5', 'max:2000'],
            'flag_type' => ['required', 'in:netral,rekomendasi_baik,blacklist'],
            'reason_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $averageScore = round((
            $validated['c1_score'] +
            $validated['c2_score'] +
            $validated['c3_score'] +
            $validated['c4_score'] +
            $validated['c5_score']
        ) / 5, 2);

        $flagType = $validated['flag_type'];
        $reasonNote = $validated['reason_note'] ?? $validated['comments'];
        $isBlacklist = ($flagType === 'blacklist');
        $isRecommended = ($flagType === 'rekomendasi_baik');

        $evaluation = Evaluation::updateOrCreate(
            [
                'activity_id' => $activity->id,
                'evaluator_user_id' => Auth::id(),
                'evaluatee_officer_id' => $officer->id,
                'evaluation_type' => 'organik_review',
            ],
            [
                'evaluator_officer_id' => null,
                'c1_score' => $validated['c1_score'],
                'c2_score' => $validated['c2_score'],
                'c3_score' => $validated['c3_score'],
                'c4_score' => $validated['c4_score'],
                'c5_score' => $validated['c5_score'],
                'average_score' => $averageScore,
                'comments' => $validated['comments'],
                'flag_type' => $flagType,
                'is_recommended' => $isRecommended,
                'recommendation_reason' => $isRecommended ? $reasonNote : null,
                'is_blacklist_recommendation' => $isBlacklist,
                'blacklist_reason' => $isBlacklist ? $reasonNote : null,
            ]
        );

        if ($isBlacklist) {
            $officer->update([
                'is_blacklisted' => true,
                'blacklist_reason' => $reasonNote ?: ("Rekomendasi Blacklist pada kegiatan {$activity->name}: " . $validated['comments']),
                'is_recommended' => false,
                'recommendation_reason' => null,
            ]);
        } elseif ($isRecommended) {
            $officer->update([
                'is_recommended' => true,
                'recommendation_reason' => $reasonNote ?: ("Direkomendasikan sebagai Mitra Terbaik pada kegiatan {$activity->name}: " . $validated['comments']),
                'is_blacklisted' => false,
                'blacklist_reason' => null,
            ]);
        } else {
            $officer->update([
                'is_recommended' => false,
                'recommendation_reason' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Penilaian Organik untuk {$officer->name} berhasil disimpan.",
            'data' => [
                'evaluation' => $evaluation,
                'average_score' => $averageScore,
                'flag_type' => $flagType,
            ],
        ]);
    }
}

