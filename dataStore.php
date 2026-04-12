<?php

use Evenement\EventEmitter;
use React\Promise\Promise;

class DataStore
{
    private $file;
    private $data = [];
    private $emitter;

    public function __construct($file, EventEmitter $emitter)
    {
        $this->file = $file;
        $this->emitter = $emitter;

        if (!file_exists($file)) {
            file_put_contents($file, "[]");
        }

        $this->data = json_decode(file_get_contents($file), true) ?? [];
    }

    private function persist()
    {
        file_put_contents($this->file, json_encode($this->data, JSON_PRETTY_PRINT));
        $this->emitter->emit('data.changed', [$this->data]);
    }

    public function Leer()
    {
        return new Promise(fn($resolve) => $resolve($this->data));
    }

    public function Crear($body)
    {
        return new Promise(function ($resolve) use ($body) {
            $id = empty($this->data) ? 1 : max(array_column($this->data, 'id')) + 1;

            $item = [
                'id' => $id,
                'nombre' => $body['nombre'],
                'correo' => $body['correo'],
                'mensaje' => $body['mensaje']
            ];

            $this->data[] = $item;
            $this->persist();
            $resolve($item);
        });
    }

    public function Actualizar($body)
    {
        return new Promise(function ($resolve) use ($body) {
            foreach ($this->data as &$item) {
                if ($item['id'] == $body['id']) {
                    $item['nombre'] = $body['nombre'];
                    $item['correo'] = $body['correo'];
                    $item['mensaje'] = $body['mensaje'];
                }
            }
            $this->persist();
            $resolve(true);
        });
    }

    public function Borrar($id)
    {
        return new Promise(function ($resolve) use ($id) {
            $this->data = array_values(array_filter($this->data, fn($i) => $i['id'] != $id));
            $this->persist();
            $resolve(true);
        });
    }
}