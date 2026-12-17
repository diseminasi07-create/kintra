<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Nilai - {{ $activity->name }} ({{ $activity->year }})</title>
    
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            color: #111;
            margin: 20px;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            font-size: 14pt;
            text-transform: uppercase;
        }
        .header h3 {
            margin: 4px 0 0 0;
            font-size: 12pt;
            font-weight: normal;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 15px;
            font-size: 10pt;
        }
        .meta-table td {
            padding: 3px 6px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #333;
            padding: 6px 8px;
        }
        table.data-table th {
            background-color: #f0f0f0;
            text-align: center;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .sign-area {
            margin-top: 40px;
            width: 100%;
            display: flex;
            justify-content: space-between;
        }
        .sign-box {
            text-align: center;
            width: 250px;
            float: right;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 20px; padding: 10px; background: #e0f2fe; border: 1px solid #bae6fd; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #0284c7; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h2>BADAN PUSAT STATISTIK</h2>
        <h3>
            @if(($level ?? 'akhir') === 'kecamatan')
                REKAPITULASI EVALUASI KINERJA PER KECAMATAN
            @elseif(($level ?? 'akhir') === 'tim')
                REKAPITULASI EVALUASI KINERJA PER TIM LAPANGAN
            @else
                LAPORAN HASIL EVALUASI KINERJA PETUGAS LAPANGAN
            @endif
        </h3>
        <p style="margin: 3px 0 0 0; font-size: 10pt;">Kegiatan: <strong>{{ $activity->name }} (Tahun {{ $activity->year }})</strong></p>
    </div>

    <table class="meta-table">
        <tr>
            <td width="20%"><strong>Kegiatan</strong></td>
            <td width="30%">: {{ $activity->name }}</td>
            <td width="20%"><strong>Proporsi Bobot Tim</strong></td>
            <td width="30%">: {{ $activity->team_weight }}%</td>
        </tr>
        <tr>
            <td><strong>Tahun Pelaksanaan</strong></td>
            <td>: {{ $activity->year }}</td>
            <td><strong>Proporsi Bobot Organik</strong></td>
            <td>: {{ $activity->organik_weight }}%</td>
        </tr>
        <tr>
            <td><strong>Tanggal Cetak</strong></td>
            <td>: {{ date('d F Y, H:i') }} WIB</td>
            <td><strong>Total Petugas Tercatat</strong></td>
            <td>: {{ count($recapData) }} Petugas</td>
        </tr>
    </table>

    @if(in_array($level ?? 'akhir', ['kecamatan', 'tim']))
        <table class="data-table">
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="30%">{{ $level === 'kecamatan' ? 'Kecamatan' : 'Nama Tim' }}</th>
                    @if($level === 'tim')
                        <th width="15%">Kecamatan</th>
                    @endif
                    <th width="10%">Jml Petugas</th>
                    <th width="12%">Rata-rata Nilai Tim</th>
                    <th width="12%">Rata-rata Nilai Organik</th>
                    <th width="10%">Selisih (Gap)</th>
                    <th width="12%">Nilai Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($groupedSummary as $index => $row)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td><strong>{{ $row['label'] }}</strong></td>
                        @if($level === 'tim')
                            <td>{{ $row['sublabel'] }}</td>
                        @endif
                        <td class="text-center">{{ $row['count'] }} Orang</td>
                        <td class="text-center">{{ $row['team_score'] !== null ? number_format($row['team_score'], 2) : '-' }}</td>
                        <td class="text-center">{{ $row['organik_score'] !== null ? number_format($row['organik_score'], 2) : '-' }}</td>
                        <td class="text-center">{{ $row['gap'] !== null ? (($row['gap'] > 0 ? '+' : '') . number_format($row['gap'], 2)) : '-' }}</td>
                        <td class="text-center" style="font-weight: bold; background: #fafafa;">
                            {{ $row['final_score'] !== null ? number_format($row['final_score'], 2) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $level === 'tim' ? 8 : 7 }}" class="text-center" style="padding: 20px;">Tidak ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="22%">Nama Petugas</th>
                    <th width="12%">Kecamatan</th>
                    <th width="7%">Jabatan</th>
                    <th width="9%">Penilai Tim</th>
                    <th width="10%">Nilai Tim</th>
                    <th width="10%">Nilai Organik</th>
                    <th width="8%">Gap</th>
                    <th width="9%">Nilai Akhir</th>
                    <th width="9%">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recapData as $index => $row)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $row['officer']->name }}</strong>
                            <div style="font-size: 8pt; color: #555;">{{ $row['officer']->email }}</div>
                        </td>
                        <td>Kec. {{ $row['district'] }}</td>
                        <td class="text-center"><strong>{{ $row['role'] }}</strong></td>
                        <td class="text-center">{{ $row['team_count'] }} Orang</td>
                        <td class="text-center">{{ $row['team_score'] !== null ? number_format($row['team_score'], 2) : '-' }}</td>
                        <td class="text-center">{{ $row['organik_score'] !== null ? number_format($row['organik_score'], 2) : '-' }}</td>
                        <td class="text-center">{{ $row['score_gap'] !== null ? (($row['score_gap'] > 0 ? '+' : '') . number_format($row['score_gap'], 2)) : '-' }}</td>
                        <td class="text-center" style="font-weight: bold; background: #fafafa;">
                            {{ $row['final_score'] !== null ? number_format($row['final_score'], 2) : '-' }}
                        </td>
                        <td class="text-center" style="font-size: 8.5pt;">
                            {{ strtoupper($row['eval_status'] ?? ($row['organik_score'] !== null ? 'FINAL' : 'PROSES')) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 20px;">Tidak ada data.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div style="margin-top: 40px; float: right; width: 300px; text-align: center; font-size: 10pt;">
        <p style="margin-bottom: 60px;">
            Ditetapkan di: .......................<br>
            Pada Tanggal: {{ date('d F Y') }}<br>
            <strong>Koordinator / Pimpinan BPS</strong>
        </p>
        <p style="margin: 0; font-weight: bold; text-decoration: underline;">
            ( ..................................................... )
        </p>
        <p style="margin: 2px 0 0 0;">NIP. .....................................................</p>
    </div>

</body>
</html>
