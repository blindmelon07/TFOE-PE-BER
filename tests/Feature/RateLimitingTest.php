<?php

use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;

it('does not let report exports use up the password change limit', function () {
    Excel::fake();
    $admin = staff();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($admin)->get(route('reports.export', ['report' => 'masterlist', 'format' => 'csv']));
    }

    $this->actingAs($admin)
        ->put(route('profile.password'), ['current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
        ->assertSessionHasErrors('current_password');
});

it('returns 429 after too many password change attempts', function () {
    $user = staff(User::ROLE_SECRETARY);
    $payload = ['current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)->put(route('profile.password'), $payload);
    }

    $this->actingAs($user)->put(route('profile.password'), $payload)->assertTooManyRequests();
});
