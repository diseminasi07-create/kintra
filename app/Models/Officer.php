<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Officer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sobat_id',
        'name',
        'email',
        'phone',
        'district',
        'village',
        'is_blacklisted',
        'blacklist_reason',
        'is_recommended',
        'recommendation_reason',
        'grade',
        'grade_notes',
        'kepka_2027_flag',
        'kepka_2027_reason',
        'kepka_2027_offered',
        'kepka_2027_reserve',
        'kepka_2027_updated_by',
        'kepka_2027_updated_at',
    ];

    protected $casts = [
        'is_blacklisted' => 'boolean',
        'is_recommended' => 'boolean',
        'kepka_2027_offered' => 'boolean',
        'kepka_2027_reserve' => 'boolean',
        'kepka_2027_updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pmlTeams(): HasMany
    {
        return $this->hasMany(ActivityTeam::class, 'pml_officer_id');
    }

    public function pplTeamMemberships(): HasMany
    {
        return $this->hasMany(ActivityTeamMember::class, 'ppl_officer_id');
    }

    public function evaluationsReceived(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluatee_officer_id');
    }

    public function evaluationsGiven(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'evaluator_officer_id');
    }

    public function processingActivities(): HasMany
    {
        return $this->hasMany(ActivityProcessingOfficer::class, 'officer_id');
    }

    public function kepka2027UpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kepka_2027_updated_by');
    }

    public function kepka2027Objections(): HasMany
    {
        return $this->hasMany(Kepka2027Objection::class, 'officer_id')->latest();
    }

    public static function getKepka2027Flags(): array
    {
        return [
            'ditawarkan_2027' => [
                'code' => 'ditawarkan_2027',
                'label' => 'Sudah Ditawarkan Kegiatan 2027',
                'description' => 'Mitra layak dan sudah/siap ditawarkan untuk kegiatan Kepka 2027.',
                'badge' => 'bg-teal-100 text-teal-800 border-teal-300',
                'badge_class' => 'bg-teal-100 text-teal-800 border-teal-300',
                'card_active' => 'bg-teal-50 border-teal-500 ring-2 ring-teal-300/60',
                'default_offered' => true,
            ],
            'sangat_direkomendasikan' => [
                'code' => 'sangat_direkomendasikan',
                'label' => 'Sangat Direkomendasikan',
                'description' => 'Kinerja unggul, sangat layak diprioritaskan menjadi mitra Kepka 2027.',
                'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'card_active' => 'bg-emerald-50 border-emerald-500 ring-2 ring-emerald-300/60',
                'default_offered' => true,
            ],
            'rekomendasi' => [
                'code' => 'rekomendasi',
                'label' => 'Rekomendasi',
                'description' => 'Kinerja baik dan memenuhi syarat untuk ditawarkan menjadi mitra Kepka 2027.',
                'badge' => 'bg-blue-100 text-blue-800 border-blue-300',
                'badge_class' => 'bg-blue-100 text-blue-800 border-blue-300',
                'card_active' => 'bg-blue-50 border-blue-500 ring-2 ring-blue-300/60',
                'default_offered' => true,
            ],
            'sedang' => [
                'code' => 'sedang',
                'label' => 'Sedang',
                'description' => 'Kinerja cukup/standar; dipertimbangkan bila kuota masih tersedia.',
                'badge' => 'bg-amber-100 text-amber-800 border-amber-300',
                'badge_class' => 'bg-amber-100 text-amber-800 border-amber-300',
                'card_active' => 'bg-amber-50 border-amber-500 ring-2 ring-amber-300/60',
                'default_offered' => false,
            ],
            'kurang' => [
                'code' => 'kurang',
                'label' => 'Kurang',
                'description' => 'Perlu pembinaan atau kurang direkomendasikan untuk penawaran 2027.',
                'badge' => 'bg-orange-100 text-orange-800 border-orange-300',
                'badge_class' => 'bg-orange-100 text-orange-800 border-orange-300',
                'card_active' => 'bg-orange-50 border-orange-500 ring-2 ring-orange-300/60',
                'default_offered' => false,
            ],
            'blacklist' => [
                'code' => 'blacklist',
                'label' => 'Blacklist',
                'description' => 'Pelanggaran berat / integritas; tidak direkomendasikan untuk Kepka 2027.',
                'badge' => 'bg-rose-100 text-rose-800 border-rose-300',
                'badge_class' => 'bg-rose-100 text-rose-800 border-rose-300',
                'card_active' => 'bg-rose-50 border-rose-500 ring-2 ring-rose-300/60',
                'default_offered' => false,
            ],
        ];
    }

    public static function getGradeInfo(): array
    {
        return [
            'A' => [
                'code' => 'A',
                'title' => 'Grade A (Elite / Serba Bisa)',
                'short' => 'Elite / Serba Bisa',
                'description' => 'Tangguh fisik, sangat telaten/detail, loyalitas tinggi, dan menjaga kerahasiaan data.',
                'criteria' => 'Skor rata-rata >= 4.5',
                'recommendation' => 'Semua survei prioritas (Sensus, Susenas, Sakernas, Wilkerstat medan sulit).',
                'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'card_active' => 'bg-emerald-50 border-emerald-400 ring-2 ring-emerald-300/50',
            ],
            'B' => [
                'code' => 'B',
                'title' => 'Grade B (Spesialis Lapangan Berat / Fisik)',
                'short' => 'Spesialis Fisik',
                'description' => 'Daya jelajah/fisik tinggi di medan sulit, loyal terhadap target/penugasan mendadak, dan aman menjaga data, namun ketelatenan instrumen panjang standar.',
                'criteria' => 'Skor Fisik & Loyalitas >= 4.2, Skor Ketelatenan < 4.2',
                'recommendation' => 'Wilkerstat/Pemetaan SLS, Sensus door-to-door, Survei Pertanian/Ubinan.',
                'badge_class' => 'bg-blue-100 text-blue-800 border-blue-300',
                'card_active' => 'bg-blue-50 border-blue-400 ring-2 ring-blue-300/50',
            ],
            'C' => [
                'code' => 'C',
                'title' => 'Grade C (Spesialis Ketelatenan / Instrumen Kompleks)',
                'short' => 'Spesialis Ketelatenan',
                'description' => 'Sangat telaten, sabar wawancara mendalam, minim anomali/error validasi, dan rapi pengisian CAPI/PAPI.',
                'criteria' => 'Skor Ketelatenan >= 4.2, Skor Fisik < 4.2',
                'recommendation' => 'Susenas (Kor & Modul), Sakernas, SBH, Survei Perusahaan/VHTS.',
                'badge_class' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                'card_active' => 'bg-indigo-50 border-indigo-400 ring-2 ring-indigo-300/50',
            ],
            'D' => [
                'code' => 'D',
                'title' => 'Grade D (Standar / Operasional Umum)',
                'short' => 'Standar / Umum',
                'description' => 'Cukup kompeten untuk beban standar, namun masih butuh pendampingan PML.',
                'criteria' => 'Skor rata-rata 3.0 - 3.9',
                'recommendation' => 'Survei rutin berskala ringan-menengah (Survei Harga, bulanan/triwulanan).',
                'badge_class' => 'bg-amber-100 text-amber-800 border-amber-300',
                'card_active' => 'bg-amber-50 border-amber-400 ring-2 ring-amber-300/50',
            ],
            'E' => [
                'code' => 'E',
                'title' => 'Grade E (Evaluasi / Pembinaan)',
                'short' => 'Evaluasi / Pembinaan',
                'description' => 'Sering terlambat, anomali tinggi, atau melanggar SOP integritas data.',
                'criteria' => 'Skor rata-rata < 3.0 atau ada flag pelanggaran integritas',
                'recommendation' => 'Tidak direkomendasikan / perlu pembinaan ulang.',
                'badge_class' => 'bg-rose-100 text-rose-800 border-rose-300',
                'card_active' => 'bg-rose-50 border-rose-400 ring-2 ring-rose-300/50',
            ],
        ];
    }
}
