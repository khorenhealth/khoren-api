<?php

use App\Enums\ProviderStatus;
use App\Enums\UserType;
use App\Mail\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

test('provider sign up creates a provider account', function () {
    Mail::fake();

    $this->postJson('/api/provider/sign-up', [
        'email' => 'care@example.com',
        'password' => 'Secret1!',
        'password_confirmation' => 'Secret1!',
        'terms' => true,
    ])->assertCreated()
        ->assertJsonPath('email', 'care@example.com')
        ->assertJsonMissingPath('token');

    $user = User::query()->where('email', 'care@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->type)->toBe(UserType::Provider)
        ->and($user->status)->toBe(ProviderStatus::Pending);
});

test('patient sign up creates a patient account', function () {
    Mail::fake();

    $this->postJson('/api/sign-up', [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
        'password_confirmation' => 'Secret1!',
        'terms' => true,
    ])->assertCreated();

    expect(User::query()->where('email', 'ada@example.com')->first()?->type)->toBe(UserType::Patient);
});

test('the same email cannot register as both a patient and a provider', function () {
    Mail::fake();

    $this->postJson('/api/sign-up', [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
        'password_confirmation' => 'Secret1!',
        'terms' => true,
    ])->assertCreated();

    $this->postJson('/api/provider/sign-up', [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
        'password_confirmation' => 'Secret1!',
        'terms' => true,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(User::query()->where('email', 'ada@example.com')->count())->toBe(1);
});

test('a verified provider can sign in to the provider app', function () {
    $user = User::factory()->provider()->create([
        'email' => 'care@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/provider/sign-in', [
        'email' => 'care@example.com',
        'password' => 'Secret1!',
    ])->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.type', 'provider')
        ->assertJsonPath('user.status', 'pending')
        ->assertJsonPath('completed_steps', [])
        ->assertJsonStructure(['token', 'user' => ['id', 'type', 'status', 'name', 'email'], 'completed_steps']);
});

test('an account cannot sign in to the other app', function (string $type, string $ownRoute, string $otherRoute) {
    User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('Secret1!'),
        'type' => $type,
    ]);

    $this->postJson($otherRoute, [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
    ])->assertForbidden()
        ->assertJsonPath('message', 'This account cannot sign in to this app.')
        ->assertJsonMissingPath('token');

    $this->postJson($ownRoute, [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
    ])->assertOk()
        ->assertJsonPath('user.type', $type);
})->with([
    'patient' => ['patient', '/api/sign-in', '/api/provider/sign-in'],
    'provider' => ['provider', '/api/provider/sign-in', '/api/sign-in'],
]);

test('a rejected provider can still sign in', function () {
    $user = User::factory()->rejected()->create([
        'email' => 'care@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/provider/sign-in', [
        'email' => 'care@example.com',
        'password' => 'Secret1!',
    ])->assertOk()
        ->assertJsonPath('user.status', 'rejected');
});

test('a provider token cannot open the patient profile', function () {
    $provider = User::factory()->provider()->create();

    $this->withToken($provider->createToken('auth')->plainTextToken)
        ->getJson('/api/profile')
        ->assertForbidden()
        ->assertJsonPath('message', 'This account cannot access this app.');
});

test('a patient token can open the patient profile', function () {
    $patient = User::factory()->create();

    $this->withToken($patient->createToken('auth')->plainTextToken)
        ->getJson('/api/profile')
        ->assertOk();
});

test('a patient verification route does not accept a provider code', function () {
    Mail::fake();

    $this->postJson('/api/provider/sign-up', [
        'email' => 'care@example.com',
        'password' => 'Secret1!',
        'password_confirmation' => 'Secret1!',
        'terms' => true,
    ])->assertCreated();

    $code = sentVerificationCode('care@example.com');
    $storedCode = User::query()->where('email', 'care@example.com')->value('email_verification_code');

    $this->postJson('/api/email/verify', [
        'email' => 'care@example.com',
        'code' => $code,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('code')
        ->assertJsonMissingPath('token');

    expect(User::query()->where('email', 'care@example.com')->value('email_verification_code'))->toBe($storedCode)
        ->and(User::query()->where('email', 'care@example.com')->value('email_verified_at'))->toBeNull();

    $this->postJson('/api/provider/email/verify', [
        'email' => 'care@example.com',
        'code' => $code,
    ])->assertOk()
        ->assertJsonPath('user.type', 'provider')
        ->assertJsonStructure(['token']);
});

test('the patient email change route refuses a provider account', function () {
    $provider = User::factory()->unverified()->provider()->create([
        'email' => 'care@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/email/change', [
        'email' => 'care@example.com',
        'password' => 'Secret1!',
        'new_email' => 'other@example.com',
    ])->assertForbidden()
        ->assertJsonPath('message', 'This account cannot sign in to this app.');

    expect($provider->fresh()->email)->toBe('care@example.com');
});

test('google sign in refuses a provider account', function () {
    $provider = User::factory()->provider()->create([
        'email' => 'care@example.com',
        'google_id' => null,
    ]);

    Socialite::fake('google', SocialiteUser::fake([
        'id' => 'google-123',
        'name' => 'Care Provider',
        'email' => 'care@example.com',
        'email_verified' => true,
    ]));

    $this->getJson(route('auth.google.callback'))
        ->assertForbidden()
        ->assertJsonPath('message', 'This account cannot sign in to this app.')
        ->assertJsonMissingPath('token');

    expect($provider->fresh()->google_id)->toBeNull();
});

function sentVerificationCode(string $email): string
{
    $mailable = Mail::sent(EmailVerificationCode::class, function (EmailVerificationCode $mail) use ($email): bool {
        return $mail->hasTo($email);
    })->first();

    if (! $mailable instanceof EmailVerificationCode) {
        throw new RuntimeException('Verification email was not sent.');
    }

    return $mailable->code;
}
