<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Officer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OfficerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $district = $request->input('district');
        $status = $request->input('status');
        $assignment = $request->input('assignment');
        $grade = $request->input('grade');

        $districts = Officer::whereNotNull('district')->where('district', '!=', '')->distinct()->orderBy('district')->pluck('district');

        $query = Officer::with('user')->orderBy('is_blacklisted', 'desc')->orderBy('name', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('sobat_id', 'like', "%{$search}%")
                  ->orWhere('village', 'like', "%{$search}%");
            });
        }

        if ($district) {
            $query->where('district', $district);
        }

        if ($status === 'blacklisted') {
            $query->where('is_blacklisted', true);
        } elseif ($status === 'recommended') {
            $query->where('is_recommended', true);
        } elseif ($status === 'active') {
            $query->where('is_blacklisted', false);
        }

        if ($assignment === 'assigned') {
            $query->where(function ($q) {
                $q->whereHas('pmlTeams')->orWhereHas('pplTeamMemberships');
            });
        } elseif ($assignment === 'unassigned') {
            $query->whereDoesntHave('pmlTeams')->whereDoesntHave('pplTeamMemberships');
        }

        if ($grade === 'none') {
            $query->whereNull('grade');
        } elseif (in_array($grade, ['A', 'B', 'C', 'D', 'E'])) {
            $query->where('grade', $grade);
        }

        $officers = $query->paginate(15)->withQueryString();
        $gradeInfo = Officer::getGradeInfo();

        return view('admin.officers.index', compact('officers', 'districts', 'search', 'district', 'status', 'assignment', 'grade', 'gradeInfo'));
    }

    public function create()
    {
        return view('admin.officers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sobat_id' => ['nullable', 'string', 'max:50', 'unique:officers,sobat_id'],
            'email' => ['required', 'email', 'max:255', 'unique:officers,email', 'unique:users,email'],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'district' => ['required', 'string', 'max:100'],
            'village' => ['required', 'string', 'max:100'],
            'is_blacklisted' => ['nullable', 'boolean'],
            'blacklist_reason' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama petugas wajib diisi.',
            'sobat_id.unique' => 'SOBAT ID ini sudah terdaftar pada petugas lain.',
            'email.required' => 'Email petugas wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar di sistem.',
            'phone.regex' => 'Format nomor HP tidak valid (8-20 digit/angka).',
            'district.required' => 'Kecamatan wajib diisi.',
            'village.required' => 'Desa / Kelurahan wajib diisi.',
        ]);

        $validated['is_blacklisted'] = $request->boolean('is_blacklisted');

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make('123456'), // Default password
                'role' => 'mitra',
                'phone' => $validated['phone'] ?? null,
                'district' => $validated['district'],
                'village' => $validated['village'],
            ]);

            $officer = Officer::create([
                'user_id' => $user->id,
                'sobat_id' => $validated['sobat_id'] ?? null,
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['email'])),
                'phone' => $validated['phone'] ?? null,
                'district' => $validated['district'],
                'village' => $validated['village'],
                'is_blacklisted' => $validated['is_blacklisted'],
                'blacklist_reason' => $validated['blacklist_reason'] ?? null,
            ]);

            AuditLogger::log('officer.created', "Menambahkan petugas mitra baru: {$officer->name} ({$officer->email}).", $officer);
        });

        return redirect()->route('admin.officers.index')->with('success', "Petugas {$validated['name']} berhasil ditambahkan.");
    }

    public function edit(Officer $officer)
    {
        return view('admin.officers.edit', compact('officer'));
    }

    public function update(Request $request, Officer $officer)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:officers,email,' . $officer->id, 'unique:users,email,' . ($officer->user_id ?? 0)],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['required', 'string', 'max:100'],
            'village' => ['required', 'string', 'max:100'],
            'is_blacklisted' => ['nullable', 'boolean'],
            'blacklist_reason' => ['nullable', 'string'],
        ]);

        $validated['is_blacklisted'] = $request->boolean('is_blacklisted');

        DB::transaction(function () use ($officer, $validated) {
            $officer->update($validated);

            if ($officer->user) {
                $officer->user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'district' => $validated['district'],
                    'village' => $validated['village'],
                ]);
            }
        });

        return redirect()->route('admin.officers.index')->with('success', 'Data petugas berhasil diperbarui.');
    }

    public function toggleBlacklist(Request $request, Officer $officer)
    {
        $officer->is_blacklisted = !$officer->is_blacklisted;
        if ($officer->is_blacklisted) {
            $officer->blacklist_reason = $request->input('blacklist_reason', 'Ditandai Blacklist oleh Administrator Organik BPS.');
        } else {
            $officer->blacklist_reason = null;
        }
        $officer->save();

        $statusStr = $officer->is_blacklisted ? 'dimasukkan ke daftar Blacklist (Internal BPS)' : 'dihapus dari daftar Blacklist';
        return back()->with('success', "Petugas {$officer->name} berhasil {$statusStr}.");
    }

    public function resetPassword(Officer $officer)
    {
        if ($officer->user) {
            $officer->user->update([
                'password' => Hash::make('123456'),
            ]);
            return back()->with('success', "Password untuk akun {$officer->email} berhasil di-reset ke default '123456'.");
        }

        return back()->with('error', 'Akun pengguna untuk petugas ini tidak ditemukan.');
    }

    public function destroy(Officer $officer)
    {
        DB::transaction(function () use ($officer) {
            if ($officer->user) {
                $officer->user->delete();
            }
            $officer->delete();
        });

        return redirect()->route('admin.officers.index')->with('success', 'Petugas berhasil dihapus.');
    }

    /**
     * Export Officers data to Excel XLSX
     */
    public function export(Request $request)
    {
        $search = $request->input('search');
        $district = $request->input('district');
        $status = $request->input('status');

        $query = Officer::with('user')->orderBy('is_blacklisted', 'desc')->orderBy('name', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('village', 'like', "%{$search}%");
            });
        }

        if ($district) {
            $query->where('district', $district);
        }

        if ($status === 'blacklisted') {
            $query->where('is_blacklisted', true);
        } elseif ($status === 'active') {
            $query->where('is_blacklisted', false);
        }

        $officers = $query->get();
        $gradeInfo = Officer::getGradeInfo();

        $headers = ['No', 'Nama Petugas', 'Email', 'No HP', 'Kecamatan', 'Desa', 'Grade', 'Rekomendasi Survei', 'Status'];
        $data = [];
        $no = 1;

        foreach ($officers as $officer) {
            $gMeta = $officer->grade ? ($gradeInfo[$officer->grade] ?? null) : null;
            $data[] = [
                $no++,
                $officer->name,
                $officer->email,
                $officer->phone ?: ($officer->user?->phone ?: '-'),
                $officer->district ?: '-',
                $officer->village ?: '-',
                $officer->grade ? ('Grade ' . $officer->grade) : '-',
                $gMeta ? $gMeta['recommendation'] : '-',
                $officer->is_blacklisted ? 'Blacklist (' . ($officer->blacklist_reason ?: 'Internal BPS') . ')' : 'Aktif',
            ];
        }

        $filename = 'Data_Mitra_Petugas_' . date('Ymd_His') . '.xlsx';

        return ExcelHelper::downloadXlsx($filename, $headers, $data, 'Mitra Petugas');
    }

    /**
     * Download Template XLSX for Officer Import
     */
    public function downloadTemplate()
    {
        $headers = ['Email', 'Nama', 'Kecamatan', 'Desa', 'No_HP'];
        $sampleData = [
            ['budi.santoso@bps.go.id', 'Budi Santoso', 'Blora', 'Kunduran', '081234567801'],
            ['siti.aminah@bps.go.id', 'Siti Aminah', 'Blora', 'Tempelan', '081234567802'],
            ['ahmad.fauzi@bps.go.id', 'Ahmad Fauzi', 'Cepu', 'Balun', '081234567803'],
            ['rina.wijayanti@bps.go.id', 'Rina Wijayanti', 'Cepu', 'Cepu', '081234567804'],
            ['eko.prasetyo@bps.go.id', 'Eko Prasetyo', 'Jepon', 'Turirejo', '081234567805'],
        ];

        return ExcelHelper::downloadXlsx('template_import_petugas.xlsx', $headers, $sampleData, 'Petugas');
    }

    /**
     * Import Officers from XLSX/CSV
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'], // Max 5MB
        ], [
            'file.required' => 'Silakan pilih file spreadsheet (.xlsx / .csv) yang akan diunggah.',
            'file.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
        ]);

        $file = $request->file('file');
        $rows = ExcelHelper::readFileToArray($file->getRealPath());

        if (count($rows) <= 1) {
            return back()->with('error', 'File kosong atau hanya berisi baris header.');
        }

        // Header mapping
        $headerRow = array_map('strtolower', array_map('trim', $rows[0]));
        $emailIdx = array_search('email', $headerRow);
        $nameIdx = array_search('nama', $headerRow);
        $districtIdx = array_search('kecamatan', $headerRow);
        $villageIdx = array_search('desa', $headerRow);
        $phoneIdx = array_search('no_hp', $headerRow);
        if ($phoneIdx === false) {
            $phoneIdx = array_search('telepon', $headerRow);
        }
        if ($phoneIdx === false) {
            $phoneIdx = array_search('hp', $headerRow);
        }
        $sobatIdx = array_search('sobat_id', $headerRow);
        if ($sobatIdx === false) {
            $sobatIdx = array_search('sobat id', $headerRow);
        }

        if ($emailIdx === false || $nameIdx === false || $districtIdx === false || $villageIdx === false) {
            return back()->with('error', 'Format kolom header tidak sesuai. Kolom wajib: Email, Nama, Kecamatan, Desa. (Opsional: No_HP, SOBAT_ID). Silakan gunakan template yang telah disediakan.');
        }

        $imported = 0;
        $updated = 0;
        $errors = [];
        $seenEmails = [];
        $seenSobatIds = [];

        DB::beginTransaction();
        try {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $email = strtolower(trim($row[$emailIdx] ?? ''));
                $name = trim($row[$nameIdx] ?? '');
                $district = trim($row[$districtIdx] ?? '');
                $village = trim($row[$villageIdx] ?? '');
                $phone = $phoneIdx !== false ? trim($row[$phoneIdx] ?? '') : null;
                $sobatId = $sobatIdx !== false ? trim($row[$sobatIdx] ?? '') : null;

                if (empty($email) || empty($name)) {
                    $errors[] = "Baris " . ($i + 1) . ": Email atau Nama kosong, dilewati.";
                    continue;
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Baris " . ($i + 1) . ": Format email '{$email}' tidak valid.";
                    continue;
                }

                if (isset($seenEmails[$email])) {
                    $errors[] = "Baris " . ($i + 1) . ": Duplikasi email '{$email}' di dalam file import.";
                    continue;
                }
                $seenEmails[$email] = true;

                if ($phone && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
                    $errors[] = "Baris " . ($i + 1) . ": Format No HP '{$phone}' untuk '{$name}' kurang valid.";
                }

                if ($sobatId) {
                    if (isset($seenSobatIds[$sobatId])) {
                        $errors[] = "Baris " . ($i + 1) . ": Duplikasi SOBAT ID '{$sobatId}' di dalam file import.";
                        continue;
                    }
                    $existingSobat = Officer::where('sobat_id', $sobatId)->where('email', '!=', $email)->first();
                    if ($existingSobat) {
                        $errors[] = "Baris " . ($i + 1) . ": SOBAT ID '{$sobatId}' sudah dipakai oleh {$existingSobat->name}.";
                        continue;
                    }
                    $seenSobatIds[$sobatId] = true;
                }

                // Check or Create User
                $user = User::where('email', $email)->first();
                if (!$user) {
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make('123456'),
                        'role' => 'mitra',
                        'phone' => $phone,
                        'district' => $district,
                        'village' => $village,
                    ]);
                    $imported++;
                } else {
                    $user->update([
                        'name' => $name,
                        'phone' => $phone ?: $user->phone,
                        'district' => $district ?: $user->district,
                        'village' => $village ?: $user->village,
                    ]);
                    $updated++;
                }

                // Check or Create Officer
                $officer = Officer::where('email', $email)->first();
                if (!$officer) {
                    Officer::create([
                        'user_id' => $user->id,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'district' => $district,
                        'village' => $village,
                    ]);
                } else {
                    $officer->update([
                        'user_id' => $user->id,
                        'name' => $name,
                        'phone' => $phone ?: $officer->phone,
                        'district' => $district ?: $officer->district,
                        'village' => $village ?: $officer->village,
                    ]);
                }
            }

            DB::commit();

            $msg = "Import selesai. Berhasil menambahkan {$imported} petugas baru dan memperbarui {$updated} data petugas.";
            if (!empty($errors)) {
                $msg .= " Catatan peringatan: " . implode(', ', array_slice($errors, 0, 3));
            }

            return redirect()->route('admin.officers.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat memproses import: ' . $e->getMessage());
        }
    }
}
