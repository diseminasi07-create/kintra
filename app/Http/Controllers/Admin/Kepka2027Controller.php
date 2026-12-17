<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\Evaluation;
use App\Models\Kepka2027Objection;
use App\Models\Officer;
use App\Services\AuditLogger;
use App\Services\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class Kepka2027Controller extends Controller
{
    public function index(Request $request)
    {
        $totalQuota = max(1, (int) $request->input('quota', $this->getSavedTotalQuota()));
        $baselineActivityId = $request->input('baseline_activity_id') ? (int) $request->input('baseline_activity_id') : null;

        $activities2026 = Activity::where('year', 2026)->orderBy('name')->get();
        if ($activities2026->isEmpty()) {
            $activities2026 = Activity::orderBy('year', 'desc')->orderBy('name')->get();
        }

        $quotaInfo = $this->calculateDistrictQuotas($totalQuota, $baselineActivityId);
        $districtQuotas = $quotaInfo['districts'];
        $baselineActivity = $quotaInfo['baseline_activity'];
        $overallSummary = $quotaInfo['summary'];

        $search = $request->input('search', '');
        $districtFilter = $request->input('district', '');
        $flagFilter = $request->input('kepka_flag', '');
        $offeredFilter = $request->input('offered_status', '');
        $sort = $request->input('sort', 'avg_desc');

        $kepkaFlags = Officer::getKepka2027Flags();
        $gradeInfo = Officer::getGradeInfo();

        return view('admin.kepka2027.index', compact(
            'districtQuotas',
            'overallSummary',
            'baselineActivity',
            'activities2026',
            'totalQuota',
            'search',
            'districtFilter',
            'flagFilter',
            'offeredFilter',
            'sort',
            'kepkaFlags',
            'gradeInfo'
        ));
    }

    /**
     * Yajra DataTables server-side JSON endpoint.
     */
    public function data(Request $request)
    {
        $totalQuota = max(1, (int) $request->input('quota', $this->getSavedTotalQuota()));
        $baselineActivityId = $request->input('baseline_activity_id') ? (int) $request->input('baseline_activity_id') : null;
        $districtFilter = $request->input('district');
        $flagFilter = $request->input('kepka_flag');
        $offeredFilter = $request->input('offered_status');
        $sort = $request->input('sort', 'avg_desc');
        $customSearch = $request->input('custom_search');

        $quotaInfo = $this->calculateDistrictQuotas($totalQuota, $baselineActivityId);
        $districtQuotas = $quotaInfo['districts'];
        $kepkaFlags = Officer::getKepka2027Flags();
        $gradeInfo = Officer::getGradeInfo();
        $canOperate = !Auth::user()->isViewer();
        $hasObjectionsTable = Schema::hasTable('kepka_2027_objections');

        $evalAggSub = DB::table('evaluations')
            ->select(
                'evaluatee_officer_id',
                DB::raw('COUNT(*) as eval_count'),
                DB::raw('ROUND(SUM(average_score), 2) as total_score'),
                DB::raw('ROUND(AVG(average_score), 2) as avg_score')
            )
            ->groupBy('evaluatee_officer_id');

        $query = Officer::query()
            ->with([
                'kepka2027UpdatedBy:id,name',
                'evaluationsReceived.activity:id,name,code,year',
            ])
            ->leftJoinSub($evalAggSub, 'ev_agg', function ($join) {
                $join->on('officers.id', '=', 'ev_agg.evaluatee_officer_id');
            })
            ->select(
                'officers.*',
                DB::raw('COALESCE(ev_agg.eval_count, 0) as eval_count'),
                DB::raw('COALESCE(ev_agg.total_score, 0) as total_score'),
                DB::raw('ev_agg.avg_score as avg_score')
            );

        if ($hasObjectionsTable) {
            $query->withCount('kepka2027Objections');
        }

        if ($customSearch) {
            $query->where(function ($q) use ($customSearch) {
                $q->where('officers.name', 'like', "%{$customSearch}%")
                  ->orWhere('officers.email', 'like', "%{$customSearch}%")
                  ->orWhere('officers.sobat_id', 'like', "%{$customSearch}%")
                  ->orWhere('officers.district', 'like', "%{$customSearch}%")
                  ->orWhere('officers.village', 'like', "%{$customSearch}%");
            });
        }

        if ($districtFilter) {
            $this->applyDistrictFilter($query, $districtFilter);
        }

        if (in_array($flagFilter, ['none', 'unflagged'], true)) {
            $query->whereNull('officers.kepka_2027_flag');
        } elseif ($flagFilter) {
            $query->where('officers.kepka_2027_flag', $flagFilter);
        }

        if ($offeredFilter === 'offered') {
            $query->where('officers.kepka_2027_offered', true);
        } elseif ($offeredFilter === 'reserve') {
            if (Schema::hasColumn('officers', 'kepka_2027_reserve')) {
                $query->where('officers.kepka_2027_reserve', true);
            }
        } elseif ($offeredFilter === 'not_offered') {
            $query->where('officers.kepka_2027_offered', false);
            if (Schema::hasColumn('officers', 'kepka_2027_reserve')) {
                $query->where('officers.kepka_2027_reserve', false);
            }
        }

        // Default ordering when DataTables doesn't override
        if (!$request->has('order')) {
            if ($sort === 'name_asc') {
                $query->orderBy('officers.name', 'asc');
            } elseif ($sort === 'total_desc') {
                $query->orderByRaw('ev_agg.total_score IS NULL ASC')
                      ->orderBy('ev_agg.total_score', 'desc')
                      ->orderBy('officers.name', 'asc');
            } else {
                $query->orderByRaw('ev_agg.avg_score IS NULL ASC')
                      ->orderBy('ev_agg.avg_score', 'desc')
                      ->orderBy('officers.name', 'asc');
            }
        }

        return DataTables::eloquent($query)
            ->filter(function ($q) use ($request) {
                $dtSearch = $request->input('search.value');
                if ($dtSearch !== null && $dtSearch !== '') {
                    $q->where(function ($sub) use ($dtSearch) {
                        $sub->where('officers.name', 'like', "%{$dtSearch}%")
                            ->orWhere('officers.email', 'like', "%{$dtSearch}%")
                            ->orWhere('officers.sobat_id', 'like', "%{$dtSearch}%")
                            ->orWhere('officers.district', 'like', "%{$dtSearch}%")
                            ->orWhere('officers.village', 'like', "%{$dtSearch}%");
                    });
                }
            })
            ->orderColumn('mitra_info', 'officers.name $1')
            ->orderColumn('nilai_grade', 'ev_agg.avg_score $1')
            ->orderColumn('sanggahan', $hasObjectionsTable ? 'kepka_2027_objections_count $1' : 'officers.id $1')
            ->addColumn('mitra_info', function (Officer $officer) use ($districtQuotas) {
                $dKey = $this->normalizeDistrict($officer->district);
                $dQuota = $districtQuotas[$dKey] ?? null;
                $sobat = e($officer->sobat_id ?: '-');
                $email = e($officer->email ?: '-');
                $name = e($officer->name);
                $dKeyEsc = e($dKey);

                $quotaBadge = '';
                if ($dQuota) {
                    $qClass = $dQuota['is_over']
                        ? 'bg-rose-100 text-rose-700'
                        : ($dQuota['is_full'] ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600');
                    $quotaBadge = "<span class=\"text-[11px] px-1.5 py-0.5 rounded-md {$qClass}\">Kuota {$dQuota['offered']}/{$dQuota['quota']}</span>";
                }

                return "<div class=\"font-semibold text-slate-900\">{$name}</div>"
                    . "<div class=\"text-xs text-slate-500 mt-0.5\">{$email}</div>"
                    . "<div class=\"text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5\">"
                    . "<span>SOBAT: {$sobat}</span><span>&bull;</span>"
                    . "<span class=\"font-medium text-slate-700\">{$dKeyEsc}</span>"
                    . $quotaBadge
                    . "</div>";
            })
            ->addColumn('nilai_grade', function (Officer $officer) use ($gradeInfo) {
                $avg = $officer->avg_score !== null ? number_format((float) $officer->avg_score, 1) : '-';
                $cnt = (int) $officer->eval_count;
                $gradeMeta = $officer->grade ? ($gradeInfo[$officer->grade] ?? null) : null;
                $gradeHtml = '';
                if ($gradeMeta) {
                    $gBadge = $gradeMeta['badge_class'] ?? 'bg-blue-100 text-blue-700';
                    $gCode = e($officer->grade);
                    $gradeHtml = "<span class=\"text-[11px] px-2 py-0.5 rounded-full font-semibold {$gBadge}\">Grade {$gCode}</span>";
                }

                return "<div class=\"flex items-center gap-1.5\">"
                    . "<span class=\"text-base font-bold text-slate-900\">{$avg}</span>"
                    . "<span class=\"text-xs text-slate-400\">/ 100</span>"
                    . "</div>"
                    . "<div class=\"mt-1 flex flex-wrap items-center gap-1.5\">"
                    . "<span class=\"text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium\">Rata-rata {$cnt} penilaian</span>"
                    . $gradeHtml
                    . "</div>";
            })
            ->addColumn('riwayat_flag', function (Officer $officer) {
                $pastFlags = $this->formatPastFlags($officer);
                if (empty($pastFlags)) {
                    return '<span class="text-xs text-slate-400 italic">Belum ada riwayat flag</span>';
                }
                $html = '<div class="flex flex-wrap gap-1.5">';
                foreach ($pastFlags as $pf) {
                    $pfColor = match ($pf['flag']) {
                        'rekomendasi_baik' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'blacklist' => 'bg-rose-50 text-rose-700 border-rose-200',
                        default => 'bg-blue-50 text-blue-700 border-blue-200',
                    };
                    $pfLabel = match ($pf['flag']) {
                        'rekomendasi_baik' => 'Rekomendasi Baik',
                        'blacklist' => 'Blacklist',
                        default => 'Reguler/Netral',
                    };
                    $title = e($pf['activity'] . ($pf['notes'] ? ' - ' . $pf['notes'] : ''));
                    $html .= "<span class=\"inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-lg border font-medium {$pfColor}\" title=\"{$title}\">{$pfLabel} ({$pf['count']})</span>";
                }
                $html .= '</div>';
                return $html;
            })
            ->addColumn('flag_kepka', function (Officer $officer) use ($kepkaFlags) {
                $kepkaMeta = $officer->kepka_2027_flag ? ($kepkaFlags[$officer->kepka_2027_flag] ?? null) : null;
                if (!$kepkaMeta) {
                    return '<span class="text-xs text-slate-400 italic">Belum diflag</span>';
                }
                $badge = $kepkaMeta['badge'] ?? 'bg-slate-100 text-slate-700 border-slate-300';
                $label = e($kepkaMeta['label']);

                if ($officer->kepka_2027_offered) {
                    $statusHtml = '<span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">&#10003; Masuk Kuota Ditawarkan</span>';
                } elseif ($officer->kepka_2027_reserve) {
                    $statusHtml = '<span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md">&#9733; Cadangan Kepka 2027</span>';
                } else {
                    $statusHtml = '<span class="text-[11px] text-slate-400">Tidak dihitung ke kuota</span>';
                }

                return "<span class=\"inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-semibold {$badge}\">{$label}</span>"
                    . "<div class=\"mt-1.5\">{$statusHtml}</div>";
            })
            ->addColumn('pemberi_nilai', function (Officer $officer) {
                if (!$officer->kepka_2027_flag && !$officer->kepka2027UpdatedBy) {
                    return '<span class="text-xs text-slate-400">-</span>';
                }
                $grader = e($officer->kepka2027UpdatedBy->name ?? 'Sistem / Import');
                $time = $officer->kepka_2027_updated_at
                    ? $officer->kepka_2027_updated_at->format('d M Y H:i')
                    : '-';
                return "<div class=\"text-xs font-semibold text-slate-800\">{$grader}</div>"
                    . "<div class=\"text-[11px] text-slate-400 mt-0.5\">{$time}</div>";
            })
            ->addColumn('sanggahan', function (Officer $officer) use ($canOperate, $hasObjectionsTable) {
                if (!$officer->kepka_2027_flag) {
                    return '<span class="text-xs text-slate-400 italic">Belum dinilai</span>';
                }
                $count = $hasObjectionsTable ? (int) ($officer->kepka_2027_objections_count ?? 0) : 0;
                $parts = [];
                if ($count > 0) {
                    $parts[] = "<button type=\"button\" onclick=\"window.kepkaOpenObjectionsList({$officer->id})\" "
                        . "class=\"inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-800 text-xs font-bold transition cursor-pointer\">"
                        . "{$count} Sanggahan</button>";
                } else {
                    $parts[] = '<span class="text-[11px] text-slate-400">0 sanggahan</span>';
                }
                if ($canOperate) {
                    $payload = htmlspecialchars(json_encode([
                        'id' => $officer->id,
                        'name' => $officer->name,
                        'district' => $this->normalizeDistrict($officer->district),
                        'current_flag' => $officer->kepka_2027_flag,
                        'store_url' => route('admin.kepka2027.objections.store', $officer),
                    ]), ENT_QUOTES, 'UTF-8');
                    $parts[] = "<button type=\"button\" onclick='window.kepkaOpenObjectionForm({$payload})' "
                        . "class=\"inline-flex items-center gap-1 px-2.5 py-1 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[11px] font-semibold transition cursor-pointer\">"
                        . "+ Sanggah</button>";
                }
                return '<div class="flex flex-col items-start gap-1.5">' . implode('', $parts) . '</div>';
            })
            ->addColumn('keterangan', function (Officer $officer) {
                if (!$officer->kepka_2027_reason) {
                    return '<span class="text-xs text-slate-400">-</span>';
                }
                return '<p class="text-xs text-slate-700 leading-relaxed max-w-xs">' . e($officer->kepka_2027_reason) . '</p>';
            })
            ->addColumn('aksi', function (Officer $officer) use ($canOperate) {
                if (!$canOperate) {
                    return '<span class="text-xs text-slate-400">Read-only</span>';
                }
                $dKey = $this->normalizeDistrict($officer->district);
                $pastFlags = $this->formatPastFlags($officer);
                $payload = htmlspecialchars(json_encode([
                    'id' => $officer->id,
                    'name' => $officer->name,
                    'sobat_id' => $officer->sobat_id ?: '-',
                    'district' => $dKey,
                    'total_score' => (float) $officer->total_score,
                    'avg_score' => (float) ($officer->avg_score ?? 0),
                    'eval_count' => (int) $officer->eval_count,
                    'grade' => $officer->grade,
                    'flag' => $officer->kepka_2027_flag ?? '',
                    'reason' => $officer->kepka_2027_reason ?? '',
                    'offered' => (bool) $officer->kepka_2027_offered,
                    'reserve' => (bool) $officer->kepka_2027_reserve,
                    'past_flags' => $pastFlags,
                    'action_url' => route('admin.kepka2027.store', $officer),
                ]), ENT_QUOTES, 'UTF-8');

                $btnClass = $officer->kepka_2027_flag
                    ? 'bg-slate-100 hover:bg-slate-200 text-slate-700'
                    : 'bg-blue-600 hover:bg-blue-700 text-white shadow-xs';
                $btnLabel = $officer->kepka_2027_flag ? 'Ubah Flag' : 'Nilai / Flag 2027';

                return "<button type=\"button\" onclick='window.kepkaOpenModal({$payload})' "
                    . "class=\"inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition {$btnClass}\">"
                    . "<span>{$btnLabel}</span></button>";
            })
            ->rawColumns(['mitra_info', 'nilai_grade', 'riwayat_flag', 'flag_kepka', 'pemberi_nilai', 'sanggahan', 'keterangan', 'aksi'])
            ->make(true);
    }

    public function store(Request $request, Officer $officer)
    {
        $kepkaFlags = Officer::getKepka2027Flags();
        $allowedCodes = implode(',', array_keys($kepkaFlags));

        $validated = $request->validate([
            'kepka_2027_flag' => ['required', 'in:' . $allowedCodes],
            'kepka_2027_reason' => ['nullable', 'string', 'max:1000'],
            'kepka_2027_offered' => ['nullable', 'boolean'],
            'kepka_2027_reserve' => ['nullable', 'boolean'],
        ], [
            'kepka_2027_flag.required' => 'Pilih salah satu flag seleksi Kepka 2027.',
        ]);

        $flag = $validated['kepka_2027_flag'];
        $offered = $request->boolean('kepka_2027_offered');
        $reserve = $request->boolean('kepka_2027_reserve');

        if ($flag === 'ditawarkan_2027') {
            $offered = true;
            $reserve = false;
        } elseif (in_array($flag, ['kurang', 'blacklist'])) {
            $offered = false;
            $reserve = false;
        } elseif ($offered) {
            $reserve = false;
        }

        $wasOffered = (bool) $officer->kepka_2027_offered;
        $totalQuota = max(1, (int) $request->input('quota', $this->getSavedTotalQuota()));
        $baselineActivityId = $request->input('baseline_activity_id') ? (int) $request->input('baseline_activity_id') : null;
        $hasReserveCol = Schema::hasColumn('officers', 'kepka_2027_reserve');

        $oldValues = [
            'kepka_2027_flag' => $officer->kepka_2027_flag,
            'kepka_2027_offered' => $officer->kepka_2027_offered,
            'kepka_2027_reserve' => $hasReserveCol ? $officer->kepka_2027_reserve : false,
            'kepka_2027_reason' => $officer->kepka_2027_reason,
        ];

        $reason = isset($validated['kepka_2027_reason']) && trim($validated['kepka_2027_reason']) !== ''
            ? trim($validated['kepka_2027_reason'])
            : null;

        $updateData = [
            'kepka_2027_flag' => $flag,
            'kepka_2027_reason' => $reason,
            'kepka_2027_offered' => $offered,
            'kepka_2027_updated_by' => Auth::id(),
            'kepka_2027_updated_at' => now(),
        ];
        if ($hasReserveCol) {
            $updateData['kepka_2027_reserve'] = $reserve;
        }

        $officer->update($updateData);

        $flagLabel = $kepkaFlags[$flag]['label'] ?? $flag;
        $statusText = $offered ? 'Ditawarkan' : ($reserve ? 'Cadangan' : 'Tidak');

        AuditLogger::log(
            'kepka2027.flagged',
            "Menetapkan Flag Kepka 2027 '{$flagLabel}' (Status: {$statusText}) untuk {$officer->name}.",
            $officer,
            $oldValues,
            [
                'kepka_2027_flag' => $flag,
                'kepka_2027_offered' => $offered,
                'kepka_2027_reserve' => $reserve,
                'kepka_2027_reason' => $reason,
            ]
        );

        $quotaInfo = $this->calculateDistrictQuotas($totalQuota, $baselineActivityId);
        $warningMsg = null;
        if ($offered && !$wasOffered) {
            $normDistrict = $this->normalizeDistrict($officer->district);
            $distRow = collect($quotaInfo['districts'])->firstWhere('district', $normDistrict);
            if ($distRow && $distRow['offered'] > $distRow['quota']) {
                $warningMsg = "Peringatan Kuota Kecamatan: {$normDistrict} telah melebihi kuota proporsional ({$distRow['offered']}/{$distRow['quota']} mitra).";
            } elseif ($distRow && $distRow['offered'] === $distRow['quota']) {
                $warningMsg = "Kuota Kecamatan {$normDistrict} telah terpenuhi ({$distRow['offered']}/{$distRow['quota']} mitra).";
            }
            if ($quotaInfo['summary']['total_offered'] > $totalQuota) {
                $warningMsg = trim(($warningMsg ? $warningMsg . ' ' : '') . "Total penawaran keseluruhan ({$quotaInfo['summary']['total_offered']}/{$totalQuota}) telah melebihi target {$totalQuota}.");
            }
        }

        $successMsg = "Flag Kepka 2027 untuk {$officer->name} berhasil disimpan [{$flagLabel}].";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'warning' => $warningMsg,
                'summary' => $quotaInfo['summary'],
                'districts' => $quotaInfo['districts'],
            ]);
        }

        $redirect = back()->with('success', $successMsg);
        if ($warningMsg) {
            $redirect->with('warning', $warningMsg);
        }

        return $redirect;
    }

    /**
     * Daftar sanggahan untuk seorang mitra (JSON untuk Modal Daftar Sanggahan).
     */
    public function objections(Officer $officer)
    {
        $kepkaFlags = Officer::getKepka2027Flags();
        $items = $officer->kepka2027Objections()
            ->with('user:id,name,email')
            ->get()
            ->map(function (Kepka2027Objection $obj) use ($kepkaFlags) {
                $meta = $kepkaFlags[$obj->proposed_flag] ?? null;
                $statusText = $obj->proposed_offered
                    ? 'Masuk Kuota Ditawarkan'
                    : ($obj->proposed_reserve ? 'Cadangan Kepka 2027' : 'Tidak Masuk Kuota');

                return [
                    'id' => $obj->id,
                    'user_name' => $obj->user?->name ?? 'User',
                    'user_email' => $obj->user?->email ?? '',
                    'proposed_flag' => $obj->proposed_flag,
                    'proposed_flag_label' => $meta['label'] ?? $obj->proposed_flag,
                    'proposed_flag_badge' => $meta['badge'] ?? 'bg-slate-100 text-slate-700 border-slate-300',
                    'proposed_status_text' => $statusText,
                    'reason' => $obj->reason,
                    'created_at' => $obj->created_at?->format('d M Y H:i') ?? '-',
                ];
            });

        return response()->json([
            'officer_name' => $officer->name,
            'district' => $this->normalizeDistrict($officer->district),
            'current_flag_label' => $officer->kepka_2027_flag ? ($kepkaFlags[$officer->kepka_2027_flag]['label'] ?? $officer->kepka_2027_flag) : 'Belum Dinilai',
            'objections' => $items,
        ]);
    }

    /**
     * Simpan sanggahan baru via AJAX.
     */
    public function storeObjection(Request $request, Officer $officer)
    {
        if (!$officer->kepka_2027_flag) {
            return response()->json([
                'success' => false,
                'message' => 'Mitra ini belum dinilai pada Kepka 2027 sehingga belum dapat disanggah.',
            ], 422);
        }

        $kepkaFlags = Officer::getKepka2027Flags();
        $allowedCodes = implode(',', array_keys($kepkaFlags));

        $validated = $request->validate([
            'proposed_flag' => ['required', 'in:' . $allowedCodes],
            'proposed_status' => ['nullable', 'in:offered,reserve,none'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'proposed_flag.required' => 'Pilih status/flag yang seharusnya menurut sanggahan.',
            'reason.required' => 'Alasan sanggahan wajib diisi.',
            'reason.min' => 'Alasan sanggahan minimal 3 karakter.',
        ]);

        $statusChoice = $validated['proposed_status'] ?? 'none';
        $proposedOffered = $statusChoice === 'offered';
        $proposedReserve = $statusChoice === 'reserve';

        if ($validated['proposed_flag'] === 'ditawarkan_2027') {
            $proposedOffered = true;
            $proposedReserve = false;
        } elseif (in_array($validated['proposed_flag'], ['kurang', 'blacklist'])) {
            $proposedOffered = false;
            $proposedReserve = false;
        }

        $objection = Kepka2027Objection::create([
            'officer_id' => $officer->id,
            'user_id' => Auth::id(),
            'proposed_flag' => $validated['proposed_flag'],
            'proposed_offered' => $proposedOffered,
            'proposed_reserve' => $proposedReserve,
            'reason' => trim($validated['reason']),
        ]);

        $proposedLabel = $kepkaFlags[$validated['proposed_flag']]['label'] ?? $validated['proposed_flag'];
        AuditLogger::log(
            'kepka2027.objection_created',
            "Menambahkan sanggahan Kepka 2027 untuk {$officer->name} (Usulan: {$proposedLabel}).",
            $officer,
            null,
            [
                'objection_id' => $objection->id,
                'proposed_flag' => $validated['proposed_flag'],
                'reason' => $objection->reason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Sanggahan untuk {$officer->name} berhasil dikirim.",
            'objections_count' => $officer->kepka2027Objections()->count(),
        ]);
    }

    /**
     * Download Template XLSX untuk Import Seleksi Kepka 2027 (FK: email).
     */
    public function downloadTemplate()
    {
        $headers = [
            'email',
            'nama_mitra',
            'kecamatan',
            'flag_kepka_2027',
            'masuk_kuota_ditawarkan',
            'cadangan',
            'keterangan',
        ];

        $sampleData = [
            [
                'contoh.mitra1@gmail.com',
                'Contoh Mitra 1 (Referensi)',
                'WONOSOBO',
                'ditawarkan_2027',
                'YA',
                'TIDAK',
                'Kinerja sangat baik, siap ditawarkan Kepka 2027',
            ],
            [
                'contoh.mitra2@gmail.com',
                'Contoh Mitra 2 (Referensi)',
                'GARUNG',
                'sangat_direkomendasikan',
                'TIDAK',
                'YA',
                'Disiapkan sebagai cadangan kecamatan',
            ],
        ];

        return ExcelHelper::downloadXlsx(
            'Template_Import_Kepka_2027.xlsx',
            $headers,
            $sampleData,
            'Template Kepka 2027'
        );
    }

    /**
     * Update kuota per kecamatan (khusus Admin).
     */
    public function updateQuota(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin yang diizinkan mengubah kuota.',
            ], 403);
        }

        $baselineActivityId = $request->input('baseline_activity_id') ? (int) $request->input('baseline_activity_id') : null;

        if ($request->boolean('reset_to_proportional')) {
            $validated = $request->validate([
                'total_quota' => ['required', 'integer', 'min:1', 'max:20000'],
            ]);
            $newTotal = (int) $validated['total_quota'];
            $this->saveSettings($newTotal, []);

            AuditLogger::log(
                'kepka2027.quota_reset',
                "Mereset kuota Kepka 2027 ke proporsional otomatis dengan total {$newTotal} mitra.",
                null,
                null,
                ['total_quota' => $newTotal]
            );

            $quotaInfo = $this->calculateDistrictQuotas($newTotal, $baselineActivityId);

            return response()->json([
                'success' => true,
                'message' => "Kuota berhasil direset ke proporsional SE 2026 (Total: {$newTotal} mitra).",
                'total_quota' => $quotaInfo['summary']['total_quota'],
                'summary' => $quotaInfo['summary'],
                'districts' => $quotaInfo['districts'],
            ]);
        }

        $validated = $request->validate([
            'district_quotas' => ['required', 'array', 'min:1'],
            'district_quotas.*' => ['required', 'integer', 'min:0', 'max:10000'],
        ], [
            'district_quotas.required' => 'Data kuota per kecamatan wajib diisi.',
            'district_quotas.*.integer' => 'Kuota setiap kecamatan harus berupa angka bulat.',
            'district_quotas.*.min' => 'Kuota kecamatan minimal 0.',
        ]);

        $cleanDistrictQuotas = [];
        foreach ($validated['district_quotas'] as $dist => $val) {
            $cleanDistrictQuotas[$this->normalizeDistrict((string) $dist)] = (int) $val;
        }

        $newTotal = max(1, array_sum($cleanDistrictQuotas));
        $oldTotal = $this->getSavedTotalQuota();
        $this->saveSettings($newTotal, $cleanDistrictQuotas);

        AuditLogger::log(
            'kepka2027.quota_updated',
            "Memperbarui kuota per kecamatan Kepka 2027 (Total: {$oldTotal} -> {$newTotal} mitra).",
            null,
            ['total_quota' => $oldTotal],
            ['total_quota' => $newTotal, 'district_quotas' => $cleanDistrictQuotas]
        );

        $quotaInfo = $this->calculateDistrictQuotas($newTotal, $baselineActivityId);

        return response()->json([
            'success' => true,
            'message' => "Kuota per kecamatan berhasil disimpan (Total keseluruhan: {$newTotal} mitra).",
            'total_quota' => $quotaInfo['summary']['total_quota'],
            'summary' => $quotaInfo['summary'],
            'districts' => $quotaInfo['districts'],
        ]);
    }

    /**
     * Import Template XLSX atau data tabel copy-paste dari Excel (FK: email).
     * Mitra yang emailnya tidak ditemukan dianggap lolos tetapi blacklist & bisa di-export.
     */
    public function importTemplate(Request $request)
    {
        $kepkaFlags = Officer::getKepka2027Flags();
        $labelToCode = [];
        foreach ($kepkaFlags as $code => $meta) {
            $labelToCode[strtolower($code)] = $code;
            $labelToCode[strtolower($meta['label'])] = $code;
        }

        $parsedItems = [];

        if ($request->has('rows') && is_array($request->input('rows'))) {
            // Mode Copy-Paste Tabel Mirip Excel
            foreach ($request->input('rows') as $idx => $item) {
                $emailRaw = trim((string) ($item['email'] ?? ''));
                if ($emailRaw === '' || str_starts_with(strtolower($emailRaw), 'contoh.mitra')) {
                    continue;
                }
                $parsedItems[] = [
                    'row_num' => $idx + 1,
                    'email' => $emailRaw,
                    'nama_mitra' => trim((string) ($item['nama_mitra'] ?? '')),
                    'kecamatan' => trim((string) ($item['kecamatan'] ?? '')),
                    'flag_raw' => trim((string) ($item['flag_kepka_2027'] ?? '')),
                    'offered_raw' => strtoupper(trim((string) ($item['masuk_kuota_ditawarkan'] ?? ''))),
                    'reserve_raw' => strtoupper(trim((string) ($item['cadangan'] ?? ''))),
                    'reason_raw' => trim((string) ($item['keterangan'] ?? '')),
                ];
            }

            if (empty($parsedItems)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada baris data valid yang memiliki kolom email.',
                ], 422);
            }
        } else {
            // Mode Upload File XLSX / CSV
            $request->validate([
                'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            ], [
                'file.required' => 'Pilih file template Excel (.xlsx) untuk diimpor.',
                'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            ]);

            $rows = ExcelHelper::readFileToArray($request->file('file')->getRealPath());
            if (count($rows) < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'File Excel kosong atau hanya berisi header.',
                ], 422);
            }

            $rawHeaders = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
            $colIndex = array_flip($rawHeaders);

            if (!isset($colIndex['email'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kolom wajib "email" tidak ditemukan pada baris header template.',
                ], 422);
            }

            foreach (array_slice($rows, 1) as $rowIdx => $row) {
                $emailRaw = trim((string) ($row[$colIndex['email']] ?? ''));
                if ($emailRaw === '' || str_starts_with(strtolower($emailRaw), 'contoh.mitra')) {
                    continue;
                }
                $parsedItems[] = [
                    'row_num' => $rowIdx + 2,
                    'email' => $emailRaw,
                    'nama_mitra' => isset($colIndex['nama_mitra']) ? trim((string) ($row[$colIndex['nama_mitra']] ?? '')) : '',
                    'kecamatan' => isset($colIndex['kecamatan']) ? trim((string) ($row[$colIndex['kecamatan']] ?? '')) : '',
                    'flag_raw' => isset($colIndex['flag_kepka_2027']) ? trim((string) ($row[$colIndex['flag_kepka_2027']] ?? '')) : '',
                    'offered_raw' => isset($colIndex['masuk_kuota_ditawarkan']) ? strtoupper(trim((string) ($row[$colIndex['masuk_kuota_ditawarkan']] ?? ''))) : '',
                    'reserve_raw' => isset($colIndex['cadangan']) ? strtoupper(trim((string) ($row[$colIndex['cadangan']] ?? ''))) : '',
                    'reason_raw' => isset($colIndex['keterangan']) ? trim((string) ($row[$colIndex['keterangan']] ?? '')) : '',
                ];
            }
        }

        $hasReserveCol = Schema::hasColumn('officers', 'kepka_2027_reserve');
        $updatedCount = 0;
        $notFoundRows = [];

        $officerByEmail = Officer::all()->keyBy(fn ($o) => strtolower(trim((string) $o->email)));

        foreach ($parsedItems as $item) {
            $emailKey = strtolower($item['email']);
            /** @var Officer|null $officer */
            $officer = $officerByEmail->get($emailKey);

            if (!$officer) {
                $notFoundRows[] = [
                    'row' => $item['row_num'],
                    'email' => $item['email'],
                    'nama_mitra' => $item['nama_mitra'] !== '' ? $item['nama_mitra'] : '-',
                    'kecamatan' => $item['kecamatan'] !== '' ? $item['kecamatan'] : '-',
                    'flag_input' => $item['flag_raw'] !== '' ? $item['flag_raw'] : '-',
                    'status_hasil' => 'Lolos tetapi Blacklist (Email tidak ditemukan di master KINTRA)',
                    'keterangan' => $item['reason_raw'] !== '' ? $item['reason_raw'] : '-',
                ];
                continue;
            }

            $flagCode = $labelToCode[strtolower($item['flag_raw'])] ?? null;
            if (!$flagCode) {
                $flagCode = 'rekomendasi';
            }

            $offered = in_array($item['offered_raw'], ['YA', 'YES', '1', 'TRUE'], true);
            $reserve = in_array($item['reserve_raw'], ['YA', 'YES', '1', 'TRUE'], true);

            if ($flagCode === 'ditawarkan_2027') {
                $offered = true;
                $reserve = false;
            } elseif (in_array($flagCode, ['kurang', 'blacklist'])) {
                $offered = false;
                $reserve = false;
            } elseif ($offered) {
                $reserve = false;
            }

            $updateData = [
                'kepka_2027_flag' => $flagCode,
                'kepka_2027_offered' => $offered,
                'kepka_2027_reason' => $item['reason_raw'] !== '' ? $item['reason_raw'] : $officer->kepka_2027_reason,
                'kepka_2027_updated_by' => Auth::id(),
                'kepka_2027_updated_at' => now(),
            ];
            if ($hasReserveCol) {
                $updateData['kepka_2027_reserve'] = $reserve;
            }

            $officer->update($updateData);
            $updatedCount++;
        }

        session(['kepka_2027_not_found' => $notFoundRows]);

        AuditLogger::log(
            'kepka2027.imported',
            "Import Kepka 2027: {$updatedCount} mitra diperbarui, " . count($notFoundRows) . " email tidak ditemukan (Lolos tetapi Blacklist).",
            null,
            null,
            ['updated_count' => $updatedCount, 'not_found_count' => count($notFoundRows)]
        );

        $totalQuota = max(1, (int) $request->input('quota', $this->getSavedTotalQuota()));
        $baselineActivityId = $request->input('baseline_activity_id') ? (int) $request->input('baseline_activity_id') : null;
        $quotaInfo = $this->calculateDistrictQuotas($totalQuota, $baselineActivityId);

        return response()->json([
            'success' => true,
            'message' => "Import selesai: {$updatedCount} mitra diperbarui." . (count($notFoundRows) > 0 ? ' ' . count($notFoundRows) . ' mitra tidak ditemukan (dianggap lolos tetapi blacklist).' : ''),
            'updated_count' => $updatedCount,
            'not_found_count' => count($notFoundRows),
            'not_found_rows' => $notFoundRows,
            'summary' => $quotaInfo['summary'],
            'districts' => $quotaInfo['districts'],
        ]);
    }

    /**
     * Export daftar mitra yang tidak ditemukan saat import (status: Lolos tetapi Blacklist) ke XLSX.
     */
    public function exportNotFound()
    {
        $rows = session('kepka_2027_not_found', []);
        $headers = [
            'No',
            'Baris Excel',
            'Email',
            'Nama Mitra (Excel)',
            'Kecamatan (Excel)',
            'Flag Input',
            'Status Hasil',
            'Keterangan',
        ];

        $data = [];
        $no = 1;
        foreach ($rows as $r) {
            $data[] = [
                $no++,
                $r['row'] ?? '-',
                $r['email'] ?? '-',
                $r['nama_mitra'] ?? '-',
                $r['kecamatan'] ?? '-',
                $r['flag_input'] ?? '-',
                $r['status_hasil'] ?? 'Lolos tetapi Blacklist',
                $r['keterangan'] ?? '-',
            ];
        }

        return ExcelHelper::downloadXlsx(
            'Mitra_Tidak_Ditemukan_Blacklist_Kepka2027_' . date('Ymd_His') . '.xlsx',
            $headers,
            $data,
            'Tidak Ditemukan'
        );
    }

    public function export(Request $request)
    {
        $format = $request->input('format', 'xlsx');
        $search = $request->input('search');
        $districtFilter = $request->input('district');
        $flagFilter = $request->input('kepka_flag');
        $offeredFilter = $request->input('offered_status');

        $evalAggSub = DB::table('evaluations')
            ->select(
                'evaluatee_officer_id',
                DB::raw('COUNT(*) as eval_count'),
                DB::raw('ROUND(SUM(average_score), 2) as total_score'),
                DB::raw('ROUND(AVG(average_score), 2) as avg_score')
            )
            ->groupBy('evaluatee_officer_id');

        $query = Officer::query()
            ->with('kepka2027UpdatedBy:id,name')
            ->leftJoinSub($evalAggSub, 'ev_agg', function ($join) {
                $join->on('officers.id', '=', 'ev_agg.evaluatee_officer_id');
            })
            ->select(
                'officers.*',
                DB::raw('COALESCE(ev_agg.eval_count, 0) as eval_count'),
                DB::raw('COALESCE(ev_agg.total_score, 0) as total_score'),
                DB::raw('ev_agg.avg_score as avg_score')
            );

        if (Schema::hasTable('kepka_2027_objections')) {
            $query->withCount('kepka2027Objections');
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('officers.name', 'like', "%{$search}%")
                  ->orWhere('officers.email', 'like', "%{$search}%")
                  ->orWhere('officers.sobat_id', 'like', "%{$search}%");
            });
        }
        if ($districtFilter) {
            $this->applyDistrictFilter($query, $districtFilter);
        }
        if (in_array($flagFilter, ['none', 'unflagged'], true)) {
            $query->whereNull('officers.kepka_2027_flag');
        } elseif ($flagFilter) {
            $query->where('officers.kepka_2027_flag', $flagFilter);
        }
        if ($offeredFilter === 'offered') {
            $query->where('officers.kepka_2027_offered', true);
        } elseif ($offeredFilter === 'reserve') {
            if (Schema::hasColumn('officers', 'kepka_2027_reserve')) {
                $query->where('officers.kepka_2027_reserve', true);
            }
        } elseif ($offeredFilter === 'not_offered') {
            $query->where('officers.kepka_2027_offered', false);
            if (Schema::hasColumn('officers', 'kepka_2027_reserve')) {
                $query->where('officers.kepka_2027_reserve', false);
            }
        }

        $officers = $query->orderBy('officers.kepka_2027_offered', 'desc')
            ->orderBy('ev_agg.avg_score', 'desc')
            ->orderBy('officers.name', 'asc')
            ->get();

        $kepkaFlags = Officer::getKepka2027Flags();

        $headers = [
            'No',
            'Nama Mitra',
            'SOBAT ID',
            'Email',
            'No HP',
            'Kecamatan',
            'Desa',
            'Jml Evaluasi',
            'Nilai Akhir (Rata-Rata)',
            'Grade',
            'Flag Master Sebelumnya',
            'Flag Kepka 2027',
            'Ditawarkan Kepka 2027',
            'Pemberi Nilai',
            'Jml Sanggahan',
            'Keterangan Kepka 2027',
        ];

        $data = [];
        $no = 1;
        foreach ($officers as $off) {
            $prevFlag = $off->is_blacklisted ? 'Blacklist' : ($off->is_recommended ? 'Rekomendasi Baik' : 'Standar/Netral');
            $kFlagLabel = $off->kepka_2027_flag ? ($kepkaFlags[$off->kepka_2027_flag]['label'] ?? $off->kepka_2027_flag) : 'Belum Dinilai';
            $data[] = [
                $no++,
                $off->name,
                $off->sobat_id ?? '-',
                $off->email,
                $off->phone ?? '-',
                $off->district ?? '-',
                $off->village ?? '-',
                $off->eval_count,
                $off->avg_score !== null ? $off->avg_score : '-',
                $off->grade ? ('Grade ' . $off->grade) : '-',
                $prevFlag,
                $kFlagLabel,
                $off->kepka_2027_offered ? 'YA (Masuk Kuota)' : ($off->kepka_2027_reserve ? 'CADANGAN' : 'TIDAK'),
                $off->kepka2027UpdatedBy?->name ?? '-',
                (int) ($off->kepka_2027_objections_count ?? 0),
                $off->kepka_2027_reason ?: '-',
            ];
        }

        if ($format === 'csv') {
            return ExcelHelper::downloadCsv('Seleksi_Mitra_Kepka_2027_' . date('Ymd_His') . '.csv', $headers, $data);
        }

        return ExcelHelper::downloadXlsx('Seleksi_Mitra_Kepka_2027_' . date('Ymd_His') . '.xlsx', $headers, $data, 'Seleksi Kepka 2027');
    }

    private function formatPastFlags(Officer $officer): array
    {
        $items = $officer->evaluationsReceived ?? collect();
        if ($items->isEmpty()) {
            return [];
        }

        $grouped = [];
        foreach ($items as $ev) {
            $normFlag = ($ev->is_blacklist_recommendation || $ev->flag_type === 'blacklist')
                ? 'blacklist'
                : (($ev->is_recommended || $ev->flag_type === 'rekomendasi_baik') ? 'rekomendasi_baik' : 'netral');

            if (!isset($grouped[$normFlag])) {
                $grouped[$normFlag] = [
                    'flag' => $normFlag,
                    'count' => 0,
                    'activities' => [],
                    'notes' => [],
                ];
            }
            $grouped[$normFlag]['count']++;
            $actLabel = $ev->activity ? ($ev->activity->code ?: $ev->activity->name) : '-';
            $grouped[$normFlag]['activities'][$actLabel] = true;
            $note = $ev->blacklist_reason ?: $ev->recommendation_reason;
            if ($note) {
                $grouped[$normFlag]['notes'][] = $note;
            }
        }

        return collect($grouped)->map(function ($g) {
            return [
                'flag' => $g['flag'],
                'count' => $g['count'],
                'activity' => implode(', ', array_keys($g['activities'])),
                'notes' => implode(' | ', array_unique(array_slice($g['notes'], 0, 2))),
            ];
        })->values()->toArray();
    }

    /**
     * Hitung kuota proporsional per kecamatan dari jumlah mitra SE 2026 (Metode Hamilton / Largest Remainder).
     */
    private function calculateDistrictQuotas(int $totalQuota, ?int $baselineActivityId = null): array
    {
        $baselineActivity = $baselineActivityId
            ? Activity::find($baselineActivityId)
            : Activity::where('year', 2026)
                ->where(function ($q) {
                    $q->where('code', 'like', '%SE%2026%')
                      ->orWhere('name', 'like', '%Sensus Ekonomi%2026%')
                      ->orWhere('name', 'like', '%SE 2026%')
                      ->orWhere('name', 'like', '%SE2026%');
                })
                ->first();

        if (!$baselineActivity) {
            $baselineActivity = Activity::where('year', 2026)->withCount('teams')->orderBy('teams_count', 'desc')->first();
        }

        $seCountsByDistrict = [];

        if ($baselineActivity) {
            $teams = ActivityTeam::with(['pml:id,district', 'members.ppl:id,district'])
                ->where('activity_id', $baselineActivity->id)
                ->get();

            $uniqueByDistrict = [];
            foreach ($teams as $team) {
                $isCross = stripos((string) $team->district, 'lintas') !== false;
                if ($team->pml) {
                    $d = $isCross ? ($team->pml->district ?: $team->district) : $team->district;
                    if ($d && stripos($d, 'lintas') === false) {
                        $normD = $this->normalizeDistrict($d);
                        $uniqueByDistrict[$normD][$team->pml->id] = true;
                    }
                }
                foreach ($team->members as $m) {
                    if ($m->ppl) {
                        $d = $isCross ? ($m->ppl->district ?: $team->district) : $team->district;
                        if ($d && stripos($d, 'lintas') === false) {
                            $normD = $this->normalizeDistrict($d);
                            $uniqueByDistrict[$normD][$m->ppl->id] = true;
                        }
                    }
                }
            }
            foreach ($uniqueByDistrict as $dName => $set) {
                $seCountsByDistrict[$dName] = count($set);
            }
        }

        if (empty($seCountsByDistrict)) {
            $rows = Officer::whereNotNull('district')
                ->where('district', '!=', '')
                ->select('district', DB::raw('COUNT(*) as cnt'))
                ->groupBy('district')
                ->orderBy('district')
                ->get();
            foreach ($rows as $r) {
                $normD = $this->normalizeDistrict($r->district);
                $seCountsByDistrict[$normD] = ($seCountsByDistrict[$normD] ?? 0) + (int) $r->cnt;
            }
        }

        ksort($seCountsByDistrict);
        $totalSe2026 = array_sum($seCountsByDistrict);

        $offeredCounts = [];
        $offeredRows = Officer::where('kepka_2027_offered', true)
            ->whereNotNull('district')
            ->select('district', DB::raw('COUNT(*) as cnt'))
            ->groupBy('district')
            ->get();
        foreach ($offeredRows as $r) {
            $normD = $this->normalizeDistrict($r->district);
            $offeredCounts[$normD] = ($offeredCounts[$normD] ?? 0) + (int) $r->cnt;
        }

        $flaggedCounts = [];
        $flaggedRows = Officer::whereNotNull('kepka_2027_flag')
            ->whereNotNull('district')
            ->select('district', DB::raw('COUNT(*) as cnt'))
            ->groupBy('district')
            ->get();
        foreach ($flaggedRows as $r) {
            $normD = $this->normalizeDistrict($r->district);
            $flaggedCounts[$normD] = ($flaggedCounts[$normD] ?? 0) + (int) $r->cnt;
        }

        $totalFlagged = Officer::whereNotNull('kepka_2027_flag')->count();

        $allocations = [];
        $allocatedSum = 0;
        foreach ($seCountsByDistrict as $dist => $count) {
            $exact = $totalSe2026 > 0 ? ($totalQuota * ($count / $totalSe2026)) : 0;
            $floorVal = (int) floor($exact);
            $allocations[$dist] = [
                'district' => $dist,
                'se2026_count' => $count,
                'quota' => $floorVal,
                'remainder' => $exact - $floorVal,
                'offered' => (int) ($offeredCounts[$dist] ?? 0),
            ];
            $allocatedSum += $floorVal;
        }

        $leftover = max(0, $totalQuota - $allocatedSum);
        if ($leftover > 0 && !empty($allocations)) {
            $sortedKeys = array_keys($allocations);
            usort($sortedKeys, fn($a, $b) => $allocations[$b]['remainder'] <=> $allocations[$a]['remainder']);
            for ($i = 0; $i < $leftover; $i++) {
                $k = $sortedKeys[$i % count($sortedKeys)];
                $allocations[$k]['quota']++;
            }
        }

        // Terapkan override kuota per kecamatan jika Admin sudah mengatur manual
        $savedDistrictQuotas = $this->getSavedDistrictQuotas();
        if (!empty($savedDistrictQuotas)) {
            foreach ($allocations as $dist => &$rowRef) {
                if (array_key_exists($dist, $savedDistrictQuotas)) {
                    $rowRef['quota'] = max(0, (int) $savedDistrictQuotas[$dist]);
                }
            }
            unset($rowRef);
            $totalQuota = max(1, array_sum(array_column($allocations, 'quota')));
        }

        $districts = [];
        $fullCount = 0;
        $totalOffered = 0;
        foreach ($allocations as $row) {
            $remaining = $row['quota'] - $row['offered'];
            $isFull = $row['quota'] > 0 && $row['offered'] >= $row['quota'];
            $isOver = $row['offered'] > $row['quota'];
            if ($isFull) $fullCount++;
            $totalOffered += $row['offered'];

            $districts[$row['district']] = [
                'district' => $row['district'],
                'district_key' => $row['district'],
                'se2026_count' => $row['se2026_count'],
                'quota' => $row['quota'],
                'offered' => $row['offered'],
                'flagged' => (int) ($flaggedCounts[$row['district']] ?? 0),
                'remaining' => $remaining,
                'is_full' => $isFull,
                'is_over' => $isOver,
                'percentage' => $row['quota'] > 0 ? min(100, round(($row['offered'] / $row['quota']) * 100, 1)) : 0,
            ];
        }

        return [
            'baseline_activity' => $baselineActivity,
            'districts' => $districts,
            'summary' => [
                'total_se2026' => $totalSe2026,
                'total_quota' => $totalQuota,
                'total_offered' => $totalOffered,
                'remaining' => $totalQuota - $totalOffered,
                'remaining_quota' => max(0, $totalQuota - $totalOffered),
                'full_districts' => $fullCount,
                'full_districts_count' => $fullCount,
                'total_flagged' => $totalFlagged,
                'total_districts' => count($districts),
            ],
        ];
    }

    private function getSavedSettings(): array
    {
        $path = storage_path('app/kepka2027_settings.json');
        if (is_file($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            if (is_array($data)) {
                return [
                    'total_quota' => isset($data['total_quota']) && (int) $data['total_quota'] > 0 ? (int) $data['total_quota'] : 500,
                    'district_quotas' => isset($data['district_quotas']) && is_array($data['district_quotas']) ? $data['district_quotas'] : [],
                ];
            }
        }
        return ['total_quota' => 500, 'district_quotas' => []];
    }

    private function getSavedTotalQuota(): int
    {
        return $this->getSavedSettings()['total_quota'];
    }

    private function getSavedDistrictQuotas(): array
    {
        return $this->getSavedSettings()['district_quotas'];
    }

    private function saveSettings(int $totalQuota, array $districtQuotas): void
    {
        $path = storage_path('app/kepka2027_settings.json');
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents($path, json_encode([
            'total_quota' => max(1, $totalQuota),
            'district_quotas' => $districtQuotas,
        ], JSON_PRETTY_PRINT));
    }

    private function applyDistrictFilter($query, string $districtFilter): void
    {
        $clean = $this->normalizeDistrict($districtFilter);
        $targets = $clean === 'WONOSOBO' ? ['WONOSOBO', 'UB'] : [$clean];

        $query->where(function ($q) use ($targets) {
            foreach ($targets as $target) {
                $q->orWhereRaw('UPPER(TRIM(officers.district)) = ?', [$target])
                  ->orWhereRaw('UPPER(TRIM(officers.district)) LIKE ?', ['%) ' . $target])
                  ->orWhereRaw('UPPER(TRIM(officers.district)) LIKE ?', ['%)' . $target]);
            }
        });
    }

    private function normalizeDistrict(?string $district): string
    {
        $trimmed = trim((string) $district);
        if ($trimmed === '') {
            return 'Tanpa Kecamatan';
        }
        $withoutCode = trim((string) preg_replace('/^\(\d+\)\s*/', '', $trimmed));
        $upper = strtoupper($withoutCode !== '' ? $withoutCode : $trimmed);
        if ($upper === 'UB') {
            return 'WONOSOBO';
        }
        return $upper;
    }
}
