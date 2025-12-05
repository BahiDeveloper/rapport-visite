<?php
function testYandexGeocoder() {
    $apiKey = 'f9ac536e-c7d4-4eef-bcd3-fcbfc53f35a5';
    $address = urlencode('Paris, France'); // Adresse à géocoder
    
    $url = "https://geocode-maps.yandex.ru/1.x/" . 
           "?apikey=" . $apiKey . 
           "&geocode=" . $address . 
           "&format=json";
    
    try {
        $response = file_get_contents($url);
        
        if ($response === false) {
            throw new Exception('Impossible de récupérer les données');
        }
        
        $data = json_decode($response, true);
        
        // Vérifier et extraire les coordonnées
        $point = $data['response']['GeoObjectCollection']['featureMember'][0]['GeoObject']['Point']['pos'];
        list($longitude, $latitude) = explode(' ', $point);
        
        echo "Coordonnées: Longitude = $longitude, Latitude = $latitude\n";
        print_r($data);
    } catch (Exception $e) {
        echo "Erreur : " . $e->getMessage();
    }
}

// Appeler la fonction de test
testYandexGeocoder();