<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Services\AuditLogger;
use App\Services\ExcelHelper;

class OrganikEvaluationController extends Controller
{
    /**
     * Export Mitra Evaluations to XLSX
     */
    public function exportXlsx(Request $request, Activity $activity)
    {
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '512M');
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $search = $request->input('search');
        $flagFilter = $request->input('flag');
        $districtFilter = $request->input('district');
        $roleFilter = $request->input('role');

        // Officers assigned to this activity
        $pmlOfficerIds = ActivityTeam::where('activity_id', $activity->id)->pluck('pml_officer_id')->filter()->unique();
        $memberRows = ActivityTeamMember::whereHas('team', function ($q) use ($activity) {
            $q->where('activity_id', $activity->id);
        })->get();
        $pplOfficerIds = $memberRows->where('member_role', '!=', 'Pengolahan')->pluck('ppl_officer_id')->filter()->unique();
        $pengolahanOfficerIds = $memberRows->where('member_role', 'Pengolahan')->pluck('ppl_officer_id')->filter()->unique();

        $allOfficerIds = $pmlOfficerIds->merge($pplOfficerIds)->merge($pengolahanOfficerIds)->unique();
        $query = Officer::whereIn('id', $allOfficerIds);

        if ($districtFilter) {
            $query->where('district', $districtFilter);
        }

