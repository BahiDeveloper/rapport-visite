<?php
class YandexGeocoder {
    private $apiKey;
    private $translationDictionary;
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
        $this->translationDictionary = [
            // Traductions générales
            'Respublika' => 'République',
            'oblast' => 'Région',
            'rayon' => 'Arrondissement',
            'gorod' => 'Ville',
            'ulitsa' => 'Rue',
            'prospekt' => 'Avenue',
            
            // Traductions spécifiques à la Côte d'Ivoire
            'Côte d\'Ivoire' => 'Côte d\'Ivoire',
            'Abidjan' => 'Abidjan',
            'Yamoussoukro' => 'Yamoussoukro',
            'Bouaké' => 'Bouaké',
            'San-Pedro' => 'San-Pedro',
            'Korhogo' => 'Korhogo',
            'Daloa' => 'Daloa',
            'Man' => 'Man',
            'Gagnoa' => 'Gagnoa'
        ];
    }
    
    public function searchLocations($query) {
        // Ajouter un biais géographique pour la Côte d'Ivoire
        $url = "https://geocode-maps.yandex.ru/1.x/" . 
               "?apikey=" . urlencode($this->apiKey) . 
               "&geocode=" . urlencode($query) . 
               "&format=json&results=10" .
               "&ll=5.5,7.5&spn=15,15"; // Coordonnées centrées sur la Côte d'Ivoire
        
        // Utilisation de cURL pour plus de flexibilité
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            throw new Exception('Erreur de requête cURL : ' . curl_error($ch));
        }
        
        curl_close($ch);
        
        $data = json_decode($response, true);
        
        $locations = [];
        $geoObjects = $data['response']['GeoObjectCollection']['featureMember'];
        
        foreach ($geoObjects as $geoObject) {
            $geoData = $geoObject['GeoObject'];
            
            // Extraire les coordonnées
            list($longitude, $latitude) = explode(' ', $geoData['Point']['pos']);
            
            // Traduire le texte de localisation
            $originalText = $geoData['metaDataProperty']['GeocoderMetaData']['text'];
            $translatedText = $this->translateLocationText($originalText);
            
            $locations[] = [
                'id' => md5($originalText),
                'text' => $translatedText,
                'coords' => [floatval($longitude), floatval($latitude)]
            ];
        }
        
        return $locations;
    }
    
    private function translateLocationText($text) {
        // Remplacer les termes russes par leurs équivalents français
        foreach ($this->translationDictionary as $russian => $french) {
            $text = str_ireplace($russian, $french, $text);
        }
        
        // Quelques nettoyages supplémentaires
        $text = preg_replace('/[,\s]+/', ' ', $text);
        $text = trim($text);
        
        return $text;
    }
    
    public function calculateDistance($coords1, $coords2) {
        // Calcul de la distance avec la formule de Haversine
        $earthRadius = 6371; // Rayon de la Terre en kilomètres
        
        $lat1 = deg2rad($coords1[1]);
        $lon1 = deg2rad($coords1[0]);
        $lat2 = deg2rad($coords2[1]);
        $lon2 = deg2rad($coords2[0]);
        
        $dlat = $lat2 - $lat1;
        $dlon = $lon2 - $lon1;
        
        $a = sin($dlat/2) * sin($dlat/2) + 
             cos($lat1) * cos($lat2) * 
             sin($dlon/2) * sin($dlon/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        $distance = $earthRadius * $c;
        
        return [
            'distance' => round($distance, 2),
            'flight_time' => round($distance / 800, 2),
            'road_time' => round($distance / 80, 2)
        ];
    }
}

// Configuration - Votre clé API Yandex
$apiKey = 'f9ac536e-c7d4-4eef-bcd3-fcbfc53f35a5';
$geocoder = new YandexGeocoder($apiKey);

// Gestion des requêtes
header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_REQUEST['action'] ?? '';
        
        switch ($action) {
            case 'search':
                $query = $_REQUEST['query'] ?? '';
                $results = $geocoder->searchLocations($query);
                echo json_encode([
                    'status' => 'succès',
                    'locations' => $results
                ]);
                break;
            
            case 'calculate_distance':
                $coords1 = json_decode($_REQUEST['coords1'], true);
                $coords2 = json_decode($_REQUEST['coords2'], true);
                
                $distanceInfo = $geocoder->calculateDistance($coords1, $coords2);
                
                echo json_encode([
                    'status' => 'succès',
                    'distance' => $distanceInfo['distance'],
                    'flight_time' => $distanceInfo['flight_time'],
                    'road_time' => $distanceInfo['road_time']
                ]);
                break;
            
            default:
                throw new Exception('Action non reconnue');
        }
    }
} catch (Exception $e) {
    echo json_encode([
        'status' => 'erreur',
        'message' => $e->getMessage()
    ]);
}
exit;
?>