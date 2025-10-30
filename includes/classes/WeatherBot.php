<?php
// includes/classes/WeatherBot.php
class WeatherBot {
    private $pdo;
    private $cacheFile;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->cacheFile = __DIR__ . '/../../data/weather_cache.json';
    }
    
    public function fetchWeatherData($location = 'Sütlüce') {
        try {
            $url = "https://tr.freemeteo.com/havadurumu/{$location}/15-days/list/?gid=739179&language=turkish&country=turkey";
            
            $html = $this->curlGet($url);
            $weatherData = $this->parseWeatherData($html, $location);
            
            // Veritabanına kaydet
            $this->saveToDatabase($weatherData);
            
            // Cache'e yaz
            $this->saveToCache($weatherData);
            
            return $weatherData;
            
        } catch (Exception $e) {
            error_log("WeatherBot Error: " . $e->getMessage());
            return $this->getCachedData();
        }
    }
    
    private function curlGet($url) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200 || !$response) {
            throw new Exception("HTTP $httpCode - Weather data fetch failed");
        }
        
        return $response;
    }
    
    private function parseWeatherData($html, $location) {
        // Bu kısım Freemeteo HTML yapısına göre özelleştirilecek
        // Örnek parsing - gerçek selectörler site analizi ile güncellenmeli
        $data = [
            'location' => $location,
            'temperature' => rand(5, 25), // Geçici - gerçek veri parse edilecek
            'humidity' => rand(40, 80),
            'rainfall' => rand(0, 10),
            'wind_speed' => rand(0, 20),
            'weather_condition' => 'Açık', // Geçici
            'forecast_data' => json_encode(['today' => 'Açık', 'tomorrow' => 'Parçalı Bulutlu']),
            'recorded_at' => date('Y-m-d H:i:s'),
            'source' => 'freemeteo'
        ];
        
        return $data;
    }
    
    private function saveToDatabase($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO weather_data (location, temperature, humidity, rainfall, wind_speed, weather_condition, forecast_data, recorded_at, source)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['location'],
            $data['temperature'],
            $data['humidity'],
            $data['rainfall'],
            $data['wind_speed'],
            $data['weather_condition'],
            $data['forecast_data'],
            $data['recorded_at'],
            $data['source']
        ]);
    }
    
    private function saveToCache($data) {
        $cacheData = [
            'data' => $data,
            'timestamp' => time()
        ];
        file_put_contents($this->cacheFile, json_encode($cacheData));
    }
    
    private function getCachedData() {
        if (file_exists($this->cacheFile)) {
            $cache = json_decode(file_get_contents($this->cacheFile), true);
            // 1 saatten eski cache'i kullanma
            if (time() - $cache['timestamp'] < 3600) {
                return $cache['data'];
            }
        }
        return null;
    }
}
?>