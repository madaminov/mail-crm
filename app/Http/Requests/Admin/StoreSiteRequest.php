<?php

namespace App\Http\Requests\Admin;

use App\Models\Site;
use App\Support\DomainNormalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreSiteRequest extends FormRequest
{
    /**
     * Домен: метки из букв (в т.ч. кириллицы), цифр и дефиса, минимум одна точка.
     */
    public const DOMAIN_PATTERN = '/^(?!-)[\p{L}\p{N}-]{1,63}(?<!-)(\.(?!-)[\p{L}\p{N}-]{1,63}(?<!-))+$/u';

    public function authorize(): bool
    {
        return $this->user()->can('create', Site::class);
    }

    /**
     * Домен приводим к виду «site-pro.ru» до проверки уникальности.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('domain'))) {
            $this->merge(['domain' => DomainNormalizer::normalize($this->input('domain'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'domain' => ['required', 'string', 'max:255', 'regex:'.self::DOMAIN_PATTERN, $this->uniqueDomain()],
            'color' => ['required', 'string', Rule::in(Site::COLORS)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function uniqueDomain(): Unique
    {
        return Rule::unique('sites', 'domain');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'название',
            'domain' => 'домен',
            'color' => 'цвет',
            'is_active' => 'статус',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'domain.regex' => 'Укажите домен, например site-pro.ru.',
            'domain.unique' => 'Сайт с таким доменом уже подключён.',
            'color.in' => 'Выберите цвет из палитры.',
        ];
    }
}
