<?php
require_once 'private/db_connection.php';

$id   = intval($_GET['id'] ?? 0);
$type = $_GET['type'] ?? 'content';
if (!$id) { http_response_code(400); exit(); }

// Thumbnails accessibles sans auth (pour les bannières)
if ($type !== 'thumbnail' && !isset($_SESSION['user_id'])) {
    http_response_code(401); exit();
}

try {
    if ($type === 'thumbnail') {
        $stmt = $pdo->prepare("SELECT thumbnail_blob, thumbnail_mime FROM courses WHERE id=? AND is_active=1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || !$row['thumbnail_blob']) {
            // SVG placeholder coloré selon la matière
            header('Content-Type: image/svg+xml');
            header('Cache-Control: public, max-age=86400');
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450"><rect width="800" height="450" fill="#1e2d3e"/><text x="400" y="225" text-anchor="middle" dominant-baseline="middle" fill="#3a5f8b" font-size="80">🎓</text></svg>';
            exit();
        }
        header('Content-Type: ' . ($row['thumbnail_mime'] ?: 'image/jpeg'));
        header('Cache-Control: public, max-age=86400');
        echo $row['thumbnail_blob'];
        exit();
    }

    // Contenu média
    $stmt = $pdo->prepare("SELECT content_blob,content_mime,original_name,file_size,is_downloadable,video_path,audio_url FROM courses WHERE id=? AND is_active=1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); exit(); }

    // Si pas de BLOB → rediriger vers le fichier local
    if (!$row['content_blob'] || strlen($row['content_blob']) < 100) {
        $path = $row['video_path'] ?: $row['audio_url'] ?: '';
        // Chercher le fichier sur le disque
        $paths_to_try = [
            __DIR__ . '/../' . ltrim($path, '/'),
            __DIR__ . '/../../' . ltrim($path, '/'),
            __DIR__ . '/../' . preg_replace('#^public/#','',$path),
        ];
        foreach ($paths_to_try as $fp) {
            if (file_exists($fp)) {
                $mime = mime_content_type($fp) ?: 'application/octet-stream';
                $size = filesize($fp);
                if (isset($_GET['download']) && $row['is_downloadable']) {
                    header('Content-Disposition: attachment; filename="' . basename($fp) . '"');
                }
                // Range requests
                $start=0; $end=$size-1;
                if (isset($_SERVER['HTTP_RANGE'])) {
                    preg_match('/bytes=(\d+)-(\d*)/',$_SERVER['HTTP_RANGE'],$m);
                    $start=intval($m[1]); $end=($m[2]??''!=='')?intval($m[2]):$end;
                    http_response_code(206);
                    header("Content-Range: bytes $start-$end/$size");
                }
                header('Content-Type: '.$mime);
                header('Content-Length: '.($end-$start+1));
                header('Accept-Ranges: bytes');
                $fh=fopen($fp,'rb'); fseek($fh,$start);
                echo fread($fh,$end-$start+1); fclose($fh);
                exit();
            }
        }
        http_response_code(404); exit('Fichier introuvable');
    }

    // Servir le BLOB
    $mime=$row['content_mime']?:'application/octet-stream';
    $size=$row['file_size']?:strlen($row['content_blob']);
    if(isset($_GET['download'])&&$row['is_downloadable'])
        header('Content-Disposition: attachment; filename="'.($row['original_name']?:'media').'"');
    $start=0;$end=$size-1;
    if(isset($_SERVER['HTTP_RANGE'])){
        preg_match('/bytes=(\d+)-(\d*)/',$_SERVER['HTTP_RANGE'],$m);
        $start=intval($m[1]);$end=($m[2]??''!=='')?intval($m[2]):$end;
        http_response_code(206);header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Type: '.$mime);
    header('Content-Length: '.($end-$start+1));
    header('Accept-Ranges: bytes');
    echo substr($row['content_blob'],$start,$end-$start+1);
} catch(Exception $e){ http_response_code(500); }
