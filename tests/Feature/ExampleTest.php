<?php

test('redirects guests from the home page to the sign-in page', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('login'));
});
