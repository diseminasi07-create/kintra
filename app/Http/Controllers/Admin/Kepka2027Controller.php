<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Services\AuditLogger;
use App\Services\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Kepka2027Controller extends Controller
{
    public function index(Request $request)
    {
        $totalQuota = max(1, (int) $request->input('quota', 500));
        $baselineActivityId = $request->input('baseline_activity_id') ? (int) $request->input('baseline_activity_id') : null;

        $activities2026 = Activity::where('year', 2026)->orderBy('name')->get();
        if ($activities2026->isEmpty()) {
            $activities2026 = Activity::orderBy('year', 'desc')->orderBy('name')->get();
        }

        $quotaInfo = $this->calculateDistrictQuotas($totalQuota, $baselineActivityId);
        $districtQuotas = $quotaInfo['districts'];
        $baselineActivity = $quotaInfo['baseline_activity'];
        $overallSummary = $quotaInfo['summary'];

        $search = $request->input('search');
        $districtFilter = $request->input('district');
        $flagFilter = $request->input('kepka_flag');
        $offeredFilter = $request->input('offered_status');
        $sort = $request->input('sort', 'avg_desc');

        // Subquery for total & avg score per officer across evaluations
        $evalAggSub = DB::table('evaluations')
            ->select(
                'evaluatee_officer_id',
                DB::raw('COUNT(*) as eval_count'),
                DB::raw('ROUND(SUM(average_score), 2) as total_score'),
                DB::raw('ROUND(AVG(average_score), 2) as avg_score')
            )
            ->groupBy('evaluatee_officer_id');

        $query = Officer::query()
            ->leftJoinSub($evalAggSub, 'ev_agg', function ($join) {
                $join->on('officers.id', '=', 'ev_agg.evaluatee_officer_id');
            })
            ->select(
                'officers.*',
                DB::raw('COALESCE(ev_agg.eval_count, 0) as eval_count'),
                DB::raw('COALESCE(ev_agg.total_score, 0) as total_score'),
                DB::raw('ev_agg.avg_score as avg_score')
            );

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('officers.name', 'like', "%{$search}%")
                  ->orWhere('officers.email', 'like', "%{$search}%")
                  ->orWhere('officers.sobat_id', 'like', "%{$search}%")
                  ->orWhere('officers.village', 'like', "%{$search}%");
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

        $officers = $query->paginate(20)->withQueryString();

        // Load past evaluation flags for officers on current page
        $pageIds = $officers->pluck('id')->toArray();
        $pastFlagMap = [];
        if (!empty($pageIds)) {
            $pastEvals = Evaluation::with('activity:id,name,code,year')
                ->select([
                    'id',
                    'activity_id',
                    'evaluatee_officer_id',
                    'evaluation_type',
                    'flag_type',
                    'is_recommended',
                    'is_blacklist_recommendation',
                    'recommendation_reason',
                    'blacklist_reason',
                    'average_score',
                ])
                ->whereIn('evaluatee_officer_id', $pageIds)
                ->get()
                ->groupBy('evaluatee_officer_id');

            foreach ($pastEvals as $oid => $items) {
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

                $pastFlagMap[$oid] = collect($grouped)->map(function ($g) {
                    return [
                        'flag' => $g['flag'],
                        'count' => $g['count'],
                        'activity' => implode(', ', array_keys($g['activities'])),
                        'notes' => implode(' | ', array_unique(array_slice($g['notes'], 0, 2))),
                    ];
                })->values()->toArray();
            }
        }

        $kepkaFlags = Officer::getKepka2027Flags();
        $gradeInfo = Officer::getGradeInfo();

        return view('admin.kepka2027.index', compact(
            'officers',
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
            'pastFlagMap',
            'kepkaFlags',
            'gradeInfo'
        ));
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
        $totalQuota = max(1, (int) $request->input('quota', 500));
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

        // Check district & global quota warning after saving
        $warningMsg = null;
        if ($offered && !$wasOffered) {
            $quotaInfo = $this->calculateDistrictQuotas($totalQuota, $baselineActivityId);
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

        $redirect = back()->with('success', "Flag Kepka 2027 untuk {$officer->name} berhasil disimpan [{$flagLabel}].");
        if ($warningMsg) {
            $redirect->with('warning', $warningMsg);
        }

        return $redirect;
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
            ->leftJoinSub($evalAggSub, 'ev_agg', function ($join) {
                $join->on('officers.id', '=', 'ev_agg.evaluatee_officer_id');
            })
            ->select(
                'officers.*',
                DB::raw('COALESCE(ev_agg.eval_count, 0) as eval_count'),
                DB::raw('COALESCE(ev_agg.total_score, 0) as total_score'),
                DB::raw('ev_agg.avg_score as avg_score')
            );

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
                $off->kepka_2027_reason ?: '-',
            ];
        }

        if ($format === 'csv') {
            return ExcelHelper::downloadCsv('Seleksi_Mitra_Kepka_2027_' . date('Ymd_His') . '.csv', $headers, $data);
        }

        return ExcelHelper::downloadXlsx('Seleksi_Mitra_Kepka_2027_' . date('Ymd_His') . '.xlsx', $headers, $data, 'Seleksi Kepka 2027');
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

        // Fallback to all officers grouped by district if no team assignments exist in baseline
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

        // Count currently offered and flagged per district (merging UB into WONOSOBO)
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

        // Hamilton / Largest Remainder allocation to hit exact $totalQuota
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

    /**
     * Filter query berdasarkan nama kecamatan yang sudah dinormalisasi (mendukung format "(090) WONOSOBO", "WONOSOBO", maupun "UB").
     */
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

    /**
     * Normalisasi nama kecamatan: hapus prefix kode seperti "(090) ", kapitalisasi, dan gabungkan UB ke WONOSOBO.
     */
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
