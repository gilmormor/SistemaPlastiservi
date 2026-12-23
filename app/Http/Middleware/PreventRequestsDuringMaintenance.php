<?php

namespace App\Http\Middleware;

// Upgrade Laravel 10: Illuminate\Foundation\Http\Middleware\CheckForMaintenanceMode
// desaparece (en Laravel 9 ya era solo un alias deprecado). Su reemplazo es
// PreventRequestsDuringMaintenance, con el mismo comportamiento y el mismo $except.
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * The URIs that should be reachable while maintenance mode is enabled.
     *
     * @var array
     */
    protected $except = [
        //
    ];
}
