<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityTeam;
use App\Models\ActivityTeamMember;
use App\Models\Evaluation;
use App\Models\Officer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PelmiSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $pmlUser;
    protected User $pplUser;
    protected Officer $pmlOfficer;
    protected Officer $pplOfficer;
    protected Activity $activity;
    protected ActivityTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Admin User
        $this->adminUser = User::create([
            'name' => 'Admin Organik BPS',
            'email' => 'admin@bps.go.id',
            'password' => Hash::make('123456'),
            'role' => 'admin',
        ]);

        // 2. Mitra Users & Officers
        $this->pmlUser = User::create([
            'name' => 'Budi PML',
            'email' => 'pml@bps.go.id',
            'password' => Hash::make('123456'),
            'role' => 'mitra',
            'district' => 'Blora',
            'village' => 'Kunduran',
        ]);

        $this->pmlOfficer = Officer::create([
            'user_id' => $this->pmlUser->id,
            'name' => 'Budi PML',
            'email' => 'pml@bps.go.id',
            'district' => 'Blora',
            'village' => 'Kunduran',
        ]);

        $this->pplUser = User::create([
            'name' => 'Siti PPL',
            'email' => 'ppl@bps.go.id',
            'password' => Hash::make('123456'),
            'role' => 'mitra',
            'district' => 'Blora',
            'village' => 'Kunduran',
        ]);

        $this->pplOfficer = Officer::create([
            'user_id' => $this->pplUser->id,
            'name' => 'Siti PPL',
            'email' => 'ppl@bps.go.id',
            'district' => 'Blora',
            'village' => 'Kunduran',
        ]);

        // 3. Activity
        $this->activity = Activity::create([
            'name' => 'Sensus Ekonomi 2026',
            'code' => 'SE2026',
            'year' => 2026,
            'is_active' => true,
            'organik_weight' => 50,
            'team_weight' => 50,
        ]);

        // 4. Team
        $this->team = ActivityTeam::create([
            'activity_id' => $this->activity->id,
            'district' => 'Blora',
            'team_name' => 'Tim Blora 1',
            'pml_officer_id' => $this->pmlOfficer->id,
        ]);

        ActivityTeamMember::create([
            'activity_team_id' => $this->team->id,
            'ppl_officer_id' => $this->pplOfficer->id,
        ]);
    }

    /**
     * Test Authentication & Redirection by Role
     */
    public function test_login_and_role_redirection(): void
    {
        // Admin login
        $response = $this->post(route('login.post'), [
            'email' => 'admin@bps.go.id',
            'password' => '123456',
        ]);
        $response->assertRedirect(route('admin.dashboard'));

        $this->post(route('logout'));

        // Mitra login
        $response = $this->post(route('login.post'), [
            'email' => 'pml@bps.go.id',
            'password' => '123456',
        ]);
        $response->assertRedirect(route('mitra.dashboard'));
    }

    /**
     * Test Forgot Password Flow with Email and Phone Verification
     */
    public function test_forgot_password_flow_with_email_and_phone(): void
    {
        // 1. Set PML user's phone
        $this->pmlUser->update(['phone' => '081234567899']);

        // 2. Open forgot password page
        $pageResponse = $this->get(route('password.request'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Atur Ulang Password');

        // 3. Submit wrong phone -> should fail with error
        $failResponse = $this->post(route('password.update'), [
            'email' => 'pml@bps.go.id',
            'phone' => '089999999999',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);
        $failResponse->assertSessionHasErrors(['phone']);

        // 4. Submit matching email & phone -> should succeed
        $successResponse = $this->post(route('password.update'), [
            'email' => 'pml@bps.go.id',
            'phone' => '081234567899',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);
        $successResponse->assertRedirect(route('login'));
        $successResponse->assertSessionHas('success');

        // 5. Test login with new password
        $loginResponse = $this->post(route('login.post'), [
            'email' => 'pml@bps.go.id',
            'password' => 'newpassword123',
        ]);
        $loginResponse->assertRedirect(route('mitra.dashboard'));
    }

    /**
     * Test Mitra Evaluation Flow with valid 70-100 scores
     */
    public function test_pml_can_evaluate_ppl_within_70_to_100_range(): void
    {
        $this->actingAs($this->pmlUser);

        $response = $this->post(route('mitra.evaluations.store', [
            'activity' => $this->activity->id,
            'targetOfficer' => $this->pplOfficer->id,
            'evaluationType' => 'pml_to_ppl',
        ]), [
            'c1_score' => 90,
            'c2_score' => 88,
            'c3_score' => 92,
            'c4_score' => 85,
            'c5_score' => 95,
            'comments' => 'Kualitas kuesioner sangat baik dan disiplin waktu.',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('evaluations', [
            'activity_id' => $this->activity->id,
            'evaluator_user_id' => $this->pmlUser->id,
            'evaluatee_officer_id' => $this->pplOfficer->id,
            'evaluation_type' => 'pml_to_ppl',
            'average_score' => 90.00,
        ]);
    }

    /**
     * Test Evaluation Rejects Score Below 70 or Above 100
     */
    public function test_evaluation_rejects_out_of_range_score(): void
    {
        $this->actingAs($this->pmlUser);

        // Score 65 (below 70)
        $response = $this->post(route('mitra.evaluations.store', [
            'activity' => $this->activity->id,
            'targetOfficer' => $this->pplOfficer->id,
            'evaluationType' => 'pml_to_ppl',
        ]), [
            'c1_score' => 65,
            'c2_score' => 88,
            'c3_score' => 92,
            'c4_score' => 85,
            'c5_score' => 95,
            'comments' => 'Testing score below minimum',
        ]);

        $response->assertSessionHasErrors(['c1_score']);
    }

    /**
     * Test Admin Organik Can Submit Recommendation Review
     */
    public function test_admin_organik_can_submit_recommendation_review(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->post(route('admin.evaluations.store', [
            'activity' => $this->activity->id,
            'officer' => $this->pplOfficer->id,
            'district' => 'Garung',
            'role' => 'PPL',
            'flag' => 'rekomendasi',
            'search' => 'Andi',
            'page' => 2,
        ]), [
            'c1_score' => 95,
            'c2_score' => 94,
            'c3_score' => 96,
            'c4_score' => 92,
            'c5_score' => 98,
            'flag_type' => 'rekomendasi_baik',
            'comments' => 'Hasil uji petik lapangan mengonfirmasi bahwa isian PPL sangat konsisten dan akurat.',
        ]);

        $response->assertRedirect(route('admin.evaluations.index', [
            'activity_id' => $this->activity->id,
            'district' => 'Garung',
            'role' => 'PPL',
            'flag' => 'rekomendasi',
            'search' => 'Andi',
            'page' => 2,
        ]));

        $this->assertDatabaseHas('evaluations', [
            'activity_id' => $this->activity->id,
            'evaluator_user_id' => $this->adminUser->id,
            'evaluatee_officer_id' => $this->pplOfficer->id,
            'evaluation_type' => 'organik_review',
            'average_score' => 95.00,
        ]);
    }

    /**
     * Test Mitra Can Be Evaluated By Multiple Organik Users for Consideration & Review
     */
    public function test_mitra_can_be_evaluated_by_multiple_organik_users_and_reviewed(): void
    {
        // 1. First Organik User evaluates PPL
        $this->actingAs($this->adminUser);
        $this->post(route('admin.evaluations.store', [
            'activity' => $this->activity->id,
            'officer' => $this->pplOfficer->id,
        ]), [
            'c1_score' => 80,
            'c2_score' => 80,
            'c3_score' => 80,
            'c4_score' => 80,
            'c5_score' => 80,
            'comments' => 'Review dari Organik Pertama (Budi Organik)',
        ]);

        // 2. Second Organik User evaluates same PPL
        $secondAdmin = User::create([
            'name' => 'Siti Organik BPS',
            'email' => 'siti.organik@bps.go.id',
            'password' => Hash::make('123456'),
            'role' => 'admin',
        ]);

        $this->actingAs($secondAdmin);

        // When second organik opens the evaluation form, they see first organik's review as consideration
        $formResponse = $this->get(route('admin.evaluations.create', [
            'activity' => $this->activity->id,
            'officer' => $this->pplOfficer->id,
        ]));
        $formResponse->assertOk();
        $formResponse->assertSee('Bahan Pertimbangan: Penilaian Organik BPS Lainnya');
        $formResponse->assertSee('Review dari Organik Pertama');

        // Second Organik submits their evaluation
        $this->post(route('admin.evaluations.store', [
            'activity' => $this->activity->id,
            'officer' => $this->pplOfficer->id,
        ]), [
            'c1_score' => 90,
            'c2_score' => 90,
            'c3_score' => 90,
            'c4_score' => 90,
            'c5_score' => 90,
            'comments' => 'Review dari Organik Kedua (Siti Organik)',
        ]);

        // 3. Verify in database that 2 distinct Organik reviews exist
        $this->assertEquals(2, Evaluation::where('activity_id', $this->activity->id)
            ->where('evaluatee_officer_id', $this->pplOfficer->id)
            ->where('evaluation_type', 'organik_review')
            ->count());

        // 4. Verify in Recap that the average of Organik scores is calculated: (80 + 90) / 2 = 85.00
        $recapResponse = $this->get(route('admin.recap.index', [
            'year' => $this->activity->year,
            'activity_id' => $this->activity->id,
        ]));
        $recapResponse->assertOk();
        $recapResponse->assertSee('85.00');
        $recapResponse->assertSee('2 Review Organik');

        // 5. Verify in Detail page that both Organik evaluations are listed
        $detailResponse = $this->get(route('admin.recap.detail', [
            'activity' => $this->activity->id,
            'officer' => $this->pplOfficer->id,
        ]));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Review dari Organik Pertama');
        $detailResponse->assertSee('Review dari Organik Kedua');
    }

    /**
     * Test Score Visibility Toggle for Mitra
     */
    public function test_mitra_my_scores_locked_when_not_published_and_revealed_when_published(): void
    {
        // 1. By default, show_scores_to_mitra is false
        $this->activity->update(['show_scores_to_mitra' => false]);

        // PML evaluates PPL
        Evaluation::create([
            'activity_id' => $this->activity->id,
            'evaluator_user_id' => $this->pmlUser->id,
            'evaluator_officer_id' => $this->pmlOfficer->id,
            'evaluatee_officer_id' => $this->pplOfficer->id,
            'evaluation_type' => 'pml_to_ppl',
            'c1_score' => 90,
            'c2_score' => 90,
            'c3_score' => 90,
            'c4_score' => 90,
            'c5_score' => 90,
            'average_score' => 90.00,
            'comments' => 'Kerja sangat baik',
        ]);

        // When Mitra views my-scores, it shows the locked state and does not show score numbers
        $this->actingAs($this->pplUser);
        $response = $this->get(route('mitra.my-scores', [
            'year' => $this->activity->year,
            'activity_id' => $this->activity->id,
        ]));

        $response->assertOk();
        $response->assertSee('Hasil Evaluasi Belum Dipublikasikan');
        $response->assertDontSee('Nilai Akhir Berbobot');

        // 2. Admin toggles score visibility to true
        $this->actingAs($this->adminUser);
        $toggleResponse = $this->post(route('admin.activities.toggle-scores', $this->activity));
        $toggleResponse->assertRedirect();
        $this->assertTrue($this->activity->fresh()->show_scores_to_mitra);

        // 3. Now Mitra views my-scores and can see the published score
        $this->actingAs($this->pplUser);
        $publishedResponse = $this->get(route('mitra.my-scores', [
            'year' => $this->activity->year,
            'activity_id' => $this->activity->id,
        ]));

        $publishedResponse->assertOk();
        $publishedResponse->assertSee('Nilai Akhir Berbobot');
        $publishedResponse->assertSee('90.00');
        $publishedResponse->assertDontSee('Hasil Evaluasi Belum Dipublikasikan');
    }

    /**
     * Test Organik Blacklist Flagging and Blacklist Confidentiality
     */
    public function test_admin_can_flag_officer_as_blacklist_and_blacklist_is_strictly_hidden_from_mitra(): void
    {
        $this->actingAs($this->adminUser);

        // Organik submits evaluation with blacklist recommendation
        $response = $this->post(route('admin.evaluations.store', [
            'activity' => $this->activity->id,
            'officer' => $this->pplOfficer->id,
        ]), [
            'c1_score' => 70,
            'c2_score' => 70,
            'c3_score' => 70,
            'c4_score' => 70,
            'c5_score' => 70,
            'comments' => 'Ditemukan pemalsuan dokumen survei lapangan.',
            'is_blacklist_recommendation' => '1',
            'blacklist_reason' => 'Pemalsuan dokumen survei dan tidak ke lapangan',
        ]);

        $response->assertRedirect();

        // Verify officer is blacklisted in database
        $this->pplOfficer->refresh();
        $this->assertTrue($this->pplOfficer->is_blacklisted);
        $this->assertEquals('Pemalsuan dokumen survei dan tidak ke lapangan', $this->pplOfficer->blacklist_reason);

        // Verify Admin sees blacklist in Officer Master and Recap
        $adminOfficerPage = $this->get(route('admin.officers.index'));
        $adminOfficerPage->assertSee('BLACKLIST');
        $adminOfficerPage->assertSee('Pemalsuan dokumen survei');

        $adminRecapPage = $this->get(route('admin.recap.index', [
            'year' => $this->activity->year,
            'activity_id' => $this->activity->id,
        ]));
        $adminRecapPage->assertSee('BLACKLIST');

        // Now login as Mitra (PPL) and verify Blacklist status/reason is NEVER displayed to Mitra
        $this->actingAs($this->pplUser);

        $mitraDashboard = $this->get(route('mitra.dashboard'));
        $mitraDashboard->assertDontSee('BLACKLIST');
        $mitraDashboard->assertDontSee('Pemalsuan dokumen survei');

        // Even when scores are published, blacklist information is NOT shown to Mitra
        $this->activity->update(['show_scores_to_mitra' => true]);
        $mitraScores = $this->get(route('mitra.my-scores', [
            'year' => $this->activity->year,
            'activity_id' => $this->activity->id,
        ]));
        $mitraScores->assertDontSee('BLACKLIST');
        $mitraScores->assertDontSee('Pemalsuan dokumen survei');
    }

    /**
     * Test All Admin & Mitra Views Render Successfully
     */
    public function test_all_admin_and_mitra_views_render_successfully(): void
    {
        // Admin Pages
        $this->actingAs($this->adminUser);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.activities.index'))->assertOk();
        $this->get(route('admin.officers.index'))->assertOk();
        $this->get(route('admin.teams.index'))->assertOk();
        $this->get(route('admin.recap.index'))->assertOk();
        $this->get(route('admin.recap.detail', ['activity' => $this->activity, 'officer' => $this->pplOfficer]))->assertOk();
        $this->get(route('admin.evaluations.create', ['activity' => $this->activity, 'officer' => $this->pplOfficer]))->assertOk();
        $this->get(route('profile'))->assertOk();

        // Mitra Pages
        $this->actingAs($this->pplUser);
        $this->get(route('mitra.dashboard'))->assertOk();
        $this->get(route('mitra.my-scores'))->assertOk();
        $this->get(route('mitra.evaluations.create', [
            'activity' => $this->activity->id,
            'targetOfficer' => $this->pmlOfficer->id,
            'evaluationType' => 'ppl_to_pml',
        ]))->assertOk();
    }

    /**
     * Test Add and Remove Team Members
     */
    public function test_add_and_remove_team_members(): void
    {
        $this->actingAs($this->adminUser);

        $newOfficer = Officer::create([
            'name' => 'Ahmad Baru',
            'email' => 'ahmad.baru@bps.go.id',
            'district' => 'Blora',
            'village' => 'Kunduran',
        ]);

        // Add member
        $response = $this->post(route('admin.teams.members.store', $this->team), [
            'ppl_officer_ids' => [$newOfficer->id],
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('activity_team_members', [
            'activity_team_id' => $this->team->id,
            'ppl_officer_id' => $newOfficer->id,
        ]);

        // Remove member
        $member = ActivityTeamMember::where('activity_team_id', $this->team->id)
            ->where('ppl_officer_id', $newOfficer->id)
            ->first();

        $deleteResponse = $this->delete(route('admin.teams.members.destroy', $member));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('activity_team_members', [
            'id' => $member->id,
        ]);
    }

    /**
     * Test Admin Can Export Organic Staff to Excel
     */
    public function test_admin_can_export_organic_staff_to_excel(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('admin.organiks.export'));
        $response->assertOk();
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition', ''), 'Data_Pegawai_Organik_BPS_')
        );
    }

    /**
     * Test Admin Can Export Officers to Excel
     */
    public function test_admin_can_export_officers_to_excel(): void
    {
        $this->actingAs($this->adminUser);

        $response = $this->get(route('admin.officers.export'));
        $response->assertOk();
        $this->assertTrue(
            str_contains($response->headers->get('content-disposition', ''), 'Data_Mitra_Petugas_')
        );
    }
}
