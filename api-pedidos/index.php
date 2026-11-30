<?php
header('Content-Type: application/json; charset=utf-8');

function responder($codigo, $datos)
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function llamarServicio($metodo, $url, $datos = null)
{
    $opciones = ['http' => [
        'method' => $metodo,
        'header' => "Content-Type: application/json\r\n",
        'ignore_errors' => true,
        'timeout' => 10
    ]];
    if ($datos !== null) {
        $opciones['http']['content'] = json_encode($datos);
    }
    $respuesta = @file_get_contents($url, false, stream_context_create($opciones));
    $codigo = 0;
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
        $codigo = (int) $m[1];
    }
    return ['codigo' => $codigo, 'datos' => json_decode($respuesta ?: '{}', true)];
}

function formatear($p)
{
    $p['id'] = (int) $p['id'];
    $p['usuario_id'] = (int) $p['usuario_id'];
    $p['productos'] = json_decode($p['productos'], true);
    $p['subtotal'] = (float) $p['subtotal'];
    $p['costo_envio'] = (float) $p['costo_envio'];
    $p['total'] = (float) $p['total'];
    $p['creado_en'] = str_replace(' ', 'T', substr($p['creado_en'], 0, 19));
    return $p;
}

try {
    $db = new PDO(
        sprintf('pgsql:host=%s;dbname=%s', getenv('DB_HOST') ?: 'localhost', getenv('DB_NAME') ?: 'pedidos_db'),
        getenv('DB_USER') ?: 'tienda',
        getenv('DB_PASS') ?: 'tienda123'
    );
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("CREATE TABLE IF NOT EXISTS pedidos (
        id SERIAL PRIMARY KEY,
        usuario_id INTEGER NOT NULL,
        productos JSONB NOT NULL,
        direccion TEXT NOT NULL,
        codigo_postal VARCHAR(5),
        subtotal NUMERIC(10,2) NOT NULL,
        costo_envio NUMERIC(10,2) NOT NULL DEFAULT 0,
        total NUMERIC(10,2) NOT NULL,
        estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
        guia VARCHAR(30),
        creado_en TIMESTAMP NOT NULL DEFAULT NOW()
    )");
} catch (Throwable $e) {
    responder(500, ['error' => 'Sin conexión a la base de datos: ' . $e->getMessage()]);
}

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$estadosValidos = ['pendiente', 'pagado', 'enviado', 'cancelado'];

try {
    if ($method === 'POST' && $path === '/api/pedidos') {
        if (empty($body['usuario_id']) || empty($body['productos']) || empty($body['direccion'])) {
            responder(400, ['error' => 'usuario_id, productos y direccion son obligatorios']);
        }
        $subtotal = 0;
        foreach ($body['productos'] as $p) {
            $subtotal += ($p['precio'] ?? 0) * ($p['cantidad'] ?? 0);
        }
        $envio = (float) ($body['costo_envio'] ?? 0);

        $stmt = $db->prepare('INSERT INTO pedidos (usuario_id, productos, direccion, codigo_postal, subtotal, costo_envio, total)
            VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING *');
        $stmt->execute([
            $body['usuario_id'],
            json_encode($body['productos'], JSON_UNESCAPED_UNICODE),
            $body['direccion'],
            $body['codigo_postal'] ?? null,
            $subtotal,
            $envio,
            $subtotal + $envio
        ]);
        responder(201, formatear($stmt->fetch(PDO::FETCH_ASSOC)));
    }

    if ($method === 'GET' && preg_match('#^/api/pedidos/usuario/(\d+)$#', $path, $m)) {
        $stmt = $db->prepare('SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY id DESC');
        $stmt->execute([$m[1]]);
        responder(200, array_map('formatear', $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    if ($method === 'PATCH' && preg_match('#^/api/pedidos/(\d+)/estado$#', $path, $m)) {
        $estado = $body['estado'] ?? '';
        if (!in_array($estado, $estadosValidos)) {
            responder(400, ['error' => 'Estado inválido. Valores permitidos: ' . implode(', ', $estadosValidos)]);
        }

        $stmt = $db->prepare('SELECT * FROM pedidos WHERE id = ?');
        $stmt->execute([$m[1]]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pedido) {
            responder(404, ['error' => 'Pedido no encontrado']);
        }

        $guia = $pedido['guia'];

        // Al pasar a pagado: descontar inventario, vaciar carrito y generar guía
        if ($estado === 'pagado' && $pedido['estado'] !== 'pagado') {
            foreach (json_decode($pedido['productos'], true) as $p) {
                llamarServicio('POST', getenv('INVENTARIO_URL') . '/api/inventario/reservar', [
                    'producto_id' => (int) $p['producto_id'],
                    'cantidad' => (int) $p['cantidad']
                ]);
            }
            llamarServicio('DELETE', getenv('CARRITO_URL') . '/api/carrito/' . $pedido['usuario_id'] . '/vaciar');
            $envio = llamarServicio('POST', getenv('ENVIOS_URL') . '/api/envios/generar', ['pedido_id' => (int) $pedido['id']]);
            $guia = $envio['datos']['guia'] ?? null;
        }

        $stmt = $db->prepare('UPDATE pedidos SET estado = ?, guia = ? WHERE id = ? RETURNING *');
        $stmt->execute([$estado, $guia, $m[1]]);
        responder(200, formatear($stmt->fetch(PDO::FETCH_ASSOC)));
    }

    responder(404, ['error' => 'Ruta no encontrada']);
} catch (Throwable $e) {
    responder(500, ['error' => $e->getMessage()]);
}
