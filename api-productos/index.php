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
    $c = '?w=600&h=450&fit=crop';
    $iniciales = [
        ['S-Works Tarmac SL8 Dura-Ace Di2', 'Cuadro FACT 12r de carbono, grupo Shimano Dura-Ace Di2 de 12 velocidades con potenciómetro y ruedas Roval Rapide CLX II.', 290000, 'Bicicletas', '/productos/s-works-tarmac-sl8.jpg'],
        ['Canyon Speedmax CFR Di2', 'Bicicleta de triatlón y contrarreloj en carbono CFR, Shimano Dura-Ace Di2 y ruedas DT Swiss ARC 1100.', 225000, 'Bicicletas', '/productos/canyon-speedmax-cfr.jpg'],
        ['Specialized Allez Sport', 'Cuadro de aluminio E5, horquilla de carbono FACT y frenos de disco. Ideal para iniciarse en ruta.', 36000, 'Bicicletas', '/productos/allez-sport.jpg'],
        ['Casco S-Works Evade 3', 'Casco aerodinámico de ruta con tecnología MIPS y ventilación mejorada.', 7990, 'Cascos', '/productos/casco-s-works-evade-3.jpg'],
        ['Jersey de Ciclismo Manga Larga', 'Tela transpirable de secado rápido con tres bolsas traseras.', 1199, 'Ropa', $u . '1615387362883-bc09da7b4c0c' . $c],
        ['Desviador Trasero 12V', 'Desviador trasero de 12 velocidades compatible con cassettes de hasta 51 dientes.', 2799, 'Componentes', $u . '1517263975512-e1e9172f466b' . $c],
        ['Rueda de Aluminio 700c', 'Rin de aluminio de doble pared con maza sellada para bicicleta de ruta.', 3299, 'Componentes', $u . '1618762098304-38e6b03db348' . $c],
        ['Cassette 12 Velocidades', 'Cassette de 10 a 51 dientes de acero endurecido.', 1999, 'Componentes', $u . '1525104325683-eb7d21279760' . $c],
        ['Casco MET Codatronca', 'Casco aero de cola corta para triatlón y contrarreloj con visera magnética.', 7200, 'Cascos', '/productos/casco-met-codatronca.jpg'],
        ['Ruedas de Carbono Superteam 50 mm', 'Juego de ruedas 700c de carbono T800 con perfil de 50 mm, compatibles con tubeless.', 11500, 'Componentes', '/productos/ruedas-carbono-superteam.jpg'],
        ['Bib Short Red Bull - BORA - hansgrohe Replica', 'Bib short con gráficos oficiales del equipo, compresión media y badana Body Geometry.', 3500, 'Ropa', '/productos/bib-red-bull-bora.jpg']
    ];
    $stmt = $db->prepare('INSERT OR IGNORE INTO productos (id, nombre, descripcion, precio, categoria, imagen_url) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($iniciales as $i => $p) {
        $stmt->execute([$i + 1, $p[0], $p[1], $p[2], $p[3], $p[4]]);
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
