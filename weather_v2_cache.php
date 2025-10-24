<?php
/**
 * clientraw-plus-json v2.1 (mit Caching)
 * Autor: Jachen Carl / ChatGPT
 * Lizenz: MIT
 */

header("Access-Control-Allow-Origin: https://weather-api.carlcasa.org");
header("Content-Type: application/json; charset=UTF-8");

$basePath  = "/volume1/web/";
$cacheDir  = __DIR__ . "/cache/";
$cacheFile = $cacheDir . "weather_cache.json";
$cacheTTL  = 60; // Sekunden

// Cache-Verzeichnis prüfen
if (!file_exists($cacheDir)) {
    mkdir($cacheDir, 0777, true);
}

// Prüfe, ob Cache aktuell genug ist
if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTTL) {
    $json = file_get_contents($cacheFile);
    // Wenn compact=1 gesetzt ist, ohne Zeilenumbrüche
    if (isset($_GET['compact'])) {
        echo json_encode(json_decode($json, true), JSON_UNESCAPED_SLASHES);
    } else {
        echo $json;
    }
    exit;
}

// 🔹 Dateipfade
$files = [
    "clientraw"       => $basePath . "clientraw.txt",
    "clientrawextra"  => $basePath . "clientrawextra.txt",
    "customclientraw" => $basePath . "customclientraw.txt"
];

// 🔹 Lese-Funktion
function parseClientrawFile($file)
{
    if (!file_exists($file)) return null;
    $content = trim(file_get_contents($file));

    // JSON oder Text?
    if (str_starts_with($content, "{")) {
        $json = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) return $json;
    }

    // Fallback: space-separated
    return preg_split('/\s+/', $content);
}

// 🔹 Alle Dateien laden
foreach ($files as $key => $path) {
    $data[$key] = parseClientrawFile($path);
}

// 🔹 Basisinfos
$result = [
    "timestamp" => date("Y-m-d H:i:s"),
    "source" => "clientraw-plus-json v2.1 (cached)",
    "status" => [
        "clientraw" => $data["clientraw"] ? "ok" : "missing",
        "clientrawextra" => $data["clientrawextra"] ? "ok" : "missing",
        "customclientraw" => $data["customclientraw"] ? "ok" : "missing"
    ]
];

// 🔹 Weather data
if (is_array($data["clientraw"])) {
    $c = $data["clientraw"];
    $result["weather"] = [
        "temperature_outdoor" => floatval($c[4] ?? 0),
        "humidity" => intval($c[5] ?? 0),
        "pressure" => floatval($c[6] ?? 0),
        "wind_speed" => floatval($c[1] ?? 0),
        "wind_gust" => floatval($c[2] ?? 0),
        "wind_direction_deg" => intval($c[3] ?? 0),
        "rain_today_mm" => floatval($c[7] ?? 0),
        "rain_rate_mm" => floatval($c[10] ?? 0)
    ];
}

// 🔹 Astro data
if (is_array($data["clientrawextra"])) {
    $e = $data["clientrawextra"];
    $result["astro"] = [
        "sunrise_time" => $e[556] ?? null,
        "sunset_time" => $e[557] ?? null,
        "moonrise_time" => $e[558] ?? null,
        "moonset_time" => $e[559] ?? null,
        "moon_phase" => $e[560] ?? null,
        "moon_age" => $e[561] ?? null
    ];
}

// 🔹 Custom data
if (is_array($data["customclientraw"])) {
    $cc = $data["customclientraw"];
    $result["custom"] = [
        "TwgustTM" => $cc["TwgustTM"] ?? null,
        "LastRainTipISO" => $cc["LastRainTipISO"] ?? null,
        "domwinddir" => $cc["domwinddir"] ?? null,
        "UV" => $cc["UV"] ?? null,
        "SolarRad" => $cc["SolarRad"] ?? null,
        "cloudbaseunit" => $cc["cloudbaseunit"] ?? null,
        "version" => $cc["version"] ?? null
    ];
}

// 🔹 JSON ausgeben & cachen
$json = json_encode($result, isset($_GET['compact']) ? JSON_UNESCAPED_SLASHES : JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
file_put_contents($cacheFile, $json);

echo $json;
?>
