<?php

use App\Models\Link;

test('sequence values encode to unique fixed-length base62 codes', function () {
    $codes = array_map(Link::encodeSequenceValue(...), range(0, 5000));

    expect(array_unique($codes))->toHaveCount(count($codes));

    foreach ($codes as $code) {
        expect($code)->toMatch('/^[0-9A-Za-z]{'.Link::CODE_LENGTH.'}$/');
    }
});

test('the largest sequence value still encodes', function () {
    expect(Link::encodeSequenceValue(62 ** Link::CODE_LENGTH - 1))->toHaveLength(Link::CODE_LENGTH);
});

test('sequence values beyond the code space are rejected', function () {
    Link::encodeSequenceValue(62 ** Link::CODE_LENGTH);
})->throws(OverflowException::class);
