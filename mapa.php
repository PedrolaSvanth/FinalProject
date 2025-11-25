<?php
include './config/conexao.php';

// Verifica se está logado
if (!isLoggedIn()) {
    redirect('index.html');
}

$user_name = $_SESSION['user_name'];
$user_endereco = $_SESSION['user_endereco'];
$user_cep = $_SESSION['user_cep'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa - Pedro Maps</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <style>
        :root {
            --primary: #000000;
            --secondary: #FFFFFF;
            --accent: #FF5E5B;
            --shadow: 4px 4px 0px var(--primary);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Courier New', monospace;
        }
        
        body {
            overflow: hidden;
        }
        
        .header {
            background-color: var(--primary);
            color: var(--secondary);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid var(--primary);
        }
        
        .header h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-name {
            font-size: 14px;
        }
        
        .btn-logout {
            background: var(--accent);
            border: 2px solid var(--secondary);
            color: var(--secondary);
            padding: 8px 16px;
            border-radius: 0;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-logout:hover {
            box-shadow: 2px 2px 0px var(--secondary);
            transform: translate(-1px, -1px);
        }
        
        .search-panel {
            position: absolute;
            top: 80px;
            left: 20px;
            background: var(--secondary);
            padding: 20px;
            border: 2px solid var(--primary);
            box-shadow: var(--shadow);
            z-index: 1000;
            width: 350px;
        }
        
        .search-panel h3 {
            margin-bottom: 15px;
            color: var(--primary);
            font-size: 18px;
        }
        
        .search-group {
            margin-bottom: 15px;
        }
        
        .search-group label {
            display: block;
            margin-bottom: 5px;
            color: var(--primary);
            font-size: 13px;
            font-weight: bold;
        }
        
        .search-group input,
        .search-panel select {
            width: 100%;
            padding: 10px;
            border: 2px solid var(--primary);
            background: var(--secondary);
            font-size: 14px;
            font-family: 'Courier New', monospace;
        }
        
        .search-group input:focus,
        .search-panel select:focus {
            outline: none;
            box-shadow: 2px 2px 0px var(--primary);
        }
        
        .btn-search, .btn-reset {
            width: 100%;
            padding: 10px;
            border: 2px solid var(--primary);
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 10px;
            font-family: 'Courier New', monospace;
            transition: all 0.3s;
        }
        
        .btn-search {
            background: var(--accent);
            color: var(--secondary);
        }
        
        .btn-reset {
            background: var(--secondary);
            color: var(--primary);
        }
        
        .btn-search:hover, .btn-reset:hover {
            box-shadow: 2px 2px 0px var(--primary);
            transform: translate(-1px, -1px);
        }
        
        #map {
            height: calc(100vh - 70px);
            width: 100%;
            border-top: 3px solid var(--primary);
        }
        
        .loading {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--secondary);
            padding: 20px 40px;
            border: 2px solid var(--primary);
            box-shadow: var(--shadow);
            z-index: 2000;
            display: none;
        }
        
        .loading.active {
            display: block;
        }
        
        .spinner {
            border: 3px solid var(--secondary);
            border-top: 3px solid var(--primary);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .info-panel {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background: var(--secondary);
            padding: 15px;
            border: 2px solid var(--primary);
            box-shadow: var(--shadow);
            z-index: 1000;
            max-width: 300px;
        }
        
        .info-panel h4 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .info-panel p {
            color: var(--primary);
            font-size: 13px;
            margin: 5px 0;
        }

        .leaflet-popup-content-wrapper {
            border: 2px solid var(--primary);
            border-radius: 0;
            font-family: 'Courier New', monospace;
        }

        .leaflet-popup-tip {
            border: 2px solid var(--primary);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📍 Pedro Maps</h1>
        <div class="user-info">
            <span class="user-name">Olá, <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
            <a href="controllers/logout.php" class="btn-logout">Sair</a>
        </div>
    </div>
    
    <div class="search-panel">
        <h3>Buscar Locais</h3>
        
        <div class="search-group">
            <label>Tipo de Local</label>
            <select id="placeType">
                <option value="pharmacy">🏥 Farmácias</option>
                <option value="hospital">🏨 Hospitais</option>
                <option value="restaurant">🍴 Restaurantes</option>
                <option value="cafe">☕ Cafés</option>
                <option value="bank">🏦 Bancos</option>
                <option value="atm">💳 Caixas Eletrônicos</option>
                <option value="fuel">⛽ Postos de Combustível</option>
                <option value="supermarket">🛒 Supermercados</option>
                <option value="school">🎓 Escolas</option>
                <option value="police">👮 Delegacias</option>
                <option value="fire_station">🚒 Bombeiros</option>
                <option value="park">🌳 Parques</option>
                <option value="hotel">🏨 Hotéis</option>
                <option value="bus_station">🚌 Pontos de Ônibus</option>
                <option value="custom">🔍 Busca Personalizada (nome)</option>
            </select>
        </div>

        <div class="search-group" id="customSearchGroup" style="display: none;">
            <label>Nome da Localização</label>
            <input type="text" id="searchName" placeholder="Digite o nome...">
        </div>
        
        <button class="btn-search" onclick="searchPlaces()">🔍 Buscar</button>
        <button class="btn-reset" onclick="resetMap()">📍 Voltar para Meu Local</button>
    </div>
    
    <div class="info-panel">
        <h4>Sua Localização</h4>
        <p><strong>Endereço:</strong> <?php echo htmlspecialchars($user_endereco); ?></p>
        <p><strong>CEP:</strong> <?php echo htmlspecialchars($user_cep); ?></p>
    </div>
    
    <div class="loading" id="loading">
        <div class="spinner"></div>
        <p style="color: var(--primary); font-weight: bold;">Carregando...</p>
    </div>
    
    <div id="map"></div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script>
        let map;
        let userMarker;
        let placeMarkers = [];
        let userLocation = null;
        
        const userAddress = <?php echo json_encode($user_endereco); ?>;
        const userCep = <?php echo json_encode($user_cep); ?>;
        
        const userIcon = L.icon({
            iconUrl: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIzMiIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDMyIDQwIj48cGF0aCBmaWxsPSIjMDAwMDAwIiBkPSJNMTYgMEMxMC40OCAwIDYgNC40OCA2IDEwYzAgNy41IDEwIDE4IDEwIDE4czEwLTEwLjUgMTAtMThjMC01LjUyLTQuNDgtMTAtMTAtMTB6bTAgMTRjLTIuMjEgMC00LTEuNzktNC00czEuNzktNCA0LTQgNCAxLjc5IDQgNC0xLjc5IDQtNCA0eiIvPjwvc3ZnPg==',
            iconSize: [32, 40],
            iconAnchor: [16, 40],
            popupAnchor: [0, -40]
        });
        
        // ÍCONE DOS LOCAIS (farmácias, escolas, etc.)
        const placeSvg = `
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="40" viewBox="0 0 32 40">
            <path fill="#FF5E5B" d="M16 0C10.5 0 6 4.5 6 10c0 7.5 10 18 10 18s10-10.5 10-18C26 4.5 21.5 0 16 0z"/>
            <circle cx="16" cy="10" r="4" fill="#ffffff"/>
            </svg>
        `;

        const placeIcon = L.icon({
            iconUrl: 'data:image/svg+xml;base64,' + btoa(placeSvg),
            iconSize: [32, 40],
            iconAnchor: [16, 40],
            popupAnchor: [0, -40]
        });

        // Mostrar/ocultar campo de busca personalizada
        document.getElementById('placeType')?.addEventListener('change', function(e) {
            const customGroup = document.getElementById('customSearchGroup');
            if (e.target.value === 'custom') {
                customGroup.style.display = 'block';
            } else {
                customGroup.style.display = 'none';
            }
        });
        
        function initMap() {
            map = L.map('map').setView([-15.7801, -47.9292], 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);
            
            geocodeUserAddress();
        }
        
        async function geocodeUserAddress() {
            showLoading(true);
            
            try {
                const query = encodeURIComponent(userAddress + ' ' + userCep + ' Brasil');
                const response = await fetch(`proxy.php?type=geocode&query=${query}`);
                const data = await response.json();
                
                if (data && data.length > 0) {
                    userLocation = {
                        lat: parseFloat(data[0].lat),
                        lon: parseFloat(data[0].lon)
                    };
                    
                    map.setView([userLocation.lat, userLocation.lon], 15);
                    
                    userMarker = L.marker([userLocation.lat, userLocation.lon], {icon: userIcon})
                        .addTo(map)
                        .bindPopup('<b>Você está aqui</b><br>' + userAddress);
                    
                    searchNearbyPlaces(userLocation.lat, userLocation.lon, 'pharmacy');
                } else {
                    alert('❌ Não foi possível localizar seu endereço.');
                    showLoading(false);
                }
            } catch (error) {
                console.error('Erro ao geocodificar:', error);
                alert('❌ Erro ao buscar localização.');
                showLoading(false);
            }
        }
        
        async function searchNearbyPlaces(lat, lon, placeType = 'pharmacy', radius = 2000) {
            showLoading(true);
            clearPlaceMarkers();
            
            try {
                const response = await fetch(`proxy.php?type=overpass&lat=${lat}&lon=${lon}&radius=${radius}&placeType=${placeType}`);
                const data = await response.json();
                
                if (data.elements && data.elements.length > 0) {
                    data.elements.forEach(element => {
                        if (element.lat && element.lon) {
                            const name = element.tags?.name || getPlaceTypeName(placeType);
                            const address = element.tags?.['addr:street'] || '';
                            const number = element.tags?.['addr:housenumber'] || '';
                            const phone = element.tags?.phone || 'Não informado';
                            const website = element.tags?.website || '';
                            
                            const fullAddress = address && number ? `${address}, ${number}` : address || 'Endereço não disponível';
                            
                            let popupContent = `<b>${name}</b><br>${fullAddress}<br>📞 ${phone}`;
                            if (website) {
                                popupContent += `<br>🌐 <a href="${website}" target="_blank">Website</a>`;
                            }
                            
                            const marker = L.marker([element.lat, element.lon], {icon: placeIcon})
                                .addTo(map)
                                .bindPopup(popupContent);
                            
                            placeMarkers.push(marker);
                        }
                    });
                    
                    console.log(`${placeMarkers.length} locais encontrados`);
                    if (placeMarkers.length === 0) {
                        alert('❌ Nenhum local encontrado nesta região.');
                    }
                } else {
                    alert('❌ Nenhum local encontrado nesta região.');
                }
            } catch (error) {
                console.error('Erro ao buscar locais:', error);
                alert('❌ Erro ao buscar locais.');
            }
            
            showLoading(false);
        }
        
        function getPlaceTypeName(type) {
            const names = {
                'pharmacy': 'Farmácia',
                'hospital': 'Hospital',
                'restaurant': 'Restaurante',
                'cafe': 'Café',
                'bank': 'Banco',
                'atm': 'Caixa Eletrônico',
                'fuel': 'Posto de Combustível',
                'supermarket': 'Supermercado',
                'school': 'Escola',
                'police': 'Delegacia',
                'fire_station': 'Bombeiros',
                'park': 'Parque',
                'hotel': 'Hotel',
                'bus_station': 'Ponto de Ônibus'
            };
            return names[type] || 'Local';
        }
        
        async function searchPlaces() {
            const placeType = document.getElementById('placeType').value;
            const name = document.getElementById('searchName').value.trim();
            
            // Se for busca personalizada por nome
            if (placeType === 'custom') {
                if (!name) {
                    alert('⚠️ Para busca personalizada, preencha o nome da localização.');
                    return;
                }

                showLoading(true);
                try {
                    const query = encodeURIComponent(name + ' Brasil');
                    const response = await fetch(`proxy.php?type=geocode&query=${query}`);
                    const data = await response.json();

                    if (data && data.length > 0) {
                        const lat = parseFloat(data[0].lat);
                        const lon = parseFloat(data[0].lon);

                        map.setView([lat, lon], 15);
                        clearPlaceMarkers();

                        // Opcional: mostrar um marcador no ponto personalizado
                        const marker = L.marker([lat, lon], {icon: placeIcon})
                            .addTo(map)
                            .bindPopup(`<b>${name}</b>`);
                        placeMarkers.push(marker);
                    } else {
                        alert('❌ Localização não encontrada.');
                    }
                } catch (error) {
                    console.error('Erro na busca personalizada:', error);
                    alert('❌ Erro ao buscar localização.');
                }
                showLoading(false);
                return;
            }

            // Demais tipos: sempre usar localização do usuário
            if (userLocation) {
                searchNearbyPlaces(userLocation.lat, userLocation.lon, placeType);
            } else {
                alert('⚠️ Localização do usuário não disponível.');
            }
        }
        
        function resetMap() {
            if (userLocation) {
                // Volta para o ponto do usuário
                map.setView([userLocation.lat, userLocation.lon], 15);

                // Garante que o marcador do usuário esteja visível novamente
                if (userMarker) {
                    userMarker.setLatLng([userLocation.lat, userLocation.lon]);
                    userMarker.addTo(map);
                }

                // Limpa os marcadores de lugares
                clearPlaceMarkers();

                // Recarrega os locais próximos do tipo atual selecionado
                const placeType = document.getElementById('placeType').value;
                if (placeType !== 'custom') {
                    searchNearbyPlaces(userLocation.lat, userLocation.lon, placeType);
                }

                // Limpa apenas o campo de nome
                const nameInput = document.getElementById('searchName');
                if (nameInput) nameInput.value = '';
            }
        }

        function clearPlaceMarkers() {
            placeMarkers.forEach(marker => map.removeLayer(marker));
            placeMarkers = [];
        }
        
        function showLoading(show) {
            const loading = document.getElementById('loading');
            if (show) {
                loading.classList.add('active');
            } else {
                loading.classList.remove('active');
            }
        }
        
        // ENTER para disparar busca no campo de nome
        document.querySelectorAll('.search-group input').forEach(input => {
            input.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchPlaces();
                }
            });
        });
        
        window.onload = initMap;
    </script>
</body>
</html>
