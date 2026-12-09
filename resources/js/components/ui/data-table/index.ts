export { default as DataTable } from './DataTable.vue';

export interface DataTableColumn {
    key: string;
    label: string;
    /** Скрыть заголовок визуально (например, для колонки со стрелкой) */
    srOnly?: boolean;
    class?: string;
}
