/** Ошибка массива сайтов: Laravel присылает её как site_ids или site_ids.N */
export function siteIdsError(errors: Record<string, string | undefined>): string | undefined {
    return Object.entries(errors).find(([key]) => key === 'site_ids' || key.startsWith('site_ids.'))?.[1];
}
