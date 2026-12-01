import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';

type Toast = {
    id: number;
    type: 'success' | 'error' | 'info';
    message: string;
};

const styles = {
    success: 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-100',
    error: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-100',
    info: 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-100',
};

/** Shows flash `toast` data sent by controllers, plus a generic error toast for failed requests. */
export function Toaster() {
    const { flash } = usePage();
    const [toasts, setToasts] = useState<Toast[]>([]);

    const push = (toast: Omit<Toast, 'id'>) => {
        const id = Date.now() + Math.random();
        setToasts((current) => [...current, { ...toast, id }]);
        window.setTimeout(() => {
            setToasts((current) => current.filter((item) => item.id !== id));
        }, 5000);
    };

    useEffect(() => {
        if (flash?.toast) {
            push(flash.toast);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [flash]);

    useEffect(() => {
        // A failed request shows a toast instead of Inertia's modal with the plain error page. In development,
        // server errors still open the modal so the stack trace stays visible.
        return router.on('httpException', (event) => {
            const status = event.detail.response.status;

            if (status < 400 || (import.meta.env.DEV && status >= 500)) {
                return;
            }

            event.preventDefault();

            if (status === 401 || status === 419) {
                push({ type: 'error', message: 'Your session expired. Please refresh the page and try again.' });
            } else if (status === 403) {
                push({ type: 'error', message: 'You do not have permission to do that.' });
            } else if (status === 404) {
                push({ type: 'error', message: 'That record no longer exists. Refresh the page to see the latest.' });
            } else if (status === 413) {
                push({ type: 'error', message: 'The file is too large. Choose a smaller file.' });
            } else if (status === 429) {
                push({ type: 'error', message: 'Too many attempts. Please wait a minute and try again.' });
            } else if (status >= 500) {
                push({ type: 'error', message: 'Something went wrong on our end. Please try again in a moment.' });
            } else {
                push({ type: 'error', message: 'That request could not be completed. Please try again.' });
            }
        });
    }, []);

    return (
        <div
            aria-live="polite"
            className="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6"
        >
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    role="status"
                    className={cn(
                        'pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-lg',
                        styles[toast.type],
                    )}
                >
                    <span className="flex-1">{toast.message}</span>
                    <button
                        type="button"
                        className="opacity-60 hover:opacity-100"
                        onClick={() =>
                            setToasts((current) => current.filter((item) => item.id !== toast.id))
                        }
                        aria-label="Dismiss"
                    >
                        ×
                    </button>
                </div>
            ))}
        </div>
    );
}
