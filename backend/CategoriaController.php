<?php
// Controlador de categorías (CRUD del ejemplo, conservado)
class CategoriaController
{
    public static function manejar($metodo, $id)
    {
        switch ($metodo) {
            case 'GET':
                if ($id === null) {
                    JsonView::responder(200, Categoria::listar());
                }
                JsonView::responder(200, self::obtener($id));

            case 'POST':
                $nombre = self::leerNombre();
                try {
                    $nuevoId = Categoria::insertar($nombre);
                } catch (PDOException $e) {
                    self::conflicto($e);
                }
                JsonView::responder(201, Categoria::buscar($nuevoId));

            case 'PUT':
                $categoria = self::obtener($id);
                $nombre = self::leerNombre();
                try {
                    Categoria::actualizar($categoria['id'], $nombre);
                } catch (PDOException $e) {
                    self::conflicto($e);
                }
                JsonView::responder(200, Categoria::buscar($categoria['id']));

            case 'DELETE':
                $categoria = self::obtener($id);
                // No se puede eliminar una categoría que tenga productos
                $cantidad = Categoria::contarProductos($categoria['id']);
                if ($cantidad > 0) {
                    JsonView::error(409, 'No se puede eliminar la categoría "' . $categoria['nombre'] .
                        '" porque tiene ' . $cantidad . ' producto(s) asociado(s).');
                }
                Categoria::eliminar($categoria['id']);
                JsonView::responder(204);

            default:
                JsonView::error(405, 'Método no permitido.');
        }
    }

    private static function obtener($id)
    {
        $categoria = ($id !== null && ctype_digit($id)) ? Categoria::buscar((int) $id) : null;
        if (!$categoria) {
            JsonView::error(404, 'La categoría no existe.');
        }
        return $categoria;
    }

    private static function leerNombre()
    {
        $datos = json_decode(file_get_contents('php://input'), true);
        $nombre = is_array($datos) && isset($datos['nombre']) && is_string($datos['nombre']) ? trim($datos['nombre']) : '';
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            JsonView::error(422, 'Datos inválidos.', ['nombre' => 'El nombre es obligatorio y puede tener hasta 100 caracteres.']);
        }
        return $nombre;
    }

    // Nombre de categoría repetido -> 409
    private static function conflicto($e)
    {
        if ($e->getCode() === '23000') {
            JsonView::error(409, 'Ya existe una categoría con ese nombre.');
        }
        throw $e;
    }
}
