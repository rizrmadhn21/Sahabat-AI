<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SafeReportingAuthorizationTest extends TestCase
{
    private function user(string $role, array $permissions = []): User
    {
        $roleId = DB::table('roles')->insertGetId(['role_code' => $role, 'role_name' => $role]);
        $userId = DB::table('users')->insertGetId([
            'institution_id' => 1, 'full_name' => 'Nama ' . $role, 'username' => strtolower($role), 'password_hash' => Hash::make('Secret123!'),
            'user_type' => $role, 'account_status' => 'ACTIVE', 'consent_status' => 'GRANTED', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId]);
        $basePermissions = in_array($role, ['COUNSELOR', 'CASE_OFFICER'], true) ? ['report.review'] : [];
        foreach (array_unique(array_merge($basePermissions, $permissions)) as $code) {
            $permissionId = DB::table('permissions')->where('permission_code', $code)->value('permission_id');
            if (!$permissionId) $permissionId = DB::table('permissions')->insertGetId(['permission_code' => $code]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
        return User::findOrFail($userId);
    }

    private function report(string $mode, ?int $reporterId): int
    {
        $categoryId = DB::table('report_categories')->insertGetId(['category_name' => 'Perundungan verbal']);
        return DB::table('bullying_reports')->insertGetId([
            'report_number' => 'SA-TEST-' . strtoupper(bin2hex(random_bytes(4))), 'institution_id' => 1,
            'reporter_user_id' => $reporterId, 'reporter_mode' => $mode, 'category_id' => $categoryId,
            'narrative' => Crypt::encryptString(json_encode(['narrative' => 'Isi simulasi laporan', 'reporter_type' => 'Saksi'])),
            'urgency' => 'LOW', 'report_status' => 'SUBMITTED', 'safety_concern' => 0, 'submitted_at' => now(),
        ]);
    }

    public function test_assigned_counselor_does_not_receive_confidential_reporter_identity(): void
    {
        $reporter = $this->user('STUDENT', ['learning.view']);
        $counselor = $this->user('COUNSELOR', ['support.manage']);
        $reportId = $this->report('CONFIDENTIAL', $reporter->user_id);
        DB::table('case_assignments')->insert(['report_id' => $reportId, 'officer_id' => $counselor->user_id, 'assignment_status' => 'ACTIVE']);

        $response = $this->actingAs($counselor)->getJson('/api/cases/' . $reportId);
        $response->assertOk()->assertJsonPath('report.reporter_identity', null)->assertJsonMissing(['reporter_user_id' => $reporter->user_id]);
        $this->assertDatabaseMissing('data_access_logs', ['event_name' => 'REPORTER_IDENTITY_VIEWED']);
    }

    public function test_assigned_officer_can_view_confidential_identity_and_access_is_logged(): void
    {
        $reporter = $this->user('STUDENT', ['learning.view']);
        $officer = $this->user('CASE_OFFICER', ['case.manage', 'reporter.identity.view']);
        $reportId = $this->report('CONFIDENTIAL', $reporter->user_id);
        DB::table('bullying_reports')->where('report_id', $reportId)->update(['assigned_officer_id' => $officer->user_id]);

        $response = $this->actingAs($officer)->getJson('/api/cases/' . $reportId);
        $response->assertOk()->assertJsonPath('report.reporter_identity', 'Nama STUDENT')->assertJsonMissing(['reporter_user_id' => $reporter->user_id]);
        $this->assertDatabaseHas('data_access_logs', ['event_name' => 'REPORTER_IDENTITY_VIEWED', 'user_id' => $officer->user_id, 'role_code' => 'CASE_OFFICER', 'outcome' => 'SUCCESS']);
    }

    public function test_anonymous_identity_is_never_returned_even_to_authorized_officer(): void
    {
        $reporter = $this->user('STUDENT', ['learning.view']);
        $officer = $this->user('CASE_OFFICER', ['case.manage', 'reporter.identity.view']);
        $reportId = $this->report('ANONYMOUS', null);
        DB::table('bullying_reports')->where('report_id', $reportId)->update(['assigned_officer_id' => $officer->user_id]);

        $this->actingAs($officer)->getJson('/api/cases/' . $reportId)->assertOk()
            ->assertJsonPath('report.reporter_identity', null)->assertJsonMissing(['reporter_user_id' => $reporter->user_id]);
        $this->assertDatabaseMissing('data_access_logs', ['event_name' => 'REPORTER_IDENTITY_VIEWED', 'entity_id' => $reportId]);
    }

    public function test_student_cannot_open_case_detail_even_with_a_valid_session(): void
    {
        $student = $this->user('STUDENT', ['learning.view']);
        $this->actingAs($student)->getJson('/api/cases/99')->assertForbidden();
        $this->assertDatabaseHas('data_access_logs', ['event_name' => 'REPORT_ACCESS_DENIED', 'role_code' => 'STUDENT', 'outcome' => 'DENIED']);
    }

    public function test_counselor_cannot_download_evidence_and_attempt_is_logged(): void
    {
        $counselor = $this->user('COUNSELOR', ['support.manage']);
        $this->actingAs($counselor)->getJson('/api/cases/15/evidence/27')->assertForbidden();
        $this->assertDatabaseHas('data_access_logs', [
            'event_name' => 'REPORT_ACCESS_DENIED', 'entity_name' => 'report_evidence',
            'entity_id' => 27, 'role_code' => 'COUNSELOR', 'outcome' => 'DENIED',
        ]);
    }

    public function test_anonymous_report_can_be_submitted_without_evidence_and_has_no_actor_link(): void
    {
        $student = $this->user('STUDENT', ['report.create']);
        $categoryId = DB::table('report_categories')->insertGetId(['category_name' => 'Perundungan verbal']);
        $response = $this->actingAs($student)->postJson('/api/submit_report', [
            'category_id' => $categoryId, 'narrative' => 'Contoh isi laporan sintetis.', 'mode' => 'ANONYMOUS',
            'reporter_type' => 'Saksi', 'safety_concern' => false,
        ]);

        $response->assertCreated()->assertJsonMissing(['reporter_user_id' => $student->user_id]);
        $report = DB::table('bullying_reports')->first();
        $this->assertNull($report->reporter_user_id);
        $this->assertSame(0, DB::table('report_evidence')->count());
        $this->assertDatabaseHas('audit_logs', ['action_name' => 'SAFE_REPORT_SUBMITTED', 'user_id' => null]);
    }

    public function test_anonymous_image_is_reencoded_and_file_metadata_is_not_linked_to_user(): void
    {
        Storage::fake('local');
        $student = $this->user('STUDENT', ['report.create']);
        $categoryId = DB::table('report_categories')->insertGetId(['category_name' => 'Perundungan verbal']);
        $response = $this->actingAs($student)->post('/api/submit_report', [
            'category_id' => $categoryId, 'narrative' => 'Contoh isi laporan sintetis.', 'mode' => 'ANONYMOUS',
            'reporter_type' => 'Saksi', 'safety_concern' => '0', 'evidence' => UploadedFile::fake()->image('nama-asli.jpg'),
        ]);

        $response->assertCreated();
        $evidence = DB::table('report_evidence')->first();
        $this->assertSame('bukti-laporan.jpg', $evidence->original_filename);
        $this->assertNull($evidence->uploaded_by);
        Storage::disk('local')->assertExists($evidence->file_path);
        $this->assertNotSame('nama-asli.jpg', $evidence->original_filename);
    }

    public function test_unsupported_or_oversized_evidence_is_rejected(): void
    {
        $student = $this->user('STUDENT', ['report.create']);
        $categoryId = DB::table('report_categories')->insertGetId(['category_name' => 'Perundungan verbal']);
        $payload = ['category_id' => $categoryId, 'narrative' => 'Contoh isi laporan sintetis.', 'mode' => 'IDENTIFIED', 'reporter_type' => 'Korban', 'safety_concern' => '0'];

        $this->actingAs($student)->post('/api/submit_report', $payload + ['evidence' => UploadedFile::fake()->create('payload.exe', 4, 'application/x-msdownload')])->assertSessionHasErrors('evidence');
        $this->post('/api/submit_report', $payload + ['evidence' => UploadedFile::fake()->create('large.jpg', 10241, 'image/jpeg')])->assertSessionHasErrors('evidence');
        $this->assertSame(0, DB::table('bullying_reports')->count());
    }
}
