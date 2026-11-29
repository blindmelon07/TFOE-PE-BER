import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field, Input } from '@/components/ui/form';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword() {
    return (
        <>
            <Head title="Forgot password" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Reset your password
            </h1>
            <p className="mt-1 text-sm text-fg-muted">
                Enter your email and we will send you a link to choose a new
                password.
            </p>

            <Form
                {...email.form()}
                resetOnSuccess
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
                            />
                        </Field>
                        <Button
                            type="submit"
                            loading={processing}
                            className="w-full"
                        >
                            Email reset link
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-fg-muted">
                <Link
                    href={login.url()}
                    className="font-medium text-brand-700 hover:underline dark:text-brand-300"
                >
                    Back to sign in
                </Link>
            </p>
        </>
    );
}
