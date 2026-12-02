<?php
// Vista JSON: todas las respuestas de la API salen por aquí
class JsonView
{
    public static function responder($codigo, $datos = null)
    {
        http_response_code($codigo);
        if ($datos !== null) {          // el 204 no lleva cuerpo
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public static function error($codigo, $mensaje, $errores = [])
    {
        $respuesta = ['error' => $mensaje];
        if ($errores) {
            $respuesta['errores'] = $errores;
        }
        self::responder($codigo, $respuesta);
    }
}
