<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    /**
     * Список заявок доступен всем вошедшим — сама выборка
     * ограничивается через Lead::visibleTo().
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Админ видит любую заявку, пользователь — только заявки своих сайтов.
     */
    public function view(User $user, Lead $lead): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->sites()->whereKey($lead->site_id)->exists();
    }

    /**
     * Заявки создаются только через API сайтов.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Редактирование заявок в первой версии не предусмотрено.
     */
    public function update(User $user, Lead $lead): bool
    {
        return false;
    }

    /**
     * Удалять заявки может только администратор.
     */
    public function delete(User $user, Lead $lead): bool
    {
        return $user->isAdmin();
    }
}
