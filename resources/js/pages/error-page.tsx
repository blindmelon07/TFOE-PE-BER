import { Head, Link } from '@inertiajs/react';
import { OrgLogo } from '@/components/org-logo';
import { buttonClasses } from '@/components/ui/button';

type ErrorStatus = 403 | 404 | 429 | 500 | 503;

const messages: Record<ErrorStatus, { title: string; description: string }> = {
    403: {
        title: 'Access denied',
        description:
            "You don't have permission to view this page. If you think this is a mistake, contact your club or regional officer.",
    },
    404: {
        title: 'Page not found',
        description:
            "The page you're looking for doesn't exist, or it may have been moved or removed.",
    },
    429: {
        title: 'Too many requests',
        description:
            "You've made too many requests in a short time. Please wait a minute and try again.",
    },
    500: {
        title: 'Something went wrong',
        description:
            'An unexpected error occurred on our end. Please try again in a moment.',
    },
    503: {
        title: 'Down for maintenance',
        description:
            "We're making some improvements. Please check back shortly.",
    },
};

export default function ErrorPage({
    status,
    home_url,
}: {
    status: ErrorStatus;
    home_url: string;
}) {
    const { title, description } = messages[status] ?? messages[500];

    return (
        <>
            <Head title={title} />
            <main className="flex min-h-screen items-center justify-center bg-canvas px-4 py-12">
                <div className="w-full max-w-md text-center">
                    <OrgLogo className="mx-auto mb-8 size-20" />
                    <p className="text-6xl font-bold tracking-tight text-brand-700 dark:text-brand-400">
                        {status}
                    </p>
                    <h1 className="mt-4 text-2xl font-semibold text-fg">
                        {title}
                    </h1>
                    <p className="mt-3 text-sm text-fg-muted">{description}</p>
                    <div className="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                        <button
                            type="button"
                            onClick={() => window.history.back()}
                            className={buttonClasses('outline')}
                        >
                            Go back
                        </button>
                        <Link href={home_url} className={buttonClasses()}>
                            Go to home
                        </Link>
                    </div>
                </div>
            </main>
        </>
    );
}
