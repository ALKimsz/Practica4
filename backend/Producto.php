<?php
// Modelo Producto: acceso a la tabla productos con PDO y consultas preparadas
class Producto
{
    private static $base = 'SELECT p.id, p.nombre, p.precio, p.existencias, p.categoria_id, c.nombre AS categoria
                            FROM productos p JOIN categorias c ON c.id = p.categoria_id';

    public static function listar()
    {
        $filas = Database::conectar()->query(self::$base . ' ORDER BY p.id')->fetchAll();
        return array_map('Producto::formatear', $filas);
    }

    public static function buscar($id)
    {
        $st = Database::conectar()->prepare(self::$base . ' WHERE p.id = ?');
        $st->execute([$id]);
        $fila = $st->fetch();
        return $fila ? self::formatear($fila) : null;
    }

    public static function insertar($d)
    {
        $pdo = Database::conectar();
        $st = $pdo->prepare('INSERT INTO productos (nombre, precio, existencias, categoria_id) VALUES (?, ?, ?, ?)');
        $st->execute([$d['nombre'], $d['precio'], $d['existencias'], $d['categoria_id']]);
        return $pdo->lastInsertId();
    }

    public static function actualizar($id, $d)
    {
        $st = Database::conectar()->prepare(
            'UPDATE productos SET nombre = ?, precio = ?, existencias = ?, categoria_id = ? WHERE id = ?');
        $st->execute([$d['nombre'], $d['precio'], $d['existencias'], $d['categoria_id'], $id]);
    }

    public static function eliminar($id)
    {
        $st = Database::conectar()->prepare('DELETE FROM productos WHERE id = ?');
        $st->execute([$id]);
    }

    // Deja los números como números en el JSON
    private static function formatear($f)
    {
        return [
            'id'           => (int) $f['id'],
            'nombre'       => $f['nombre'],
            'precio'       => (float) $f['precio'],
            'existencias'  => (int) $f['existencias'],
            'categoria_id' => (int) $f['categoria_id'],
            'categoria'    => $f['categoria'],
        ];
    }
}
