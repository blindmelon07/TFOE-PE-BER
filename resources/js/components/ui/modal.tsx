import type { ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import { cn } from '@/lib/utils';

type ModalProps = {
    open: boolean;
    onClose: () => void;
    title: ReactNode;
    description?: ReactNode;
    children: ReactNode;
    footer?: ReactNode;
    size?: 'sm' | 'md' | 'lg' | 'xl';
};

const widths = {
    sm: 'max-w-sm',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
    xl: 'max-w-4xl',
};

/** Accessible modal built on the native <dialog> element (focus trap and Esc handling for free). */
export function Modal({
    open,
    onClose,
    title,
    description,
    children,
    footer,
    size = 'md',
}: ModalProps) {
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = ref.current;

        if (!dialog) {
            return;
        }

        if (open && !dialog.open) {
            dialog.showModal();
        } else if (!open && dialog.open) {
            dialog.close();
        }
    }, [open]);

    return (
        <dialog
            ref={ref}
            onClose={onClose}
            onClick={(event) => {
                if (event.target === ref.current) {
                    onClose();
                }
            }}
            className={cn(
                'm-auto w-[calc(100%-2rem)] rounded-xl border border-line bg-surface p-0 text-fg shadow-2xl backdrop:bg-black/40 backdrop:backdrop-blur-[2px]',
                widths[size],
            )}
        >
            {open && (
                <div className="flex max-h-[85vh] flex-col">
                    <div className="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                        <div>
                            <h2 className="text-base font-semibold">{title}</h2>
                            {description && (
                                <p className="mt-0.5 text-sm text-fg-muted">{description}</p>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={onClose}
                            className="-m-1 rounded-md p-1 text-fg-subtle hover:bg-surface-muted hover:text-fg"
                            aria-label="Close"
                        >
                            <svg viewBox="0 0 20 20" className="size-5" fill="currentColor" aria-hidden>
                                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                            </svg>
                        </button>
                    </div>
                    <div className="overflow-y-auto px-5 py-4">{children}</div>
                    {footer && (
                        <div className="flex justify-end gap-2 border-t border-line bg-surface-muted/50 px-5 py-3">
                            {footer}
                        </div>
                    )}
                </div>
            )}
        </dialog>
    );
}
