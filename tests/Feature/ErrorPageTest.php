<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the custom not found page for guests', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error-page')
            ->where('status', 404)
            ->where('home_url', route('login'))
            ->has('org'));
});

it('renders the custom forbidden page with a link to the user home', function () {
    $this->actingAs(staff(User::ROLE_TREASURER))
        ->get(route('users.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error-page')
            ->where('status', 403)
            ->where('home_url', route('dashboard')));
});

it('links portal members back to the portal', function () {
    $member = portalMember();

    $this->actingAs($member->user)
        ->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->where('home_url', route('portal.dashboard')));
});

it('leaves failed form submissions to the toast alerts', function () {
    $response = $this->actingAs(staff(User::ROLE_TREASURER))
        ->post(route('users.store'), [])
        ->assertForbidden();

    expect($response->headers->get('X-Inertia'))->toBeNull();
});
