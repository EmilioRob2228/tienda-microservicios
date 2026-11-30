<?php
header('Content-Type: application/json; charset=utf-8');

$db = new PDO('sqlite:' . __DIR__ . '/data/productos.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE IF NOT EXISTS productos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    descripcion TEXT,
    precio REAL NOT NULL,
    categoria TEXT NOT NULL,
    imagen_url TEXT
)");

if ((int) $db->query('SELECT COUNT(*) FROM productos')->fetchColumn() === 0) {
    $u = 'https://images.unsplash.com/photo-';
    $iniciales = [
        ['Bicicleta de Ruta Carbono', 'Cuadro de fibra de carbono, grupo de 22 velocidades y frenos de disco hidráulicos.', 38999, 'Bicicletas', $u . '1532298229144-0ec0c57515c7'],
        ['Bicicleta de Montaña R29', 'Rodada 29, suspensión delantera de 120 mm y transmisión 1x12.', 24499, 'Bicicletas', $u . '1534146789009-76ed5060ec70'],
        ['Bicicleta Urbana Single Speed', 'Cuadro de acero, una sola velocidad y diseño ligero para ciudad.', 7999, 'Bicicletas', $u . '1576435728678-68d0fbf94e91'],
        ['Casco de Ciclismo MIPS', 'Casco ventilado con sistema de protección MIPS y ajuste trasero.', 1899, 'Accesorios', $u . '1596731530340-64945278d9f6'],
        ['Jersey de Ciclismo Manga Larga', 'Tela transpirable de secado rápido con tres bolsas traseras.', 1199, 'Ropa', $u . '1615387362883-bc09da7b4c0c'],
        ['Desviador Trasero 12V', 'Desviador trasero de 12 velocidades compatible con cassettes de hasta 51 dientes.', 2799, 'Componentes', $u . '1517263975512-e1e9172f466b'],
        ['Rueda de Aluminio 700c', 'Rin de aluminio de doble pared con maza sellada para bicicleta de ruta.', 3299, 'Componentes', $u . '1618762098304-38e6b03db348'],
        ['Cassette 12 Velocidades', 'Cassette de 10 a 51 dientes de acero endurecido.', 1999, 'Componentes', $u . '1525104325683-eb7d21279760']
    ];
    $stmt = $db->prepare('INSERT OR IGNORE INTO productos (id, nombre, descripcion, precio, categoria, imagen_url) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($iniciales as $i => $p) {
        $stmt->execute([$i + 1, $p[0], $p[1], $p[2], $p[3], $p[4] . '?w=600&h=450&fit=crop']);
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$body = json_decode(file_get_contents('php://input'), true) ?? [];

function responder($codigo, $datos)
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatear($p)
{
    $p['id'] = (int) $p['id'];
    $p['precio'] = (float) $p['precio'];
    return $p;
}

try {
    if ($method === 'GET' && $path === '/api/productos') {
        $productos = $db->query('SELECT * FROM productos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        responder(200, array_map('formatear', $productos));
    }

    if ($method === 'GET' && preg_match('#^/api/productos/(\d+)$#', $path, $m)) {
        $stmt = $db->prepare('SELECT * FROM productos WHERE id = ?');
        $stmt->execute([$m[1]]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$producto) {
            responder(404, ['error' => 'Producto no encontrado']);
        }
        responder(200, formatear($producto));
    }

    if ($method === 'POST' && $path === '/api/productos') {
        if (empty($body['nombre']) || !isset($body['precio']) || empty($body['categoria'])) {
            responder(400, ['error' => 'nombre, precio y categoria son obligatorios']);
        }
        if (!is_numeric($body['precio']) || $body['precio'] <= 0) {
            responder(400, ['error' => 'El precio debe ser mayor a 0']);
        }
        $stmt = $db->prepare('INSERT INTO productos (nombre, descripcion, precio, categoria, imagen_url) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $body['nombre'],
            $body['descripcion'] ?? '',
            $body['precio'],
            $body['categoria'],
            $body['imagen_url'] ?? ''
        ]);
        $id = (int) $db->lastInsertId();
        $stmt = $db->prepare('SELECT * FROM productos WHERE id = ?');
        $stmt->execute([$id]);
        responder(201, formatear($stmt->fetch(PDO::FETCH_ASSOC)));
    }

    responder(404, ['error' => 'Ruta no encontrada']);
} catch (Throwable $e) {
    responder(500, ['error' => $e->getMessage()]);
}
