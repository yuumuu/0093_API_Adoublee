<?php

use App\Models\Analysis;
use App\Models\RefreshToken;
use App\Models\Source;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('returns authenticated user profile on GET /me', function () {
    $user = User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com']);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->getJson("{$this->baseUrl}/me");

    $response->assertStatus(200)
        ->assertJsonPath('data.email', 'budi@example.com')
        ->assertJsonPath('data.name', 'Budi');
});

it('updates authenticated user name on PATCH /me', function () {
    $user = User::factory()->create(['name' => 'Lama']);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->patchJson("{$this->baseUrl}/me", ['name' => 'Baru']);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Baru');

    expect($user->fresh()->name)->toBe('Baru');
});

it('validates PATCH /me payload with 422 problem+json', function () {
    $user = User::factory()->create();

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->patchJson("{$this->baseUrl}/me", ['name' => '']);

    $response->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('rejects unauthenticated access to /me with 401', function () {
    $this->getJson("{$this->baseUrl}/me")->assertStatus(401)->assertJsonPath('code', 'AUTH_FAILED');
    $this->patchJson("{$this->baseUrl}/me", ['name' => 'X'])->assertStatus(401);
});

it('updates password on POST /me/password and revokes other refresh tokens', function () {
    $user = User::factory()->create(['password' => bcrypt('oldpassword1')]);
    $token = jwtFor($user);

    $otherRefresh = RefreshToken::factory()->create(['user_id' => $user->id, 'revoked_at' => null]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/me/password", [
            'current_password' => 'wrongpassword',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_FAILED');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/me/password", [
            'current_password' => 'oldpassword1',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])
        ->assertStatus(204);

    expect(Hash::check('newpassword1', $user->fresh()->password))->toBeTrue()
        ->and($otherRefresh->fresh()->revoked_at)->not->toBeNull();
});

it('deletes account permanently on DELETE /me and rejects with 409 when active analysis exists', function () {
    Storage::fake('private');
    $user = User::factory()->create(['password' => bcrypt('secret123')]);
    $token = jwtFor($user);

    Storage::disk('private')->put('sources/users/'.$user->id.'/data.csv', "a\n1\n");
    Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/users/'.$user->id.'/data.csv',
    ]);

    // Wrong password -> 422
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/me", ['password' => 'wrong'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_FAILED');

    // Active analysis -> 409 CONFLICT
    $analysis = Analysis::factory()->create(['user_id' => $user->id, 'status' => 'queued']);
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/me", ['password' => 'secret123'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'CONFLICT');

    // Once done -> 204 and deletes user + files + blacklists token
    $analysis->update(['status' => 'done']);
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/me", ['password' => 'secret123'])
        ->assertStatus(204);

    expect(User::find($user->id))->toBeNull();
    Storage::disk('private')->assertMissing('sources/users/'.$user->id.'/data.csv');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/me")
        ->assertStatus(401);
});
