<?php

use App\Enums\ProviderStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('provider list returns 401 when no token is provided', function () {
    $this->getJson('/api/admin/providers')->assertUnauthorized();
});

test('provider list returns 403 when the account is a patient', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('auth')->plainTextToken)
        ->getJson('/api/admin/providers')
        ->assertForbidden()
        ->assertJsonPath('message', 'This account cannot access this app.');
});

test('provider list returns 403 when the account is a provider', function () {
    $user = User::factory()->provider()->create();

    $this->withToken($user->createToken('auth')->plainTextToken)
        ->getJson('/api/admin/providers')
        ->assertForbidden()
        ->assertJsonPath('message', 'This account cannot access this app.');
});

test('provider list returns 403 when the admin email is not verified', function () {
    $admin = User::factory()->admin()->unverified()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->getJson('/api/admin/providers')
        ->assertForbidden()
        ->assertJsonPath('message', 'Email address is not verified.');
});

test('admin can list providers and filter by status', function () {
    $admin = User::factory()->admin()->create();
    $pending = User::factory()->provider()->create(['email' => 'pending@example.com']);
    User::factory()->approved()->create(['email' => 'approved@example.com']);
    User::factory()->create(['email' => 'patient@example.com']);

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->getJson('/api/admin/providers?status=pending')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $pending->id)
        ->assertJsonPath('data.0.type', 'provider')
        ->assertJsonPath('data.0.status', 'pending')
        ->assertJsonPath('data.0.email', 'pending@example.com');
});

test('provider list returns 422 when the status filter is invalid', function () {
    $admin = User::factory()->admin()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->getJson('/api/admin/providers?status=waiting')
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'status' => 'Choose pending, approved, or rejected.',
        ]);
});

test('admin can show a provider', function () {
    $admin = User::factory()->admin()->create();
    $provider = User::factory()->provider()->create([
        'email' => 'care@example.com',
    ]);

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->getJson("/api/admin/providers/{$provider->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $provider->id)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.email', 'care@example.com');
});

test('show provider returns 404 when the account is not a provider', function () {
    $admin = User::factory()->admin()->create();
    $patient = User::factory()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->getJson("/api/admin/providers/{$patient->id}")
        ->assertNotFound();
});

test('admin can approve a pending provider', function () {
    $admin = User::factory()->admin()->create();
    $provider = User::factory()->provider()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->postJson("/api/admin/providers/{$provider->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.id', $provider->id)
        ->assertJsonPath('data.status', 'approved');

    expect($provider->fresh()->status)->toBe(ProviderStatus::Approved);
});

test('admin can reject a pending provider', function () {
    $admin = User::factory()->admin()->create();
    $provider = User::factory()->provider()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->postJson("/api/admin/providers/{$provider->id}/reject")
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    expect($provider->fresh()->status)->toBe(ProviderStatus::Rejected);
});

test('admin can approve a previously rejected provider', function () {
    $admin = User::factory()->admin()->create();
    $provider = User::factory()->rejected()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->postJson("/api/admin/providers/{$provider->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect($provider->fresh()->status)->toBe(ProviderStatus::Approved);
});

test('approve returns 404 when the account is not a provider', function () {
    $admin = User::factory()->admin()->create();
    $patient = User::factory()->create();

    $this->withToken($admin->createToken('auth')->plainTextToken)
        ->postJson("/api/admin/providers/{$patient->id}/approve")
        ->assertNotFound();

    expect($patient->fresh()->status)->toBeNull();
});

test('a provider cannot approve another provider', function () {
    $actor = User::factory()->approved()->create();
    $provider = User::factory()->provider()->create();

    $this->withToken($actor->createToken('auth')->plainTextToken)
        ->postJson("/api/admin/providers/{$provider->id}/approve")
        ->assertForbidden()
        ->assertJsonPath('message', 'This account cannot access this app.');

    expect($provider->fresh()->status)->toBe(ProviderStatus::Pending);
});
