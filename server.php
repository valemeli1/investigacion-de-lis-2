<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'vendor/autoload.php';

use React\Http\HttpServer;
use React\Http\Message\Response;
use React\Socket\SocketServer;
use React\EventLoop\Loop;
use Psr\Http\Message\ServerRequestInterface;

$loop = Loop::get();
$dataFile = __DIR__ . '/data/data.json';

// --- INICIALIZACIÓN DE CARPETAS ---
if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0777, true);
if (!file_exists($dataFile)) file_put_contents($dataFile, "[]");

$MEMORIA_DATOS = json_decode(file_get_contents($dataFile), true) ?: [];

function jsonResponse($data, $status = 200) {
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($data, JSON_UNESCAPED_UNICODE));
}

$server = new HttpServer(function (ServerRequestInterface $request) use ($dataFile, &$MEMORIA_DATOS) {
    $path = $request->getUri()->getPath();
    $method = $request->getMethod();
    $currentPath = rtrim($path, '/');
    if ($currentPath === '') $currentPath = '/';

    // --- 1. RUTAS DE ARCHIVOS ESTÁTICOS (HTML, CSS, IMÁGENES) ---
    if ($method === 'GET') {
        // Páginas Principales
        if ($currentPath === '/') {
            return new Response(200, ['Content-Type' => 'text/html'], file_get_contents(__DIR__ . '/public/index.html'));
        }
        if ($currentPath === '/dashboard') {
            return new Response(200, ['Content-Type' => 'text/html'], file_get_contents(__DIR__ . '/public/data.html'));
        }
        if ($currentPath === '/contacto') {
            return new Response(200, ['Content-Type' => 'text/html'], file_get_contents(__DIR__ . '/public/contact.html'));
        }

        // --- MANEJADOR DE RECURSOS (CSS e IMÁGENES) ---
        // Forzamos la ruta absoluta sin errores de slash doble
        $publicPath = __DIR__ . '/public';
        $requestedFile = $publicPath . $currentPath;

        if (file_exists($requestedFile) && is_file($requestedFile)) {
            $extension = strtolower(pathinfo($requestedFile, PATHINFO_EXTENSION));
            $mimeTypes = [
                'css'  => 'text/css',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'gif'  => 'image/gif',
                'svg'  => 'image/svg+xml',
                'ico'  => 'image/x-icon'
            ];

            if (isset($mimeTypes[$extension])) {
                echo "LOG: Sirviendo recurso: $currentPath [OK]\n";
                return new Response(200, ['Content-Type' => $mimeTypes[$extension]], file_get_contents($requestedFile));
            }
        } else {
            // Esto saldrá en tu terminal de la MacBook, fíjate bien qué ruta imprime
            echo "ALERTA 404: Archivo no encontrado físicamente en: $requestedFile\n";
        }
    }

    // --- 2. RUTA DE DATOS (API CRUD) ---
    if (str_starts_with($path, '/data')) {
        try {
            if ($method === 'GET') return jsonResponse($MEMORIA_DATOS);

            $body = json_decode($request->getBody()->getContents(), true);
            $huboCambios = false;

            if ($method === 'POST') {
                $maxId = 0;
                foreach ($MEMORIA_DATOS as $item) { if (isset($item['id'])) $maxId = max($maxId, (int)$item['id']); }
                
                // Normalización para Contacto o Inventario
                $nuevoRegistro = [
                    'id' => $maxId + 1,
                    'nombre' => $body['nombre'] ?? 'Usuario SKZ',
                    'info' => isset($body['correo']) 
                                ? "Email: {$body['correo']} | Mensaje: " . ($body['mensaje'] ?? '') 
                                : ($body['info'] ?? 'Sin descripción')
                ];

                $MEMORIA_DATOS[] = $nuevoRegistro;
                $huboCambios = true;
            } 
            elseif ($method === 'PUT') {
                $id = (int)($body['id'] ?? 0);
                foreach ($MEMORIA_DATOS as $i => $item) {
                    if (isset($item['id']) && (int)$item['id'] === $id) {
                        $MEMORIA_DATOS[$i]['nombre'] = $body['nombre'] ?? $item['nombre'];
                        $MEMORIA_DATOS[$i]['info'] = $body['info'] ?? $item['info'];
                        $huboCambios = true;
                        break;
                    }
                }
            } 
            elseif ($method === 'DELETE') {
                $idEliminar = (int)($body['id'] ?? 0);
                $MEMORIA_DATOS = array_values(array_filter($MEMORIA_DATOS, function($item) use ($idEliminar) {
                    return (int)($item['id'] ?? 0) !== $idEliminar;
                }));
                $huboCambios = true;
            }

            if ($huboCambios) {
                file_put_contents($dataFile, json_encode($MEMORIA_DATOS, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return jsonResponse(["message" => "OK"]);
            }
        } catch (\Throwable $e) {
            return jsonResponse(["error" => $e->getMessage()], 500);
        }
    }

    return jsonResponse(["message" => "Recurso no encontrado"], 404);
});

$socket = new SocketServer('127.0.0.1:8000');
$server->listen($socket);
echo "--------------------------------------------------\n";
echo "SERVIDOR STRAY KIDS & CO. ACTIVO\n";
echo "URL: http://127.0.0.1:8000\n";
echo "--------------------------------------------------\n";
$loop->run();
