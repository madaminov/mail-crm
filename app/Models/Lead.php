<?php

namespace App\Models;

use App\Support\DisplayTime;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    /**
     * site_id задаётся через связь: $site->leads()->create([...]).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'payload',
        'ip',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Заявки, которые может видеть пользователь:
     * администратор — все, пользователь — только своих сайтов.
     *
     * @param  Builder<Lead>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->whereIn('leads.site_id', $user->sites()->select('sites.id'));
    }

    /**
     * Фильтры списка заявок: сайт, период (даты по местному времени), поиск.
     *
     * @param  Builder<Lead>  $query
     * @param  array{q?: string|null, site?: int|null, from?: string|null, to?: string|null}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['site'] ?? null, fn (Builder $q, int $site) => $q->where('leads.site_id', $site))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->where('leads.created_at', '>=', DisplayTime::startOfDay($from)))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->where('leads.created_at', '<=', DisplayTime::endOfDay($to)))
            ->when($filters['q'] ?? null, fn (Builder $q, string $search) => $q->search($search));
    }

    /**
     * Поиск по имени, email и телефону без учёта регистра.
     * Телефон ищется и по цифрам: «912 345» найдёт «+7 (912) 345-67-89».
     *
     * @param  Builder<Lead>  $query
     */
    public function scopeSearch(Builder $query, string $search): void
    {
        $needle = '%'.mb_strtolower(trim($search)).'%';
        $digits = preg_replace('/\D+/', '', $search);

        $query->where(function (Builder $q) use ($needle, $digits) {
            $q->whereRaw('lower(leads.name) like ?', [$needle])
                ->orWhereRaw('lower(leads.email) like ?', [$needle])
                ->orWhereRaw('lower(leads.phone) like ?', [$needle]);

            if (strlen($digits) >= 3) {
                $q->orWhereRaw(
                    "replace(replace(replace(replace(replace(leads.phone, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') like ?",
                    ['%'.$digits.'%'],
                );
            }
        });
    }
}
