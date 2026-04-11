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

// Estado en memoria para evitar leer basura del disco
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, "[]");
}
$MEMORIA_DATOS = json_decode(file_get_contents($dataFile), true) ?: [];

function jsonResponse($data, $status = 200) {
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($data, JSON_UNESCAPED_UNICODE));
}

$server = new HttpServer(function (ServerRequestInterface $request) use ($dataFile, &$MEMORIA_DATOS) {
    $path = $request->getUri()->getPath();
    $method = $request->getMethod();

    if ($path === '/') return new Response(200, ['Content-Type' => 'text/html'], @file_get_contents('public/index.html'));
    if ($path === '/style.css') return new Response(200, ['Content-Type' => 'text/css'], @file_get_contents('public/style.css'));

    if ($path === '/data') {
        try {
            if ($method === 'GET') return jsonResponse($MEMORIA_DATOS);

            $body = json_decode($request->getBody()->getContents(), true);
            $huboCambios = false;

            if ($method === 'POST') {
                $maxId = 0;
                foreach ($MEMORIA_DATOS as $item) { if (isset($item['id'])) $maxId = max($maxId, (int)$item['id']); }
                $body['id'] = $maxId + 1;
                $MEMORIA_DATOS[] = $body;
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
                $antes = count($MEMORIA_DATOS);
                $MEMORIA_DATOS = array_values(array_filter($MEMORIA_DATOS, function($item) use ($idEliminar) {
                    return (int)($item['id'] ?? 0) !== $idEliminar;
                }));
                if (count($MEMORIA_DATOS) !== $antes) $huboCambios = true;
            }

            if ($huboCambios) {
                $newJson = json_encode($MEMORIA_DATOS, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                
                // --- TRUCO PARA UBUNTU: TRUNCADO EXPLÍCITO ---
                // 1. Abrimos en modo 'w' (esto vacía el archivo inmediatamente)
                $f = fopen($dataFile, 'w');
                if ($f) {
                    flock($f, LOCK_EX);
                    fwrite($f, $newJson);
                    fflush($f);
                    flock($f, LOCK_UN);
                    fclose($f);
                    
                    // Limpiamos el caché de Linux para este archivo
                    clearstatcache(true, $dataFile);
                    
                    return jsonResponse(["message" => "Operación exitosa"]);
                }
                throw new \Exception("Error al abrir archivo en Ubuntu");
            }

            return jsonResponse(["message" => "Sin cambios"], 400);

        } catch (\Throwable $e) {
            return jsonResponse(["error" => $e->getMessage()], 500);
        }
    }

    return jsonResponse(["message" => "404"], 404);
});

$socket = new SocketServer('127.0.0.1:8000');
$server->listen($socket);
echo "Servidor Ubuntu-Safe en http://127.0.0.1:8000\n";
$loop->run();
