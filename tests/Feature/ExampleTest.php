<?php

test('home page shows the shortener form', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('reducio')
        ->assertSee('x-data="shortener(', escape: false)
        ->assertSee('More options');
});

test('about page renders', function () {
    $this->get(route('about'))
        ->assertOk()
        ->assertSee('About me');
});

test('about is reserved and cannot be used as an alias', function () {
    $this->postJson('/api/v1/links', ['url' => 'https://example.com', 'alias' => 'about'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('alias');
});
