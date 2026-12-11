/**
 * Разворачивает JSON заявки в плоский список «путь → значение» для показа таблицей:
 * { utm: { source: 'ya' }, items: [{ id: 1 }] } → utm.source = ya, items[0].id = 1.
 */
export function flattenPayload(value: unknown, path = ''): { key: string; value: string }[] {
    if (Array.isArray(value) && value.length) {
        return value.flatMap((item, index) => flattenPayload(item, `${path}[${index}]`));
    }

    if (value !== null && typeof value === 'object' && !Array.isArray(value) && Object.keys(value).length) {
        return Object.entries(value).flatMap(([key, item]) => flattenPayload(item, path ? `${path}.${key}` : key));
    }

    return [{ key: path || '(значение)', value: formatValue(value) }];
}

function formatValue(value: unknown): string {
    if (value === null || value === undefined || value === '') return '—';
    if (typeof value === 'boolean') return value ? 'да' : 'нет';
    if (Array.isArray(value)) return '[]';
    if (typeof value === 'object') return '{}';

    return String(value);
}
