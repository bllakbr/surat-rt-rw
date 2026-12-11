<?php

namespace Tests\Feature;

use App\Enums\LetterRequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RtRwSetting;
use App\Models\User;
use App\Notifications\LetterRequestStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LetterRequestNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_notifies_resident_and_admins_in_the_same_rt_rw(): void
    {
        $warga = $this->createWarga();
        $admin = $this->createAdmin();
        $otherAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'rt' => '003',
            'rw' => '004',
        ]);
        $letterType = LetterType::create(['name' => 'Surat Keterangan Domisili']);
        Notification::fake();

        $this->actingAs($warga)
            ->post(route('warga.letter-requests.store'), [
                'letter_type_id' => $letterType->id,
                'purpose' => 'Mengurus surat keterangan domisili.',
            ])
            ->assertRedirect(route('warga.letter-requests.index'));

        $letterRequest = LetterRequest::query()->sole();

        Notification::assertSentTo(
            $warga,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['mail']
                && $notification->data->status === LetterRequestStatus::Diajukan->value
                && $notification->data->url === route('warga.letter-requests.show', $letterRequest),
        );
        Notification::assertSentTo(
            $warga,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['database'],
        );
        Notification::assertSentTo(
            $admin,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['mail']
                && $notification->data->url === route('admin.letter-requests.show', $letterRequest),
        );
        Notification::assertSentTo(
            $admin,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['database'],
        );
        Notification::assertNotSentTo($otherAdmin, LetterRequestStatusNotification::class);
    }

    #[DataProvider('statusNotifications')]
    public function test_status_change_notifies_resident(
        LetterRequestStatus $status,
        ?string $note,
    ): void {
        $admin = $this->createAdmin();
        $warga = $this->createWarga();
        $letterRequest = $this->createRequest($warga, LetterRequestStatus::SedangDitinjau);
        Notification::fake();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => $status->value,
                'admin_note' => $note,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        Notification::assertSentTo(
            $warga,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['mail']
                && $notification->data->status === $status->value
                && $notification->data->adminNote === $note,
        );
        Notification::assertSentTo(
            $warga,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['database'],
        );
    }

    public static function statusNotifications(): array
    {
        return [
            'perlu perbaikan' => [LetterRequestStatus::PerluPerbaikan, 'Lampiran belum jelas.'],
            'disetujui' => [LetterRequestStatus::Disetujui, null],
            'ditolak' => [LetterRequestStatus::Ditolak, 'Data pengajuan tidak sesuai.'],
        ];
    }

    public function test_disabled_email_preference_sends_only_in_app_notification(): void
    {
        $admin = $this->createAdmin();
        $warga = $this->createWarga(['notification_email_enabled' => false]);
        $letterRequest = $this->createRequest($warga, LetterRequestStatus::SedangDitinjau);
        Notification::fake();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => LetterRequestStatus::Disetujui->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        Notification::assertCount(1);
        Notification::assertSentTo(
            $warga,
            LetterRequestStatusNotification::class,
            fn (LetterRequestStatusNotification $notification, array $channels): bool => $channels === ['database'],
        );
    }

    public function test_in_app_notification_is_persisted_with_detail_link(): void
    {
        $admin = $this->createAdmin();
        $warga = $this->createWarga();
        $letterRequest = $this->createRequest($warga, LetterRequestStatus::SedangDitinjau);
        Mail::fake();

        $this->actingAs($admin)
            ->patch(route('admin.letter-requests.status', $letterRequest), [
                'status' => LetterRequestStatus::Disetujui->value,
            ])
            ->assertRedirect(route('admin.letter-requests.show', $letterRequest));

        $notification = DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $warga->id)
            ->sole();

        $this->assertSame(LetterRequestStatusNotification::class, $notification->type);
        $this->assertSame(LetterRequestStatus::Disetujui->value, $notification->data['status']);
        $this->assertSame(
            route('warga.letter-requests.show', $letterRequest),
            $notification->data['url'],
        );
        $this->assertNull($notification->read_at);
    }

    private function createWarga(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_WARGA,
            'rt' => '001',
            'rw' => '002',
        ], $attributes));
    }

    private function createAdmin(): User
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
            'rt' => '001',
            'rw' => '002',
        ]);
    }

    private function createRequest(
        User $warga,
        LetterRequestStatus $status,
    ): LetterRequest {
        $letterRequest = $warga->letterRequests()->create([
            'letter_type_id' => LetterType::create([
                'name' => 'Surat Keterangan Domisili',
            ])->id,
            'purpose' => 'Mengurus surat keterangan domisili.',
        ]);
        $letterRequest->status = $status;
        $letterRequest->save();

        return $letterRequest;
    }
}
