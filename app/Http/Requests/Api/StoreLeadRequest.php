<?php

namespace App\Http\Requests\Api;

use App\Models\Site;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    /**
     * Доступ уже проверен middleware AuthenticateSiteApiKey.
     */
    public function authorize(): bool
    {
        return $this->site() !== null;
    }

    /**
     * Многие формы отправляют телефон числом — приводим числа к строкам.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->only(['name', 'phone']))
            ->map(fn ($value) => is_int($value) || is_float($value) ? (string) $value : $value)
            ->all());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'site' => ['required', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required_without' => 'Укажите email или телефон.',
            'phone.required_without' => 'Укажите email или телефон.',
        ];
    }

    /**
     * Сайт, от имени которого пришла заявка.
     */
    public function site(): ?Site
    {
        return $this->attributes->get('site');
    }
}
