<?php
// Punto de entrada de la API. URL base: http://localhost:8000/index.php
require_once 'config.php';
require_once 'Database.php';
require_once 'JsonView.php';
require_once 'Categoria.php';
require_once 'Producto.php';
require_once 'CategoriaController.php';
require_once 'ProductoController.php';

// Si ocurre un error inesperado se devuelve un 500 sin mostrar detalles
set_exception_handler(function ($e) {
    error_log($e);
    JsonView::error(500, 'Error interno del servidor.');
});

// CORS: solo se permiten los orígenes de la lista
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origen, ORIGENES_PERMITIDOS, true)) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}
$metodo = $_SERVER['REQUEST_METHOD'];
if ($metodo === 'OPTIONS') {      // petición previa (preflight) del navegador
    http_response_code(204);
    exit;
}

// Rutas: /productos, /productos/{id}, /categorias, /categorias/{id}
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$posicion = strpos($uri, 'index.php');
$ruta = $posicion !== false ? substr($uri, $posicion + strlen('index.php')) : '';
$partes = explode('/', trim($ruta, '/'));
$recurso = $partes[0];
$id = $partes[1] ?? null;

if ($recurso === 'productos') {
    ProductoController::manejar($metodo, $id);
} elseif ($recurso === 'categorias') {
    CategoriaController::manejar($metodo, $id);
} else {
    JsonView::error(404, 'Recurso no encontrado.');
}
