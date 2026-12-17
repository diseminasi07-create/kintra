<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityProcessingOfficer;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MitraEvaluationController extends Controller
{
    public function create(Request $request, Activity $activity, Officer $targetOfficer, string $evaluationType)
    {
        $user = Auth::user();
        $myOfficer = $user->officer;

        if (!$myOfficer) {
            return redirect()->route('mitra.dashboard')->with('error', 'Biodata petugas Anda belum terdaftar.');
        }

        if ($myOfficer->id === $targetOfficer->id) {
            return redirect()->route('mitra.dashboard')->with('error', 'Anda tidak dapat menilai diri sendiri.');
        }

        // Validate allowed evaluation types
        if (!in_array($evaluationType, ['pml_to_ppl', 'ppl_to_pml', 'ppl_to_ppl', 'pengolahan_to_lapangan', 'pj_to_pengolahan'])) {
            return redirect()->route('mitra.dashboard')->with('error', 'Tipe penilaian tidak valid.');
        }

        if ($evaluationType === 'pengolahan_to_lapangan') {
            $isAllowed = $activity->has_processing && ActivityProcessingOfficer::where('activity_id', $activity->id)
                ->where('officer_id', $myOfficer->id)
                ->exists();
            if (!$isAllowed) {
                return redirect()->route('mitra.dashboard')->with('error', 'Anda tidak dialokasikan sebagai Petugas Pengolahan (Penilai Eksternal) pada kegiatan ini.');
            }
        }

        if ($evaluationType === 'pj_to_pengolahan') {
            $isPj = $activity->has_processing && (
                (int) $activity->processing_supervisor_officer_id === (int) $myOfficer->id
                || ActivityProcessingOfficer::where('activity_id', $activity->id)
                    ->where('officer_id', $myOfficer->id)
                    ->where('role_label', 'Penanggung Jawab Pengolahan')
                    ->exists()
            );
            if (!$isPj) {
                return redirect()->route('mitra.dashboard')->with('error', 'Anda bukan Penanggung Jawab Pengolahan pada kegiatan ini.');
            }
        }

        // Fetch existing evaluation if already saved
        if (!in_array($evaluationType, ['pml_to_ppl', 'ppl_to_pml', 'ppl_to_ppl', 'pengolahan_to_lapangan', 'pj_to_pengolahan'])) {
            return redirect()->route('mitra.dashboard')->with('error', 'Tipe penilaian tidak valid.');
        }

        if ($evaluationType === 'pengolahan_to_lapangan') {
            $isAllowed = $activity->has_processing && ActivityProcessingOfficer::where('activity_id', $activity->id)
                ->where('officer_id', $myOfficer->id)
                ->exists();
            if (!$isAllowed) {
                return redirect()->route('mitra.dashboard')->with('error', 'Operasi tidak diperbolehkan.');
            }
        }

        if ($evaluationType === 'pj_to_pengolahan') {
            $isPj = $activity->has_processing && (
                (int) $activity->processing_supervisor_officer_id === (int) $myOfficer->id
                || ActivityProcessingOfficer::where('activity_id', $activity->id)
                    ->where('officer_id', $myOfficer->id)
                    ->where('role_label', 'Penanggung Jawab Pengolahan')
                    ->exists()
            );
            if (!$isPj) {
                return redirect()->route('mitra.dashboard')->with('error', 'Operasi tidak diperbolehkan.');
            }
        }

        $existingEval = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', $user->id)
            ->where('evaluatee_officer_id', $targetOfficer->id)
            ->where('evaluation_type', $evaluationType)
            ->first();

        $criteriaInfo = Evaluation::getCriteriaInfo();
        $quickTags = Evaluation::getQuickTags();

        // Determine rubric target role: PML, Pengolahan, or PPL
        $isTargetPengolahan = $targetOfficer->pplTeamMemberships()
            ->whereHas('team', fn($q) => $q->where('activity_id', $activity->id))
            ->where('member_role', 'Pengolahan')
            ->exists();
        $targetRoleType = ($evaluationType === 'ppl_to_pml') ? 'pml' : (in_array($evaluationType, ['pengolahan_to_lapangan', 'pj_to_pengolahan']) || $isTargetPengolahan ? 'pengolahan' : 'ppl');

        return view('mitra.evaluations.form', compact(
            'activity',
            'myOfficer',
            'targetOfficer',
            'evaluationType',
            'targetRoleType',
            'existingEval',
            'criteriaInfo',
            'quickTags'
        ));
    }

    public function store(Request $request, Activity $activity, Officer $targetOfficer, string $evaluationType)
    {
        $user = Auth::user();
        $myOfficer = $user->officer;

        if (!$myOfficer || $myOfficer->id === $targetOfficer->id) {
            return redirect()->route('mitra.dashboard')->with('error', 'Operasi tidak diperbolehkan.');
        }

        if (!in_array($evaluationType, ['pml_to_ppl', 'ppl_to_pml', 'ppl_to_ppl', 'pengolahan_to_lapangan', 'pj_to_pengolahan'])) {
            return redirect()->route('mitra.dashboard')->with('error', 'Tipe penilaian tidak valid.');
        }

        if ($evaluationType === 'pengolahan_to_lapangan') {
            $isAllowed = $activity->has_processing && ActivityProcessingOfficer::where('activity_id', $activity->id)
                ->where('officer_id', $myOfficer->id)
                ->exists();
            if (!$isAllowed) {
                return redirect()->route('mitra.dashboard')->with('error', 'Operasi tidak diperbolehkan.');
            }
        }

        if ($evaluationType === 'pj_to_pengolahan') {
            $isPj = $activity->has_processing && (
                (int) $activity->processing_supervisor_officer_id === (int) $myOfficer->id
                || ActivityProcessingOfficer::where('activity_id', $activity->id)
                    ->where('officer_id', $myOfficer->id)
                    ->where('role_label', 'Penanggung Jawab Pengolahan')
                    ->exists()
            );
            if (!$isPj) {
                return redirect()->route('mitra.dashboard')->with('error', 'Operasi tidak diperbolehkan.');
            }
        }

        $existingEval = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', $user->id)
            ->where('evaluatee_officer_id', $targetOfficer->id)
            ->where('evaluation_type', $evaluationType)
            ->first();

        if ($existingEval && $existingEval->isFinal()) {
            return back()->with('error', 'Penilaian ini sudah berstatus Final dan terkunci. Hubungi Admin BPS jika membutuhkan revisi.');
        }

        $validated = $request->validate([
            'c1_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c2_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c3_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c4_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'c5_score' => ['required', 'numeric', 'min:70', 'max:100'],
            'comments' => ['required', 'string', 'min:5', 'max:2000'],
            'quick_tags' => ['nullable', 'array'],
            'quick_tags.*' => ['string', 'max:100'],
            'action_type' => ['nullable', 'in:draft,final'],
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

        $status = $validated['action_type'] ?? 'final';
        $quickTags = array_values(array_unique(array_filter($validated['quick_tags'] ?? [])));

        $savedEval = Evaluation::updateOrCreate(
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
                'quick_tags' => $quickTags,
                'status' => $status,
                'finalized_at' => $status === 'final' ? now() : null,
                'finalized_by' => $status === 'final' ? $user->id : null,
            ]
        );

        AuditLogger::log(
            $status === 'final' ? 'evaluation.mitra_finalized' : 'evaluation.mitra_draft',
            "Penilaian Tim ({$evaluationType}) untuk {$targetOfficer->name} pada {$activity->name} disimpan sebagai " . strtoupper($status) . " (Skor: {$averageScore}).",
            $savedEval,
            $existingEval ? ['average_score' => $existingEval->average_score, 'status' => $existingEval->status] : null,
            ['average_score' => $averageScore, 'status' => $status, 'quick_tags' => $quickTags]
        );

        $statusLabel = $status === 'draft' ? 'sebagai Draft' : 'dan Difinalisasi';

        return redirect()->route('mitra.dashboard', ['year' => $activity->year, 'activity_id' => $activity->id])
            ->with('success', "Penilaian untuk {$targetOfficer->name} berhasil disimpan {$statusLabel} (Nilai Rata-rata: {$averageScore}).");
    }

    public function myScores(Request $request)
    {
        $user = Auth::user();
        $officer = $user->officer;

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

        $teamEvaluations = collect();
        $organikEvaluation = null;
        $criteriaAverages = ['c1' => 0, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 0];
        $teamAverageScore = null;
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

            $organikAverageScore = $organikEvaluations->isNotEmpty() ? round($organikEvaluations->avg('average_score'), 2) : null;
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

        $isPublished = $currentActivity ? $currentActivity->show_scores_to_mitra : false;
        $criteriaInfo = Evaluation::getCriteriaInfo();

        return view('mitra.my-scores', compact(
            'officer',
            'years',
            'selectedYear',
            'activities',
            'selectedActivityId',
            'currentActivity',
            'isPublished',
            'teamEvaluations',
            'organikEvaluations',
            'organikAverageScore',
            'criteriaAverages',
            'teamAverageScore',
            'finalCompositeScore',
            'criteriaInfo'
        ));
    }
}
