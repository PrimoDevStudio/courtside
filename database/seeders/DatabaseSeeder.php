<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo data: an estate with a pool and two squash courts, a handful of
 * members, and a realistic spread of bookings for today and tomorrow.
 *
 * Logins: admin@example.com / password, member@example.com / password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pool = Facility::create([
            'name' => 'Pool', 'slug' => 'pool', 'slot_minutes' => 45, 'sort' => 1,
            'peak_starts' => '17:00', 'peak_ends' => '19:30', 'max_active_per_member' => 3, 'max_peak_per_week' => 2,
        ]);
        $squash = Facility::create([
            'name' => 'Squash', 'slug' => 'squash', 'slot_minutes' => 45, 'sort' => 2,
            'peak_starts' => '17:00', 'peak_ends' => '20:00', 'max_active_per_member' => 3, 'max_peak_per_week' => 2,
        ]);
        $tennis = Facility::create([
            'name' => 'Tennis', 'slug' => 'tennis', 'slot_minutes' => 60, 'sort' => 3,
            'peak_starts' => '17:00', 'peak_ends' => '19:00',
        ]);

        foreach ([$pool, $squash, $tennis] as $facility) {
            foreach (range(0, 6) as $day) {
                $facility->openingHours()->create(['weekday' => $day, 'opens_at' => $day === 0 ? '07:00' : '06:00', 'closes_at' => '21:00']);
            }
        }

        foreach (['Lane 1', 'Lane 2', 'Lane 3', 'Lane 4'] as $i => $name) {
            $pool->resources()->create(['name' => $name, 'sort' => $i]);
        }
        $squash->resources()->create(['name' => 'Court A', 'sort' => 0]);
        $squash->resources()->create(['name' => 'Court B', 'sort' => 1]);
        $tennis->resources()->create(['name' => 'Court 1', 'sort' => 0]);

        $admin = User::create(['name' => 'Estate Office', 'email' => 'admin@example.com', 'password' => 'password', 'role' => 'admin']);

        $people = [
            ['Kirsten Larsen', '14B'], ['James Novak', '3A'], ['Paul Hughes', '22'], ['Laura Moreau', '9'],
            ['Marco Rossi', '31'], ['Rania Ahmed', '5'], ['Tom Becker', '18'], ['Ana Silva', '2'],
            ['Soo-jin Kim', '27'], ['Declan Walsh', '11'], ['Nina Fischer', '7'], ['Bruno Costa', '20'],
            ['Hana Tanaka', '33'], ['Grace Martin', '4'], ['Yusuf Haddad', '16'],
        ];

        $users = collect($people)->map(fn ($p, $i) => User::create([
            'name' => $p[0],
            'email' => $i === 0 ? 'member@example.com' : strtolower(str_replace([' ', '-'], ['.', ''], $p[0])).'@example.com',
            'password' => 'password',
            'unit_id' => Unit::firstOrCreate(['name' => $p[1]])->id,
        ]));

        $lanes = $pool->resources()->get();
        [$courtA, $courtB] = $squash->resources()->get()->all();

        $book = function (User $user, $resource, string $time, ?string $label = null, int $dayOffset = 0) {
            $start = Carbon::parse(today()->addDays($dayOffset)->toDateString().' '.$time);
            Booking::create([
                'resource_id' => $resource->id, 'user_id' => $user->id, 'label' => $label,
                'starts_at' => $start, 'ends_at' => $start->copy()->addMinutes($resource->facility->slot_minutes),
                'is_peak' => $resource->facility->isPeak($start), 'status' => Booking::CONFIRMED,
            ]);
        };

        // Fixed bookings so the member account always has something to show.
        $book($users[0], $lanes[2], '07:00', null, 1);
        $book($users[0], $courtB, '18:00', null, 2);
        $book($admin, $lanes[3], '07:00', 'Swim squad', 1);
        $book($admin, $lanes[3], '07:45', 'Swim squad', 1);

        foreach ([0, 1] as $offset) {
            Block::create([
                'resource_id' => $lanes[$offset]->id, 'created_by' => $admin->id, 'reason' => 'Maintenance',
                'starts_at' => today()->addDays(2)->setTime(12, 0), 'ends_at' => today()->addDays(2)->setTime(13, 30),
            ]);
        }

        // Repeatable random spread for the next few days: busy evenings, quiet middays.
        mt_srand(14);
        $members = $users->slice(1)->values();
        $resources = $pool->resources()->get()->merge($squash->resources()->get())->merge($tennis->resources()->get());

        foreach (range(0, 3) as $day) {
            $taken = [];
            foreach ($resources as $resource) {
                $facility = $resource->facility;
                foreach ($facility->slotsOn(today()->addDays($day)) as $slot) {
                    $hour = (int) $slot->format('G');
                    $chance = $facility->isPeak($slot) ? 70 : ($hour < 9 ? 35 : 15);
                    if (mt_rand(1, 100) > $chance) {
                        continue;
                    }
                    $blocked = Block::where('resource_id', $resource->id)->where('starts_at', '<', $slot->copy()->addMinutes($facility->slot_minutes))->where('ends_at', '>', $slot)->exists();
                    if ($blocked || Booking::where('resource_id', $resource->id)->where('starts_at', $slot)->exists()) {
                        continue;
                    }
                    $user = $members[mt_rand(0, $members->count() - 1)];
                    $key = $user->id.'@'.$slot->format('Y-m-d H:i');
                    if (isset($taken[$key])) {
                        continue;
                    }
                    $taken[$key] = true;
                    $book($user, $resource, $slot->format('H:i'), null, $day);
                }
            }
        }
    }
}
