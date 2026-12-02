<?php
// Modelo Categoria (CRUD de categorías)
class Categoria
{
    public static function listar()
    {
        return Database::conectar()->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
    }

    public static function buscar($id)
    {
        $st = Database::conectar()->prepare('SELECT id, nombre FROM categorias WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function insertar($nombre)
    {
        $pdo = Database::conectar();
        $pdo->prepare('INSERT INTO categorias (nombre) VALUES (?)')->execute([$nombre]);
        return $pdo->lastInsertId();
    }

    public static function actualizar($id, $nombre)
    {
        Database::conectar()->prepare('UPDATE categorias SET nombre = ? WHERE id = ?')->execute([$nombre, $id]);
    }

    public static function eliminar($id)
    {
        Database::conectar()->prepare('DELETE FROM categorias WHERE id = ?')->execute([$id]);
    }

    public static function contarProductos($id)
    {
        $st = Database::conectar()->prepare('SELECT COUNT(*) FROM productos WHERE categoria_id = ?');
        $st->execute([$id]);
        return (int) $st->fetchColumn();
    }
}
