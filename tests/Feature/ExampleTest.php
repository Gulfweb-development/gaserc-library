<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns a successful response', function () {
    $this->get('/')->assertOk();
});

it('stores a supported locale in the session and redirects back', function () {
    $this->from('/')
        ->get('/ar')
        ->assertRedirect('/')
        ->assertSessionHas('locale', 'ar');
});

it('does not treat unsupported locales as locale switches', function () {
    $this->get('/xx')->assertNotFound();
});
