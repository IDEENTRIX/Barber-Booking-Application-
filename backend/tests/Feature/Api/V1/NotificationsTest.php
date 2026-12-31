<?php

namespace Tests\Feature\Api\V1;

use App\Contracts\SmsSenderInterface;
use App\Enums\BookingStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendBookingNotificationJob;
use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\NotificationLog;
use App\Models\Shop;
use App\Models\SmsOptOut;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\TwilioSmsSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $fakeSms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeSms = new FakeSmsSender;
        $this->app->instance(SmsSenderInterface::class, $this->fakeSms);
        Mail::fake();
    }

    public function test_confirmation_schedules_client_barber_and_reminders_once_each(): void
    {
        Queue::fake();
        CarbonImmutable::setTestNow('2027-01-10T10:00:00Z');

        $booking = Booking::factory()->create([
            'starts_at' => '2027-01-12T14:00:00Z',
            'ends_at' => '2027-01-12T14:30:00Z',
            'status' => BookingStatus::Booked,
        ]);

        $service = app(BookingNotificationService::class);
        $service->scheduleBookingConfirmed($booking);
        // Calling twice must not create duplicates
        $service->scheduleBookingConfirmed($booking);

        // 4 notification types x 2 channels = 8 rows total
        $this->assertSame(8, NotificationLog::query()->where('booking_id', $booking->id)->count());
        Queue::assertPushed(SendBookingNotificationJob::class, 8);

        CarbonImmutable::setTestNow();
    }

    public function test_no_reminder_is_sent_for_a_cancelled_booking(): void
    {
        CarbonImmutable::setTestNow('2027-01-10T10:00:00Z');

        $booking = Booking::factory()->create([
            'starts_at' => '2027-01-12T14:00:00Z',
            'ends_at' => '2027-01-12T14:30:00Z',
            'status' => BookingStatus::Booked,
        ]);

        $log = NotificationLog::query()->create([
            'booking_id' => $booking->id,
            'recipient_user_id' => $booking->client_user_id,
            'notification_type' => NotificationType::Reminder24hClient,
            'channel' => NotificationChannel::Sms,
            'scheduled_for' => '2027-01-11T14:00:00Z',
            'status' => NotificationStatus::Queued,
        ]);

        $emailLog = NotificationLog::query()->create([
            'booking_id' => $booking->id,
            'recipient_user_id' => $booking->client_user_id,
            'notification_type' => NotificationType::Reminder24hClient,
            'channel' => NotificationChannel::Email,
            'scheduled_for' => '2027-01-11T14:00:00Z',
            'status' => NotificationStatus::Queued,
        ]);

        // Cancel booking before the reminder executes
        $booking->status = BookingStatus::Cancelled;
        $booking->save();

        (new SendBookingNotificationJob($log->id))->handle($this->fakeSms);
        (new SendBookingNotificationJob($emailLog->id))->handle($this->fakeSms);

        $this->assertCount(0, $this->fakeSms->sent);
        Mail::assertNothingSent();
        $this->assertSame(NotificationStatus::SkippedStatusChanged, $log->fresh()->status);
        $this->assertSame(NotificationStatus::SkippedStatusChanged, $emailLog->fresh()->status);

        CarbonImmutable::setTestNow();
    }

    public function test_job_never_sends_twice_and_skips_past_due_reminders(): void
    {
        Queue::fake();
        CarbonImmutable::setTestNow('2027-01-10T10:00:00Z');

        // Booking is 90 minutes away -> both 24h and 2h reminder times have already passed
        $booking = Booking::factory()->create([
            'starts_at' => '2027-01-10T11:30:00Z',
            'ends_at' => '2027-01-10T12:00:00Z',
            'status' => BookingStatus::Booked,
        ]);

        app(BookingNotificationService::class)->scheduleBookingConfirmed($booking);

        $this->assertSame(
            4,
            NotificationLog::query()
                ->where('booking_id', $booking->id)
                ->where('status', NotificationStatus::SkippedPastDue->value)
                ->count()
        );

        /** @var NotificationLog $emailLog */
        $emailLog = NotificationLog::query()
            ->where('booking_id', $booking->id)
            ->where('notification_type', NotificationType::BookingConfirmedClient->value)
            ->where('channel', NotificationChannel::Email->value)
            ->firstOrFail();

        (new SendBookingNotificationJob($emailLog->id))->handle($this->fakeSms);
        // Running job a second time must NOT send a duplicate email
        (new SendBookingNotificationJob($emailLog->id))->handle($this->fakeSms);

        Mail::assertSent(BookingNotificationMail::class, 1);

        CarbonImmutable::setTestNow();
    }

    public function test_sms_opt_out_skips_sms_but_still_sends_email(): void
    {
        CarbonImmutable::setTestNow('2027-01-10T10:00:00Z');

        $client = User::factory()->client()->smsOptedOut()->create(['phone_e164' => '+15551112222']);
        $shop = Shop::factory()->create();
        $chair = Chair::factory()->for($shop)->create();
        $booking = Booking::factory()->create([
            'shop_id' => $shop->id,
            'chair_id' => $chair->id,
            'client_user_id' => $client->id,
            'starts_at' => '2027-01-12T14:00:00Z',
            'ends_at' => '2027-01-12T14:30:00Z',
            'status' => BookingStatus::Booked,
        ]);

        $smsLog = NotificationLog::query()->create([
            'booking_id' => $booking->id,
            'recipient_user_id' => $client->id,
            'notification_type' => NotificationType::BookingConfirmedClient,
            'channel' => NotificationChannel::Sms,
            'scheduled_for' => '2027-01-10T10:00:00Z',
            'status' => NotificationStatus::Queued,
        ]);

        $emailLog = NotificationLog::query()->create([
            'booking_id' => $booking->id,
            'recipient_user_id' => $client->id,
            'notification_type' => NotificationType::BookingConfirmedClient,
            'channel' => NotificationChannel::Email,
            'scheduled_for' => '2027-01-10T10:00:00Z',
            'status' => NotificationStatus::Queued,
        ]);

        (new SendBookingNotificationJob($smsLog->id))->handle($this->fakeSms);
        (new SendBookingNotificationJob($emailLog->id))->handle($this->fakeSms);

        $this->assertCount(0, $this->fakeSms->sent);
        $this->assertSame(NotificationStatus::SkippedOptedOut, $smsLog->fresh()->status);
        Mail::assertSent(BookingNotificationMail::class, 1);

        CarbonImmutable::setTestNow();
    }

    public function test_twilio_stop_and_start_webhook_verifies_signature_and_updates_opt_out(): void
    {
        $authToken = 'test_twilio_auth_token';
        $webhookUrl = 'http://localhost/api/v1/webhooks/twilio/sms';
        config([
            'services.twilio.auth_token' => $authToken,
            'services.twilio.webhook_url' => $webhookUrl,
        ]);

        $user = User::factory()->client()->create([
            'phone_e164' => '+15553334444',
            'sms_opt_in' => true,
        ]);

        // Invalid signature rejected
        $this->post('/api/v1/webhooks/twilio/sms', [
            'From' => '+15553334444',
            'Body' => 'STOP',
        ], ['X-Twilio-Signature' => 'invalid'])->assertStatus(403);

        // Valid STOP signature
        $stopParams = ['Body' => 'STOP', 'From' => '+15553334444'];
        $stopSig = $this->twilioSignature($webhookUrl, $stopParams, $authToken);

        $this->post('/api/v1/webhooks/twilio/sms', $stopParams, ['X-Twilio-Signature' => $stopSig])
            ->assertOk();

        $this->assertFalse($user->fresh()->sms_opt_in);
        $this->assertTrue(SmsOptOut::query()->where('phone_e164', '+15553334444')->firstOrFail()->isOptedOut());

        // Valid START signature re-subscribes
        $startParams = ['Body' => 'START', 'From' => '+15553334444'];
        $startSig = $this->twilioSignature($webhookUrl, $startParams, $authToken);

        $this->post('/api/v1/webhooks/twilio/sms', $startParams, ['X-Twilio-Signature' => $startSig])
            ->assertOk();

        $this->assertTrue($user->fresh()->sms_opt_in);
        $this->assertFalse(SmsOptOut::query()->where('phone_e164', '+15553334444')->firstOrFail()->isOptedOut());
    }

    public function test_live_twilio_sender_is_blocked_when_disabled(): void
    {
        config(['barberflow.twilio_enabled' => false]);
        $sender = new TwilioSmsSender;

        $this->expectException(RuntimeException::class);
        $sender->send('+15551234567', 'Hello');
    }

    /**
     * @param  array<string, string>  $params
     */
    private function twilioSignature(string $url, array $params, string $authToken): string
    {
        ksort($params);
        $data = $url;
        foreach ($params as $key => $value) {
            $data .= $key.$value;
        }

        return base64_encode(hash_hmac('sha1', $data, $authToken, true));
    }
}

class FakeSmsSender implements SmsSenderInterface
{
    /** @var list<array{to: string, body: string}> */
    public array $sent = [];

    public function send(string $toE164, string $body): string
    {
        $this->sent[] = ['to' => $toE164, 'body' => $body];

        return 'SM_fake_'.count($this->sent);
    }
}
