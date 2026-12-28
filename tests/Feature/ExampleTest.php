<?php

use App\Models\Chapter;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('shows guests the public home page', function () {
    Chapter::factory()->create();
    Chapter::factory()->create(['is_active' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('welcome')->where('clubCount', 1));
});

test('sends signed-in users from the home page to their own start page', function () {
    $this->actingAs(staff(User::ROLE_ADMIN))->get(route('home'))->assertRedirect(route('dashboard'));
});
