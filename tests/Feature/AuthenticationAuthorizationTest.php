<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
    private function makeUser(string $role, bool $active = true): User
    {
        $roleId = DB::table('roles')->insertGetId(['role_code' => $role, 'role_name' => $role]);
        $userId = DB::table('users')->insertGetId([
            'institution_id' => 1, 'full_name' => 'Pengguna Uji', 'username' => strtolower($role), 'email' => strtolower($role) . '@example.test',
            'password_hash' => Hash::make('ValidPass!234'), 'user_type' => $role,
            'account_status' => $active ? 'ACTIVE' : 'INACTIVE', 'consent_status' => 'GRANTED', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId]);
        $rolePermissions = match ($role) {
            'COUNSELOR', 'CASE_OFFICER' => ['report.review'],
            'INSTITUTION_ADMIN' => ['user.manage'],
            default => [],
        };
        foreach ($rolePermissions as $code) {
            $permissionId = DB::table('permissions')->where('permission_code', $code)->value('permission_id');
            if (!$permissionId) $permissionId = DB::table('permissions')->insertGetId(['permission_code' => $code]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
        return User::findOrFail($userId);
    }

    public function test_valid_login_regenerates_session_and_logout_clears_authentication(): void
    {
        $this->makeUser('TEACHER');
        $this->withSession(['probe' => 'before']);
        $previousSessionId = session()->getId();
        $this->post('/login', ['username' => 'teacher', 'password' => 'ValidPass!234'])
            ->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertNotSame($previousSessionId, session()->getId(), 'Login must rotate the session identifier.');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invalid_or_inactive_login_is_rejected(): void
    {
        $this->makeUser('TEACHER');
        $this->post('/login', ['username' => 'teacher', 'password' => 'wrong-password'])->assertSessionHasErrors('username');
        $this->makeUser('COUNSELOR', false);
        $this->post('/login', ['username' => 'counselor', 'password' => 'ValidPass!234'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_sensitive_case_route_is_limited_across_all_seven_roles(): void
    {
        $roles = ['STUDENT', 'TEACHER', 'COUNSELOR', 'CASE_OFFICER', 'PARENT', 'INSTITUTION_ADMIN', 'PLATFORM_ADMIN'];
        foreach ($roles as $role) {
            $user = $this->makeUser($role);
            $response = $this->actingAs($user)->getJson('/api/cases/999');
            $this->assertContains($response->getStatusCode(), in_array($role, ['COUNSELOR', 'CASE_OFFICER'], true) ? [404] : [403], "Unexpected case access for {$role}");
        }
    }

    public function test_active_middleware_rejects_unconsented_student(): void
    {
        $student = $this->makeUser('STUDENT');
        DB::table('users')->where('user_id', $student->user_id)->update(['consent_status' => 'PENDING']);
        $student->refresh();
        $this->actingAs($student)->getJson('/api/bootstrap')->assertUnauthorized();
    }

    public function test_parent_consent_is_recorded_and_withdrawal_is_appended(): void
    {
        $parent = $this->makeUser('PARENT');
        $student = $this->makeUser('STUDENT');
        DB::table('users')->where('user_id', $student->user_id)->update(['consent_status' => 'PENDING']);
        DB::table('guardian_links')->insert([
            'student_user_id' => $student->user_id, 'guardian_user_id' => $parent->user_id,
            'relationship_type' => 'PARENT', 'consent_for_child' => 0, 'verified_at' => now(),
        ]);
        $payload = ['consent_type' => 'GUARDIAN_PROCESSING', 'subject_user_id' => $student->user_id];

        $this->actingAs($parent)->postJson('/api/consent-records', $payload + ['status' => 'GRANTED'])->assertCreated();
        $this->assertDatabaseHas('users', ['user_id' => $student->user_id, 'consent_status' => 'GRANTED']);
        $this->assertDatabaseHas('consent_records', ['subject_user_id' => $student->user_id, 'policy_version' => '2026-12-v1', 'legal_basis' => 'GUARDIAN_CONSENT']);
        $this->assertDatabaseHas('guardian_links', ['student_user_id' => $student->user_id, 'guardian_user_id' => $parent->user_id, 'consent_for_child' => 1]);
        $this->postJson('/api/consent-records', $payload + ['status' => 'WITHDRAWN'])->assertCreated();
        $this->assertSame(2, DB::table('consent_records')->where('subject_user_id', $student->user_id)->count());
        $this->assertDatabaseHas('users', ['user_id' => $student->user_id, 'consent_status' => 'REVOKED']);
    }

    public function test_admin_cannot_activate_student_by_sending_a_manual_consent_flag(): void
    {
        $admin = $this->makeUser('INSTITUTION_ADMIN');
        $student = $this->makeUser('STUDENT');
        DB::table('users')->where('user_id', $student->user_id)->update(['account_status' => 'PENDING', 'consent_status' => 'PENDING']);

        $this->actingAs($admin)->patchJson('/api/management/users/' . $student->user_id, [
            'account_status' => 'ACTIVE', 'consent_status' => 'GRANTED',
        ])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['user_id' => $student->user_id, 'account_status' => 'PENDING', 'consent_status' => 'PENDING']);
    }

    public function test_demo_seeder_requires_explicit_local_opt_in(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('SAHABAT_DEMO_SEED=true');
        (new \Database\Seeders\DemoAccountsSeeder())->run();
    }
}
