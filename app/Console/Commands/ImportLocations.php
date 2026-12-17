<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportLocations extends Command
{
    protected $signature = 'locations:import';
    protected $description = 'Import downloaded country, state and city JSON without replacing existing location IDs';

    public function handle(): int
    {
        foreach (['countries.json', 'states.json', 'hierarchy.json'] as $file) {
            if (!is_file(storage_path("app/locations/$file"))) {
                $this->error("Missing storage/app/locations/$file. Copy the downloaded location JSON files to this server first.");
                return self::FAILURE;
            }
        }
        $countries = json_decode(file_get_contents(storage_path('app/locations/countries.json')), true, 512, JSON_THROW_ON_ERROR);
        $states = json_decode(file_get_contents(storage_path('app/locations/states.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($countries, $states) {
            $countryIds = [];
            foreach ($countries as $row) {
                $countryIds[$row['id']] = $this->saveLocation('countries', ['iso2' => $row['iso2']], $row);
            }
            foreach ($states as $row) {
                $row['country_id'] = $countryIds[$row['country_id']];
                $this->saveLocation('states', ['country_id' => $row['country_id'], 'name' => $row['name']], $row);
            }
        });
        $hierarchy = json_decode(file_get_contents(storage_path('app/locations/hierarchy.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($hierarchy) {
            foreach ($hierarchy as $country) {
                $countryId = DB::table('countries')->where('iso2', $country['iso2'])->value('id');
                foreach ($country['states'] as $state) {
                    $stateId = DB::table('states')->where('country_id', $countryId)->where('name', $state['name'])->value('id');
                    if (!$stateId) continue;
                    $existing = DB::table('cities')->where('state_id', $stateId)->pluck('name')->flip();
                    $records = [];
                    foreach ($state['cities'] as $city) {
                        if ($existing->has($city['name'])) continue;
                        $existing->put($city['name'], true);
                        $records[] = ['name' => $city['name'], 'country_id' => $countryId, 'country_code' => $country['iso2'],
                            'state_id' => $stateId, 'state_code' => $state['iso2'] ?? '', 'latitude' => $city['latitude'],
                            'longitude' => $city['longitude'], 'flag' => 1, 'created_at' => now(), 'updated_at' => now()];
                    }
                    foreach (array_chunk($records, 500) as $chunk) DB::table('cities')->insert($chunk);
                }
            }
        });
        $this->info('Cities '.DB::table('cities')->count());
        $this->info('Countries '.DB::table('countries')->count().', states '.DB::table('states')->count());
        return self::SUCCESS;
    }

    private function saveLocation(string $table, array $key, array $row): int
    {
        $existing = DB::table($table)->where($key)->value('id');
        if ($existing) return (int) $existing;
        $record = [];
        foreach (Schema::getColumnListing($table) as $column) {
            if ($column === 'id') continue;
            $value = $row[$column] ?? (in_array($column, ['created_at', 'updated_at']) ? now()->toDateTimeString() : ($column === 'flag' ? 1 : ''));
            $record[$column] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
        }
        return DB::table($table)->insertGetId($record);
    }
}
