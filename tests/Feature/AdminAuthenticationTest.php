<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('a verified admin can sign in to the admin app', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/admin/sign-in', [
        'email' => 'admin@example.com',
        'password' => 'Secret1!',
    ])->assertOk()
        ->assertJsonPath('user.id', $admin->id)
        ->assertJsonPath('user.type', 'admin')
        ->assertJsonPath('user.status', null)
        ->assertJsonPath('completed_steps', [])
        ->assertJsonStructure(['token', 'user' => ['id', 'type', 'status', 'name', 'email'], 'completed_steps']);
});

test('an admin cannot sign in to the patient or provider app', function (string $route) {
    User::factory()->admin()->create([
        'email' => 'admin@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson($route, [
        'email' => 'admin@example.com',
        'password' => 'Secret1!',
    ])->assertForbidden()
        ->assertJsonPath('message', 'This account cannot sign in to this app.')
        ->assertJsonMissingPath('token');
})->with([
    'patient' => '/api/sign-in',
    'provider' => '/api/provider/sign-in',
]);

test('a patient cannot sign in to the admin app', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/admin/sign-in', [
        'email' => 'user@example.com',
        'password' => 'Secret1!',
    ])->assertForbidden()
        ->assertJsonPath('message', 'This account cannot sign in to this app.')
        ->assertJsonMissingPath('token');
});

test('a provider cannot sign in to the admin app', function () {
    User::factory()->provider()->create([
        'email' => 'user@example.com',
        'password' => Hash::make('Secret1!'),
    ]);

    $this->postJson('/api/admin/sign-in', [
        'email' => 'user@example.com',
        'password' => 'Secret1!',
    ])->assertForbidden()
        ->assertJsonPath('message', 'This account cannot sign in to this app.')
        ->assertJsonMissingPath('token');
});
