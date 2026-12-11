<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_and_mark_their_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $notificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'App\\Notifications\\LetterRequestStatusNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => 'Status pengajuan diperbarui',
                'message' => 'Pengajuan surat telah disetujui.',
                'url' => route('warga.letter-requests.index'),
                'status' => 'disetujui',
                'letter_type' => 'Surat Keterangan Domisili',
            ], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Status pengajuan diperbarui')
            ->assertSee('Belum dibaca');

        $this->actingAs($user)
            ->patch(route('notifications.read', $notificationId))
            ->assertRedirect();

        $this->assertNotNull(
            DB::table('notifications')->where('id', $notificationId)->value('read_at'),
        );
    }

    public function test_user_cannot_read_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $notificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'App\\Notifications\\LetterRequestStatusNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
            'data' => json_encode(['title' => 'Notifikasi privat'], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $notificationId))
            ->assertNotFound();

        $this->assertNull(
            DB::table('notifications')->where('id', $notificationId)->value('read_at'),
        );
    }

    public function test_profile_can_update_notification_preferences(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'nik' => $user->nik,
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'rt' => $user->rt,
                'rw' => $user->rw,
                'notification_email_enabled' => false,
                'notification_in_app_enabled' => true,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertFalse($user->notification_email_enabled);
        $this->assertTrue($user->notification_in_app_enabled);
    }

    public function test_queue_cron_requires_secret_and_runs_database_queue_worker(): void
    {
        config(['services.vercel.cron_secret' => 'cron-secret']);

        $this->get(route('cron.process-queue'))
            ->assertNotFound();

        Artisan::shouldReceive('call')
            ->once()
            ->with('queue:work', [
                '--stop-when-empty' => true,
                '--max-time' => 45,
                '--timeout' => 40,
                '--tries' => 3,
            ])
            ->andReturn(0);
        Artisan::shouldReceive('output')
            ->once()
            ->andReturn('Queue processed.');

        $this->withToken('cron-secret')
            ->getJson(route('cron.process-queue'))
            ->assertOk()
            ->assertJson(['output' => 'Queue processed.']);

    }
}
