<?php
// OpenWeather 5-day / 3-hour forecast integration (cURL). Never fabricates data.
function weather_forecast($lat, $lng, $date) {
    if (OPENWEATHER_API_KEY === '') return array('status' => 'not_configured', 'message' => 'Weather service is not configured. The administrator must add an OpenWeather API key in app/config/local.php.');
    if ($lat === null || $lng === null) return array('status' => 'no_location', 'message' => 'This banquet has no map coordinates, so a forecast cannot be requested.');
    if (!v_date($date)) return array('status' => 'bad_date', 'message' => 'Please choose a valid date.');
    $days = (strtotime($date) - strtotime(date('Y-m-d'))) / 86400;
    if ($days < 0) return array('status' => 'past', 'message' => 'That date is in the past.');
    if ($days > 5) return array('status' => 'too_far', 'message' => 'Reliable forecasts are not yet available for ' . $date . '. The weather service only forecasts about 5 days ahead; please check again closer to the event.');
    $cache = STORAGE_PATH . '/cache/wx_' . md5($lat . ',' . $lng) . '.json'; $data = null; $fetched = 0;
    if (is_file($cache) && time() - filemtime($cache) < 1800) { $data = json_decode(file_get_contents($cache), true); $fetched = filemtime($cache); }
    if (!$data) {
        if (!function_exists('curl_init')) return array('status' => 'error', 'message' => 'PHP cURL extension is not enabled.');
        $ch = curl_init('https://api.openweathermap.org/data/2.5/forecast?units=metric&lat=' . urlencode($lat) . '&lon=' . urlencode($lng) . '&appid=' . urlencode(OPENWEATHER_API_KEY));
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => true));
        $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        $data = $body ? json_decode($body, true) : null;
        if ($code !== 200 || !is_array($data) || empty($data['list'])) return array('status' => 'error', 'message' => 'The weather service is currently unavailable' . ($code === 401 ? ' (API key rejected)' : '') . '. Please try again later; no forecast is shown.');
        @file_put_contents($cache, $body); $fetched = time();
    }
    $tz = isset($data["city"]["timezone"]) ? (int)$data["city"]["timezone"] : 0; $desc = array(); $t = array(); $p = array(); $w = array(); $c = array();
    foreach ($data['list'] as $it) {
        if (gmdate('Y-m-d', $it['dt'] + $tz) !== $date) continue;
        $t[] = $it['main']['temp']; $p[] = isset($it['pop']) ? $it['pop'] * 100 : 0; $w[] = isset($it['wind']['speed']) ? $it['wind']['speed'] : 0;
        $k = $it['weather'][0]['main']; $c[$k] = isset($c[$k]) ? $c[$k] + 1 : 1;
        $desc[$k] = ucfirst($it['weather'][0]['description']);
    }
    if (!$t) return array('status' => 'too_far', 'message' => 'The forecast does not yet include ' . $date . '. Please check again closer to the event.');
    arsort($c); $main = key($c);
    $r = array('status' => 'ok', 'date' => $date, 'temp_min' => round(min($t), 1), 'temp_max' => round(max($t), 1), 'temp_avg' => round(array_sum($t) / count($t), 1), 'pop' => round(max($p)), 'wind' => round(max($w), 1), 'main' => $main, 'conditions' => $desc[$main], 'mains' => array_keys($c), 'updated' => date('Y-m-d H:i', $fetched), 'slots' => count($t));
    return $r + weather_risk($r);
}
// Documented rule set (also in README):
//  HIGH: rain probability >= 60% OR wind >= 10.8 m/s OR max temp >= 40C OR thunderstorm forecast
//  MODERATE: rain probability >= 30% OR wind >= 8 m/s OR max temp >= 35C OR min temp <= 5C
//  LOW: otherwise
function weather_risk($w) {
    $high = array(); $mod = array(); $tips = array();
    if ($w['pop'] >= 60) $high[] = 'Rain probability ' . $w['pop'] . '%'; elseif ($w['pop'] >= 30) $mod[] = 'Rain probability ' . $w['pop'] . '%';
    if ($w['wind'] >= 10.8) $high[] = 'Strong wind ' . $w['wind'] . ' m/s'; elseif ($w['wind'] >= 8) $mod[] = 'Wind ' . $w['wind'] . ' m/s';
    if ($w['temp_max'] >= 40) $high[] = 'Very high temperature ' . $w['temp_max'] . '°C'; elseif ($w['temp_max'] >= 35) $mod[] = 'High temperature ' . $w['temp_max'] . '°C';
    if ($w['temp_min'] <= 5) $mod[] = 'Low temperature ' . $w['temp_min'] . '°C';
    if (in_array('Thunderstorm', $w['mains'])) $high[] = 'Thunderstorm forecast';
    $level = $high ? 'High' : ($mod ? 'Moderate' : 'Low');
    if ($w['pop'] >= 30 || in_array('Rain', $w['mains']) || in_array('Thunderstorm', $w['mains'])) $tips[] = 'Rain is forecast: consider an indoor arrangement or a backup tent.';
    if ($w['wind'] >= 8) $tips[] = 'Strong wind: review outdoor stage and decoration arrangements.';
    if ($w['temp_max'] >= 35) $tips[] = 'High temperature: consider cooling and ventilation facilities.';
    if ($w['temp_min'] <= 5) $tips[] = 'Cold weather: consider heating for guests, especially for outdoor areas.';
    if (!$tips) $tips[] = 'No weather-related action is suggested by the current forecast.';
    return array('risk' => $level, 'reasons' => array_merge($high, $mod), 'tips' => $tips);
}
function render_weather($w, $banquet_name = '') {
    if ($w['status'] !== 'ok') return '<div class="alert alert-warning mb-0"><i class="bi bi-cloud-slash"></i> ' . e($w['message']) . '</div>';
    $cls = 'risk-' . strtolower($w['risk']);
    $h = '<div class="weather-card mb-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3"><div><div class="opacity-75">' . e($banquet_name) . ' · ' . e($w['date']) . '</div><div class="display-4 font-serif text-white">' . e($w['temp_avg']) . '°C</div><div>' . e($w['conditions']) . '</div></div>'
        . '<div class="small"><div><i class="bi bi-thermometer-half"></i> Min ' . e($w['temp_min']) . '°C / Max ' . e($w['temp_max']) . '°C</div><div><i class="bi bi-droplet"></i> Rain probability (max): ' . e($w['pop']) . '%</div><div><i class="bi bi-wind"></i> Wind (max): ' . e($w['wind']) . ' m/s</div>'
        . '<div class="opacity-75 mt-1">Forecast date: ' . e($w['date']) . ' · Last updated: ' . e($w['updated']) . '</div></div></div></div>';
    $h .= '<div class="p-3 rounded-3 ' . $cls . ' mb-2"><strong>' . e($w['risk']) . ' Risk</strong>' . ($w['reasons'] ? ' — ' . e(implode('; ', $w['reasons'])) : ' — no adverse conditions forecast') . '</div><ul class="mb-1">';
    foreach ($w['tips'] as $t) $h .= '<li>' . e($t) . '</li>';
    return $h . '</ul><div class="small text-muted">Source: OpenWeather 3-hourly forecast, summarised for the day. Risk rules are documented in the README.</div>';
}
