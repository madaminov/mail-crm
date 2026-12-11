<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use App\Services\SiteApiKeyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;

/**
 * Демо-данные для разработки: 3 сайта, 2 пользователя, ~100 заявок.
 */
class DemoDataSeeder extends Seeder
{
    public function run(SiteApiKeyService $keys): void
    {
        if (Site::exists()) {
            $this->command?->warn('Сайты уже есть — демо-данные пропущены. Используйте migrate:fresh --seed.');

            return;
        }

        $sites = collect([
            ['name' => 'Сайт-pro', 'domain' => 'site-pro.ru', 'color' => '#4F46E5', 'leads' => 45],
            ['name' => 'Интернет-магазин', 'domain' => 'shop-example.ru', 'color' => '#0F766E', 'leads' => 35],
            ['name' => 'Лендинг Pro', 'domain' => 'landing-pro.ru', 'color' => '#C2410C', 'leads' => 20],
        ])->map(function (array $data) use ($keys) {
            $site = Site::factory()->create(collect($data)->except('leads')->all());
            $key = $keys->issue($site);

            $this->command?->line("  {$site->domain}  X-Api-Key: {$key}");

            Lead::factory()->count($data['leads'])->for($site)->create();
            // Несколько заявок за сегодня — для счётчика в меню и дашборда
            Lead::factory()->count(2)->for($site)->create(['created_at' => Date::now()->subMinutes(random_int(5, 300))]);

            return $site;
        })->keyBy('domain');

        $elena = User::factory()->create(['name' => 'Елена Савина', 'email' => 'elena@example.com']);
        $elena->sites()->attach([$sites['site-pro.ru']->id, $sites['shop-example.ru']->id]);

        $dmitry = User::factory()->create(['name' => 'Дмитрий Орлов', 'email' => 'dmitry@example.com']);
        $dmitry->sites()->attach($sites['landing-pro.ru']->id);

        $this->command?->info('Демо-пользователи: elena@example.com, dmitry@example.com (пароль: password).');
    }
}
