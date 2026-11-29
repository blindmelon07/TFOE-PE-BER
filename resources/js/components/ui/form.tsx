import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

const controlBase =
    'block w-full rounded-lg border border-line bg-surface px-3 text-sm text-fg shadow-xs placeholder:text-fg-subtle focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-red-500 aria-invalid:ring-red-500/20';

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return <input className={cn(controlBase, 'h-10', className)} {...props} />;
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            className={cn(controlBase, 'min-h-20 py-2', className)}
            {...props}
        />
    );
}

type SelectProps = ComponentProps<'select'> & {
    options: { value: string | number; label: string }[];
    placeholder?: string;
};

export function Select({
    options,
    placeholder,
    className,
    ...props
}: SelectProps) {
    return (
        <select className={cn(controlBase, 'h-10 pr-8', className)} {...props}>
            {placeholder !== undefined && <option value="">{placeholder}</option>}
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}

export function Checkbox({ className, ...props }: ComponentProps<'input'>) {
    return (
        <input
            type="checkbox"
            className={cn(
                'size-4 rounded border-line text-brand-700 accent-brand-700 focus:ring-brand-600',
                className,
            )}
            {...props}
        />
    );
}

export function Label({ className, ...props }: ComponentProps<'label'>) {
    return (
        <label
            className={cn('block text-sm font-medium text-fg', className)}
            {...props}
        />
    );
}

export function InputError({ message }: { message?: string }) {
    if (!message) {
        return null;
    }

    return <p className="text-xs text-red-600 dark:text-red-400">{message}</p>;
}

type FieldProps = {
    label?: string;
    htmlFor?: string;
    error?: string;
    hint?: string;
    required?: boolean;
    className?: string;
    children: ReactNode;
};

export function Field({
    label,
    htmlFor,
    error,
    hint,
    required,
    className,
    children,
}: FieldProps) {
    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            {label && (
                <Label htmlFor={htmlFor}>
                    {label}
                    {required && <span className="ml-0.5 text-red-600">*</span>}
                </Label>
            )}
            {children}
            {hint && !error && <p className="text-xs text-fg-subtle">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}
