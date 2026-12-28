import { Head } from '@inertiajs/react';
import { LinkButton } from '@/components/ui/button';
import { home } from '@/routes';

export default function RegisterSubmitted() {
    return (
        <>
            <Head title="Registration sent" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Registration sent
            </h1>
            <p className="mt-3 text-sm text-fg-muted">
                Your club secretary will check your details against the member
                list. You can sign in once they approve it.
            </p>
            <p className="mt-3 text-sm text-fg-muted">
                If you gave an email address, we will write to you there.
                Otherwise, ask your secretary for your username.
            </p>
            <LinkButton href={home.url()} variant="outline" className="mt-8">
                Back to home
            </LinkButton>
        </>
    );
}
