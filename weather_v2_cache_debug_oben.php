<?php
/**
 * clientraw-plus-json v2.3 (Smart Cache + Debug + Top-Level Cache Status)
 * Autor: Jachen Carl / ChatGPT
 * Lizenz: MIT
 */

header("Access-Control-Allow-Origin: https://weather-api.carlcasa.org");
header("Content-Type: application/json; charset=UTF-8");

$basePath  = "/volume1/web/";
$cacheDir  = __DIR__ . "/cache/";
$cacheFile = $cacheDir . "weather_cache.json";
$cacheTTL  = 60; // Sekunden

if (!file_exists($cacheDir)) {
    mkdir($cacheDir, 0777, true);
}

// 🔹 Quelldateien definieren
$files = [
    "clientraw"       => $basePath . "clientraw.txt",
    "clientrawextra"  => $basePath . "clientrawextra.txt",
    "customclientraw" => $basePath . "customclientraw.txt"
];

// 🔹 Neueste Änderungszeit finden
$latestSourceTime = 0;
foreach ($files as $f) {
    if (file_exists($f)) {
        $latestSourceTime = max($latestSourceTime, filemtime($f));
    }
}

// 🔹 Prüfe Cache-Gültigkeit
$cacheIsFresh = file_exists($cacheFile)
    && (time() - filemtime($cacheFile)) < $cacheTTL
    && filemtime($cacheFile) > $latestSourceTime;

if ($cacheIsFresh) {
    $json = file_get_contents($cacheFile);
    $data = json_decode($json, true);
    $data['cache_status'] = "HIT";
} else {
    $data = build_weather_data($files);
    $data['cache_status'] = "MISS";

    if (!empty($data)) {
        file_put_contents($cacheFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}

// 🔹 cache_status nach oben schieben
$orderedData = [
    "timestamp"     => $data["timestamp"] ?? date("Y-m-d H:i:s"),
    "cache_status"  => $data["cache_status"] ?? "UNKNOWN",
    "source"        => $data["source"] ?? "clientraw-plus-json v2.3"
] + $data;

// 🔹 Ausgabeoptionen
$compact = isset($_GET['compact']);
$jsonOptions = $compact ? JSON_UNESCAPED_SLASHES : JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES;

// 🔹 Debug aktiv?
if (isset($_GET['debug'])) {
    $orderedData['_debug'] = [
        "cache_file"  => $cacheFile,
        "cache_fresh" => $cacheIsFresh,
        "cache_age_s" => file_exists($cacheFile) ? time() - filemtime($cacheFile) : null,
        "latest_source_mtime" => $latestSourceTime ? date("Y-m-d H:i:s", $latestSourceTime) : "n/a"
    ];
}

echo json_encode($orderedData, $jsonOptions);

/**
 * Liest alle clientraw-Dateien und erstellt JSON-Daten.
 */
function build_weather_data($files)
{
    $result = [
        "timestamp" => date("Y-m-d H:i:s"),
        "source"    => "clientraw-plus-json v2.3"
    ];

    foreach ($files as $key => $path) {
        $data[$key] = parse_clientraw_file($path);
    }

    $result["status"] = [
        "clientraw"       => $data["clientraw"] ? "ok" : "missing",
        "clientrawextra"  => $data["clientrawextra"] ? "ok" : "missing",
        "customclientraw" => $data["customclientraw"] ? "ok" : "missing"
    ];

    // --- Basisdaten ---
    if (is_array($data["clientraw"])) {
        $c = $data["clientraw"];
        $result["weather"] = [
            "temperature_outdoor" => floatval($c[4] ?? 0),
            "humidity"            => intval($c[5] ?? 0),
            "pressure"            => floatval($c[6] ?? 0),
            "wind_speed"          => floatval($c[1] ?? 0),
            "wind_gust"           => floatval($c[2] ?? 0),
            "wind_direction_deg"  => intval($c[3] ?? 0),
            "rain_today_mm"       => floatval($c[7] ?? 0),
            "rain_rate_mm"        => floatval($c[10] ?? 0)
        ];
    }

    // --- Extra-Daten ---
    if (is_array($data["clientrawextra"])) {
        $e = $data["clientrawextra"];
        $result["astro"] = [
            "sunrise_time" => $e[556] ?? null,
            "sunset_time"  => $e[557] ?? null,
            "moonrise_time" => $e[558] ?? null,
            "moonset_time"  => $e[559] ?? null,
            "moon_phase"   => $e[560] ?? null,
            "moon_age"     => $e[561] ?? null
        ];
    }

    // --- Custom-Daten ---
    if (is_array($data["customclientraw"])) {
        $cc = $data["customclientraw"];
        $result["custom"] = [
            "TwgustTM"        => $cc["TwgustTM"] ?? null,
            "LastRainTipISO"  => $cc["LastRainTipISO"] ?? null,
            "domwinddir"      => $cc["domwinddir"] ?? null,
            "UV"              => $cc["UV"] ?? null,
            "SolarRad"        => $cc["SolarRad"] ?? null,
            "cloudbaseunit"   => $cc["cloudbaseunit"] ?? null,
            "version"         => $cc["version"] ?? null
        ];
    }

    return $result;
}

/**
 * Parsen der Datei (JSON oder space-separated)
 */
function parse_clientraw_file($file)
{
    if (!file_exists($file)) return null;
    $content = trim(file_get_contents($file));

    if (str_starts_with($content, "{")) {
        $json = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) return $json;
    }

    return preg_split('/\s+/', $content);
}
?>
