export interface User {
    id: number;
    name: string;
    username: string;
    email: string | null;
    email_verified_at?: string | null;
    role: 'AD' | 'CS';
    is_active: boolean;
}

export interface ImportSummary {
    imported: number;
    updated: number;
    skipped: number;
    errors: string[];
    error_count: number;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
    receipt_no?: string | null;
    import?: ImportSummary | null;
}

export interface Paginator<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    flash: Flash;
};
