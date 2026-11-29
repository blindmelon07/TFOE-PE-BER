<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('mail:test {to : Address that should receive the test email}')]
#[Description('Send a test email right away (not queued) to check the mail settings in .env')]
class SendTestMail extends Command
{
    public function handle(): int
    {
        $to = (string) $this->argument('to');

        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $this->components->error("\"{$to}\" is not a valid email address.");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $from = (string) config('mail.from.address');

        $this->components->twoColumnDetail('Mailer', $mailer);
        $this->components->twoColumnDetail('Server', config("mail.mailers.{$mailer}.host").':'.config("mail.mailers.{$mailer}.port").' ('.(config("mail.mailers.{$mailer}.scheme") ?: 'smtp').')');
        $this->components->twoColumnDetail('From', $from ?: '(not set)');

        if (blank($from) || ($mailer === 'smtp' && (blank(config('mail.mailers.smtp.username')) || blank(config('mail.mailers.smtp.password'))))) {
            $this->components->error('Set MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM_ADDRESS in .env, then run `php artisan config:clear`.');

            return self::FAILURE;
        }

        try {
            Mail::raw(
                'This is a test email from the '.Setting::get('org_name').' member management system. If you received it, receipts and reminders can be delivered.',
                fn (Message $message) => $message->to($to)->subject(Setting::get('org_short_name').' test email'),
            );
        } catch (Throwable $exception) {
            $this->components->error('Sending failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Test email sent to {$to}. Check the inbox (and spam folder).");

        return self::SUCCESS;
    }
}
