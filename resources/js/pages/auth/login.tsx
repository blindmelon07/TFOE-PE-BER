import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Checkbox, Field, Input } from '@/components/ui/form';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

export default function Login() {
    return (
        <>
            <Head title="Sign in" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Welcome back
            </h1>
            <p className="mt-1 text-sm text-fg-muted">
                Sign in with the email registered with the organization.
            </p>

            <Form
                {...store.form()}
                resetOnError={['password']}
                className="mt-8 flex flex-col gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            label="Email"
                            htmlFor="email"
                            error={errors.email}
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="email"
                                required
                                autoFocus
                                aria-invalid={
                                    Boolean(errors.email) || undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Password"
                            htmlFor="password"
                            error={errors.password}
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                required
                            />
                        </Field>
                        <div className="flex items-center justify-between">
                            <label className="flex items-center gap-2 text-sm text-fg-muted">
                                <Checkbox name="remember" value="1" />
                                Remember me
                            </label>
                            <Link
                                href={request.url()}
                                className="text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                            >
                                Forgot password?
                            </Link>
                        </div>
                        <Button
                            type="submit"
                            loading={processing}
                            className="w-full"
                        >
                            Sign in
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-8 text-center text-xs text-fg-subtle">
                Members receive their portal invitation by email from the
                chapter secretary.
            </p>
        </>
    );
}
