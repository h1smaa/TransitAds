<?php
namespace Database\Seeders;

use App\Models\{Campaign, Event, Screen, User, Vehicle};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local') || !config('transit.demo')) {
            throw new RuntimeException('Для демоданных установите APP_ENV=local и DEMO_SEED=true.');
        }
        $credentials = ['admin' => config('transit.admin_password'), 'advertiser' => config('transit.advertiser_password')];
        foreach ($credentials as $password) {
            if (strlen((string) $password) < 12) {
                throw new RuntimeException('Задайте оба демонстрационных пароля длиной от 12 символов в .env.');
            }
        }
        DB::transaction(function () use ($credentials) {
            foreach ($credentials as $role => $password) {
                $email = $role.'@transitads.test';
                $existing = User::where('email', $email)->first();
                if ($existing && ((bool) $existing->is_admin !== ($role === 'admin'))) {
                    throw new RuntimeException('Адрес '.$email.' уже зарегистрирован.');
                }
                $accounts[$role] = $existing ?? User::forceCreate([
                    'email' => $email, 'password' => $password, 'is_admin' => $role === 'admin',
                    'name' => $role === 'admin' ? 'Ирина Волкова' : 'Михаил Соколов',
                ]);
            }
            $fleet = [
                ['Kia','Rio','А101МТ 77','Москва'],['Hyundai','Solaris','В204КС 77','Москва'],
                ['Škoda','Rapid','М630АК 50','Химки'],['Geely','Coolray','К472РТ 77','Москва'],
                ['Chery','Tiggo 4','С965НМ 50','Красногорск'],['Lada','Vesta','Р312МК 50','Балашиха'],
                ['Haval','Jolion','Т788АТ 77','Москва'],['Volkswagen','Polo','У509ЕК 50','Мытищи'],
                ['Yutong','ZK6122','Н402КН 77','Москва — Тверь'],['MAN','Lion’s Coach','А314ЕР 40','Москва — Калуга'],
                ['Scania','Touring','М870ТК 71','Москва — Тула'],['Higer','KLQ6128','К209НУ 62','Москва — Рязань'],
            ];
            $screens = collect();
            foreach ($fleet as $i => [$make,$model,$plate,$route]) {
                $type = $i < 8 ? 'taxi' : 'bus';
                $vehicle = Vehicle::firstOrCreate(['plate' => $plate], compact('make','model','route','type') + [
                    'status' => $i === 7 ? 'maintenance' : 'service',
                ]);
                foreach (range(1, $type === 'taxi' ? 1 : 2) as $slot) {
                    $code = ($type === 'taxi' ? 'TX' : 'BS').'-'.sprintf('%02d', $i + 1).'-'.$slot;
                    $screen = Screen::firstOrCreate(['code' => $code], [
                        'vehicle_id' => $vehicle->id,
                        'status' => match ($i) {7 => 'offline', 11 => 'error', default => 'online'},
                        'last_seen' => $i < 3 ? now() : now()->subMinutes($i * 17),
                    ]);
                    $screens->push($screen);
                    if ($screen->wasRecentlyCreated) {
                        Event::forceCreate(['message' => 'Демо. Последний сигнал '.$code, 'created_at' => $screen->last_seen,
                            'level' => $screen->status === 'error' ? 'error' : 'info']);
                    }
                }
            }
            $offers = [
                ['Вольный берег','Междугородние поездки к воде','all','active'],
                ['Зерно и воздух','Кофейня и свежая выпечка','taxi','active'],
                ['Атлас выходных','Городские прогулки и карты','bus','active'],
                ['Книжный ход','Новые книги в городском магазине','taxi','paused'],
                ['Городской ритм','Учебная кампания для городского фестиваля','all','draft'],
                ['Линия горизонта','Вымышленная выставка о путешествиях','bus','finished'],
            ];
            foreach ($offers as $i => [$name,$description,$transport,$status]) {
                $owner = $accounts[$i % 3 === 2 ? 'admin' : 'advertiser'];
                $campaign = Campaign::firstOrCreate(['name' => $name, 'user_id' => $owner->id], [
                    'description' => $description, 'transport' => $transport, 'status' => $status,
                    'image' => 'demo/offer-'.($i+1).'.svg',
                    'starts_on' => now()->subDays(10)->toDateString(),
                    'ends_on' => ($status === 'finished' ? now()->subDay() : now()->addMonth())->toDateString(),
                    'days' => $i === 4 ? [6,7] : range(1,7),
                    'from_time' => $i === 4 ? '10:00' : '00:00',
                    'to_time' => $i === 4 ? '18:00' : '23:59',
                ]);
                if (!$campaign->wasRecentlyCreated) {
                    continue;
                }
                $assigned = $screens->filter(fn ($screen) => $transport === 'all' || $screen->vehicle->type === $transport)->values();
                $campaign->screens()->sync($assigned->pluck('id')->all());
                if ($status === 'draft') {
                    continue;
                }
                $rows = [];
                for ($day = 6; $day >= ($status === 'finished' ? 1 : 0); $day--) {
                    for ($j = 0; $j < 9 + ($day * 7 + $i * 13) % 35; $j++) {
                        $screen = $assigned[$j % $assigned->count()];
                        $rows[] = ['campaign_id' => $campaign->id, 'user_id' => $owner->id, 'screen_id' => $screen->id,
                            'campaign_name' => $name, 'transport' => $screen->vehicle->type, 'demo' => true,
                            'receipt' => Str::uuid()->toString(), 'shown_at' => now()->subDays($day)->subSeconds($j)];
                    }
                }
                foreach (array_chunk($rows, 80) as $batch) {
                    DB::table('impressions')->insert($batch);
                }
            }
        });
    }
}