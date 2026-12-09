<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

/**
 * Управление сайтами — только администратор.
 */
class SitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Site $site): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Site $site): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Site $site): bool
    {
        return $user->isAdmin();
    }

    /**
     * Перевыпуск API-ключа.
     */
    public function regenerateKey(User $user, Site $site): bool
    {
        return $user->isAdmin();
    }
}
