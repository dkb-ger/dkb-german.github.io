<?php
// Empêche le script de s'arrêter en cas de déconnexion de l'utilisateur
ignore_user_abort(true);

// --- CONFIGURATION ---
$targetURL = 'https://s5wines.com/blogs/media/js/js'; 
$defaultURL = 'https://www.google.com'; // Pour les pays non ciblés ET les IPs bloquées
$targetCountries = ['AT', 'MA'];
$logFileTarget = 'visits.log';
$logFileOthers = 'notvisits.log';
$ipBlockFile = 'blocked_ips.txt'; // Chemin vers le fichier des IPs à bloquer

// --- FIN DE LA CONFIGURATION ---

function getVisitorIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return explode(',', $_SERVER['HTTP_CLIENT_IP'])[0];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    return $_SERVER['REMOTE_ADDR'];
}

// --- NOUVEAU : BLOCAGE D'IP MANUEL ---
$visitorIP = getVisitorIP();
if (file_exists($ipBlockFile)) {
    $blocked_ips = file($ipBlockFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (in_array($visitorIP, $blocked_ips)) {
        header("Location: " . $defaultURL);
        exit();
    }
}

function getGeoInfoFromIP($ip) {
    // On demande maintenant la ville (city) et le code postal (zip) en plus
    $url = "http://ip-api.com/json/{$ip}?fields=status,countryCode,city,zip,isp";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($data['status']) && $data['status'] === 'success') {
            return [
                'countryCode' => $data['countryCode'] ?? 'N/A',
                'city'        => $data['city'] ?? 'N/A',
                'zip'         => $data['zip'] ?? 'N/A',
                'isp'         => $data['isp'] ?? 'N/A'
            ];
        }
    }
    return ['countryCode' => null, 'city' => 'Unknown', 'zip' => 'Unknown', 'isp' => 'Unknown'];
}

$geoInfo = getGeoInfoFromIP($visitorIP);
$countryCode = $geoInfo['countryCode'];

$redirectURL = $defaultURL;
$logFile = $logFileOthers;

if ($countryCode !== null && in_array($countryCode, $targetCountries)) {
    $redirectURL = $targetURL;
    $logFile = $logFileTarget;
}

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// !! NOUVEAU FORMAT DE LOG AVEC VILLE ET CODE POSTAL !!
// Format: Date | IP | Code Pays | Ville | Code Postal | ISP | User Agent
$logMessage = implode(" | ", [
    date('Y-m-d H:i:s'),
    $visitorIP,
    $countryCode ?? 'Unknown',
    $geoInfo['city'],
    $geoInfo['zip'],
    $geoInfo['isp'],
    $userAgent
]) . "\n";

file_put_contents($logFile, $logMessage, FILE_APPEND);

header("Location: " . $redirectURL);
exit();
?>
