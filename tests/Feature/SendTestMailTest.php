<?php

beforeEach(fn () => config(['mail.from.address' => 'no-reply@example.com']));

it('sends a test email immediately', function () {
    $this->artisan('mail:test', ['to' => 'officer@example.com'])->assertSuccessful();

    $messages = app('mailer')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1)
        ->and($messages->first()->getEnvelope()->getRecipients()[0]->getAddress())->toBe('officer@example.com');
});

it('rejects an invalid address', function () {
    $this->artisan('mail:test', ['to' => 'not-an-email'])->assertFailed();
});

it('refuses to send over SMTP when the credentials are missing', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => null, 'mail.mailers.smtp.password' => null]);

    $this->artisan('mail:test', ['to' => 'officer@example.com'])->assertFailed();
});
