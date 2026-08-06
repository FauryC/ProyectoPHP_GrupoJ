<?php

namespace Utilities;

/**
 * El motor de plantillas (Views\Renderer) sustituye {{variable}}
 * tal cual, SIN escapar HTML. Por lo tanto cualquier dato que
 * venga de un usuario (inputs de formulario, nombres, títulos de
 * libros, etc.) y se vaya a mostrar de vuelta en una vista debe
 * pasar por Html::e() antes de entrar al arreglo de datos de la
 * vista, para evitar XSS almacenado o reflejado.
 */
class Html
{
    public static function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    // Aplica e() a todos los valores string de un arreglo plano
    // (no recursivo), útil para escapar de una sola vez los
    // arreglos que se le pasan al Renderer.
    public static function escapeArray(array $data): array
    {
        $escaped = [];
        foreach ($data as $key => $value) {
            $escaped[$key] = is_string($value) ? self::e($value) : $value;
        }
        return $escaped;
    }
}
