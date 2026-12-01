<?php

use App\Models\EmergencyContact;
use App\Models\HomeVisitAddress;
use App\Models\MedicalInformation;
use App\Models\Medication;
use App\Models\NotificationPreference;
use App\Models\PatientProfile;
use App\Models\PrivacyConsent;
use App\Models\ProfileCompletion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('a user can sign in with email and password', function () {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $response = $this->postJson('/api/sign-in', [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('completed_steps', [])
        ->assertJsonMissingPath('profile')
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email'], 'completed_steps']);

    $this->withToken($response->json('token'))
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.email', 'ada@example.com');
});

test('sign in lists each saved profile step', function (string $step, array $completedSteps) {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('Secret1!'),
    ]);
    $profile = PatientProfile::factory()->create(['user_id' => $user->id]);

    match ($step) {
        'personal information' => null,
        'home visit' => HomeVisitAddress::factory()->create(['patient_profile_id' => $profile->id]),
        'medical information' => MedicalInformation::factory()->create(['patient_profile_id' => $profile->id]),
        'medications' => Medication::factory()->create(['patient_profile_id' => $profile->id]),
        'emergency contact' => EmergencyContact::factory()->create(['patient_profile_id' => $profile->id]),
        'notifications' => NotificationPreference::factory()->create(['patient_profile_id' => $profile->id]),
        'privacy' => PrivacyConsent::factory()->create(['patient_profile_id' => $profile->id]),
        'completion' => ProfileCompletion::factory()->create(['patient_profile_id' => $profile->id]),
    };

    $this->postJson('/api/sign-in', [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
    ])->assertOk()
        ->assertJsonPath('completed_steps', $completedSteps)
        ->assertJsonMissingPath('profile');
})->with([
    'personal information' => ['personal information', [1]],
    'home visit' => ['home visit', [1, 2]],
    'medical information' => ['medical information', [1, 3]],
    'medications' => ['medications', [1, 4]],
    'emergency contact' => ['emergency contact', [1, 5]],
    'notifications' => ['notifications', [1, 6]],
    'privacy' => ['privacy', [1, 7]],
    'completion' => ['completion', [1, 8]],
]);

test('sign in fails with invalid credentials', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/sign-in', [
        'email' => 'ada@example.com',
        'password' => 'WrongPass1!',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('a google-only account cannot sign in with a password', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
        'google_id' => 'google-123',
        'password' => null,
    ]);

    $this->postJson('/api/sign-in', [
        'email' => 'ada@example.com',
        'password' => 'Secret1!',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('an authenticated user can sign out and revoke the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('auth')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);

    // Each HTTP call in a test shares the app container; clear the guard so the
    // revoked token is re-checked instead of reusing the previous request's user.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/user')
        ->assertUnauthorized();
});

test('sign out requires authentication', function () {
    $this->postJson('/api/logout')->assertUnauthorized();
});
