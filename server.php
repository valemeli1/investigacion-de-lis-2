<?php
require 'vendor/autoload.php';
require 'dataStore.php';

use React\Http\HttpServer;
use React\Http\Message\Response;
use React\Socket\SocketServer;
use React\EventLoop\Loop;
use React\Stream\ThroughStream;
use Evenement\EventEmitter;
use Psr\Http\Message\ServerRequestInterface;

$loop = Loop::get();

$dataFile = __DIR__ . '/data/data.json';
@mkdir(__DIR__ . '/data', 0777, true);

$emitter = new EventEmitter();
$store = new DataStore($dataFile, $emitter);

function jsonResponse($data, $status = 200)
{
    return new Response(
        $status,
        ['Content-Type' => 'application/json'],
        json_encode($data)
    );
}

$server = new HttpServer(function (ServerRequestInterface $request) use ($store, $emitter) {

    $path = $request->getUri()->getPath();
    $method = $request->getMethod();

    if ($method === 'GET' && $path === '/styles') {
        ob_start();
        require __DIR__ . '/public/styles.php';
        return new Response(200, ['Content-Type' => 'text/html'], ob_get_clean());
    }

    if ($method === 'GET' && $path === '/galeria') {
        ob_start();
        require __DIR__ . '/public/galeria.php';
        return new Response(200, ['Content-Type' => 'text/html'], ob_get_clean());
    }

    if ($method === 'GET' && $path === '/') {
        return new Response(200, ['Content-Type' => 'text/html'], file_get_contents(__DIR__ . '/public/index.html'));
    }

    if ($method === 'GET' && $path === '/dashboard') {
        return new Response(200, ['Content-Type' => 'text/html'], file_get_contents(__DIR__ . '/public/data.html'));
    }

    if ($method === 'GET' && $path === '/contacto') {
        return new Response(200, ['Content-Type' => 'text/html'], file_get_contents(__DIR__ . '/public/contact.html'));
    }

    if ($path === '/events') {
        $stream = new ThroughStream();

        $emitter->on('data.changed', function ($data) use ($stream) {
            $stream->write("data: " . json_encode($data) . "\n\n");
        });

        return new Response(
            200,
            [
                'Content-Type' => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'Connection' => 'keep-alive'
            ],
            $stream
        );
    }

    if (str_starts_with($path, '/data')) {

        if ($method === 'GET') {
            return $store->Leer()->then(fn($data) => jsonResponse($data));
        }

        $body = json_decode($request->getBody()->getContents(), true);

        if ($method === 'POST') {
            return $store->Crear($body)->then(fn() => jsonResponse(['ok' => true]));
        }

        if ($method === 'PUT') {
            return $store->Actualizar($body)->then(fn() => jsonResponse(['ok' => true]));
        }

        if ($method === 'DELETE') {
            return $store->Borrar($body['id'])->then(fn() => jsonResponse(['ok' => true]));
        }
    }

    $publicPath = realpath(__DIR__ . '/public');
    $filePath = realpath($publicPath . $path);

    if ($filePath && str_starts_with($filePath, $publicPath) && is_file($filePath)) {

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        $mime = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'html' => 'text/html'
        ];

        return new Response(
            200,
            ['Content-Type' => $mime[$ext] ?? 'application/octet-stream'],
            file_get_contents($filePath)
        );
    }

    return jsonResponse(['error' => 'Not found'], 404);
});

$socket = new SocketServer('127.0.0.1:8000');
$server->listen($socket);

echo "Servidor en http://127.0.0.1:8000\n";
$loop->run();