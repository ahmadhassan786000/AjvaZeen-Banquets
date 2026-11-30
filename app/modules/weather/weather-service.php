<?php
/*
 * Weather service - OpenWeather 5-day / 3-hour forecast via PHP cURL.
 * The API key lives in app/config/local.php (never in public files).
 *
 * Documented risk rules (thresholds applied to the forecast entries that overlap the event window):
 *   HIGH     : rain probability >= 60%  OR  wind >= 10.8 m/s (about 39 km/h)  OR  max temperature >= 42 C  OR thunderstorm forecast
 *   MODERATE : rain probability >= 30%  OR  wind >= 7.9 m/s (about 28 km/h)   OR  max temperature >= 38 C  OR min temperature <= 5 C
 *   LOW      : none of the above
 * Nothing is invented: if a forecast is not available the result says so and no risk level is produced.
 */
function weather_risk_from(array $m) {
    $reasons = []; $level = 'low';
    $bump = function ($to) use (&$level) { $order = ['low' => 0, 'moderate' => 1, 'high' => 2]; if ($order[$to] > $order[$level]) $level = $to; };
    if ($m['pop_max'] >= 0.6) { $bump('high'); $reasons[] = 'Rain probability is ' . round($m['pop_max'] * 100) . '% (high-risk threshold: 60%).'; }
    elseif ($m['pop_max'] >= 0.3) { $bump('moderate'); $reasons[] = 'Rain probability is ' . round($m['pop_max'] * 100) . '% (moderate-risk threshold: 30%).'; }
    if ($m['wind_max'] >= 10.8) { $bump('high'); $reasons[] = 'Wind up to ' . round($m['wind_max'] * 3.6) . ' km/h (high-risk threshold: 39 km/h).'; }
    elseif ($m['wind_max'] >= 7.9) { $bump('moderate'); $reasons[] = 'Wind up to ' . round($m['wind_max'] * 3.6) . ' km/h (moderate-risk threshold: 28 km/h).'; }
    if ($m['temp_max'] >= 42) { $bump('high'); $reasons[] = 'Maximum temperature ' . round($m['temp_max']) . ' C (high-risk threshold: 42 C).'; }
    elseif ($m['temp_max'] >= 38) { $bump('moderate'); $reasons[] = 'Maximum temperature ' . round($m['temp_max']) . ' C (moderate-risk threshold: 38 C).'; }
    if ($m['temp_min'] <= 5) { $bump('moderate'); $reasons[] = 'Minimum temperature ' . round($m['temp_min']) . ' C (cold-risk threshold: 5 C).'; }
    if ($m['thunder']) { $bump('high'); $reasons[] = 'Thunderstorm is forecast.'; }
    if (!$reasons) $reasons[] = 'No rain, strong wind or extreme temperature thresholds are reached.';
    return ['level' => $level, 'reasons' => $reasons];
}

function weather_suggestions(array $m) {
    $s = [];
    if ($m['pop_max'] >= 0.3 || $m['thunder']) $s[] = 'Rain forecast: consider an indoor arrangement or a backup tent.';
    if ($m['wind_max'] >= 7.9) $s[] = 'Strong wind: review outdoor stage and decoration arrangements.';
    if ($m['temp_max'] >= 38) $s[] = 'High temperature: consider cooling and ventilation facilities.';
    if ($m['temp_min'] <= 5) $s[] = 'Cold weather: consider heaters for guests, especially for outdoor areas.';
    return $s;
}

