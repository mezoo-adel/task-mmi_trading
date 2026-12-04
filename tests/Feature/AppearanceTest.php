<?php

beforeEach(function () {
    $this->withoutVite();
});

test('the document defaults to dark without a saved preference', function () {
    $content = $this->get('/')->assertOk()->getContent();

    expect($content)->toContain('data-appearance="dark"')
        ->toContain('<html lang="en"  class="dark"');
});

test('an explicit appearance cookie reaches the document', function (string $cookie, string $expected, bool $darkClass) {
    $content = $this->withUnencryptedCookie('appearance', $cookie)
        ->get('/')
        ->assertOk()
        ->getContent();

    expect($content)->toContain('data-appearance="'.$expected.'"');

    $hasDarkClass = str_contains($content, '<html lang="en"  class="dark"');
    expect($hasDarkClass)->toBe($darkClass);
})->with([
    'light' => ['light', 'light', false],
    'dark' => ['dark', 'dark', true],
    'system' => ['system', 'system', false],
]);

test('an invalid appearance cookie falls back to dark', function () {
    $content = $this->withUnencryptedCookie('appearance', 'bogus')
        ->get('/')
        ->assertOk()
        ->getContent();

    expect($content)->toContain('data-appearance="dark"');
});
