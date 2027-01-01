<?php

use App\Jobs\RecordLinkClick;
use App\Models\Link;
use App\Models\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('it redirects to the long url and queues the click count', function () {
    Queue::fake();
    $stat = Stat::factory()->create(['clicks' => 0, 'last_click_at' => null]);

    $this->get("/{$stat->code}")
        ->assertFound()
        ->assertRedirect($stat->link->long_url)
        ->assertCookieMissing(config('session.cookie'));

    Queue::assertPushed(RecordLinkClick::class, fn (RecordLinkClick $job) => $job->code === $stat->code);
    expect($stat->refresh()->clicks)->toBe(0);
});

test('the queued job counts the click', function () {
    $stat = Stat::factory()->create(['clicks' => 2, 'last_click_at' => null]);
    $clickedAt = now()->subMinute()->startOfSecond();

    (new RecordLinkClick($stat->code, $clickedAt))->handle();

    $stat->refresh();

    expect($stat->clicks)->toBe(3)
        ->and($stat->last_click_at?->equalTo($clickedAt))->toBeTrue();
});

test('it returns gone for expired or deactivated links', function (string $state) {
    $link = Link::factory()->{$state}()->create();

    Queue::fake();

    $this->get("/{$link->code}")
        ->assertStatus(410)
        ->assertSee('This link has vanished');

    Queue::assertNothingPushed();
})->with(['expired', 'inactive']);

test('it returns not found for unknown codes', function () {
    $this->get('/missing1')
        ->assertNotFound()
        ->assertSee('Nothing lives here');
});

test('the health check route is not treated as a short code', function () {
    $this->get('/up')->assertOk();
});
