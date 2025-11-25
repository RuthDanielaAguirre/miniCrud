<?php
// -----------------------------------------------------------------------------
// Mini CRUD AJAX — API del servidor
// Archivo: /api.php
// -----------------------------------------------------------------------------

header('Content-Type: application/json; charset=utf-8');

$rutaArchivoDatosJson = __DIR__ . '/storage/data.json';

// -----------------------------------------------------------------------------
// Funciones auxiliares
// -----------------------------------------------------------------------------

function leerArchivoJson(string $ruta): array {
    if (!file_exists($ruta)) return [];
    $contenido = file_get_contents($ruta);
    return json_decode($contenido, true) ?? [];
}

function guardarArchivoJson(string $ruta, array $datos): void {
    file_put_contents($ruta, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
}

function responder_json_exito(array $datos, int $codigoHttp = 200): void {
    http_response_code($codigoHttp);
    echo json_encode(['ok' => true, 'data' => $datos], JSON_UNESCAPED_UNICODE);
    exit;
}

function responder_json_error(string $mensajeError, int $codigoHttp = 400): void {
    http_response_code($codigoHttp);
    echo json_encode(['ok' => false, 'error' => $mensajeError], JSON_UNESCAPED_UNICODE);
    exit;
}

function existeEmailDuplicado(array $usuarios, string $emailNormalizado): bool {
    foreach ($usuarios as $u) {
        if (isset($u['email']) && mb_strtolower($u['email']) === $emailNormalizado) {
            return true;
        }
    }
    return false;
}

function obtenerSiguienteId(array $usuarios): int {
    if (empty($usuarios)) return 1;
    $maxId = max(array_column($usuarios, 'id'));
    return $maxId + 1;
}

// -----------------------------------------------------------------------------
// Cargar datos y detectar acción
// -----------------------------------------------------------------------------

$listaUsuarios = leerArchivoJson($rutaArchivoDatosJson);
$metodoHttpRecibido = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$accionSolicitada = $_GET['action'] ?? '';

// -----------------------------------------------------------------------------
// LISTAR usuarios: GET /api.php?action=list
// -----------------------------------------------------------------------------

if ($metodoHttpRecibido === 'GET' && $accionSolicitada === 'list') {
    responder_json_exito($listaUsuarios);
}

// -----------------------------------------------------------------------------
// CREAR usuario: POST /api.php?action=create
// -----------------------------------------------------------------------------

if ($metodoHttpRecibido === 'POST' && $accionSolicitada === 'create') {
    $cuerpoBruto = file_get_contents('php://input');
    $datosDecodificados = json_decode($cuerpoBruto, true) ?? [];
    
    $nombreUsuarioNuevo = trim($datosDecodificados['nombre'] ?? '');
    $correoUsuarioNuevo = trim($datosDecodificados['email'] ?? '');
    $passwordUsuarioNuevo = trim($datosDecodificados['password'] ?? '');
    $rolUsuarioNuevo = trim($datosDecodificados['rol'] ?? 'usuario');
    
    $correoNormalizado = mb_strtolower($correoUsuarioNuevo);
    
    // Validaciones
    if ($nombreUsuarioNuevo === '' || $correoUsuarioNuevo === '') {
        responder_json_error('Los campos "nombre" y "email" son obligatorios.', 422);
    }
    
    if (!filter_var($correoUsuarioNuevo, FILTER_VALIDATE_EMAIL)) {
        responder_json_error('El campo "email" no tiene un formato válido.', 422);
    }
    
    if (mb_strlen($nombreUsuarioNuevo) > 60) {
        responder_json_error('El campo "nombre" excede los 60 caracteres.', 422);
    }
    
    if (mb_strlen($correoUsuarioNuevo) > 120) {
        responder_json_error('El campo "email" excede los 120 caracteres.', 422);
    }
    
    if (existeEmailDuplicado($listaUsuarios, $correoNormalizado)) {
        responder_json_error('Ya existe un usuario con ese email.', 409);
    }
    
    // Crear usuario
    $nuevoUsuario = [
        'id' => obtenerSiguienteId($listaUsuarios),
        'nombre' => $nombreUsuarioNuevo,
        'email' => $correoNormalizado,
        'password' => $passwordUsuarioNuevo !== '' 
            ? password_hash($passwordUsuarioNuevo, PASSWORD_DEFAULT)
            : password_hash('password123', PASSWORD_DEFAULT),
        'rol' => $rolUsuarioNuevo
    ];
    
    $listaUsuarios[] = $nuevoUsuario;
    guardarArchivoJson($rutaArchivoDatosJson, $listaUsuarios);
    responder_json_exito($listaUsuarios, 201);
}

// -----------------------------------------------------------------------------
// ELIMINAR usuario: POST /api.php?action=delete
// -----------------------------------------------------------------------------

if ($metodoHttpRecibido === 'POST' && $accionSolicitada === 'delete') {
    $cuerpoBruto = file_get_contents('php://input');
    $datosDecodificados = json_decode($cuerpoBruto, true) ?? [];
    
    $idAEliminar = $datosDecodificados['id'] ?? null;
    
    if (!$idAEliminar) {
        responder_json_error('ID no proporcionado.', 422);
    }
    
    $listaUsuarios = array_filter($listaUsuarios, fn($u) => $u['id'] != $idAEliminar);
    $listaUsuarios = array_values($listaUsuarios);
    
    guardarArchivoJson($rutaArchivoDatosJson, $listaUsuarios);
    responder_json_exito($listaUsuarios);
}

// -----------------------------------------------------------------------------
// ACTUALIZAR usuario: POST /api.php?action=update
// -----------------------------------------------------------------------------

if ($metodoHttpRecibido === 'POST' && $accionSolicitada === 'update') {
    $cuerpoBruto = file_get_contents('php://input');
    $datosDecodificados = json_decode($cuerpoBruto, true) ?? [];
    
    $idAActualizar = $datosDecodificados['id'] ?? null;
    $nombreNuevo = trim($datosDecodificados['nombre'] ?? '');
    $emailNuevo = trim($datosDecodificados['email'] ?? '');
    $passwordNuevo = trim($datosDecodificados['password'] ?? '');
    
    if (!$idAActualizar) {
        responder_json_error('ID no proporcionado.', 422);
    }
    
    if ($nombreNuevo === '' || $emailNuevo === '') {
        responder_json_error('Los campos "nombre" y "email" son obligatorios.', 422);
    }
    
    foreach ($listaUsuarios as &$usuario) {
        if ($usuario['id'] == $idAActualizar) {
            $usuario['nombre'] = $nombreNuevo;
            $usuario['email'] = mb_strtolower($emailNuevo);
            if ($passwordNuevo !== '') {
                $usuario['password'] = password_hash($passwordNuevo, PASSWORD_DEFAULT);
            }
            break;
        }
    }
    
    guardarArchivoJson($rutaArchivoDatosJson, $listaUsuarios);
    responder_json_exito($listaUsuarios);
}

// -----------------------------------------------------------------------------
// Acción no válida
// -----------------------------------------------------------------------------

responder_json_error('Acción no válida o método no soportado.', 400);
