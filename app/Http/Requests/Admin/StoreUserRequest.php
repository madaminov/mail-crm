<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * Email храним в нижнем регистре и без пробелов по краям.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }

        if ($this->input('site_ids') === null) {
            $this->merge(['site_ids' => []]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->uniqueEmail()],
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::enum(UserRole::class)],
            'site_ids' => ['present', 'array'],
            'site_ids.*' => ['integer', 'distinct', Rule::exists('sites', 'id')],
        ];
    }

    protected function uniqueEmail(): Unique
    {
        return Rule::unique(User::class, 'email');
    }

    /**
     * @return array<mixed>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::defaults()];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'имя',
            'email' => 'email',
            'password' => 'пароль',
            'role' => 'роль',
            'site_ids' => 'сайты',
            'site_ids.*' => 'сайт',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Пользователь с таким email уже есть.',
            'password.confirmed' => 'Пароли не совпадают.',
            'role.enum' => 'Выберите роль: пользователь или администратор.',
            'site_ids.*.exists' => 'Один из выбранных сайтов уже удалён. Обновите страницу.',
        ];
    }
}
