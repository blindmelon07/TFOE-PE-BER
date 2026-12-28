export type Option<T extends string | number = string> = {
    value: T;
    label: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
};

export type MemberStatus =
    | 'applicant'
    | 'active'
    | 'inactive'
    | 'suspended'
    | 'alumni'
    | 'expelled'
    | 'deceased';

export type BillingStatus =
    | 'unpaid'
    | 'partially_paid'
    | 'paid'
    | 'waived'
    | 'cancelled';

export type PaymentStatus =
    | 'pending'
    | 'paid'
    | 'failed'
    | 'expired'
    | 'voided'
    | 'refunded';

export type District = {
    id: number;
    name: string;
    code?: string;
    governor_name?: string | null;
    is_active?: boolean;
    chapters_count?: number;
};

export type Chapter = {
    id: number;
    district_id?: number | null;
    district?: Pick<District, 'id' | 'name'> | null;
    name: string;
    code?: string;
    location?: string | null;
    is_active?: boolean;
    members_count?: number;
};

export type MemberSummary = {
    id: number;
    member_no: string;
    first_name: string;
    last_name: string;
    middle_name?: string | null;
    suffix?: string | null;
    full_name: string;
    photo_url?: string | null;
};

export type Member = MemberSummary & {
    user_id: number | null;
    chapter_id: number;
    sponsor_id: number | null;
    alias: string | null;
    batch_name: string | null;
    national_id_no: string | null;
    other_positions: string | null;
    signature_url?: string | null;
    birthdate: string | null;
    gender: string | null;
    civil_status: string | null;
    address: string | null;
    mobile: string | null;
    email: string | null;
    initiated_at: string | null;
    status: MemberStatus;
    created_at: string;
    chapter?: Chapter;
    sponsor?: MemberSummary | null;
    user?: {
        id: number;
        username: string | null;
        email: string | null;
        is_active: boolean;
        must_change_password: boolean;
        last_login_at: string | null;
    } | null;
    officer_terms?: OfficerTerm[];
    is_delinquent?: boolean;
};

export type MemberStatusChange = {
    id: number;
    member_id: number;
    from_status: MemberStatus | null;
    to_status: MemberStatus;
    effective_on: string;
    reason: string | null;
    created_at: string;
    changed_by?: { id: number; name: string } | null;
};

export type TransferStatus = 'pending' | 'completed' | 'declined' | 'cancelled';

export type MemberTransfer = {
    id: number;
    member_id: number;
    from_chapter_id: number;
    to_chapter_id: number;
    status: TransferStatus;
    reason: string | null;
    decided_at: string | null;
    decision_note: string | null;
    created_at: string;
    member?: MemberSummary;
    from_chapter?: Pick<Chapter, 'id' | 'name'>;
    to_chapter?: Pick<Chapter, 'id' | 'name'>;
    requester?: { id: number; name: string } | null;
    decider?: { id: number; name: string } | null;
};

export type MemberRegistration = {
    id: number;
    full_name: string;
    first_name: string;
    birthdate: string;
    mobile: string;
    email: string | null;
    status: 'pending' | 'approved' | 'rejected';
    decided_at: string | null;
    decision_note: string | null;
    created_at: string;
    chapter?: Pick<Chapter, 'id' | 'name'>;
    member?: { id: number; full_name: string } | null;
    decider?: { id: number; name: string } | null;
};

export type AttendanceStatus = 'present' | 'absent' | 'excused';

export type Meeting = {
    id: number;
    level: 'club' | 'district' | 'region';
    chapter_id: number | null;
    district_id: number | null;
    type: string;
    title: string;
    held_on: string;
    starts_at: string | null;
    location: string | null;
    notes: string | null;
    created_at: string;
    host: string;
    chapter?: Pick<Chapter, 'id' | 'name'> | null;
    district?: Pick<District, 'id' | 'name'> | null;
    creator?: { id: number; name: string } | null;
    present_count?: number;
    marked_count?: number;
};

export type RollEntry = {
    member: Pick<
        MemberSummary,
        | 'id'
        | 'member_no'
        | 'first_name'
        | 'last_name'
        | 'full_name'
        | 'photo_url'
    >;
    chapter: string | null;
    status: AttendanceStatus | null;
    note: string | null;
};

export type AttendanceRecord = {
    id: number;
    meeting_id: number;
    status: AttendanceStatus;
    note: string | null;
    meeting?: Pick<
        Meeting,
        'id' | 'level' | 'type' | 'title' | 'held_on' | 'chapter' | 'district'
    >;
};

export type AttendanceSummary = {
    present: number;
    absent: number;
    excused: number;
    rate: number | null;
    events_attended: number;
};

export type Announcement = {
    id: number;
    level: 'club' | 'district' | 'region';
    chapter_id: number | null;
    district_id: number | null;
    title: string;
    body: string;
    is_pinned: boolean;
    publish_at: string;
    expires_at: string | null;
    send_email?: boolean;
    emailed_at?: string | null;
    email_count?: number | null;
    created_at?: string;
    chapter?: Pick<Chapter, 'id' | 'name'> | null;
    district?: Pick<District, 'id' | 'name'> | null;
    creator?: { id: number; name: string } | null;
};

