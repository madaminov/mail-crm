import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Форматирование дат в часовом поясе отображения (config app.display_timezone).
 */
export function useDateFormat() {
    const page = usePage<SharedData>();
    const timeZone = computed(() => page.props.timezone || undefined);

    const format = (iso: string | null | undefined, options: Intl.DateTimeFormatOptions) =>
        iso ? new Intl.DateTimeFormat('ru-RU', { timeZone: timeZone.value, ...options }).format(new Date(iso)) : '—';

    const date = (iso?: string | null) => format(iso, { day: '2-digit', month: '2-digit', year: 'numeric' });
    const time = (iso?: string | null) => format(iso, { hour: '2-digit', minute: '2-digit' });
    const dateTime = (iso?: string | null) => (iso ? `${date(iso)} в ${time(iso)}` : '—');

    const relative = (iso?: string | null) => {
        if (!iso) return '—';

        const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
        const rtf = new Intl.RelativeTimeFormat('ru', { numeric: 'auto' });
        const units: [Intl.RelativeTimeFormatUnit, number][] = [
            ['day', 86400],
            ['hour', 3600],
            ['minute', 60],
        ];

        for (const [unit, size] of units) {
            if (Math.abs(seconds) >= size) {
                return rtf.format(Math.round(seconds / size), unit);
            }
        }

        return 'только что';
    };

    // «сегодня, 12:41», «вчера, 09:10» или «14.10.2026»
    const short = (iso?: string | null) => {
        if (!iso) return '—';

        const day = date(iso);
        const today = date(new Date().toISOString());
        const yesterday = date(new Date(Date.now() - 86400000).toISOString());

        if (day === today) return `сегодня, ${time(iso)}`;
        if (day === yesterday) return `вчера, ${time(iso)}`;

        return day;
    };

    return { date, time, dateTime, relative, short };
}
