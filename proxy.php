<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$type = $_GET['type'] ?? '';
$query = $_GET['query'] ?? '';

if (empty($type)) {
    echo json_encode(['error' => 'Tipo de requisição não especificado']);
    exit;
}

switch ($type) {
    case 'geocode':
        // Nominatim para geocodificação
        $url = "https://nominatim.openstreetmap.org/search?q=" . urlencode($query) . "&format=json&limit=1";
        break;
        
    case 'overpass':
        // Overpass API para buscar locais
        $lat = $_GET['lat'] ?? '';
        $lon = $_GET['lon'] ?? '';
        $radius = $_GET['radius'] ?? 2000;
        $placeType = $_GET['placeType'] ?? 'pharmacy';
        
        // Mapeia os tipos de locais para as tags do OpenStreetMap
        $amenityTypes = [
            'pharmacy' => 'pharmacy',
            'hospital' => 'hospital',
            'restaurant' => 'restaurant',
            'cafe' => 'cafe',
            'bank' => 'bank',
            'atm' => 'atm',
            'fuel' => 'fuel',
            'supermarket' => 'supermarket',
            'school' => 'school',
            'police' => 'police',
            'fire_station' => 'fire_station',
            'park' => 'park',
            'hotel' => 'hotel',
            'bus_station' => 'bus_station'
        ];
        
        $amenity = $amenityTypes[$placeType] ?? 'pharmacy';
        
        // Constrói a query do Overpass
        if ($amenity === 'park') {
            // Parques usam leisure=park ao invés de amenity
            $overpassQuery = "[out:json][timeout:25];(node[\"leisure\"=\"park\"](around:$radius,$lat,$lon);way[\"leisure\"=\"park\"](around:$radius,$lat,$lon);relation[\"leisure\"=\"park\"](around:$radius,$lat,$lon););out body;>;out skel qt;";
        } else {
            $overpassQuery = "[out:json][timeout:25];(node[\"amenity\"=\"$amenity\"](around:$radius,$lat,$lon);way[\"amenity\"=\"$amenity\"](around:$radius,$lat,$lon);relation[\"amenity\"=\"$amenity\"](around:$radius,$lat,$lon););out body;>;out skel qt;";
        }
        
        $url = "https://overpass-api.de/api/interpreter";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $overpassQuery);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
            'User-Agent: PedrosMaps/1.0'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            echo $response;
        } else {
            echo json_encode(['error' => 'Erro ao buscar locais', 'code' => $httpCode]);
        }
        exit;
        
    default:
        echo json_encode(['error' => 'Tipo de requisição inválido']);
        exit;
}

// Para geocode e outras requisições GET
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'User-Agent: PedrosMaps/1.0'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    echo $response;
} else {
    echo json_encode(['error' => 'Erro na requisição', 'code' => $httpCode]);
}
?>