/** @return array status: ok | no_key | too_far | past | unavailable */
function fetch_weather_forecast(array $banquet, $date, $start = '', $end = '') {
    $out = ['status' => 'unavailable', 'message' => '', 'location' => $banquet['name'] . ', ' . $banquet['city'], 'date' => $date];
    if (v_date($date) !== '') { $out['message'] = 'Choose a valid event date.'; return $out; }
    $days = (int)floor((strtotime($date) - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) { $out['status'] = 'past'; $out['message'] = 'This date is in the past.'; return $out; }
    if ($days > 4) {
        $out['status'] = 'too_far';
        $out['message'] = 'Reliable forecasts are only available for the next 5 days. Check again closer to ' . date('d M Y', strtotime($date)) . '.';
        return $out;
    }
    if (OPENWEATHER_API_KEY === '') {
        $out['status'] = 'no_key';
        $out['message'] = 'Weather forecasts are not configured yet. The administrator needs to add an OpenWeather API key in app/config/local.php.';
        return $out;
    }
    $q = ['units' => 'metric', 'appid' => OPENWEATHER_API_KEY];
    if ($banquet['latitude'] !== null && $banquet['longitude'] !== null) { $q['lat'] = $banquet['latitude']; $q['lon'] = $banquet['longitude']; }
    else { $q['q'] = $banquet['city'] . ',PK'; }
    $ch = curl_init('https://api.openweathermap.org/data/2.5/forecast?' . http_build_query($q));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_SSL_VERIFYPEER => true]);
    $body = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $code !== 200) {
        error_log("OpenWeather request failed: HTTP $code $err");
        $out['message'] = $code === 401 ? 'The weather service rejected the configured API key.' : 'The weather service is temporarily unavailable. Please try again later.';
        return $out;
    }
    $data = json_decode($body, true);
    if (empty($data['list'])) { $out['message'] = 'The weather service returned no forecast data.'; return $out; }
    $tz = (int)($data['city']['timezone'] ?? 0);
    $dayRows = []; $windowRows = [];
    $ws = ($start && v_time($start) === '') ? strtotime("$date $start") : null;
    $we = ($end && v_time($end) === '') ? strtotime("$date $end") : null;
    foreach ($data['list'] as $row) {
        $local = $row['dt'] + $tz;                      // shift to the city's local clock
        if (gmdate('Y-m-d', $local) !== $date) continue;
        $dayRows[] = $row;
        $slotStart = strtotime(gmdate('Y-m-d H:i:s', $local) . ' UTC') ; // same wall-clock in server tz comparison below
        $slotLocal = strtotime(gmdate('Y-m-d H:i:s', $local));
        if ($ws && $we && $slotLocal < $we && ($slotLocal + 10800) > $ws) $windowRows[] = $row;
    }
    if (!$dayRows) {
        $out['status'] = 'too_far';
        $out['message'] = 'No forecast entries exist yet for this date. Check again closer to the event.';
        return $out;
    }
    $rows = $windowRows ?: $dayRows;
    $m = ['temp_max' => -100, 'temp_min' => 100, 'pop_max' => 0, 'wind_max' => 0, 'thunder' => false];
    $conds = [];
    foreach ($rows as $r) {
        $m['temp_max'] = max($m['temp_max'], $r['main']['temp_max'] ?? $r['main']['temp']);
        $m['temp_min'] = min($m['temp_min'], $r['main']['temp_min'] ?? $r['main']['temp']);
        $m['pop_max'] = max($m['pop_max'], (float)($r['pop'] ?? 0));
        $m['wind_max'] = max($m['wind_max'], (float)($r['wind']['speed'] ?? 0));
        $main = $r['weather'][0]['main'] ?? '';
        if ($main === 'Thunderstorm') $m['thunder'] = true;
        $conds[] = ucfirst($r['weather'][0]['description'] ?? $main);
    }
    $conds = array_values(array_unique($conds));
    $out = array_merge($out, [
        'status' => 'ok', 'message' => '', 'scope' => $windowRows ? 'event window' : 'whole day',
        'temp_max' => round($m['temp_max'], 1), 'temp_min' => round($m['temp_min'], 1),
        'pop_percent' => round($m['pop_max'] * 100), 'wind_kmh' => round($m['wind_max'] * 3.6),
        'conditions' => implode(', ', $conds), 'risk' => weather_risk_from($m), 'suggestions' => weather_suggestions($m),
        'forecast_date' => date('D, d M Y', strtotime($date)), 'updated_at' => date('d M Y, g:i A'),
        'city' => $data['city']['name'] ?? $banquet['city'],
    ]);
    return $out;
}
