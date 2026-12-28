import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Checkbox, Field, Input } from '@/components/ui/form';
import { register } from '@/routes';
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
                Sign in with your username or the email registered with the
                organization.
            </p>

            <Form
                {...store.form()}
                resetOnError={['password']}
                className="mt-8 flex flex-col gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            label="Username or email"
                            htmlFor="login"
                            error={errors.login}
                        >
                            <Input
                                id="login"
                                name="login"
                                type="text"
                                autoComplete="username"
                                autoCapitalize="none"
                                spellCheck={false}
                                required
                                autoFocus
                                aria-invalid={
                                    Boolean(errors.login) || undefined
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
                No account yet?{' '}
                <Link
                    href={register.url()}
                    className="font-medium text-brand-700 hover:underline dark:text-brand-300"
                >
                    Register here
                </Link>
                . If you already registered, wait for your club secretary to
                approve it.
            </p>
        </>
    );
}
