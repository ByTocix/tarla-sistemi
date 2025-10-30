<?php
// cron/weather_cron.php
require_once '../config.php';

$weatherBot = new WeatherBot($pdo);
$locations = ['Sütlüce', 'Pınarhisar', 'Kırklareli'];

foreach ($locations as $location) {
    $weatherBot->fetchWeatherData($location);
    sleep(2); // Rate limiting
}

// Log
file_put_contents('../data/cron_log.txt', date('Y-m-d H:i:s') . " - Weather data updated\n", FILE_APPEND);
?>