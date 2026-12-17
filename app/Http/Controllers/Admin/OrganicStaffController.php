<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OrganicStaffController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');

        $query = User::whereIn('role', ['admin', 'organik', 'viewer'])->orderBy('role', 'asc')->orderBy('name', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        $staffs = $query->paginate(15)->withQueryString();

        return view('admin.organiks.index', compact('staffs', 'search', 'role'));
    }

    public function create()
    {
        return view('admin.organiks.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:organik,admin,viewer'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama pegawai wajib diisi.',
            'email.required' => 'Email BPS pegawai wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar di sistem.',
            'role.required' => 'Hak akses / peran wajib dipilih.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?? null,
            'email' => strtolower(trim($validated['email'])),
            'position' => $validated['position'] ?? 'Pegawai Organik BPS',
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password'] ?: '123456'),
        ]);

        return redirect()->route('admin.organiks.index')->with('success', "Pegawai Organik {$user->name} berhasil ditambahkan ke sistem.");
    }

    public function edit(User $organik)
    {
        return view('admin.organiks.edit', ['staff' => $organik]);
    }

    public function update(Request $request, User $organik)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $organik->id],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:organik,admin,viewer'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $organik->name = $validated['name'];
        $organik->nip = $validated['nip'] ?? null;
        $organik->email = strtolower(trim($validated['email']));
        $organik->position = $validated['position'] ?? $organik->position;
        $organik->phone = $validated['phone'] ?? null;
        $organik->role = $validated['role'];

        if (!empty($validated['password'])) {
            $organik->password = Hash::make($validated['password']);
        }

        $organik->save();

        return redirect()->route('admin.organiks.index')->with('success', "Data Pegawai Organik {$organik->name} berhasil diperbarui.");
    }

    public function resetPassword(User $organik)
    {
        $organik->password = Hash::make('123456');
        $organik->save();

        return back()->with('success', "Password untuk akun {$organik->email} berhasil di-reset ke default '123456'.");
    }

    public function destroy(User $organik)
    {
        if (Auth::id() === $organik->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $name = $organik->name;
        $organik->delete();

        return redirect()->route('admin.organiks.index')->with('success', "Pegawai Organik {$name} berhasil dihapus.");
    }

    public function export(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');

        $query = User::whereIn('role', ['admin', 'organik', 'viewer'])->orderBy('role', 'asc')->orderBy('name', 'asc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        $staffs = $query->get();

        $headers = ['No', 'NIP', 'Nama Pegawai', 'Email BPS', 'Jabatan / Tim Kerja', 'No HP / Kontak', 'Hak Akses'];
        $data = [];
        $no = 1;

        foreach ($staffs as $staff) {
            $data[] = [
                $no++,
                $staff->nip ? (string) $staff->nip : '-',
                $staff->name,
                $staff->email,
                $staff->position ?: 'Pegawai Organik BPS',
                $staff->phone ?: '-',
                $staff->role === 'admin' ? 'Administrator' : 'Pegawai Organik',
            ];
        }

        $filename = 'Data_Pegawai_Organik_BPS_' . date('Ymd_His') . '.xlsx';

        return ExcelHelper::downloadXlsx($filename, $headers, $data, 'Pegawai Organik');
    }

    public function downloadTemplate()
    {
        $headers = ['NIP', 'Nama', 'Email', 'Jabatan_TimKerja', 'No_HP', 'Role'];
        $sampleData = [
            ['198501012010011001', 'Ahmad Fadli, S.Tr.Stat.', 'ahmad.fadli@bps.go.id', 'Ketua Tim Sensus & Survei', '081234567891', 'organik'],
            ['199002022014022002', 'Dewi Lestari, S.Si.', 'dewi.lestari@bps.go.id', 'Statistisi Ahli Pertama', '081234567892', 'organik'],
            ['199203032015031003', 'Rizky Pratama, M.E.', 'rizky.pratama@bps.go.id', 'Penanggung Jawab Teknis Lapangan', '081234567893', 'organik'],
        ];

        return ExcelHelper::downloadXlsx('template_import_pegawai_organik.xlsx', $headers, $sampleData, 'Pegawai_Organik');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Silakan pilih file spreadsheet yang akan diunggah.',
        ]);

        $file = $request->file('file');
        $rows = ExcelHelper::readFileToArray($file->getRealPath());

        if (count($rows) <= 1) {
            return back()->with('error', 'File kosong atau hanya berisi baris header.');
        }

        $headerRow = array_map('strtolower', array_map('trim', $rows[0]));
        $nipIdx = array_search('nip', $headerRow);
        $nameIdx = array_search('nama', $headerRow);
        $emailIdx = array_search('email', $headerRow);
        $posIdx = array_search('jabatan_timkerja', $headerRow);
        if ($posIdx === false) $posIdx = array_search('jabatan', $headerRow);
        $phoneIdx = array_search('no_hp', $headerRow);
        $roleIdx = array_search('role', $headerRow);

        if ($emailIdx === false || $nameIdx === false) {
            return back()->with('error', 'Format kolom header tidak sesuai. Kolom wajib: Nama, Email. Silakan gunakan template yang disediakan.');
        }

        $imported = 0;
        $updated = 0;

        DB::beginTransaction();
        try {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $name = trim($row[$nameIdx] ?? '');
                $email = strtolower(trim($row[$emailIdx] ?? ''));
                $nip = $nipIdx !== false ? trim($row[$nipIdx] ?? '') : null;
                $pos = $posIdx !== false ? trim($row[$posIdx] ?? '') : 'Pegawai Organik BPS';
                $phone = $phoneIdx !== false ? trim($row[$phoneIdx] ?? '') : null;
                $role = $roleIdx !== false && in_array(strtolower(trim($row[$roleIdx] ?? '')), ['admin', 'organik']) ? strtolower(trim($row[$roleIdx])) : 'organik';

                if (empty($email) || empty($name)) continue;

                $user = User::where('email', $email)->first();
                if (!$user) {
                    User::create([
                        'name' => $name,
                        'nip' => $nip,
                        'email' => $email,
                        'position' => $pos,
                        'phone' => $phone,
                        'role' => $role,
                        'password' => Hash::make('123456'),
                    ]);
                    $imported++;
                } else {
                    $user->update([
                        'name' => $name,
                        'nip' => $nip ?: $user->nip,
                        'position' => $pos ?: $user->position,
                        'phone' => $phone ?: $user->phone,
                        'role' => $role,
                    ]);
                    $updated++;
                }
            }

            DB::commit();
            return redirect()->route('admin.organiks.index')->with('success', "Import selesai. Berhasil menambahkan {$imported} pegawai dan memperbarui {$updated} data pegawai.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat import: ' . $e->getMessage());
        }
    }
}
