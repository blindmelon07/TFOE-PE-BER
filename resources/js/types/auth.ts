export type User = {
    id: number;
    name: string;
    username: string | null;
    email: string | null;
};

export type Auth = {
    user: User | null;
    roles: string[];
    permissions: string[];
    is_staff: boolean;
    member_id: number | null;
    jurisdiction: string | null;
};
