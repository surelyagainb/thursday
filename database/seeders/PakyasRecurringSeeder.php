<?php

namespace Database\Seeders;

use App\Models\Concern;
use App\Models\User;
use App\Services\OrdinanceMatcher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PakyasRecurringSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->citizens();
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZsAAAAASUVORK5CYII=',
            true
        );

        if ($png === false) {
            throw new RuntimeException('The sample PNG could not be decoded.');
        }
        $photoSize = strlen($png);

        $reports = [
            ['user' => 0, 'date' => '2026-10-04 09:00:00', 'latitude' => 13.2028, 'longitude' => 121.2848],
            ['user' => 1, 'date' => '2026-10-09 10:30:00', 'latitude' => 13.2031, 'longitude' => 121.2852],
            ['user' => 2, 'date' => '2026-10-15 14:15:00', 'latitude' => 13.2027, 'longitude' => 121.2851],
            ['user' => 3, 'date' => '2026-10-23 08:45:00', 'latitude' => 13.2034, 'longitude' => 121.2853],
            ['user' => 4, 'date' => '2026-11-12 11:20:00', 'latitude' => 13.2030, 'longitude' => 121.2847],
            ['user' => 5, 'date' => '2026-11-25 10:00:00', 'latitude' => 13.2032, 'longitude' => 121.2850],
        ];

        foreach ($reports as $index => &$report) {
            $report['photo_path'] = 'concerns/pakyas-recurring/report-'.sprintf('%02d', $index + 1).'.png';
            if (! Storage::disk('local')->put($report['photo_path'], $png)) {
                throw new RuntimeException('Could not write sample concern photo '.$report['photo_path'].'.');
            }
        }
        unset($report);

        $concerns = DB::transaction(function () use ($reports, $users, $photoSize) {
            $concerns = [];

            foreach ($reports as $index => $report) {
                $number = $index + 1;
                $description = sprintf(
                    'Pakyas recurring sample report %02d: illegal dumping of household waste near the barangay road.',
                    $number
                );
                $submittedAt = Carbon::parse($report['date']);
                $attributes = [
                    'user_id' => $users[$report['user']]->id,
                    'barangay' => 'Pakyas',
                    'description' => $description,
                    'location' => 'Near Pakyas barangay road',
                    'categories' => ['dumping'],
                    'photo_path' => $report['photo_path'],
                    'photo_name' => 'pakyas-sample-'.$number.'.png',
                    'photo_size' => $photoSize,
                    'submitted_at' => $submittedAt,
                    'latitude' => $report['latitude'],
                    'longitude' => $report['longitude'],
                    'reports_count' => $index === 5 ? 5 : 1,
                ];

                $concern = Concern::query()
                    ->where('user_id', $attributes['user_id'])
                    ->where('description', $description)
                    ->first();

                if ($concern) {
                    $concern->forceFill($attributes)->save();
                } else {
                    $concern = new Concern($attributes);
                    $concern->reference = $this->nextReference(2026);
                    $concern->save();
                }

                $concerns[] = $concern;
            }

            $duplicateConcern = $concerns[5];
            foreach (range(6, 9) as $userIndex) {
                DB::table('concern_reports')->insertOrIgnore([
                    'user_id' => $users[$userIndex]->id,
                    'concern_id' => $duplicateConcern->id,
                    'created_at' => Carbon::parse('2026-11-25 10:00:00'),
                    'updated_at' => Carbon::parse('2026-11-25 10:00:00'),
                ]);
            }
            $duplicateConcern->forceFill(['reports_count' => 5])->save();

            return $concerns;
        });

        foreach ($concerns as $concern) {
            app(OrdinanceMatcher::class)->matchAndSave($concern);
        }

        $this->command?->info('Seeded 10 Pakyas reports from 10 citizen users across October and November 2026.');
    }

    private function citizens(): array
    {
        $sampleCitizens = [
            ['muningjohnandrei@gmail.com', 'John Andrei', 'Muning'],
            ['aldrevemanuelelemento@gmail.com', 'Aldrev Emanuel', 'Elemento'],
            ['maria.reyes.pakyas@example.com', 'Maria Lourdes', 'Reyes'],
            ['mark.delacruz.pakyas@example.com', 'Mark Anthony', 'Dela Cruz'],
            ['ana.santos.pakyas@example.com', 'Ana Marie', 'Santos'],
            ['carlo.ramos.pakyas@example.com', 'Carlo Miguel', 'Ramos'],
            ['joana.villanueva.pakyas@example.com', 'Joana Mae', 'Villanueva'],
            ['roberto.lim.pakyas@example.com', 'Roberto', 'Lim'],
            ['liza.mendoza.pakyas@example.com', 'Liza Mae', 'Mendoza'],
            ['peter.garcia.pakyas@example.com', 'Peter John', 'Garcia'],
        ];
        $existingUsers = [];

        foreach ($sampleCitizens as [$email]) {
            $email = strtolower($email);
            $user = User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user && $user->trashed()) {
                throw new RuntimeException("Sample email {$email} belongs to a deleted account.");
            }
            if ($user && $user->role !== 'citizen') {
                throw new RuntimeException("Sample email {$email} is already assigned to a non-citizen account.");
            }

            $existingUsers[$email] = $user;
        }

        $users = [];

        foreach ($sampleCitizens as $index => [$email, $firstName, $lastName]) {
            $email = strtolower($email);
            $user = $existingUsers[$email];

            $username = $user?->username ?: $this->availableUsername($index + 1);
            $attributes = [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'name' => trim($firstName.' '.$lastName),
                'username' => $username,
                'password' => 'Password@123',
                'role' => 'citizen',
                'is_victoria_masterlist' => true,
                'is_active' => true,
                'status' => 'active',
                'verified_at' => now(),
                'must_change_password' => false,
            ];

            $user = $user ?: User::firstOrCreate(['email' => $email], $attributes);
            $user->forceFill($attributes)->save();
            $users[] = $user;
        }

        return $users;
    }

    private function availableUsername(int $sampleNumber): string
    {
        $base = 'pakyas_sample_'.sprintf('%02d', $sampleNumber);
        $username = $base;
        $suffix = 1;

        while (User::withTrashed()->where('username', $username)->exists()) {
            $username = $base.'_'.$suffix++;
        }

        return $username;
    }

    private function nextReference(int $year): string
    {
        DB::table('concern_reference_sequences')->insertOrIgnore([
            'reference_year' => $year,
            'last_number' => 0,
        ]);
        $sequence = DB::table('concern_reference_sequences')
            ->where('reference_year', $year)
            ->lockForUpdate()
            ->first();
        $maxReferenceNumber = Concern::query()
            ->where('reference', 'like', "VIC-{$year}-%")
            ->pluck('reference')
            ->map(function ($reference) use ($year) {
                return preg_match('/^VIC-'.preg_quote((string) $year, '/').'-(\d+)$/', $reference, $matches)
                    ? (int) $matches[1]
                    : 0;
            })
            ->max() ?? 0;
        $nextNumber = max((int) $sequence->last_number, $maxReferenceNumber) + 1;
        $reference = sprintf('VIC-%d-%06d', $year, $nextNumber);

        while (Concern::query()->where('reference', $reference)->exists()) {
            $nextNumber++;
            $reference = sprintf('VIC-%d-%06d', $year, $nextNumber);
        }

        DB::table('concern_reference_sequences')
            ->where('reference_year', $year)
            ->update(['last_number' => $nextNumber]);

        return $reference;
    }
}
