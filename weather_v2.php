<?php
/**
 * clientraw-plus-json v2.0
 * Ein moderner JSON-Parser für Weather Display Dateien.
 * Liest clientraw.txt, clientrawextra.txt und customclientraw.txt
 * Kombiniert sie zu einer modernen JSON-API.
 * 
 * Autor: Jachen Carl / ChatGPT
 * Lizenz: MIT
 */

header("Access-Control-Allow-Origin: https://weather-api.carlcasa.org");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");

// Pfade zu den Rohdateien
$basePath = "/volume1/web/";
$files = [
    "clientraw"       => $basePath . "clientraw.txt",
    "clientrawextra"  => $basePath . "clientrawextra.txt",
    "customclientraw" => $basePath . "customclientraw.txt"
];

// Hilfsfunktion: Datei einlesen und in Array aufteilen
function parseClientrawFile($filePath) {
    if (!file_exists($filePath)) return null;
    $content = trim(file_get_contents($filePath));

    // JSON-basierte customclientraw.txt?
    if (str_starts_with($content, "{")) {
        $json = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) return $json;
    }

    // sonst space-separated
    return explode(" ", $content);
}

$data = [];
foreach ($files as $key => $path) {
    $data[$key] = parseClientrawFile($path);
}

// Basis-Infos
$result = [
    "timestamp" => date("Y-m-d H:i:s"),
    "source" => "clientraw-plus-json v2.0",
    "status" => [
        "clientraw"       => $data["clientraw"]       ? "ok" : "missing",
        "clientrawextra"  => $data["clientrawextra"]  ? "ok" : "missing",
        "customclientraw" => $data["customclientraw"] ? "ok" : "missing"
    ],
];

// Hauptwerte (Beispiel-Zuordnungen – Weather Display Index-Schema)
if (is_array($data["clientraw"])) {
    $c = $data["clientraw"];
    $result["weather"] = [
        "temperature_outdoor" => floatval($c[4] ?? null),
        "humidity"            => intval($c[5] ?? null),
        "pressure"            => floatval($c[6] ?? null),
        "wind_speed"          => floatval($c[1] ?? null),
        "wind_gust"           => floatval($c[2] ?? null),
        "wind_direction_deg"  => intval($c[3] ?? null),
        "rain_today_mm"       => floatval($c[7] ?? null),
        "rain_rate_mm"        => floatval($c[10] ?? null)
    ];
}

// Erweiterte Werte aus clientrawextra.txt
if (is_array($data["clientrawextra"])) {
    $e = $data["clientrawextra"];
    $result["astro"] = [
        "sunrise_time" => $e[556] ?? null,
        "sunset_time"  => $e[557] ?? null,
        "moonrise_time" => $e[558] ?? null,
        "moonset_time" => $e[559] ?? null,
        "moon_phase"   => $e[560] ?? null,
        "moon_age"     => $e[561] ?? null
    ];
}

// Custom-Werte aus customclientraw.txt (JSON)
if (is_array($data["customclientraw"])) {
    $cc = $data["customclientraw"];
    $result["custom"] = [
        "wgustTM"        => $cc["wgustTM"] ?? null,
        "TwgustTM"       => $cc["TwgustTM"] ?? null,
        "LastRainTipISO" => $cc["LastRainTipISO"] ?? null,
        "domwinddir"     => $cc["domwinddir"] ?? null,
        "UV"             => $cc["UV"] ?? null,
        "SolarRad"       => $cc["SolarRad"] ?? null,
        "cloudbaseunit"  => $cc["cloudbaseunit"] ?? null,
        "tempTH"         => $cc["tempTH"] ?? null,
        "version"        => $cc["version"] ?? null
    ];
}

// Ausgabe im schönen Format
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
