<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Support\SessionKey;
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

it('renders the custom page when a form-only address is opened directly', function () {
    $this->actingAs(staff())
        ->get('/logout')
        ->assertStatus(405)
        ->assertInertia(fn (Assert $page) => $page->component('error-page')->where('status', 405));
});

it('sends a form submitted after the session expired back to the form with a message', function () {
    Route::post('/_test/expired-form', fn () => abort(419))->middleware('web');

    $this->from(route('login'))
        ->post('/_test/expired-form')
        ->assertRedirect(route('login'))
        ->assertSessionHas(SessionKey::FLASH_DATA, fn (array $flash): bool => $flash['toast']['message'] === 'Your session expired. Please try again.');
});
