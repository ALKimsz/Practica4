<?php
// Controlador de productos: recibe la solicitud, valida, llama al modelo y responde con el código HTTP
class ProductoController
{
    public static function manejar($metodo, $id)
    {
        switch ($metodo) {
            case 'GET':
                if ($id === null) {
                    JsonView::responder(200, Producto::listar());                 // 200: listado
                }
                JsonView::responder(200, self::obtener($id));                     // 200: detalle

            case 'POST':
                $datos = self::validar(self::leerJson());
                $nuevoId = Producto::insertar($datos);
                JsonView::responder(201, Producto::buscar($nuevoId));             // 201: creado

            case 'PUT':
                $producto = self::obtener($id);                                   // 404 si no existe
                $datos = self::validar(self::leerJson());
                Producto::actualizar($producto['id'], $datos);
                JsonView::responder(200, Producto::buscar($producto['id']));      // 200: actualizado

            case 'DELETE':
                $producto = self::obtener($id);                                   // 404 si no existe
                Producto::eliminar($producto['id']);
                JsonView::responder(204);                                         // 204: sin cuerpo

            default:
                JsonView::error(405, 'Método no permitido.');
        }
    }

    // Busca el producto o responde 404
    private static function obtener($id)
    {
        $producto = ($id !== null && ctype_digit($id)) ? Producto::buscar((int) $id) : null;
        if (!$producto) {
            JsonView::error(404, 'El producto no existe.');
        }
        return $producto;
    }

    private static function leerJson()
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        if (!is_array($datos)) {
            JsonView::error(400, 'El cuerpo de la solicitud no es un JSON válido.');
        }
        return $datos;
    }

    // Valida nombre, precio, existencias y categoría. Si algo falla responde 422.
    private static function validar($d)
    {
        $errores = [];

        // nombre: obligatorio, máximo 100 caracteres
        $nombre = isset($d['nombre']) && is_string($d['nombre']) ? trim($d['nombre']) : '';
        if ($nombre === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre no puede tener más de 100 caracteres.';
        }

        // precio: número no negativo con máximo dos decimales
        $precio = $d['precio'] ?? null;
        if (!is_numeric($precio) || is_bool($precio)) {
            $errores['precio'] = 'El precio es obligatorio y debe ser un número.';
        } elseif ($precio < 0) {
            $errores['precio'] = 'El precio no puede ser negativo.';
        } elseif (round($precio, 2) != $precio) {
            $errores['precio'] = 'El precio solo puede tener hasta dos decimales.';
        } elseif ($precio > 9999999999.99) {
            $errores['precio'] = 'El precio es demasiado grande.';
        }

        // existencias: entero no negativo
        $existencias = $d['existencias'] ?? null;
        if (!is_int($existencias)) {
            $errores['existencias'] = 'Las existencias deben ser un número entero.';
        } elseif ($existencias < 0) {
            $errores['existencias'] = 'Las existencias no pueden ser negativas.';
        }

        // categoría: debe existir
        $categoriaId = $d['categoria_id'] ?? null;
        if (!is_int($categoriaId) || !Categoria::buscar($categoriaId)) {
            $errores['categoria_id'] = 'La categoría no existe.';
        }

        if ($errores) {
            JsonView::error(422, 'Datos inválidos.', $errores);
        }
        return [
            'nombre'       => $nombre,
            'precio'       => $precio,
            'existencias'  => $existencias,
            'categoria_id' => $categoriaId,
        ];
    }
}
