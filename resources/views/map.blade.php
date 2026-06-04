<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Air Quality Spot Map - Global AQI Visualizer</title>
    
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

    <style>
        #map { height: calc(100vh - 4rem); width: 100%; }
        .aqi-dot {
            border-radius: 50%;
            border: 1.5px solid #ffffff;
            box-shadow: 0 0 4px rgba(0,0,0,0.5);
            transition: transform 0.15s ease-in-out;
        }
        .aqi-dot:hover {
            transform: scale(1.3);
            z-index: 99999 !important;
        }
        /* Custom styling override to clear standard Leaflet popup margins */
        .leaflet-popup-content { margin: 12px !important; }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 flex flex-col h-screen overflow-hidden">

    <header class="h-16 bg-gray-800 border-b border-gray-700 flex items-center justify-between px-6 z-50 shadow-md">
        <div class="flex items-center space-x-3">
            <span class="text-2xl">🌍</span>
            <div>
                <h1 class="text-lg font-bold text-white tracking-wide">Air Quality Spot Map</h1>
                <p class="text-xs text-gray-400">Responsive Location Intelligence Dashboard</p>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 bg-gray-950 p-1.5 rounded-xl border border-gray-700">
            <button id="btn-all" onclick="filterExclusive('all', this)" class="filter-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-blue-600 text-white cursor-pointer transition whitespace-nowrap">
                ✨ Show All
            </button>
            
            <div class="w-px h-5 bg-gray-700 mx-1"></div>
            
            <button onclick="filterExclusive('Good', this)" class="filter-btn px-2.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 cursor-pointer transition whitespace-nowrap">
                🟢 Good
            </button>
            <button onclick="filterExclusive('Moderate', this)" class="filter-btn px-2.5 py-1.5 rounded-lg text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 cursor-pointer transition whitespace-nowrap">
                🟡 Moderate
            </button>
            <button onclick="filterExclusive('Sensitive', this)" class="filter-btn px-2.5 py-1.5 rounded-lg text-xs font-bold bg-orange-400/20 text-orange-300 border border-orange-400/40 cursor-pointer transition whitespace-nowrap">
                🟠 Sensitive Groups
            </button>
            <button onclick="filterExclusive('Unhealthy', this)" class="filter-btn px-2.5 py-1.5 rounded-lg text-xs font-bold bg-rose-500/20 text-rose-400 border border-rose-500/40 cursor-pointer transition whitespace-nowrap">
                🔴 Unhealthy
            </button>
            <button onclick="filterExclusive('VeryUnhealthy', this)" class="filter-btn px-2.5 py-1.5 rounded-lg text-xs font-bold bg-purple-500/20 text-purple-400 border border-purple-500/40 cursor-pointer transition whitespace-nowrap">
                🟣 Very Unhealthy
            </button>
            <button onclick="filterExclusive('Hazardous', this)" class="filter-btn px-2.5 py-1.5 rounded-lg text-xs font-bold bg-red-900/40 text-red-400 border border-red-900/60 cursor-pointer transition whitespace-nowrap">
                💀 Hazardous
            </button>
        </div>
    </header>

    <main class="flex-1 relative">
        <div id="map"></div>
        
        <div class="absolute bottom-6 right-6 bg-gray-800/95 backdrop-blur-sm border border-gray-700 p-4 rounded-xl shadow-2xl z-[1000] w-64">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">AQI Standards Legend</h4>
            <div class="space-y-1.5 text-xs text-gray-200">
                <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-[#10B981] mr-2 block"></span> Good (0 - 50)</div>
                <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-[#F59E0B] mr-2 block"></span> Moderate (51 - 100)</div>
                <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-[#F97316] mr-2 block"></span> Sensitive Groups (101 - 150)</div>
                <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-[#EF4444] mr-2 block"></span> Unhealthy (151 - 200)</div>
                <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-[#8B5CF6] mr-2 block"></span> Very Unhealthy (201 - 300)</div>
                <div class="flex items-center"><span class="w-3 h-3 rounded-full bg-[#7F1D1D] mr-2 block"></span> Hazardous (301+)</div>
            </div>
            <div class="mt-3 pt-3 border-t border-gray-700 text-xs text-gray-400">
                Active Map Locations: <span id="visible-count" class="text-emerald-400 font-bold">0</span>
            </div>
        </div>
    </main>

    <script>
        // Set up base dark theme global mapping matrix coordinates
        const map = L.map('map', { center: [22.0, 12.0], zoom: 3, minZoom: 2, maxZoom: 16 });
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { attribution: '&copy; CARTO' }).addTo(map);

        let currentTargetCategory = 'all';

        // Advanced custom cluster configurations to align cluster color palette to your selections
        let markerClusterGroup = L.markerClusterGroup({ 
            showCoverageOnHover: false, 
            maxClusterRadius: 48,
            spiderfyOnMaxZoom: true,
            iconCreateFunction: function(cluster) {
                const childMarkers = cluster.getAllChildMarkers();
                let ringColor = '#3B82F6'; // Fallback base blue accent code if "all" is active

                // Detect color identity properties from localized marker items 
                if (childMarkers.length > 0 && childMarkers[0].options.aqiColor) {
                    ringColor = childMarkers[0].options.aqiColor;
                }

                const count = cluster.getChildCount();
                const displayCount = count >= 1000 ? (count / 1000).toFixed(1) + 'k' : count;

                return L.divIcon({
                    html: `<div style="background-color: ${ringColor}22; border: 3px solid ${ringColor}; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #ffffff; font-weight: 800; font-size: 11px; box-shadow: 0 0 12px rgba(0,0,0,0.6); backdrop-filter: blur(2px);">
                            ${displayCount}
                           </div>`,
                    className: 'custom-responsive-cluster',
                    iconSize: [44, 44]
                });
            }
        });
        map.addLayer(markerClusterGroup);

        // Core translation utility engine to process database categories into clean hex color mappings
        function getHexColor(category) {
            if (category === 'Good') return '#10B981';
            if (category === 'Moderate') return '#F59E0B';
            if (category === 'Unhealthy for Sensitive Groups') return '#F97316';
            if (category === 'Unhealthy') return '#EF4444';
            if (category === 'Very Unhealthy') return '#8B5CF6';
            return '#7F1D1D';
        }

        // Fetch streaming JSON coordinates from Laravel backend server via AJAX stream
        async function fetchAndRenderPoints() {
            document.getElementById('visible-count').innerText = "Refreshing Dataset...";
            try {
                // Incorporate live system timestamps to forcefully break any local cache strings 
                const response = await fetch(`/api/aqi-points?categories=${currentTargetCategory}&_=${new Date().getTime()}`);
                const points = await response.json();

                // Flush layers to clean the browser canvas before loading new data points
                markerClusterGroup.clearLayers();
                document.getElementById('visible-count').innerText = points.length.toLocaleString();

                points.forEach(point => {
                    if (!point.lat || !point.lng) return;
                    
                    const markerHex = getHexColor(point.aqi_category);
                    
                    const dotIcon = L.divIcon({
                        html: `<div class="aqi-dot" style="background-color: ${markerHex}; width: 11px; height: 11px;"></div>`,
                        iconSize: [11, 11], iconAnchor: [5, 5]
                    });

                    // Explicitly pass aqiColor attributes down so the parent cluster algorithms can see it
                    const marker = L.marker([point.lat, point.lng], { 
                        icon: dotIcon,
                        aqiColor: markerHex 
                    });
                    
                    // Comprehensive UI Popups Component Template Layout Matrix with Pollutant Metrics
                    const popupMarkup = `
                        <div class="text-gray-900 font-sans p-0.5 min-w-[240px]">
                            <h3 class="font-bold text-base text-gray-800 leading-tight">${point.city}</h3>
                            <p class="text-xs text-gray-400 font-medium mt-0.5">${point.country || 'Global Location'}</p>
                            
                            <div class="my-3 flex items-center justify-between bg-gray-50 p-2 rounded-xl border border-gray-200 shadow-sm">
                                <span class="text-xs font-bold text-gray-600">Overall AQI:</span>
                                <span class="text-xs px-2.5 py-1 rounded-lg font-black text-white shadow-sm" style="background-color: ${markerHex}">
                                    ${point.aqi_value} — ${point.aqi_category}
                                </span>
                            </div>
                            
                            <h4 class="text-[10px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Pollutant Breakdown (AQI Values)</h4>
                            <div class="grid grid-cols-2 gap-1.5 text-xs">
                                <div class="bg-gray-50/60 border border-gray-100 p-1.5 rounded-lg flex justify-between items-center">
                                    <span class="font-bold text-gray-400 text-[10px]">PM2.5</span>
                                    <span class="font-bold text-gray-800">${point.pm25_aqi_value ?? 'N/A'}</span>
                                </div>
                                <div class="bg-gray-50/60 border border-gray-100 p-1.5 rounded-lg flex justify-between items-center">
                                    <span class="font-bold text-gray-400 text-[10px]">Ozone</span>
                                    <span class="font-bold text-gray-800">${point.ozone_aqi_value ?? 'N/A'}</span>
                                </div>
                                <div class="bg-gray-50/60 border border-gray-100 p-1.5 rounded-lg flex justify-between items-center">
                                    <span class="font-bold text-gray-400 text-[10px]">CO</span>
                                    <span class="font-bold text-gray-800">${point.co_aqi_value ?? 'N/A'}</span>
                                </div>
                                <div class="bg-gray-50/60 border border-gray-100 p-1.5 rounded-lg flex justify-between items-center">
                                    <span class="font-bold text-gray-400 text-[10px]">NO₂</span>
                                    <span class="font-bold text-gray-800">${point.no2_aqi_value ?? 'N/A'}</span>
                                </div>
                            </div>
                        </div>
                    `;

                    marker.bindPopup(popupMarkup);
                    markerClusterGroup.addLayer(marker);
                });
            } catch (error) {
                console.error("Critical rendering pipeline issue:", error);
                document.getElementById('visible-count').innerText = "Loading failure";
            }
        }

        // Handle exclusive filtering interactions smoothly
        function filterExclusive(categoryLabel, clickedButton) {
            currentTargetCategory = categoryLabel;
            
            // Apply styling changes to buttons immediately on click
            document.querySelectorAll('.filter-btn').forEach(btn => {
                if (btn === clickedButton) {
                    btn.classList.remove('opacity-25');
                    if (categoryLabel === 'all') btn.classList.add('bg-blue-600', 'text-white');
                } else {
                    btn.classList.add('opacity-25');
                    if (btn.id === 'btn-all') btn.classList.remove('bg-blue-600', 'text-white');
                }
            });

            fetchAndRenderPoints();
        }

        window.addEventListener('DOMContentLoaded', fetchAndRenderPoints);
    </script>
</body>
</html>