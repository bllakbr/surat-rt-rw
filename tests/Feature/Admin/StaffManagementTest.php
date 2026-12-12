<?php

namespace Tests\Feature\Admin;

use App\Mail\AdminInvitationMail;
use App\Models\AdminInvitation;
use App\Models\RtRwSetting;
use App\Models\StaffAudit;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_is_forbidden_from_admin_routes(): void
    {
        $resident = User::factory()->create(['role' => User::ROLE_WARGA]);
        $staffMember = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'position' => 'Sekretaris',
        ]);

        $this->actingAs($resident)
            ->get(route('admin.staff.index'))
            ->assertForbidden();

        $this->actingAs($resident)
            ->patch(route('admin.staff.position', $staffMember), ['position' => 'Bendahara'])
            ->assertForbidden();

        $this->actingAs($resident)
            ->patch(route('admin.staff.deactivate', $staffMember))
            ->assertForbidden();

        $this->assertSame('Sekretaris', $staffMember->fresh()->position);
        $this->assertTrue($staffMember->fresh()->is_active);

        $this->actingAs($resident)
            ->get(route('admin.letter-types.index'))
            ->assertForbidden();
    }

    public function test_regular_admin_cannot_add_or_change_membership_of_administrators(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
        ]);
        $target = $this->makeSuperAdmin();
        $otherAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
            'position' => 'Bendahara',
        ]);
        $resident = User::factory()->create(['role' => User::ROLE_WARGA]);

        $this->actingAs($admin)
            ->post(route('admin.staff.invite'), [
                'name' => 'Pengurus Baru',
                'email' => 'baru@example.test',
                'position' => 'Sekretaris',
            ])
            ->assertForbidden()
            ->assertSee('Hanya super admin yang dapat menambah pengurus.');

        $this->actingAs($admin)
            ->patch(route('admin.staff.position', $target), ['position' => 'Bendahara'])
            ->assertForbidden()
            ->assertSee('Anda tidak berwenang mengubah jabatan pengurus ini.');

        $this->actingAs($admin)
            ->patch(route('admin.staff.deactivate', $target))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.staff.deactivate', $otherAdmin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.staff.demote', $otherAdmin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.staff.promote'), [
                'identifier' => $resident->email,
                'position' => 'Bendahara',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'baru@example.test']);
        $this->assertSame(User::ROLE_WARGA, $resident->fresh()->role);
        $this->assertSame('Ketua RT', $target->fresh()->position);
        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame('Bendahara', $otherAdmin->fresh()->position);
        $this->assertTrue($otherAdmin->fresh()->is_active);
        $this->assertSame(0, StaffAudit::count());
    }

    public function test_super_admin_can_promote_a_resident_and_audit_the_change(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $resident = User::factory()->create([
            'role' => User::ROLE_WARGA,
            'nik' => '3201010101010001',
        ]);

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.promote'), [
                'identifier' => $resident->nik,
                'position' => 'Sekretaris',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'id' => $resident->id,
            'role' => User::ROLE_ADMIN,
            'position' => 'Sekretaris',
            'is_active' => true,
            'is_super_admin' => false,
        ]);
        $this->assertDatabaseHas('staff_audits', [
            'actor_id' => $superAdmin->id,
            'target_user_id' => $resident->id,
            'action' => 'promote',
        ]);
    }

    public function test_admin_can_change_position_of_non_super_admin_and_audit_it(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
        ]);
        $target = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
            'position' => 'Sekretaris',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.staff.position', $target), ['position' => 'Bendahara'])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'position' => 'Bendahara',
        ]);
        $this->assertDatabaseHas('staff_audits', [
            'actor_id' => $admin->id,
            'target_user_id' => $target->id,
            'action' => 'update_position',
        ]);

        $audit = StaffAudit::where('actor_id', $admin->id)
            ->where('target_user_id', $target->id)
            ->where('action', 'update_position')
            ->firstOrFail();
        $this->assertSame([
            'before' => ['position' => 'Sekretaris'],
            'after' => ['position' => 'Bendahara'],
        ], $audit->changes);
    }

    public function test_super_admin_can_send_a_single_use_invitation_that_activates_the_account(): void
    {
        $this->travelTo('2026-03-01 10:00:00');
        Mail::fake();
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.invite'), [
                'name' => 'Pengurus Undangan',
                'email' => 'undangan@example.test',
                'position' => 'Bendahara',
            ])
            ->assertRedirect(route('admin.staff.index'));

        Mail::assertSent(AdminInvitationMail::class);

        $invitedUser = User::where('email', 'undangan@example.test')->firstOrFail();
        $invitation = AdminInvitation::where('user_id', $invitedUser->id)->firstOrFail();
        $this->assertSame('2026-03-03 10:00:00', $invitation->expires_at->format('Y-m-d H:i:s'));
        $this->assertFalse($invitedUser->is_active);
        $this->assertSame(User::ROLE_ADMIN, $invitedUser->role);

        $mail = Mail::sent(AdminInvitationMail::class)->first();
        $token = basename(parse_url($mail->invitationUrl, PHP_URL_PATH));
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);

        $this->post('/logout');
        $this->get(route('staff-invitations.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Konfirmasi Kata Sandi');

        $this->post(route('staff-invitations.store', ['token' => $token]), [
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])
            ->assertRedirect(route('login'))
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $this->assertDatabaseHas('users', [
            'id' => $invitedUser->id,
            'is_active' => true,
            'role' => User::ROLE_ADMIN,
        ]);
        $this->assertTrue(Hash::check('StrongPassword123!', $invitedUser->fresh()->password));
        $this->assertNotNull($invitation->fresh()->used_at);
        $this->assertDatabaseHas('staff_audits', [
            'actor_id' => $invitedUser->id,
            'target_user_id' => $invitedUser->id,
            'action' => 'accept_invitation',
        ]);

        $this->post('/login', [
            'email' => $invitedUser->email,
            'password' => 'StrongPassword123!',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->post('/logout');
        $this->post(route('staff-invitations.store', ['token' => $token]), [
            'password' => 'AnotherPassword123!',
            'password_confirmation' => 'AnotherPassword123!',
        ])->assertSessionHasErrors('password');
    }

    public function test_expired_invitation_cannot_activate_an_account(): void
    {
        Mail::fake();
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.invite'), [
                'name' => 'Pengurus Undangan',
                'email' => 'expired@example.test',
                'position' => 'Ketua RW',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $mail = Mail::sent(AdminInvitationMail::class)->first();
        $token = basename(parse_url($mail->invitationUrl, PHP_URL_PATH));
        $invitation = AdminInvitation::where('token_hash', hash('sha256', $token))->firstOrFail();

        $this->post('/logout');
        $this->travelTo($invitation->expires_at->copy()->addSecond());
        $this->get(route('staff-invitations.show', ['token' => $token]))->assertForbidden();

        $this->post(route('staff-invitations.store', ['token' => $token]), [
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertSessionHasErrors('password');

        $this->assertFalse($invitation->user->fresh()->is_active);
        $this->assertNull($invitation->fresh()->used_at);
    }

    public function test_pending_invitation_must_be_accepted_and_can_be_resent(): void
    {
        Mail::fake();
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.invite'), [
                'name' => 'Pengurus Menunggu',
                'email' => 'menunggu@example.test',
                'position' => 'Sekretaris',
            ])
            ->assertRedirect(route('admin.staff.index'));

        $invitedUser = User::where('email', 'menunggu@example.test')->firstOrFail();
        $firstMail = Mail::sent(AdminInvitationMail::class)->first();
        $firstToken = basename(parse_url($firstMail->invitationUrl, PHP_URL_PATH));

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.activate', $invitedUser))
            ->assertSessionHasErrors('staff');
        $this->assertFalse($invitedUser->fresh()->is_active);

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.resend-invitation', $invitedUser))
            ->assertRedirect(route('admin.staff.index'));

        Mail::assertSent(AdminInvitationMail::class);

        $invitations = AdminInvitation::where('user_id', $invitedUser->id)->orderBy('id')->get();
        $secondMail = Mail::sent(AdminInvitationMail::class)->last();
        $secondToken = basename(parse_url($secondMail->invitationUrl, PHP_URL_PATH));
        $this->assertNotSame($firstToken, $secondToken);
        $this->assertNotNull($invitations[0]->used_at);
        $this->assertNull($invitations[1]->used_at);
        $this->assertFalse($invitedUser->fresh()->is_active);

        $this->post('/logout');
        $this->get(route('staff-invitations.show', ['token' => $firstToken]))->assertForbidden();
        $this->get(route('staff-invitations.show', ['token' => $secondToken]))->assertOk();
    }

    public function test_super_admin_can_deactivate_and_reactivate_another_admin(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $otherSuperAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => true,
        ]);
        $target = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('action="'.route('admin.staff.deactivate', $otherSuperAdmin).'"', false);

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.deactivate', $otherSuperAdmin))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', ['id' => $otherSuperAdmin->id, 'is_active' => false]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.activate', $otherSuperAdmin))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', ['id' => $otherSuperAdmin->id, 'is_active' => true]);
        $this->assertSame(2, StaffAudit::where('target_user_id', $otherSuperAdmin->id)->count());

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.deactivate', $target))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => false]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.activate', $target))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_active' => true]);
        $this->assertSame(2, StaffAudit::where('target_user_id', $target->id)->count());
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.deactivate', $superAdmin))
            ->assertForbidden()
            ->assertSee('Anda tidak dapat menonaktifkan atau menurunkan akun sendiri.');

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.demote', $superAdmin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.staff.deactivate', $admin))
            ->assertForbidden()
            ->assertSee('Anda tidak dapat menonaktifkan atau menurunkan akun sendiri.');

        $this->assertDatabaseHas('users', [
            'id' => $superAdmin->id,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'is_super_admin' => true,
        ]);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame(0, StaffAudit::count());
    }

    public function test_staff_list_explains_disabled_actions_and_edits_positions_in_a_dialog(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $admin = User::factory()->create([
            'name' => 'Admin RT',
            'role' => User::ROLE_ADMIN,
            'position' => 'Sekretaris',
            'last_login_at' => null,
        ]);
        $inactiveAdmin = User::factory()->create([
            'name' => 'Pengurus Nonaktif',
            'role' => User::ROLE_ADMIN,
            'position' => 'Bendahara',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Aksi untuk '.$admin->name, false)
            ->assertSee('Tidak dapat menonaktifkan akun sendiri')
            ->assertSee('Pengurus utama tidak dapat dinonaktifkan')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('Ubah jabatan')
            ->assertSee('<dialog', false)
            ->assertSee('Belum pernah login')
            ->assertDontSee('action="'.route('admin.staff.deactivate', $admin).'"', false)
            ->assertDontSee('action="'.route('admin.staff.deactivate', $superAdmin).'"', false);

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Tidak dapat menonaktifkan akun sendiri')
            ->assertDontSee('action="'.route('admin.staff.deactivate', $superAdmin).'"', false)
            ->assertSee('Akun ini tidak dapat login, tetapi riwayatnya tetap tersimpan.')
            ->assertSee('action="'.route('admin.staff.deactivate', $admin).'"', false)
            ->assertSee('Nonaktif')
            ->assertSee('action="'.route('admin.staff.activate', $inactiveAdmin).'"', false);
    }

    public function test_staff_list_shows_pending_invitation_details_and_resend_action(): void
    {
        $this->travelTo('2026-03-01 10:00:00');
        $superAdmin = $this->makeSuperAdmin();
        $invitedAdmin = User::factory()->create([
            'name' => 'Pengurus Menunggu',
            'email' => 'menunggu@example.test',
            'role' => User::ROLE_ADMIN,
            'position' => 'Sekretaris',
            'is_active' => false,
        ]);
        $invitation = AdminInvitation::create([
            'user_id' => $invitedAdmin->id,
            'invited_by_id' => $superAdmin->id,
            'token_hash' => hash('sha256', 'pending-invitation-token'),
            'expires_at' => now()->addHours(48),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Undangan tertunda')
            ->assertSee($invitedAdmin->name)
            ->assertSee($invitedAdmin->email)
            ->assertSee($invitation->expires_at->locale('id')->translatedFormat('j M Y, H:i'))
            ->assertSee('Kirim ulang undangan');
    }

    public function test_staff_list_preserves_long_names_and_email_addresses(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $longName = str_repeat('Pengurus Wilayah ', 12);
        $longEmail = str_repeat('nama.panjang.', 12).'@example.test';
        User::factory()->create([
            'name' => $longName,
            'email' => $longEmail,
            'role' => User::ROLE_ADMIN,
            'position' => 'Koordinator Pelayanan Masyarakat',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee($longName)
            ->assertSee($longEmail);
    }

    public function test_staff_index_keeps_query_count_constant_for_one_five_and_fifteen_staff_members(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $connection = DB::connection();
        $connection->enableQueryLog();
        $queryCounts = [];
        $createdStaffCount = 1;

        foreach ([1, 5, 15] as $staffCount) {
            while ($createdStaffCount < $staffCount) {
                User::factory()->create([
                    'role' => User::ROLE_ADMIN,
                    'is_super_admin' => false,
                ]);
                $createdStaffCount++;
            }

            $connection->flushQueryLog();

            $this->actingAs($superAdmin)
                ->get(route('admin.staff.index'))
                ->assertOk();

            $queryCounts[] = count($connection->getQueryLog());
        }

        $connection->disableQueryLog();

        $this->assertSame([5, 5, 5], $queryCounts);
    }

    public function test_super_admin_can_demote_another_admin_without_deleting_the_account(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $target = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_super_admin' => false,
            'position' => 'Bendahara',
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.staff.demote', $target))
            ->assertRedirect(route('admin.staff.index'));

        $this->assertModelExists($target->fresh());
        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'role' => User::ROLE_WARGA,
            'position' => null,
        ]);
        $this->assertDatabaseHas('staff_audits', [
            'actor_id' => $superAdmin->id,
            'target_user_id' => $target->id,
            'action' => 'demote',
        ]);
    }

    public function test_inactive_accounts_cannot_log_in_or_access_admin_routes(): void
    {
        $inactiveAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $inactiveAdmin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($inactiveAdmin)
            ->get(route('admin.staff.index'))
            ->assertForbidden();

        $this->actingAs($inactiveAdmin)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($inactiveAdmin)
            ->get(route('profile.edit'))
            ->assertForbidden();

        $this->actingAs($inactiveAdmin)
            ->get(route('password.confirm'))
            ->assertForbidden();
    }

    public function test_successful_login_records_last_login_time(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_invitation_validation_message_is_indonesian(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.invite'), [
                'name' => 'Pengurus Baru',
                'email' => 'baru@example.test',
            ])
            ->assertSessionHasErrors('position');

        $this->assertSame('Jabatan wajib diisi.', session('errors')->get('position')[0]);
    }

    public function test_register_form_cannot_assign_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'Warga Baru',
            'email' => 'warga.baru@example.test',
            'role' => User::ROLE_ADMIN,
            'password' => 'password',
            'password_confirmation' => 'password',
            'privacy_accepted' => '1',
        ])->assertRedirect(route('verification.notice', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'warga.baru@example.test',
            'role' => User::ROLE_WARGA,
            'is_active' => true,
            'is_super_admin' => false,
        ]);
    }

    public function test_admin_seeder_assigns_super_admin_from_configured_email(): void
    {
        config()->set('seeding.admin_email', 'ketua@example.test');
        config()->set('seeding.admin_password', 'SeedPassword12345!');

        $this->seed(AdminSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'ketua@example.test',
            'role' => User::ROLE_ADMIN,
            'position' => 'Admin Utama',
            'is_active' => true,
            'is_super_admin' => true,
        ]);
    }

    public function test_super_admin_can_view_staff_list_and_search_residents_to_promote(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $staffMember = User::factory()->create([
            'name' => 'Sekretaris RT',
            'role' => User::ROLE_ADMIN,
            'position' => 'Sekretaris',
            'last_login_at' => now()->subDay(),
        ]);
        User::factory()->create([
            'name' => 'Warga Dicari',
            'email' => 'dicari@example.test',
            'role' => User::ROLE_WARGA,
            'nik' => '3201010101010002',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Pengurus')
            ->assertSee('Sekretaris RT')
            ->assertSee('Sekretaris')
            ->assertSee('Terakhir Login');

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.create', ['search' => 'dicari@example.test']))
            ->assertOk()
            ->assertSee('Warga Dicari')
            ->assertSee('Promosikan warga terdaftar')
            ->assertSee('Buat akun pengurus baru');
    }

    public function test_super_admin_cannot_find_or_promote_resident_from_another_rt_rw(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $resident = User::factory()->create([
            'name' => 'Warga Lain Wilayah',
            'email' => 'warga-lain@example.test',
            'role' => User::ROLE_WARGA,
            'nik' => '3201010101010003',
            'rt' => '003',
            'rw' => '002',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.staff.create', ['search' => $resident->email]))
            ->assertOk()
            ->assertDontSee('Warga Lain Wilayah');

        $this->actingAs($superAdmin)
            ->post(route('admin.staff.promote'), [
                'identifier' => $resident->nik,
                'position' => 'Sekretaris',
            ])
            ->assertSessionHasErrors('identifier');

        $this->assertSame(User::ROLE_WARGA, $resident->fresh()->role);
    }

    private function makeSuperAdmin(): User
    {
        RtRwSetting::query()->firstOrCreate([
            'id' => 1,
        ], [
            'rt_name' => '001',
            'rw_name' => '002',
            'kelurahan' => 'Sejahtera',
            'kecamatan' => 'Makmur',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'secretariat_address' => 'Jl. Contoh No. 1',
            'postal_code' => '40111',
            'whatsapp' => '628123456789',
            'rt_signer_name' => 'Budi',
            'rt_signer_position' => 'Ketua RT',
            'letter_number_format' => RtRwSetting::DEFAULT_LETTER_NUMBER_FORMAT,
        ]);

        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'position' => 'Ketua RT',
            'is_active' => true,
            'is_super_admin' => true,
        ]);
    }
}
