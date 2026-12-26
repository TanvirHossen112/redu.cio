<?php

use App\Models\IdempotencyKey;
use App\Models\IdSequence;
use App\Models\Link;
use App\Models\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('link stores created_at without updated_at', function () {
    $link = Link::factory()->create();

    expect($link->fresh()->created_at)->not->toBeNull()
        ->and($link->getAttributes())->not->toHaveKey('updated_at');
});

test('link hides delete token hash when serialized', function () {
    $link = Link::factory()->create();

    expect($link->toArray())->not->toHaveKey('delete_token_hash');
});

test('stats belong to a link and cascade on link delete', function () {
    $stat = Stat::factory()->create();
    $link = $stat->link;

    expect($link->stat->is($stat))->toBeTrue();

    $link->delete();

    expect(Stat::find($stat->code))->toBeNull();
});

test('idempotency key resolves its link', function () {
    $idempotencyKey = IdempotencyKey::factory()->create();

    expect($idempotencyKey->link)->toBeInstanceOf(Link::class)
        ->and($idempotencyKey->link->idempotencyKeys)->toHaveCount(1);
});

test('id sequence uses name as string primary key', function () {
    IdSequence::create(['name' => 'links', 'next_id' => 1]);

    expect(IdSequence::find('links')->next_id)->toBe(1);
});
