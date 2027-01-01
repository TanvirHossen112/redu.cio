<?php

use App\Models\IdempotencyKey;
use App\Models\Link;
use App\Models\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('it shortens a url and returns a delete token once', function () {
    $response = $this->postJson('/api/v1/links', ['url' => 'https://example.com/some/long/path']);

    $response->assertCreated()
        ->assertJsonPath('data.long_url', 'https://example.com/some/long/path')
        ->assertJsonPath('data.is_custom', false)
        ->assertJsonPath('data.clicks', 0)
        ->assertJsonStructure(['data' => ['code', 'short_url', 'expires_at', 'delete_token']]);

    $code = $response->json('data.code');
    $link = Link::findOrFail($code);

    expect($code)->toHaveLength(Link::CODE_LENGTH)
        ->and(Hash::check($response->json('data.delete_token'), $link->delete_token_hash))->toBeTrue()
        ->and($link->expires_at->diffInDays(now()->addDays(30)))->toBeLessThan(1)
        ->and(Stat::find($code)?->clicks)->toBe(0);

    $this->getJson("/api/v1/links/{$code}")
        ->assertOk()
        ->assertJsonMissingPath('data.delete_token');
});

test('the delete token starts with the link code and fits bcrypt for the longest alias', function () {
    $alias = str_repeat('a', 32);

    $response = $this->postJson('/api/v1/links', ['url' => 'https://example.com', 'alias' => $alias])->assertCreated();
    $deleteToken = $response->json('data.delete_token');

    expect($deleteToken)->toStartWith($alias.'.')
        ->and(strlen($deleteToken))->toBeLessThanOrEqual(72)
        ->and(Hash::check($deleteToken, Link::findOrFail($alias)->delete_token_hash))->toBeTrue();
});

test('it generates distinct codes for consecutive links', function () {
    $first = $this->postJson('/api/v1/links', ['url' => 'https://example.com/a'])->json('data.code');
    $second = $this->postJson('/api/v1/links', ['url' => 'https://example.com/a'])->json('data.code');

    expect($first)->not->toBe($second);
});

test('it accepts a custom alias and expiry', function () {
    $this->postJson('/api/v1/links', [
        'url' => 'https://example.com',
        'alias' => 'my-launch',
        'expires_in_days' => 7,
    ])->assertCreated()
        ->assertJsonPath('data.code', 'my-launch')
        ->assertJsonPath('data.is_custom', true);

    expect(Link::findOrFail('my-launch')->expires_at->diffInDays(now()->addDays(7)))->toBeLessThan(1);
});

test('it accepts an expiry date and expires at the end of that day', function () {
    $expiresOn = now()->addYears(3)->toDateString();

    $code = $this->postJson('/api/v1/links', ['url' => 'https://example.com', 'expires_at' => $expiresOn])
        ->assertCreated()
        ->json('data.code');

    expect(Link::findOrFail($code)->expires_at->toDateTimeString())->toBe($expiresOn.' 23:59:59');
});

test('it rejects invalid input', function (array $payload, string $invalidField) {
    Link::factory()->create(['code' => 'taken']);

    $this->postJson('/api/v1/links', $payload)->assertUnprocessable()->assertJsonValidationErrors($invalidField);
})->with([
    'missing url' => [[], 'url'],
    'non-http scheme' => [['url' => 'javascript:alert(1)'], 'url'],
    'own host' => [['url' => 'http://localhost/abc'], 'url'],
    'taken alias' => [['url' => 'https://example.com', 'alias' => 'taken'], 'alias'],
    'reserved alias' => [['url' => 'https://example.com', 'alias' => 'api'], 'alias'],
    'alias with slash' => [['url' => 'https://example.com', 'alias' => 'a/b/c'], 'alias'],
    'expiry too long' => [['url' => 'https://example.com', 'expires_in_days' => 9999], 'expires_in_days'],
    'expiry date in the past' => [['url' => 'https://example.com', 'expires_at' => '2020-01-01'], 'expires_at'],
    'expiry date today' => [['url' => 'https://example.com', 'expires_at' => now()->toDateString()], 'expires_at'],
    'expiry date beyond max' => [['url' => 'https://example.com', 'expires_at' => now()->addYears(10)->toDateString()], 'expires_at'],
    'expiry date wrong format' => [['url' => 'https://example.com', 'expires_at' => '31/12/2030'], 'expires_at'],
    'both expiry fields' => [['url' => 'https://example.com', 'expires_in_days' => 5, 'expires_at' => '2099-01-01'], 'expires_in_days'],
]);

