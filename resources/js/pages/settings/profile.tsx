import { Form, Head, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardBody, CardHeader, PageHeader } from '@/components/ui/card';
import { Field, Input } from '@/components/ui/form';
import { password, update } from '@/routes/profile';

export default function Profile() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="My account" />
            <PageHeader
                title="My account"
                description={
                    auth.user?.email ?? auth.user?.username ?? undefined
                }
            />

            <div className="grid max-w-3xl gap-6">
                <Card>
                    <CardHeader title="Profile" />
                    <CardBody>
                        <Form
                            {...update.form()}
                            options={{ preserveScroll: true }}
                            className="flex flex-col gap-4 sm:flex-row sm:items-end"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field
                                        label="Display name"
                                        htmlFor="name"
                                        error={errors.name}
                                        className="flex-1"
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={auth.user?.name}
                                            required
                                        />
                                    </Field>
                                    <Button type="submit" loading={processing}>
                                        Save
                                    </Button>
                                </>
                            )}
                        </Form>
                    </CardBody>
                </Card>

                <Card>
                    <CardHeader title="Change password" />
                    <CardBody>
                        <Form
                            {...password.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            resetOnError
                            className="grid gap-4 sm:grid-cols-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field
                                        label="Current password"
                                        htmlFor="current_password"
                                        error={errors.current_password}
                                    >
                                        <Input
                                            id="current_password"
                                            name="current_password"
                                            type="password"
                                            autoComplete="current-password"
                                            required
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
                                    <div className="sm:col-span-3">
                                        <Button
                                            type="submit"
                                            loading={processing}
                                        >
                                            Update password
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}
