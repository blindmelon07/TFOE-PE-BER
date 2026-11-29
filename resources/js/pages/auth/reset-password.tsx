import { Form, Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field, Input } from '@/components/ui/form';
import { store } from '@/routes/password';

export default function ResetPassword({
    email,
    token,
}: {
    email: string;
    token: string;
}) {
    return (
        <>
            <Head title="Set password" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Choose a password
            </h1>
            <p className="mt-1 text-sm text-fg-muted">
                Use at least 8 characters.
            </p>

            <Form
                {...store.form()}
                resetOnError={['password', 'password_confirmation']}
                className="mt-8 flex flex-col gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />
                        <Field
                            label="Email"
                            htmlFor="email"
                            error={errors.email}
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                defaultValue={email}
                                autoComplete="email"
                                readOnly
                            />
                        </Field>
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
                            label="Confirm password"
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
        </>
    );
}
