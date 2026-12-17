<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Akun Administrator Utama BPS (Organik)
        User::updateOrCreate(
            ['email' => 'admin@bps.go.id'],
            [
                'name' => 'Administrator BPS',
                'nip' => '198001012005011001',
                'position' => 'Kepala / Administrator BPS',
                'password' => Hash::make('123456'),
                'role' => 'admin',
                'phone' => '081234567890',
                'district' => 'BPS',
                'village' => 'Kantor BPS',
            ]
        );

        $organikStaffs = [
            [
                'name' => 'Ahmad Fadli, S.Tr.Stat.',
                'email' => 'ahmad.fadli@bps.go.id',
                'nip' => '198805122010121002',
                'position' => 'Ketua Tim Sensus & Survei Lapangan',
                'phone' => '081234567891',
                'role' => 'organik',
            ],
            [
                'name' => 'Dewi Lestari, S.Si.',
                'email' => 'dewi.lestari@bps.go.id',
                'nip' => '199203152014032003',
                'position' => 'Statistisi Ahli Pertama (PJ Teknis)',
                'phone' => '081234567892',
                'role' => 'organik',
            ],
            [
                'name' => 'Rizky Pratama, M.E.',
                'email' => 'rizky.pratama@bps.go.id',
                'nip' => '199008202012121004',
                'position' => 'Penanggung Jawab Wilayah & Supervisi',
                'phone' => '081234567893',
                'role' => 'organik',
            ],
            [
                'name' => 'Siti Nurhaliza, S.Kom.',
                'email' => 'siti.nurhaliza@bps.go.id',
                'nip' => '199511102018012005',
                'position' => 'Pranata Komputer / Pengelola Data',
                'phone' => '081234567894',
                'role' => 'organik',
            ],
        ];

        foreach ($organikStaffs as $staff) {
            User::updateOrCreate(
                ['email' => $staff['email']],
                [
                    'name' => $staff['name'],
                    'nip' => $staff['nip'],
                    'position' => $staff['position'],
                    'phone' => $staff['phone'],
                    'role' => $staff['role'],
                    'password' => Hash::make('123456'),
                    'district' => 'BPS',
                    'village' => 'Kantor BPS',
                ]
            );
        }
    }
}

