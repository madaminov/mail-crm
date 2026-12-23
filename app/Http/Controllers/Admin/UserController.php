<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Список пользователей и панель выбранного (?user=ID).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->with('sites:id')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (User $user) => $this->present($user, $request->user()));

        $selected = $request->integer('user');

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'sites' => $this->sites(),
            'selectedId' => $users->firstWhere('id', $selected)['id'] ?? $users->first()['id'] ?? null,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('Admin/Users/Create', [
            'sites' => $this->sites(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = $request->enum('role', UserRole::class);

        DB::transaction(function () use ($request, $user) {
            $user->save();
            $user->sites()->sync($request->validated('site_ids'));
            $this->ensureAdminRemains('role');
        });

        return to_route('admin.users.index', ['user' => $user->id])
            ->with('success', "Пользователь {$user->name} добавлен.");
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('Admin/Users/Edit', [
            'user' => $this->present($user->load('sites:id'), $request->user()),
            'sites' => $this->sites(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }

        $user->role = $request->enum('role', UserRole::class);

        DB::transaction(function () use ($request, $user) {
            $user->save();
            $user->sites()->sync($request->validated('site_ids'));
            $this->ensureAdminRemains('role');
        });

        return to_route('admin.users.index', ['user' => $user->id])
            ->with('success', "Изменения для {$user->name} сохранены.");
    }

    /**
     * Проверка после записи, внутри транзакции: два администратора, одновременно
     * понижающие или удаляющие друг друга, иначе оба прошли бы проверку в запросе.
     */
    private function ensureAdminRemains(string $field): void
    {
        if (! User::query()->where('role', UserRole::Admin)->exists()) {
            throw ValidationException::withMessages([
                $field => 'Должен остаться хотя бы один администратор.',
            ]);
        }
    }

    /**
     * Удаление пользователя; доступы к сайтам удаляются каскадно, заявки остаются.
     */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        try {
            DB::transaction(function () use ($user) {
                $user->delete();
                $this->ensureAdminRemains('user');
            });
        } catch (ValidationException $e) {
            // Диалог удаления не показывает ошибки полей — сообщаем всплывающим уведомлением
            return back()->with('error', $e->validator->errors()->first());
        }

        return to_route('admin.users.index')->with('success', "Пользователь {$user->name} удалён.");
    }

    /**
     * @return array<string, mixed>
     */
    private function present(User $user, User $actor): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'site_ids' => $user->sites->pluck('id')->sort()->values()->all(),
            'is_self' => $user->is($actor),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'can' => [
                'delete' => $actor->can('delete', $user),
                'changeRole' => $actor->can('changeRole', $user),
            ],
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function sites(): Collection
    {
        return Site::query()
            ->orderBy('domain')
            ->get(['id', 'name', 'domain', 'color', 'is_active'])
            ->map(fn (Site $site) => $site->only(['id', 'name', 'domain', 'color', 'is_active']));
    }
}
