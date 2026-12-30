<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Database\Seeders\RoleSeeder;
use Laravel\Passport\ClientRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RoleSeeder::class);

    $key                 = openssl_pkey_new(['private_key_bits' => 2048]);
    openssl_pkey_export($key, $privateKey);
    config([
        'passport.private_key' => $privateKey,
        'passport.public_key'  => openssl_pkey_get_details($key)['key'],
    ]);

    $client              = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
        'Skeleton Mobile', ['https://mobile.example.test/callback'], confidential: false,
    );
    $this->verifier      = Str::random(64);
    $this->authorization = [
        'client_id'             => $client->getKey(),
        'code_challenge'        => mb_rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        'redirect_uri'          => $client->redirect_uris[0],
        'response_type'         => 'code',
        'state'                 => Str::random(40),
    ];
});

it('resumes mobile authorization after login and applies the account permissions to the token', function (string $role) {
    $user     = User::factory()->create()->assignRole($role);
    $url      = route('passport.authorizations.authorize', $this->authorization);

    $this->get($url)->assertRedirectToRoute('login');
    $this->post('/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect($url);

    $consent  = $this->get($url)->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertSee('Skeleton Mobile')
        ->assertSee($user->email)
        ->assertDontSee($user->password);

    $approval = $this->post('/oauth/authorize', ['auth_token' => $consent->viewData('authToken')])
        ->assertRedirectContains($this->authorization['redirect_uri'].'?');
    $callback = Uri::of($approval->headers->get('Location'))->query();
    expect($callback->get('state'))->toBe($this->authorization['state']);

    $this->getJson('/api/v1/user')->assertUnauthorized();
    $this->post('/logout')->assertRedirectToRoute('login');

    $token    = $this->post('/oauth/token', [
        'grant_type'    => 'authorization_code',
        'client_id'     => $this->authorization['client_id'],
        'redirect_uri'  => $this->authorization['redirect_uri'],
        'code'          => $callback->get('code'),
        'code_verifier' => $this->verifier,
    ])->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);

    $this->withToken($token->json('access_token'));
    $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('data.id', $user->id);
    $this->getJson('/api/v1/users')->assertStatus($role === 'admin' ? 200 : 403);
})->with(['user', 'admin']);

it('returns the original state and no code when the user declines access', function () {
    $consent  = $this->actingAs(User::factory()->create())
        ->get(route('passport.authorizations.authorize', $this->authorization))->assertOk();

    $denial   = $this->delete('/oauth/authorize', ['auth_token' => $consent->viewData('authToken')])
        ->assertRedirectContains($this->authorization['redirect_uri'].'?');
    $callback = Uri::of($denial->headers->get('Location'))->query();

    expect($callback->get('state'))->toBe($this->authorization['state'])
        ->and($callback->get('error'))->toBe('access_denied')
        ->and($callback->has('code'))->toBeFalse();
});

it('requires a PKCE challenge for the public mobile client', function () {
    unset($this->authorization['code_challenge'], $this->authorization['code_challenge_method']);

    $this->get(route('passport.authorizations.authorize', $this->authorization))
        ->assertBadRequest()
        ->assertJsonPath('error', 'invalid_request');
});
