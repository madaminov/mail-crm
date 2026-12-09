<?php

namespace App\Http\Requests;

use App\Models\Lead;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Фильтры списка заявок (из query string).
 */
class IndexLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Lead::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'site' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'q' => 'поиск',
            'site' => 'сайт',
            'from' => 'дата «с»',
            'to' => 'дата «по»',
        ];
    }

    /**
     * Нормализованные фильтры для контроллера и фронтенда.
     *
     * @return array{q: string|null, site: int|null, from: string|null, to: string|null}
     */
    public function filters(): array
    {
        $q = trim((string) $this->validated('q'));
        $site = $this->validated('site');

        return [
            'q' => $q !== '' ? $q : null,
            'site' => $site !== null ? (int) $site : null,
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
        ];
    }
}