export type Celebration = {
    date: string;
    type: 'birthday' | 'anniversary';
    years: number;
    member: Pick<
        MemberSummary,
        | 'id'
        | 'member_no'
        | 'full_name'
        | 'first_name'
        | 'last_name'
        | 'photo_url'
    > & { mobile: string | null };
    chapter: string | null;
};

export type MemberStanding = {
    in_good_standing: boolean;
    delinquent_balance: number;
    grace_days: number;
};

export type ImportRowIssue = { row: number; name: string; reason: string };

export type ImportResult = {
    created: number;
    skipped: ImportRowIssue[];
    failed: ImportRowIssue[];
};

export type OfficerTerm = {
    id: number;
    member_id: number;
    chapter_id: number;
    position: string;
    term_start: string;
    term_end: string | null;
    chapter?: Chapter;
};

export type FeeType = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    amount: number;
    district_share: number;
    region_share: number;
    national_share: number;
    items?: FeeItem[];
    frequency: string;
    is_active: boolean;
    billings_count?: number;
};

export type Billing = {
    id: number;
    reference_no: string;
    member_id: number;
    fee_type_id: number | null;
    description: string;
    period_label: string | null;
    amount: number;
    amount_paid: number;
    balance: number;
    due_date: string | null;
    status: BillingStatus;
    remarks: string | null;
    created_at: string;
    last_reminded_at?: string | null;
    member?: MemberSummary;
    fee_type?: { id: number; name: string } | null;
    items?: FeeItem[];
};

export type GeneratedDocument = {
    id: number;
    document_no: string;
    type: string;
    member_id: number;
    payment_id: number | null;
    verification_code: string;
    issued_at: string;
    valid_until: string | null;
    revoked_at: string | null;
    revoke_reason: string | null;
    member?: MemberSummary;
    issuer?: { id: number; name: string } | null;
};

export type PaymentItem = {
    id: number;
    billing_id: number;
    amount: number;
    billing: Pick<
        Billing,
        'id' | 'reference_no' | 'description' | 'period_label'
    > &
        Partial<Billing>;
};

export type Payment = {
    id: number;
    reference_no: string;
    or_number: string | null;
    member_id: number;
    channel: 'online' | 'manual';
    method: string | null;
    amount: number;
    status: PaymentStatus;
    paymongo_checkout_id: string | null;
    paymongo_payment_id: string | null;
    checkout_url: string | null;
    paid_at: string | null;
    remarks: string | null;
    voided_at: string | null;
    void_reason: string | null;
    created_at: string;
    member?: MemberSummary & { email?: string | null };
    items?: PaymentItem[];
    recorder?: { id: number; name: string } | null;
    voider?: { id: number; name: string } | null;
    receipt?: GeneratedDocument | null;
};

export type AuditEntry = {
    id: number;
    event: string;
    description: string | null;
    created_at: string;
    user?: { id: number; name: string } | null;
    old_values?: Record<string, unknown> | null;
    new_values?: Record<string, unknown> | null;
};

export type ReportColumn = {
    key: string;
    label: string;
    format?: 'text' | 'money' | 'date' | 'datetime' | 'number';
    align?: 'left' | 'right';
};

export type ReportFilterField = {
    name: string;
    label: string;
    type: 'select' | 'date' | 'text' | 'member' | 'boolean';
    options?: Option<string | number>[];
    required?: boolean;
};

export type SummaryItem = {
    label: string;
    value: number | string;
    format?: 'money' | 'number' | 'text';
};

export type DuplicateMatch = {
    id: number;
    member_no: string;
    full_name: string;
    chapter: string | null;
    status: string;
    archived: boolean;
    reasons: string[];
};

export type MemberLookup = {
    id: number;
    member_no: string;
    full_name: string;
    chapter: string;
    status: string;
    balance: number;
};

export type RemittanceSummary = {
    id: number;
    reference_no: string;
    type: string;
    type_label: string;
    description: string;
    sender: string;
    receiver: string;
    amount: number;
    payment_count: number;
    status: 'submitted' | 'confirmed' | 'rejected' | 'cancelled';
    status_label: string;
    remitted_on: string;
    submitted_at: string;
    submitted_by: string | null;
};

export type Remittance = RemittanceSummary & {
    period_from: string | null;
    period_to: string;
    transfer_reference: string | null;
    remarks: string | null;
    has_proof: boolean;
    decided_by: string | null;
    decided_at: string | null;
    decision_note: string | null;
};

export type RemittancePayment = {
    id: number;
    reference_no: string;
    or_number: string | null;
    paid_at: string | null;
    member: string;
    member_no: string;
    club: string;
    amount: number;
    share: number;
};

export type PendingRemittance = {
    type: string;
    type_label: string;
    description: string;
    counterparty_id: number | null;
    counterparty: string;
    amount: number;
    count: number;
};

export type ShareAllocation = 'national' | 'region' | 'district' | 'club';

export type FeeItem = {
    id?: number;
    name: string;
    amount: number;
    allocation: ShareAllocation;
};
