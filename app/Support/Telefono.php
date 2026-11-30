<?php

namespace App\Support;

/**
 * Teléfono legible en las listas del panel (27/11/2026, QA-48): Pacientes y
 * Usuarios mostraban "5550100001" mientras el resto del sistema mostraba
 * "755 113 1833". Mismo formato 3-3-4 que la agenda pública (app.js).
 */
class Telefono
{
    /** "5550100001" → "555 010 0001". Lo que no tenga 10 dígitos se muestra tal cual. */
    public static function legible(?string $telefono, string $vacio = '—'): string
    {
        $telefono = trim((string) $telefono);

        if ($telefono === '') {
            return $vacio;
        }

        $digitos = preg_replace('/\D/', '', $telefono);

        return strlen($digitos) === 10
            ? substr($digitos, 0, 3).' '.substr($digitos, 3, 3).' '.substr($digitos, 6)
            : $telefono;
    }
}