        if ($roleFilter === 'PML') {
            $query->whereIn('id', $pmlOfficerIds);
        } elseif ($roleFilter === 'PPL') {
            $query->whereIn('id', $pplOfficerIds);
        } elseif ($roleFilter === 'Pengolahan') {
            $query->whereIn('id', $pengolahanOfficerIds);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('sobat_id', 'like', "%{$search}%")
                  ->orWhere('district', 'like', "%{$search}%");
            });
        }

        if ($flagFilter === 'rekomendasi') {
            $query->where('is_recommended', true);
        } elseif ($flagFilter === 'blacklist') {
            $query->where('is_blacklisted', true);
        }

        $officers = $query->orderBy('name', 'asc')->get();

        $evaluations = Evaluation::with(['evaluatorUser', 'evaluatorOfficer'])
            ->where('activity_id', $activity->id)
            ->get();

        $evalsByEvaluatee = $evaluations->groupBy('evaluatee_officer_id');
        $pmlSet = array_flip($pmlOfficerIds->toArray());
        $pplSet = array_flip($pplOfficerIds->toArray());
        $pengolahanSet = array_flip($pengolahanOfficerIds->toArray());

        $headers = [
            'No',
            'Nama Mitra',
            'Email',
            'SOBAT ID',
            'Kecamatan',
            'Desa',
            'Peran Lapangan',
            'Nilai Tim (Rata-rata)',
            'Nilai Organik BPS',
            'Grade Petugas',
            'Status Rekomendasi/Flag',
            'Alasan / Catatan Organik',
        ];

        $data = [];
        $no = 1;

        foreach ($officers as $officer) {
            $isPml = isset($pmlSet[$officer->id]);
            $isPpl = isset($pplSet[$officer->id]);
            $isPengolahan = isset($pengolahanSet[$officer->id]);
            $roleParts = array_filter([
                $isPml ? 'PML' : null,
                $isPpl ? 'PPL' : null,
                $isPengolahan ? 'Pengolahan' : null,
            ]);
            $roleLabel = !empty($roleParts) ? implode(' & ', $roleParts) : 'Petugas';

            $officerEvals = $evalsByEvaluatee->get($officer->id, collect());
            $teamEvals = $officerEvals->where('evaluation_type', '!=', 'organik_review');
            $organikEvals = $officerEvals->where('evaluation_type', 'organik_review');

            $teamScore = $teamEvals->isNotEmpty() ? round($teamEvals->avg('average_score'), 2) : '-';
            $organikScore = $organikEvals->isNotEmpty() ? round($organikEvals->avg('average_score'), 2) : '-';

            $flagText = 'Standar/Netral';
            if ($officer->is_blacklisted) {
                $flagText = 'Blacklist';
            } elseif ($officer->is_recommended) {
                $flagText = 'Rekomendasi Baik';
            }

            $comments = $organikEvals->map(function ($ev) {
                $userName = $ev->evaluatorUser ? $ev->evaluatorUser->name : 'Organik';
                return "[{$userName}]: " . ($ev->comments ?: '-');
            })->implode(' | ');

            $data[] = [
                $no++,
                $officer->name,
                $officer->email,
                $officer->sobat_id ?? '-',
                $officer->district ?? '-',
                $officer->village ?? '-',
                $roleLabel,
                $teamScore,
                $organikScore,
                $officer->grade ? ('Grade ' . $officer->grade) : '-',
                $flagText,
                $comments ?: '-',
            ];
        }

        $filename = 'Data_Nilai_Mitra_' . str_replace(' ', '_', $activity->name) . '_' . date('Ymd_His') . '.xlsx';

        return ExcelHelper::downloadXlsx($filename, $headers, $data, 'Nilai Mitra');
    }
    /**
     * Display a list of Mitras/Officers for organic staff to select and evaluate.
     */
    public function index(Request $request)
    {
        $activities = Activity::orderBy('year', 'desc')->orderBy('name', 'asc')->get();
        $selectedActivityId = $request->input('activity_id', $activities->first()?->id);
        $search = $request->input('search');
        $flagFilter = $request->input('flag'); // 'rekomendasi', 'blacklist', 'all'
        $districtFilter = $request->input('district');
        $roleFilter = $request->input('role'); // 'PML', 'PPL'

        $selectedActivity = $selectedActivityId ? Activity::find($selectedActivityId) : null;
        $officers = collect();
        $districts = collect();
        $pmlOfficerIds = collect();
        $pplOfficerIds = collect();

        if ($selectedActivity) {
            // Get all officers assigned to this activity (PMLs, PPLs, and Pengolahan)
            $pmlOfficerIds = ActivityTeam::where('activity_id', $selectedActivity->id)->pluck('pml_officer_id')->filter()->unique();
            $memberRows = ActivityTeamMember::whereHas('team', function ($q) use ($selectedActivity) {
                $q->where('activity_id', $selectedActivity->id);
            })->get();
            $pplOfficerIds = $memberRows->where('member_role', '!=', 'Pengolahan')->pluck('ppl_officer_id')->filter()->unique();
            $pengolahanOfficerIds = $memberRows->where('member_role', 'Pengolahan')->pluck('ppl_officer_id')->filter()->unique();

            $allOfficerIds = $pmlOfficerIds->merge($pplOfficerIds)->merge($pengolahanOfficerIds)->unique();

            // Get unique districts for this activity
            $districts = Officer::whereIn('id', $allOfficerIds)
                ->whereNotNull('district')
                ->where('district', '!=', '')
                ->distinct()
                ->orderBy('district', 'asc')
                ->pluck('district');

            $query = Officer::whereIn('id', $allOfficerIds);

            if ($districtFilter) {
                $query->where('district', $districtFilter);
            }

            if ($roleFilter === 'PML') {
                $query->whereIn('id', $pmlOfficerIds);
            } elseif ($roleFilter === 'PPL') {
                $query->whereIn('id', $pplOfficerIds);
            } elseif ($roleFilter === 'Pengolahan') {
                $query->whereIn('id', $pengolahanOfficerIds);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('sobat_id', 'like', "%{$search}%")
                      ->orWhere('district', 'like', "%{$search}%");
                });
            }

            if ($flagFilter === 'rekomendasi') {
                $query->where('is_recommended', true);
            } elseif ($flagFilter === 'blacklist') {
                $query->where('is_blacklisted', true);
            }

            $officers = $query->orderBy('name', 'asc')->paginate(15)->withQueryString();

            // Attach evaluation status for current logged-in organic staff (only for current page officers)
            $pageOfficerIds = $officers->pluck('id');

            $myEvaluations = Evaluation::where('activity_id', $selectedActivity->id)
                ->where('evaluator_user_id', Auth::id())
                ->where('evaluation_type', 'organik_review')
                ->whereIn('evaluatee_officer_id', $pageOfficerIds)
                ->pluck('average_score', 'evaluatee_officer_id');

            $allOrganikEvaluations = Evaluation::where('activity_id', $selectedActivity->id)
                ->where('evaluation_type', 'organik_review')
                ->whereIn('evaluatee_officer_id', $pageOfficerIds)
                ->get()
                ->groupBy('evaluatee_officer_id');

            return view('admin.evaluations.index', compact(
                'activities',
                'selectedActivity',
                'officers',
                'search',
                'flagFilter',
                'districtFilter',
                'roleFilter',
                'districts',
                'pmlOfficerIds',
                'pplOfficerIds',
                'pengolahanOfficerIds',
                'myEvaluations',
                'allOrganikEvaluations'
            ));
        }

        return view('admin.evaluations.index', compact(
            'activities',
            'selectedActivity',
            'officers',
            'search',
            'flagFilter',
            'districtFilter',
            'roleFilter',
            'districts',
            'pmlOfficerIds',
            'pplOfficerIds'
        ));
    }

    public function create(Request $request, Activity $activity, Officer $officer)
    {
        // Check if current admin already reviewed this officer in this activity
        $existingEval = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', Auth::id())
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', 'organik_review')
            ->first();

        // Fetch other Organik evaluations for this officer in this activity (as consideration)
        $otherOrganikEvaluations = Evaluation::with('evaluatorUser')
            ->where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', 'organik_review')
            ->where('evaluator_user_id', '!=', Auth::id())
            ->get();

        // Determine officer's role in this activity (PML, Pengolahan, or PPL)
        $isPml = $officer->pmlTeams()->where('activity_id', $activity->id)->exists();
        $memberEntry = $officer->pplTeamMemberships()->whereHas('team', function ($q) use ($activity) {
            $q->where('activity_id', $activity->id);
        })->first();
        $isPengolahan = $memberEntry && ($memberEntry->member_role === 'Pengolahan');
        $isPpl = $memberEntry && !$isPengolahan;

        $roleInActivity = $isPml ? 'PML' : ($isPengolahan ? 'Pengolahan' : ($isPpl ? 'PPL' : 'Petugas Lapangan'));

        // Existing evaluations received by this officer from team for context
        $teamEvaluations = Evaluation::with('evaluatorUser', 'evaluatorOfficer')
            ->where('activity_id', $activity->id)
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', '!=', 'organik_review')
            ->get();

        $criteriaInfo = Evaluation::getCriteriaInfo();
        $quickTags = Evaluation::getQuickTags();
        $gradeInfo = Officer::getGradeInfo();
        $returnUrl = $request->input('return_url');

        return view('admin.evaluations.organik-form', compact(
            'activity',
            'officer',
            'existingEval',
            'otherOrganikEvaluations',
            'roleInActivity',
            'teamEvaluations',
            'criteriaInfo',
            'quickTags',
            'gradeInfo',
            'returnUrl'
        ));
    }

    public function store(Request $request, Activity $activity, Officer $officer)
    {
        $existingEval = Evaluation::where('activity_id', $activity->id)
            ->where('evaluator_user_id', Auth::id())
            ->where('evaluatee_officer_id', $officer->id)
            ->where('evaluation_type', 'organik_review')
            ->first();

        if ($existingEval && $existingEval->isFinal() && !Auth::user()->canUnlockFinalEvaluation()) {
            return back()->with('error', 'Penilaian ini sudah berstatus Final dan terkunci. Hubungi Admin BPS untuk membuka kunci jika perlu revisi.');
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
            'flag_type' => ['required', 'in:netral,rekomendasi_baik,blacklist'],
            'reason_note' => ['required', 'string', 'min:3', 'max:1000'],
            'grade' => ['nullable', 'in:A,B,C,D,E'],
            'grade_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'flag_type.required' => 'Status Flag kinerja petugas wajib dipilih.',
            'reason_note.required' => 'Keterangan / alasan status Flag wajib diisi.',
            'reason_note.min' => 'Keterangan status Flag minimal 3 karakter.',
            'c1_score.min' => 'Nilai Kualitas & Akurasi Data minimal 70.',
            'c1_score.max' => 'Nilai Kualitas & Akurasi Data maksimal 100.',
            'c2_score.min' => 'Nilai Ketepatan Waktu & Target minimal 70.',
            'c2_score.max' => 'Nilai Ketepatan Waktu & Target maksimal 100.',
            'c3_score.min' => 'Nilai Kepatuhan SOP minimal 70.',
            'c3_score.max' => 'Nilai Kepatuhan SOP maksimal 100.',
            'c4_score.min' => 'Nilai Sikap & Etika minimal 70.',
            'c4_score.max' => 'Nilai Sikap & Etika maksimal 100.',
            'c5_score.min' => 'Nilai Koordinasi & Solusi minimal 70.',
            'c5_score.max' => 'Nilai Koordinasi & Solusi maksimal 100.',
            'comments.required' => 'Catatan / Alasan evaluasi rekomendasi Organik BPS wajib diisi.',
            'comments.min' => 'Catatan minimal 5 karakter.',
        ]);

        $averageScore = round((
            $validated['c1_score'] +
            $validated['c2_score'] +
            $validated['c3_score'] +
            $validated['c4_score'] +
            $validated['c5_score']
        ) / 5, 2);

        $flagType = $validated['flag_type'] ?? (
            $request->boolean('is_blacklist_recommendation') ? 'blacklist' : (
                $request->boolean('is_recommended') ? 'rekomendasi_baik' : 'netral'
            )
        );

        $reasonNote = $validated['reason_note'] ?? ($request->input('blacklist_reason') ?: ($request->input('recommendation_reason') ?: $validated['comments']));

        $isBlacklist = ($flagType === 'blacklist');
        $isRecommended = ($flagType === 'rekomendasi_baik');
        $status = $validated['action_type'] ?? 'final';
        $quickTags = array_values(array_unique(array_filter($validated['quick_tags'] ?? [])));

        $oldValues = $existingEval ? [
            'average_score' => $existingEval->average_score,
            'status' => $existingEval->status,
            'flag_type' => $existingEval->flag_type,
        ] : null;

        $savedEval = Evaluation::updateOrCreate(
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
                'quick_tags' => $quickTags,
                'flag_type' => $flagType,
                'is_recommended' => $isRecommended,
                'recommendation_reason' => $isRecommended ? $reasonNote : null,
                'is_blacklist_recommendation' => $isBlacklist,
                'blacklist_reason' => $isBlacklist ? $reasonNote : null,
                'grade' => $validated['grade'] ?? null,
                'grade_notes' => $validated['grade_notes'] ?? null,
                'status' => $status,
                'finalized_at' => $status === 'final' ? now() : null,
                'finalized_by' => $status === 'final' ? Auth::id() : null,
            ]
        );

        AuditLogger::log(
            $status === 'final' ? 'evaluation.finalized' : ($existingEval ? 'evaluation.updated' : 'evaluation.draft_saved'),
            "Penilaian Organik untuk {$officer->name} pada {$activity->name} disimpan sebagai " . strtoupper($status) . " (Skor: {$averageScore}, Flag: {$flagType}" . (!empty($validated['grade']) ? ", Grade: {$validated['grade']}" : '') . ").",
            $savedEval,
            $oldValues,
            [
                'average_score' => $averageScore,
                'status' => $status,
                'flag_type' => $flagType,
                'grade' => $validated['grade'] ?? null,
                'quick_tags' => $quickTags,
            ]
        );

        // Update officer's master flag & grade status
        $gradeUpdate = [];
        if (!empty($validated['grade'])) {
            $gradeUpdate['grade'] = $validated['grade'];
            $gradeUpdate['grade_notes'] = $validated['grade_notes'] ?? null;
        }

        if ($isBlacklist) {
            $officer->update(array_merge([
                'is_blacklisted' => true,
                'blacklist_reason' => $reasonNote ?: "Rekomendasi Blacklist pada kegiatan {$activity->name}: " . $validated['comments'],
                'is_recommended' => false,
                'recommendation_reason' => null,
            ], $gradeUpdate));
        } elseif ($isRecommended) {
            $officer->update(array_merge([
                'is_recommended' => true,
                'recommendation_reason' => $reasonNote ?: "Direkomendasikan sebagai Mitra Terbaik pada kegiatan {$activity->name}: " . $validated['comments'],
                'is_blacklisted' => false,
                'blacklist_reason' => null,
            ], $gradeUpdate));
        } else {
            // Netral
            $officer->update(array_merge([
                'is_recommended' => false,
                'recommendation_reason' => null,
            ], $gradeUpdate));
        }

        $flagLabel = match ($flagType) {
            'rekomendasi_baik' => '🌟 Flag Rekomendasi/Mitra Baik',
            'blacklist' => '⛔ Flag Blacklist Internal BPS',
            default => '📋 Evaluasi Standar/Netral',
        };

        if ($request->filled('return_url')) {
            return redirect($request->input('return_url'))
                ->with('success', "Penilaian Organik untuk {$officer->name} berhasil disimpan (Skor: {$averageScore}). Status: [{$flagLabel}]");
        }

        // Build redirect parameters preserving all active filters and pagination
        $redirectParams = [
            'activity_id' => $request->input('activity_id', $activity->id),
        ];

        $filterableKeys = ['district', 'role', 'flag', 'search', 'page'];
        foreach ($filterableKeys as $key) {
            if ($request->filled($key)) {
                $redirectParams[$key] = $request->input($key);
            }
        }

        return redirect()->route('admin.evaluations.index', $redirectParams)
            ->with('success', "Penilaian Organik untuk {$officer->name} berhasil disimpan (Skor: {$averageScore}). Status: [{$flagLabel}]");
    }
}

