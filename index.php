<?php
/**
 * Point d'entrée principal sécurisé pour Laravel + /storage/ proxy
 */

// ============================================
// HEADERS DE SÉCURITÉ ET MIME TYPE
// ============================================
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');

// Forcer le type de contenu pour les requêtes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    
    // Accepter les formulaires standards et JSON
    if (empty($contentType) || 
        strpos($contentType, 'application/x-www-form-urlencoded') === 0 ||
        strpos($contentType, 'multipart/form-data') === 0 ||
        strpos($contentType, 'application/json') === 0) {
        // OK, continuer
    } else {
        // Forcer l'acceptation
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
    }
}

$uri = $_SERVER['REQUEST_URI'] ?? '';
$path = parse_url($uri, PHP_URL_PATH);

// ============================================
// DÉFINIR LE CHEMIN DE BASE DU PROJET LARAVEL
// ============================================
$projectPath = __DIR__ . '';  // Supprimer l'espace ici

// ============================================
// 1. GESTION STORAGE (images, documents, vidéos privés)
// ============================================
if (strpos($path, '/storage/') === 0) {
    $relativePath = substr($path, 9); // retire "/storage/"
    $storageBasePath = $projectPath . '/storage/app/public/';
    $filePath = $storageBasePath . $relativePath;

    $realFilePath = realpath($filePath);
    $realStoragePath = realpath($storageBasePath);

    // Sécurité anti path traversal
    if ($realFilePath === false || $realStoragePath === false || strpos($realFilePath, $realStoragePath) !== 0) {
        http_response_code(404);
        exit('Not found');
    }

    if (!is_file($realFilePath)) {
        http_response_code(404);
        exit('File not found');
    }

    serveFile($realFilePath);
    exit;
}

// ============================================
// 2. SERVIR LES FICHIERS STATIQUES PUBLIQUES DIRECTEMENT
// ============================================
$publicBase = $projectPath . '/public';
$staticFile = realpath($publicBase . $path);

// Vérifie que le fichier existe et qu'il est dans /public
if ($staticFile && is_file($staticFile) && strpos($staticFile, $publicBase) === 0) {
    serveFile($staticFile);
    exit;
}

// ============================================
// 3. VÉRIFIER SI LE DOSSIER PUBLIC EXISTE
// ============================================
if (!is_dir($projectPath . '/public')) {
    http_response_code(500);
    echo "Erreur: Le dossier public du projet Laravel n'existe pas.<br>";
    echo "Chemin recherché: " . $projectPath . '/public';
    exit;
}

// ============================================
// 4. VÉRIFIER SI LE FICHIER INDEX.PHP EXISTE
// ============================================
$indexFile = $projectPath . '/public/index.php';
if (!file_exists($indexFile)) {
    http_response_code(500);
    echo "Erreur: Le fichier index.php de Laravel n'existe pas.<br>";
    echo "Chemin recherché: " . $indexFile;
    exit;
}

// ============================================
// 5. LARAVEL BOOTSTRAP
// ============================================
require $indexFile;

// ============================================
// FONCTIONS
// ============================================
function serveFile($filePath)
{
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    switch($ext) {
        case 'css': $mimeType = 'text/css'; break;
        case 'js': $mimeType = 'application/javascript'; break;
        case 'json': $mimeType = 'application/json'; break;
        case 'png': $mimeType = 'image/png'; break;
        case 'jpg':
        case 'jpeg': $mimeType = 'image/jpeg'; break;
        case 'gif': $mimeType = 'image/gif'; break;
        case 'svg': $mimeType = 'image/svg+xml'; break;
        case 'webp': $mimeType = 'image/webp'; break;
        case 'mp4': $mimeType = 'video/mp4'; break;
        case 'webm': $mimeType = 'video/webm'; break;
        case 'ico': $mimeType = 'image/x-icon'; break;
        case 'ttf': $mimeType = 'font/ttf'; break;
        case 'woff': $mimeType = 'font/woff'; break;
        case 'woff2': $mimeType = 'font/woff2'; break;
        default: $mimeType = mime_content_type($filePath) ?: 'application/octet-stream'; break;
    }

    $fileSize = filesize($filePath);

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: public, max-age=31536000');
    header('X-Content-Type-Options: nosniff');
    header('Accept-Ranges: bytes');

    // Streaming vidéo si nécessaire
    if (strpos($mimeType, 'video/') === 0 && isset($_SERVER['HTTP_RANGE'])) {
        streamVideo($filePath, $fileSize);
    } else {
        readfile($filePath);
    }
    exit;
}

function streamVideo($filePath, $fileSize)
{
    $range = $_SERVER['HTTP_RANGE'];
    if (!preg_match('/bytes=(\d*)-(\d*)/', $range, $matches)) {
        header('HTTP/1.1 416 Requested Range Not Satisfiable');
        header("Content-Range: bytes */$fileSize");
        exit;
    }

    $start = $matches[1] !== '' ? intval($matches[1]) : 0;
    $end = $matches[2] !== '' ? intval($matches[2]) : $fileSize - 1;
    $length = $end - $start + 1;

    header('HTTP/1.1 206 Partial Content');
    header('Content-Length: ' . $length);
    header("Content-Range: bytes $start-$end/$fileSize");

    $fp = fopen($filePath, 'rb');
    if ($fp) {
        fseek($fp, $start);

        $buffer = 8192;
        $bytesSent = 0;

        while (!feof($fp) && $bytesSent < $length) {
            $chunk = fread($fp, min($buffer, $length - $bytesSent));
            echo $chunk;
            flush();
            $bytesSent += strlen($chunk);
        }

        fclose($fp);
    }
    exit;
}