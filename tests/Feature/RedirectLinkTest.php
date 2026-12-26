<?php

use App\Models\Link;
use App\Models\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('it redirects to the long url and counts the click', function () {
    $stat = Stat::factory()->create(['clicks' => 0, 'last_click_at' => null]);

    $this->get("/{$stat->code}")
        ->assertFound()
        ->assertRedirect($stat->link->long_url)
        ->assertCookieMissing(config('session.cookie'));

    $stat->refresh();

    expect($stat->clicks)->toBe(1)
        ->and($stat->last_click_at)->not->toBeNull();
});

test('it returns gone for expired or deactivated links', function (string $state) {
    $link = Link::factory()->{$state}()->create();

    $this->get("/{$link->code}")->assertStatus(410);
})->with(['expired', 'inactive']);

test('it returns not found for unknown codes', function () {
    $this->get('/missing1')->assertNotFound();
});

test('the health check route is not treated as a short code', function () {
    $this->get('/up')->assertOk();
});
