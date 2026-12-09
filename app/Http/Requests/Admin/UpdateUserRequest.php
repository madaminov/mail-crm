<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends StoreUserRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->target());
    }

    protected function target(): User
    {
        return $this->route('user');
    }

    protected function uniqueEmail(): Unique
    {
        return Rule::unique(User::class, 'email')->ignore($this->target());
    }

    /**
     * Пароль при редактировании необязателен: пустое поле — оставить прежний.
     *
     * @return array<mixed>
     */
    protected function passwordRules(): array
    {
        return ['nullable', 'string', 'confirmed', Password::defaults()];
    }

    /**
     * Роль нельзя менять самому себе и нельзя снять с последнего администратора.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->target();
                $role = UserRole::tryFrom((string) $this->input('role'));

                if ($role === null || $role === $target->role) {
                    return;
                }

                if ($this->user()->cannot('changeRole', $target)) {
                    $validator->errors()->add('role', 'Свою роль изменить нельзя — попросите другого администратора.');

                    return;
                }

                $lastAdmin = $target->isAdmin()
                    && User::query()->where('role', UserRole::Admin)->count() <= 1;

                if ($lastAdmin) {
                    $validator->errors()->add('role', 'Это последний администратор — сначала назначьте другого.');
                }
            },
        ];
    }
}
