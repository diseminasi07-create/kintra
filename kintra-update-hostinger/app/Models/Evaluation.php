<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'evaluator_user_id',
        'evaluator_officer_id',
        'evaluatee_officer_id',
        'evaluation_type',
        'c1_score',
        'c2_score',
        'c3_score',
        'c4_score',
        'c5_score',
        'average_score',
        'comments',
        'quick_tags',
        'is_blacklist_recommendation',
        'blacklist_reason',
        'flag_type',
        'is_recommended',
        'recommendation_reason',
        'grade',
        'grade_notes',
        'status',
        'finalized_at',
        'finalized_by',
    ];

    protected $casts = [
        'c1_score' => 'float',
        'c2_score' => 'float',
        'c3_score' => 'float',
        'c4_score' => 'float',
        'c5_score' => 'float',
        'average_score' => 'float',
        'quick_tags' => 'array',
        'is_blacklist_recommendation' => 'boolean',
        'is_recommended' => 'boolean',
        'finalized_at' => 'datetime',
    ];

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isFinal(): bool
    {
        return ($this->status ?? 'final') === 'final';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public static function getQuickTags(): array
    {
        return [
            'positive' => [
                'Akurasi Data Tinggi',
                'Tepat Waktu & Target Terpenuhi',
                'Patuh SOP Lapangan',
                'Komunikasi & Etika Baik',
                'Koordinasi Responsif',
            ],
            'improvement' => [
                'Perlu Pembinaan Kualitas Data',
                'Keterlambatan Penyelesaian Target',
                'Kurang Patuh SOP/Supervisi',
                'Kendala Komunikasi Responden',
                'Koordinasi Lapangan Lambat',
            ],
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function evaluatorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_user_id');
    }

    public function evaluatorOfficer(): BelongsTo
    {
        return $this->belongsTo(Officer::class, 'evaluator_officer_id');
    }

    public function evaluateeOfficer(): BelongsTo
    {
        return $this->belongsTo(Officer::class, 'evaluatee_officer_id');
    }

    public static function getCriteriaInfo(): array
    {
        return [
            'c1' => [
                'title' => 'Kualitas dan Akurasi Data',
                'ppl_rubric' => 'Kelengkapan isian kuesioner, ketepatan pengodean jenis usaha (KBLI), serta konsistensi logis jawaban responden (seperti angka omzet vs jumlah tenaga kerja).',
                'pml_rubric' => 'Ketelitian dalam mendeteksi kesalahan atau anomali data hasil pendataan PPL sebelum data dikirim/diunggah ke sistem pusat.',
                'pengolahan_rubric' => 'Ketelitian melakukan editing, coding (KBLI/KBJI), entri data, dan pembersihan anomali/error validasi pada dokumen atau sistem pengolahan.',
            ],
            'c2' => [
                'title' => 'Ketepatan Waktu dan Pencapaian Target (Output)',
                'ppl_rubric' => 'Kesesuaian jumlah target responden/usaha yang didata harian dengan jadwal yang ditentukan (alokasi beban kerja).',
                'pml_rubric' => 'Ketepatan waktu dalam memeriksa, memverifikasi, dan menyetujui (approve) dokumen/data masukan dari seluruh PPL di bawah supervisinya.',
                'pengolahan_rubric' => 'Kecepatan dan ketepatan waktu dalam menyelesaikan target batch dokumen/entri data sesuai jadwal pengolahan yang ditetapkan.',
            ],
            'c3' => [
                'title' => 'Kepatuhan pada Standar Operasional Prosedur (SOP)',
                'ppl_rubric' => 'Kepatuhan mendatangi langsung lokasi usaha (bukan reka ulang/tembakan), penggunaan peta/aplikasi sesuai batas wilayah tugas (Blok Sensus), serta tata cara wawancara yang benar.',
                'pml_rubric' => 'Intensitas pelaksanaan pendampingan (supervisi langsung) ke lapangan dan kepatuhan melakukan pemeriksaan ulang sesuai persentase sampel yang diwajibkan.',
                'pengolahan_rubric' => 'Kepatuhan mengikuti aturan validasi, alur penerimaan-pengembalian dokumen (receiving-batching), serta menjaga kerahasiaan dokumen/data responden.',
            ],
            'c4' => [
                'title' => 'Sikap Kerja, Etika, dan Komunikasi',
                'ppl_rubric' => 'Keramahan, sopan santun, dan kemampuan membina hubungan baik dengan pemilik usaha/responden, terutama menghadapi responden yang enggan memberikan data keuangan.',
                'pml_rubric' => 'Kemampuan membantu PPL menyelesaikan penolakan responden (hardcore refusal) dan menjaga kerahasiaan data usaha sesuai UU Statistik.',
                'pengolahan_rubric' => 'Sikap kerja yang telaten, disiplin, komunikatif saat konfirmasi isian dokumen dengan PML/PPL, serta menjaga integritas dan etika ruang pengolahan.',
            ],
            'c5' => [
                'title' => 'Keaktifan Koordinasi dan Pemecahan Masalah',
                'ppl_rubric' => 'Kecepatan melaporkan kendala lapangan (seperti usaha tutup, pindah alamat, atau alamat tidak ditemukan) kepada PML.',
                'pml_rubric' => 'Responsivitas dalam memberikan solusi atas kendala teknis PPL dan kelancaran koordinasi berjenjang dengan Koordinator Sensus Kecamatan (Koseka) atau BPS Kab/Kota.',
                'pengolahan_rubric' => 'Keaktifan melaporkan temuan inkonsistensi dokumen/error sistem kepada pengawas pengolahan atau admin BPS serta membantu penelusuran solusi.',
            ],
        ];
    }
}
