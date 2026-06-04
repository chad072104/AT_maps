<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AirQualityRecord;
use Illuminate\Support\Facades\DB;

class ImportAqiData extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'aqi:import {file=AQI and Lat Long of Countries.csv}';

    /**
     * The console command description.
     */
    protected $description = 'Import World Air Quality Index data from a designated CSV data file source';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = base_path($this->argument('file'));

        if (!file_exists($filePath)) {
            $this->error("Target dataset CSV file not found at: {$filePath}");
            return Command::FAILURE;
        }

        $this->info("Initializing database import from {$filePath}...");

        $file = fopen($filePath, 'r');
        $header = fgetcsv($file); // Capture table headings

        $count = 0;
        DB::beginTransaction();
        DB::connection()->disableQueryLog(); // Prevent memory leak overheads

        while (($row = fgetcsv($file)) !== FALSE) {
            if (count($header) !== count($row)) {
                continue; // Skip misaligned lines
            }

            $data = array_combine($header, $row);

            AirQualityRecord::create([
                'country'            => $data['Country'] ?? null,
                'city'               => $data['City'] ?? null,
                'aqi_value'          => (int)($data['AQI Value'] ?? 0),
                'aqi_category'       => $data['AQI Category'] ?? 'Unknown',
                'co_aqi_value'       => isset($data['CO AQI Value']) ? (int)$data['CO AQI Value'] : null,
                'co_aqi_category'    => $data['CO AQI Category'] ?? null,
                'ozone_aqi_value'    => isset($data['Ozone AQI Value']) ? (int)$data['Ozone AQI Value'] : null,
                'ozone_aqi_category' => $data['Ozone AQI Category'] ?? null,
                'no2_aqi_value'      => isset($data['NO2 AQI Value']) ? (int)$data['NO2 AQI Value'] : null,
                'no2_aqi_category'   => $data['NO2 AQI Category'] ?? null,
                'pm25_aqi_value'     => isset($data['PM2.5 AQI Value']) ? (int)$data['PM2.5 AQI Value'] : null,
                'pm25_aqi_category'  => $data['PM2.5 AQI Category'] ?? null,
                'lat'                => (float)($data['lat'] ?? 0.0),
                'lng'                => (float)($data['lng'] ?? 0.0),
            ]);

            $count++;

            // Commit transaction increments of 1000 items to speed up processing
            if ($count % 1000 === 0) {
                DB::commit();
                DB::beginTransaction();
                $this->info("Successfully cataloged {$count} records...");
            }
        }

        DB::commit();
        fclose($file);

        $this->info("Import completed successfully! Total cities populated: {$count}");
        return Command::SUCCESS;
    }
}