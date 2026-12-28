import { Head, usePage } from '@inertiajs/react';
import { OrgLogo } from '@/components/org-logo';
import { LinkButton } from '@/components/ui/button';
import { login, register } from '@/routes';

const benefits = [
    {
        title: 'Dues and receipts',
        text: 'See what you owe, pay online, and download your official receipts.',
    },
    {
        title: 'Documents',
        text: 'Get the certificates and I.D. your club has issued to you.',
    },
    {
        title: 'Announcements',
        text: 'Read news from your club, your district and the region.',
    },
];

const steps = [
    'Choose your club, enter your details and make a password.',
    'Your club secretary checks them against the member list.',
    'Sign in once your registration is approved.',
];

export default function Welcome({ clubCount }: { clubCount: number }) {
    const { org } = usePage().props;

    return (
        <div className="min-h-screen bg-surface">
            <Head title="Member portal" />
            <section className="bg-brand-950 text-white">
                <div className="mx-auto grid max-w-5xl items-center gap-8 px-6 py-12 md:grid-cols-[1fr_auto] md:py-24">
                    <OrgLogo className="size-32 md:order-last md:size-72" />
                    <div>
                        <p className="text-brand-200">{org.name}</p>
                        <h1 className="mt-2 max-w-lg text-4xl leading-tight font-semibold tracking-tight md:text-5xl">
                            Your membership, on your phone
                        </h1>
                        <p className="mt-4 max-w-md text-lg text-brand-100">
                            The official member portal for all {clubCount} clubs
                            in the region.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <LinkButton
                                href={register.url()}
                                className="h-12 bg-white px-6 text-base text-brand-950 hover:bg-brand-100 focus-visible:outline-white"
                            >
                                Register
                            </LinkButton>
                            <LinkButton
                                href={login.url()}
                                className="h-12 border border-white/40 bg-transparent px-6 text-base hover:bg-white/10 focus-visible:outline-white"
                            >
                                Sign in
                            </LinkButton>
                        </div>
                    </div>
                </div>
            </section>

            <main className="mx-auto grid max-w-5xl gap-12 px-6 py-14 md:grid-cols-2">
                <section>
                    <h2 className="text-xl font-semibold">
                        What you can do here
                    </h2>
                    <dl className="mt-5 divide-y divide-line">
                        {benefits.map((benefit) => (
                            <div key={benefit.title} className="py-4">
                                <dt className="font-medium">{benefit.title}</dt>
                                <dd className="mt-1 text-fg-muted">
                                    {benefit.text}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </section>
                <section>
                    <h2 className="text-xl font-semibold">How to register</h2>
                    <ol className="mt-5 divide-y divide-line">
                        {steps.map((step, index) => (
                            <li key={step} className="flex gap-4 py-4">
                                <span className="font-semibold text-brand-600 tabular-nums dark:text-brand-300">
                                    {index + 1}
                                </span>
                                <span className="text-fg-muted">{step}</span>
                            </li>
                        ))}
                    </ol>
                </section>
            </main>
            <footer className="border-t border-line px-6 py-6 text-center text-sm text-fg-subtle">
                Questions? Ask your club secretary.
            </footer>
        </div>
    );
}
