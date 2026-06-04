<?php

namespace App\Http\Controllers;

use App\Models\AirQualityRecord;
use Illuminate\Http\Request;

class AqiController extends Controller
{
    /**
     * Display the main map dashboard view page layout framework.
     */
    public function index()
    {
        return view('map');
    }

    /**
     * Fetch point dataset records filtered exclusively by active categories.
     */
    public function getPoints(Request $request)
    {
        // Dictionary mapping frontend URL parameters to exact database strings
        $categoryMap = [
            'Good'          => 'Good',
            'Moderate'      => 'Moderate',
            'Sensitive'     => 'Unhealthy for Sensitive Groups',
            'Unhealthy'     => 'Unhealthy',
            'VeryUnhealthy' => 'Very Unhealthy',
            'Hazardous'     => 'Hazardous'
        ];

        $query = AirQualityRecord::query();
        $categoriesParam = $request->query('categories', 'all');

        // Apply exclusive filtering constraints if it isn't set to default "all"
        if ($categoriesParam !== 'all' && !empty($categoriesParam)) {
            $selectedKeys = explode(',', $categoriesParam);
            $dbCategories = [];

            foreach ($selectedKeys as $key) {
                if (isset($categoryMap[$key])) {
                    $dbCategories[] = $categoryMap[$key];
                }
            }

            if (!empty($dbCategories)) {
                $query->whereIn('aqi_category', $dbCategories);
            } else {
                return response()->json([]); // Protection fallback if junk input is provided
            }
        }

        // Fetch everything necessary to generate the map elements and interactive detail popups
        $points = $query->get([
            'id', 
            'country', 
            'city', 
            'aqi_value', 
            'aqi_category', 
            'co_aqi_value', 
            'ozone_aqi_value', 
            'no2_aqi_value', 
            'pm25_aqi_value', 
            'lat', 
            'lng'
        ]);

        return response()->json($points);
    }
}