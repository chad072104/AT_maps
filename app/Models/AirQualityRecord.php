<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AirQualityRecord extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'country',
        'city',
        'aqi_value',
        'aqi_category',
        'co_aqi_value',
        'co_aqi_category',
        'ozone_aqi_value',
        'ozone_aqi_category',
        'no2_aqi_value',
        'no2_aqi_category',
        'pm25_aqi_value',
        'pm25_aqi_category',
        'lat',
        'lng'
    ];
}