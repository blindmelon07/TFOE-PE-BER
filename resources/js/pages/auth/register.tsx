import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import {
    Checkbox,
    Field,
    Input,
    InputError,
    Select,
} from '@/components/ui/form';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    chapters: { id: number; name: string }[];
    selectedChapterId: number | null;
    passwordHint: string;
};

export default function Register({
    chapters,
    selectedChapterId,
    passwordHint,
}: Props) {
    return (
        <>
            <Head title="Register" />
            <h1 className="text-2xl font-semibold tracking-tight">
                Register for the member portal
            </h1>
            <p className="mt-1 text-sm text-fg-muted">
                Your club secretary checks your details before you can sign in.
            </p>

            <Form
                {...store.form()}
                resetOnError={['password', 'password_confirmation']}
                className="mt-8 flex flex-col gap-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            label="Club"
                            htmlFor="chapter_id"
                            error={errors.chapter_id}
                            required
                        >
                            <Select
                                id="chapter_id"
                                name="chapter_id"
                                defaultValue={selectedChapterId ?? ''}
                                placeholder="Choose your club"
                                options={chapters.map((club) => ({
                                    value: club.id,
                                    label: club.name,
                                }))}
                                required
                                aria-invalid={
                                    Boolean(errors.chapter_id) || undefined
                                }
                            />
                        </Field>
                        <Field
                            label="First name"
                            htmlFor="first_name"
                            error={errors.first_name}
                            required
                        >
                            <Input
                                id="first_name"
                                name="first_name"
                                autoComplete="given-name"
                                required
                            />
                        </Field>
                        <Field
                            label="Middle name"
                            htmlFor="middle_name"
                            error={errors.middle_name}
                        >
                            <Input
                                id="middle_name"
                                name="middle_name"
                                autoComplete="additional-name"
                            />
                        </Field>
                        <div className="grid grid-cols-[1fr_6rem] gap-3">
                            <Field
                                label="Last name"
                                htmlFor="last_name"
                                error={errors.last_name}
                                required
                            >
                                <Input
                                    id="last_name"
                                    name="last_name"
                                    autoComplete="family-name"
                                    required
                                />
                            </Field>
                            <Field
                                label="Suffix"
                                htmlFor="suffix"
                                error={errors.suffix}
                            >
                                <Input
                                    id="suffix"
                                    name="suffix"
                                    placeholder="Jr."
                                    autoComplete="honorific-suffix"
                                />
                            </Field>
                        </div>
                        <Field
                            label="Birthdate"
                            htmlFor="birthdate"
                            error={errors.birthdate}
                            required
                        >
                            <Input
                                id="birthdate"
                                name="birthdate"
                                type="date"
                                autoComplete="bday"
                                required
                            />
                        </Field>
                        <Field
                            label="Mobile number"
                            htmlFor="mobile"
                            error={errors.mobile}
                            required
                        >
                            <Input
                                id="mobile"
                                name="mobile"
                                type="tel"
                                placeholder="09171234567"
                                autoComplete="tel"
                                required
                                aria-invalid={
                                    Boolean(errors.mobile) || undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Email"
                            htmlFor="email"
                            error={errors.email}
                            hint="No email? Leave this blank and ask your secretary for your username."
                        >
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="email"
                                aria-invalid={
                                    Boolean(errors.email) || undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Password"
                            htmlFor="password"
                            error={errors.password}
                            hint={passwordHint}
                            required
                        >
                            <Input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                aria-invalid={
                                    Boolean(errors.password) || undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Confirm password"
                            htmlFor="password_confirmation"
                            required
                        >
                            <Input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                            />
                        </Field>
                        <div>
                            <label className="flex items-start gap-2 text-sm text-fg-muted">
                                <Checkbox
                                    name="consent"
                                    value="1"
                                    required
                                    className="mt-0.5 shrink-0"
                                />
                                I agree that my club may use these details to
                                check my membership and keep my member record.
                            </label>
                            <InputError message={errors.consent} />
                        </div>
                        <Button
                            type="submit"
                            loading={processing}
                            className="w-full"
                        >
                            Send registration
                        </Button>
                    </>
                )}
            </Form>

            <p className="mt-8 text-center text-sm text-fg-muted">
                Already have an account?{' '}
                <Link
                    href={login.url()}
                    className="font-medium text-brand-700 hover:underline dark:text-brand-300"
                >
                    Sign in
                </Link>
            </p>
        </>
    );
}
