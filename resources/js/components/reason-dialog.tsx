import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Field, Textarea } from '@/components/ui/form';
import { Modal } from '@/components/ui/modal';

type ReasonDialogProps = {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    action: {
        action: string;
        method: 'post' | 'put' | 'patch' | 'delete' | 'get';
    };
    confirmLabel: string;
    destructive?: boolean;
};

/** Confirmation dialog that requires a written reason (void, waive, cancel, revoke). The reason is audited. */
export function ReasonDialog({
    open,
    onClose,
    title,
    description,
    action,
    confirmLabel,
    destructive = true,
}: ReasonDialogProps) {
    return (
        <Modal
            open={open}
            onClose={onClose}
            title={title}
            description={description}
            size="sm"
        >
            <Form
                {...action}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                resetOnSuccess
            >
                {({ errors, processing }) => (
                    <div className="flex flex-col gap-4">
                        <Field
                            label="Reason"
                            htmlFor="reason"
                            error={errors.reason}
                            required
                        >
                            <Textarea
                                id="reason"
                                name="reason"
                                required
                                autoFocus
                                rows={3}
                            />
                        </Field>
                        <div className="flex justify-end gap-2">
                            <Button variant="ghost" onClick={onClose}>
                                Keep it
                            </Button>
                            <Button
                                type="submit"
                                variant={destructive ? 'danger' : 'primary'}
                                loading={processing}
                            >
                                {confirmLabel}
                            </Button>
                        </div>
                    </div>
                )}
            </Form>
        </Modal>
    );
}
