<?php

namespace App\Models\Concerns;

use DateTimeInterface;

/**
 * Upgrade Laravel 7: el framework cambió la serialización de fechas a formato
 * ISO-8601 (ej: 2026-12-23T14:30:00.000000Z). Este trait conserva el formato
 * anterior de Laravel 6 (Y-m-d H:i:s) para no romper los AJAX/JS existentes
 * que esperan ese formato al recibir modelos como JSON.
 */
trait SerializaFechasLegacy
{
    /**
     * Prepara una fecha para serialización en arrays/JSON.
     *
     * @param  \DateTimeInterface  $date
     * @return string
     */
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
