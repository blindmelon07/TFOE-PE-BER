import { Head, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import { DownloadIcon } from '@/components/icons';
import { StatusBadge } from '@/components/ui/badge';
import { LinkButton, Spinner } from '@/components/ui/button';
import { Card, CardBody } from '@/components/ui/card';
import { datetime, money } from '@/lib/format';
import { download } from '@/routes/documents';
import { index as billingsIndex } from '@/routes/portal/billings';
import { index as paymentsIndex } from '@/routes/portal/payments';
import type { Payment } from '@/types';

export default function PaymentStatus({
    payment,
    cancelled,
}: {
    payment: Payment;
    cancelled: boolean;
}) {
    const waiting = payment.status === 'pending' && !cancelled;
    const { stop } = usePoll(
        3000,
        { only: ['payment'] },
        { autoStart: waiting },
    );

    useEffect(() => {
        if (!waiting) {
            stop();
        }
    }, [waiting, stop]);

    return (
        <>
            <Head title="Payment status" />
            <div className="mx-auto max-w-lg">
                <Card>
                    <CardBody className="flex flex-col items-center gap-3 py-10 text-center">
                        {payment.status === 'paid' && (
                            <>
                                <div className="flex size-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                                    ✓
                                </div>
                                <h1 className="text-xl font-semibold">
                                    Payment received
                                </h1>
                                <p className="text-sm text-fg-muted">
                                    Thank you! {money(payment.amount)} was paid
                                    on {datetime(payment.paid_at)}.
                                    {payment.or_number &&
                                        ` Official Receipt ${payment.or_number}.`}
                                </p>
                                {payment.receipt ? (
                                    <a
                                        href={download.url(payment.receipt.id)}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="mt-2 inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:underline dark:text-brand-300"
                                    >
                                        <DownloadIcon className="size-4" />{' '}
                                        Download official receipt
                                    </a>
                                ) : (
                                    <p className="text-xs text-fg-subtle">
                                        Your receipt is being prepared and will
                                        be emailed to you shortly.
                                    </p>
                                )}
                            </>
                        )}

                        {waiting && (
                            <>
                                <Spinner className="size-10 text-brand-700" />
                                <h1 className="text-xl font-semibold">
                                    Confirming your payment…
                                </h1>
                                <p className="text-sm text-fg-muted">
                                    We are waiting for PayMongo to confirm your
                                    payment of {money(payment.amount)}. This
                                    usually takes a few seconds. You can leave
                                    this page; we will email your receipt.
                                </p>
                            </>
                        )}

                        {(cancelled && payment.status === 'pending') ||
                        ['failed', 'expired'].includes(payment.status) ? (
                            <>
                                <div className="flex size-14 items-center justify-center rounded-full bg-amber-100 text-2xl text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                    !
                                </div>
                                <h1 className="text-xl font-semibold">
                                    Payment not completed
                                </h1>
                                <p className="text-sm text-fg-muted">
                                    No money was taken. You can try again any
                                    time.
                                </p>
                                <LinkButton
                                    href={billingsIndex.url()}
                                    className="mt-2"
                                >
                                    Back to my dues
                                </LinkButton>
                            </>
                        ) : null}

                        <div className="mt-4 w-full border-t border-line pt-4 text-left">
                            <div className="flex items-center justify-between text-sm">
                                <span className="text-fg-muted">Reference</span>
                                <span className="font-mono text-xs">
                                    {payment.reference_no}
                                </span>
                            </div>
                            <div className="mt-2 flex items-center justify-between text-sm">
                                <span className="text-fg-muted">Status</span>
                                <StatusBadge status={payment.status} />
                            </div>
                            <ul className="mt-3 flex flex-col gap-1 text-sm">
                                {payment.items?.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex justify-between gap-3"
                                    >
                                        <span className="text-fg-muted">
                                            {item.billing.description}
                                            {item.billing.period_label &&
                                                ` · ${item.billing.period_label}`}
                                        </span>
                                        <span className="tabular-nums">
                                            {money(item.amount)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                        <LinkButton
                            href={paymentsIndex.url()}
                            variant="ghost"
                            size="sm"
                        >
                            View payment history
                        </LinkButton>
                    </CardBody>
                </Card>
            </div>
        </>
    );
}
