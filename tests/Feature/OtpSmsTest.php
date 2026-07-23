<?php

namespace Tests\Feature;

use App\Actions\Auth\SendOtp;
use App\Actions\Auth\VerifyOtp;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\Sms\OsusSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class OtpSmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_otp_creates_code_and_sends_sms(): void
    {
        config(['auth.otp_fixed_code' => '123456']);
        app()->setLocale('en');

        $sender = new class implements SmsSender {
            public array $sent = [];

            public function send(string $phone, string $message): void
            {
                $this->sent[] = compact('phone', 'message');
            }
        };

        $this->app->instance(SmsSender::class, $sender);

        $code = app(SendOtp::class)->execute('0500000001', 'register');

        $this->assertSame('123456', $code);
        $this->assertDatabaseHas('otp_codes', [
            'phone' => '+966500000001',
            'code' => '123456',
            'purpose' => 'register',
        ]);
        $this->assertSame('+966500000001', $sender->sent[0]['phone']);
        $this->assertSame('Your verification code is 123456', $sender->sent[0]['message']);
    }

    public function test_send_otp_deletes_code_when_sms_fails(): void
    {
        config(['auth.otp_fixed_code' => '123456']);

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message): void
            {
                throw new RuntimeException('sms_send_failed');
            }
        });

        $this->expectException(ValidationException::class);

        try {
            app(SendOtp::class)->execute('0500000001', 'register');
        } finally {
            $this->assertSame(0, OtpCode::count());
        }
    }

    public function test_register_otp_verify_creates_user_with_submitted_name(): void
    {
        config(['auth.otp_fixed_code' => '123456']);

        $this->app->instance(SmsSender::class, new class implements SmsSender {
            public function send(string $phone, string $message): void {}
        });

        app(SendOtp::class)->execute('0500000001', 'register', 'Ahmed Ali');

        $result = app(VerifyOtp::class)->execute(
            phone: '0500000001',
            code: '123456',
            purpose: 'register',
            deviceName: 'testing',
        );

        $this->assertTrue($result['is_new_user']);
        $this->assertSame('Ahmed Ali', $result['user']->name);
        $this->assertDatabaseHas('users', [
            'name' => 'Ahmed Ali',
            'phone' => '+966500000001',
        ]);
        $this->assertNotNull(User::where('phone', '+966500000001')->first()?->phone_verified_at);
    }

    public function test_dreams_sms_sender_posts_expected_form_parameters(): void
    {
        config([
            'sms.osus.base_url' => 'https://www.dreams.sa',
            'sms.osus.send_path' => '/index.php/api/sendsms/',
            'sms.osus.user' => 'test-user',
            'sms.osus.secret_key' => 'test-secret',
            'sms.osus.sender_name' => 'osus co',
            'sms.osus.timeout' => 10,
        ]);

        Http::fake([
            'www.dreams.sa/*' => Http::response('1', 200),
        ]);

        app(OsusSmsSender::class)->send('+966500000001', 'Your verification code is 123456');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://www.dreams.sa/index.php/api/sendsms/'
                && $request['user'] === 'test-user'
                && $request['secret_key'] === 'test-secret'
                && $request['to'] === '+966500000001'
                && $request['message'] === 'Your verification code is 123456'
                && $request['sender'] === 'osus co';
        });
    }
}
