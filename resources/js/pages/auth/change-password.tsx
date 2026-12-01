import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field, Input } from '@/components/ui/form';
import { logout } from '@/routes';
import { update } from '@/routes/password/change';

export default function ChangePassword({ username }: { username: string }) {
    return (
        <>
            <Head title="Choose a new password" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Choose your own password
            </h1>
            <p className="mt-1 text-sm text-fg-muted">
                You signed in as <strong>{username}</strong> with the starting
                password from your club secretary. Choose a new password of at
                least 8 characters to continue.
            </p>

            <Form
                {...update.form()}
                resetOnError={['password', 'password_confirmation']}
                className="mt-8 flex flex-col gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <input
                            type="text"
                            name="username"
                            value={username}
                            autoComplete="username"
                            readOnly
                            hidden
                        />
                        <Field
                            label="New password"
                            htmlFor="password"
                            error={errors.password}
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                autoFocus
                            />
                        </Field>
                        <Field
                            label="Confirm new password"
                            htmlFor="password_confirmation"
                        >
                            <Input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                            />
                        </Field>
                        <Button
                            type="submit"
                            loading={processing}
                            className="w-full"
                        >
                            Save password
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-8 text-center text-xs text-fg-subtle">
                Not you?{' '}
                <Link
                    href={logout.url()}
                    method="post"
                    as="button"
                    className="font-medium text-brand-700 hover:underline dark:text-brand-300"
                >
                    Sign out
                </Link>
            </p>
        </>
    );
}
