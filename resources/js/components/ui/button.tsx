import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'outline';
type Size = 'sm' | 'md' | 'icon';

const variants: Record<Variant, string> = {
    primary:
        'bg-brand-700 text-white shadow-sm hover:bg-brand-800 focus-visible:outline-brand-700',
    secondary:
        'bg-surface-muted text-fg hover:bg-line focus-visible:outline-brand-700',
    outline:
        'border border-line bg-surface text-fg shadow-xs hover:bg-surface-muted focus-visible:outline-brand-700',
    ghost: 'text-fg-muted hover:bg-surface-muted hover:text-fg focus-visible:outline-brand-700',
    danger: 'bg-red-600 text-white shadow-sm hover:bg-red-700 focus-visible:outline-red-600',
};

const sizes: Record<Size, string> = {
    sm: 'h-8 gap-1.5 px-3 text-xs',
    md: 'h-10 gap-2 px-4 text-sm',
    icon: 'size-9',
};

export function buttonClasses(
    variant: Variant = 'primary',
    size: Size = 'md',
    className?: string,
): string {
    return cn(
        'inline-flex shrink-0 items-center justify-center rounded-lg font-medium whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50',
        variants[variant],
        sizes[size],
        className,
    );
}

type ButtonProps = ComponentProps<'button'> & {
    variant?: Variant;
    size?: Size;
    loading?: boolean;
};

export function Button({
    variant,
    size,
    loading = false,
    className,
    children,
    disabled,
    type = 'button',
    ...props
}: ButtonProps) {
    return (
        <button
            type={type}
            className={buttonClasses(variant, size, className)}
            disabled={disabled || loading}
            {...props}
        >
            {loading && <Spinner />}
            {children}
        </button>
    );
}

type LinkButtonProps = Omit<ComponentProps<typeof Link>, 'size'> & {
    variant?: Variant;
    size?: Size;
    children: ReactNode;
};

export function LinkButton({
    variant,
    size,
    className,
    ...props
}: LinkButtonProps) {
    return (
        <Link
            className={buttonClasses(variant, size, className as string)}
            {...props}
        />
    );
}

export function Spinner({ className }: { className?: string }) {
    return (
        <svg
            className={cn('size-4 animate-spin', className)}
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden
        >
            <circle
                className="opacity-25"
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                strokeWidth="4"
            />
            <path
                className="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
            />
        </svg>
    );
}
