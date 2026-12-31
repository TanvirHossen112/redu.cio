<?php

test('home page shows the shortener form', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('reducio')
        ->assertSee('x-data="shortener(', escape: false)
        ->assertSee('More options');
});

test('about url opens the single-page view on the about section', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertSee('data-page="about"', escape: false)
        ->assertSee('<title>About me · ', escape: false)
        ->assertSee('More options');
});

test('home page lists the privacy promises', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-page="home"', escape: false)
        ->assertSee('Private by design')
        ->assertSee('No tracking');
});

test('about is reserved and cannot be used as an alias', function () {
    $this->postJson('/api/v1/links', ['url' => 'https://example.com', 'alias' => 'about'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('alias');
});

test('expiry presets do not overflow into the next month', function () {
    $this->travelTo('2026-08-31 12:00:00');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<option value="2026-09-30">1 month</option>', escape: false)
        ->assertSee('<option value="2027-02-28">6 months</option>', escape: false);
});
