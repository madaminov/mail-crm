export type UserRole = 'admin' | 'user';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    email_verified_at: string | null;
}

export interface Auth {
    user: User;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
    /** Открытый API-ключ — приходит один раз после создания сайта или перевыпуска */
    apiKey?: { domain: string; key: string } | null;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash?: Flash;
    /** Количество заявок за сегодня — для счётчика в меню */
    leadsToday?: number | null;
    /** Часовой пояс отображения дат, например Europe/Moscow */
    timezone: string;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    [key: string]: unknown;
}

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

/** Оставлено для совместимости со страницами настроек стартер-кита */
export interface BreadcrumbItem {
    title: string;
    href: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export interface SiteRef {
    id: number;
    domain: string;
    color: string;
    name?: string;
}

export interface LeadListItem {
    id: number;
    created_at: string;
    name: string | null;
    email: string | null;
    phone: string | null;
    site: SiteRef;
}

export interface LeadDetails extends LeadListItem {
    /** Права из LeadPolicy */
    can: { delete: boolean };
    ip: string | null;
    user_agent: string | null;
    payload: Record<string, unknown>;
}

export interface LeadFilters {
    q: string | null;
    site: number | null;
    from: string | null;
    to: string | null;
}

export interface SiteRow extends SiteRef {
    name: string;
    is_active: boolean;
    leads_30d: number;
    last_lead_at: string | null;
}

// type, а не interface: useForm требует индексируемый тип
export type SiteFormData = {
    name: string;
    domain: string;
    color: string;
    is_active: boolean;
};

export interface SiteOption extends SiteRef {
    name: string;
    is_active: boolean;
}

export interface UserRow {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    site_ids: number[];
    /** Это текущий администратор */
    is_self: boolean;
    /** Время последнего входа, null — ещё не входил */
    last_login_at: string | null;
    /** Права из UserPolicy — интерфейс не проверяет роль сам */
    can: { delete: boolean; changeRole: boolean };
}

export type UserFormData = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    role: UserRole;
    site_ids: number[];
};

export interface DashboardStats {
    today: number;
    week: number;
    month: number;
    /** Последние 7 дней по местному времени, последний — сегодня */
    days: { date: string; count: number }[];
    sites: (SiteOption & { count: number })[];
}
