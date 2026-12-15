<?php

namespace App\Models;

use App\Support\DomainNormalizer;
use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    /**
     * Палитра цветов меток сайтов (PLAN.md, раздел 6a).
     *
     * @var list<string>
     */
    public const COLORS = [
        '#4F46E5',
        '#0F766E',
        '#C2410C',
        '#BE185D',
        '#0369A1',
        '#7C3AED',
        '#71717A',
        '#15803D',
        '#B91C1C',
        '#A16207',
        '#0E7490',
        '#A21CAF',
        '#4D7C0F',
        '#334155',
    ];

    /**
     * api_key_hash сюда не входит — его задаёт только SiteApiKeyService.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'domain',
        'is_active',
        'color',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'color' => '#4F46E5',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'api_key_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Домен всегда хранится в нормализованном виде.
     */
    protected function domain(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => DomainNormalizer::normalize($value),
        );
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Пользователи, которым открыт доступ к заявкам сайта.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @param  Builder<Site>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Сайты, доступные пользователю: админу — все, остальным — назначенные.
     *
     * @param  Builder<Site>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->whereIn('sites.id', $user->sites()->select('sites.id'));
    }

    /**
     * Найти сайт по домену в любом написании («https://www.Site-Pro.ru» → «site-pro.ru»).
     */
    public static function findByDomain(?string $domain): ?self
    {
        $normalized = DomainNormalizer::normalize($domain);

        if ($normalized === '') {
            return null;
        }

        return static::where('domain', $normalized)->first();
    }
}