test('repeating a request with the same idempotency key returns the same link with a new token', function () {
    $headers = ['Idempotency-Key' => 'retry-123'];
    $payload = ['url' => 'https://example.com/retry'];

    $first = $this->postJson('/api/v1/links', $payload, $headers)->assertCreated();
    $second = $this->postJson('/api/v1/links', $payload, $headers)
        ->assertOk()
        ->assertHeader('Idempotent-Replayed', 'true');

    expect($second->json('data.code'))->toBe($first->json('data.code'))
        ->and(Link::count())->toBe(1)
        ->and(IdempotencyKey::count())->toBe(1);

    $code = $second->json('data.code');

    $this->deleteJson("/api/v1/links/{$code}", ['delete_token' => $first->json('data.delete_token')])->assertForbidden();
    $this->deleteJson("/api/v1/links/{$code}", ['delete_token' => $second->json('data.delete_token')])->assertNoContent();
});

test('reusing an idempotency key with a different payload is rejected', function () {
    $headers = ['Idempotency-Key' => 'retry-456'];

    $this->postJson('/api/v1/links', ['url' => 'https://example.com/one'], $headers)->assertCreated();
    $this->postJson('/api/v1/links', ['url' => 'https://example.com/two'], $headers)->assertUnprocessable();

    expect(Link::count())->toBe(1);
});

test('an expired idempotency key creates a new link', function () {
    $headers = ['Idempotency-Key' => 'retry-789'];
    $payload = ['url' => 'https://example.com/expired-key'];

    $first = $this->postJson('/api/v1/links', $payload, $headers)->json('data.code');

    $this->travel(25)->hours();

    $second = $this->postJson('/api/v1/links', $payload, $headers)->assertCreated()->json('data.code');

    expect($second)->not->toBe($first);
});

test('a link can be deleted with its delete token', function () {
    $response = $this->postJson('/api/v1/links', ['url' => 'https://example.com']);
    $code = $response->json('data.code');

    $this->deleteJson("/api/v1/links/{$code}", [], ['X-Delete-Token' => $response->json('data.delete_token')])
        ->assertNoContent();

    $link = Link::findOrFail($code);

    expect($link->is_active)->toBeFalse()
        ->and($link->purge_at->isFuture())->toBeFalse();

    $this->get("/{$code}")->assertStatus(410);
});

test('deleting an already deleted link says it is gone', function () {
    $response = $this->postJson('/api/v1/links', ['url' => 'https://example.com']);
    $code = $response->json('data.code');
    $headers = ['X-Delete-Token' => $response->json('data.delete_token')];

    $this->deleteJson("/api/v1/links/{$code}", [], $headers)->assertNoContent();

    $this->deleteJson("/api/v1/links/{$code}", [], $headers)
        ->assertGone()
        ->assertJsonPath('message', 'This link was already deleted.');
});

test('a link cannot be deleted without the right token', function (array $body) {
    $link = Link::factory()->create();

    $this->deleteJson("/api/v1/links/{$link->code}", $body)->assertForbidden();

    expect($link->fresh()->is_active)->toBeTrue();
})->with([
    'missing token' => [[]],
    'wrong token' => [['delete_token' => 'not-the-token']],
]);

test('unknown codes return not found', function () {
    $this->getJson('/api/v1/links/nope404')->assertNotFound();
    $this->deleteJson('/api/v1/links/nope404', ['delete_token' => 'x'])->assertNotFound();
});

test('link creation is rate limited per ip', function () {
    config(['shortener.create_per_minute' => 2]);

    $this->postJson('/api/v1/links', ['url' => 'https://example.com/1'])->assertCreated();
    $this->postJson('/api/v1/links', ['url' => 'https://example.com/2'])->assertCreated();
    $this->postJson('/api/v1/links', ['url' => 'https://example.com/3'])->assertTooManyRequests();
});
