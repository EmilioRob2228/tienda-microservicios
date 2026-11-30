<?php
header('Content-Type: application/json; charset=utf-8');

$db = new PDO('sqlite:' . __DIR__ . '/data/usuarios.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    correo TEXT NOT NULL UNIQUE,
    contrasena TEXT NOT NULL,
    rol TEXT NOT NULL DEFAULT 'cliente',
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

$secret = getenv('JWT_SECRET') ?: 'clave-local';
$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$body = json_decode(file_get_contents('php://input'), true) ?? [];

function responder($codigo, $datos)
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function base64url($texto)
{
    return rtrim(strtr(base64_encode($texto), '+/', '-_'), '=');
}

function generarToken($usuario, $secret)
{
    $header = base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64url(json_encode([
        'sub' => $usuario['id'],
        'correo' => $usuario['correo'],
        'rol' => $usuario['rol'],
        'exp' => time() + 3600 * 8
    ]));
    $firma = base64url(hash_hmac('sha256', "$header.$payload", $secret, true));
    return "$header.$payload.$firma";
}

try {
    if ($method === 'POST' && $path === '/api/usuarios/registro') {
        if (empty($body['nombre']) || empty($body['correo']) || empty($body['contrasena'])) {
            responder(400, ['error' => 'nombre, correo y contrasena son obligatorios']);
        }
        $existe = $db->prepare('SELECT id FROM usuarios WHERE correo = ?');
        $existe->execute([$body['correo']]);
        if ($existe->fetch()) {
            responder(400, ['error' => 'El correo ya está registrado']);
        }
        $stmt = $db->prepare('INSERT INTO usuarios (nombre, correo, contrasena) VALUES (?, ?, ?)');
        $stmt->execute([$body['nombre'], $body['correo'], password_hash($body['contrasena'], PASSWORD_BCRYPT)]);
        responder(201, [
            'id' => (int) $db->lastInsertId(),
            'nombre' => $body['nombre'],
            'correo' => $body['correo'],
            'rol' => 'cliente'
        ]);
    }

    if ($method === 'POST' && $path === '/api/usuarios/login') {
        $stmt = $db->prepare('SELECT * FROM usuarios WHERE correo = ?');
        $stmt->execute([$body['correo'] ?? '']);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario || !password_verify($body['contrasena'] ?? '', $usuario['contrasena'])) {
            responder(400, ['error' => 'Credenciales inválidas']);
        }
        responder(200, [
            'token' => generarToken($usuario, $secret),
            'usuario' => [
                'id' => (int) $usuario['id'],
                'nombre' => $usuario['nombre'],
                'correo' => $usuario['correo'],
                'rol' => $usuario['rol']
            ]
        ]);
    }

    if ($method === 'GET' && preg_match('#^/api/usuarios/(\d+)$#', $path, $m)) {
        $stmt = $db->prepare('SELECT id, nombre, correo, rol, creado_en FROM usuarios WHERE id = ?');
        $stmt->execute([$m[1]]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) {
            responder(404, ['error' => 'Usuario no encontrado']);
        }
        $usuario['id'] = (int) $usuario['id'];
        responder(200, $usuario);
    }

    responder(404, ['error' => 'Ruta no encontrada']);
} catch (Throwable $e) {
    responder(500, ['error' => $e->getMessage()]);
}
