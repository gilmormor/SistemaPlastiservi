<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
// Upgrade Laravel 9: fideloper/proxy quedo abandonado y el framework trae su
// propio TrustProxies, equivalente. Antes: Fideloper\Proxy\TrustProxies.
// Conserva el mismo respaldo a config('trustedproxy.proxies') que tenia aquel,
// y ese archivo de configuracion no existe en este proyecto.
use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * Sigue en null, igual que antes: HOY NO SE CONFIA EN NINGUN PROXY, asi que
     * las cabeceras X-Forwarded-* se ignoran y ni la IP del cliente ni la
     * deteccion de https cambian respecto de la version anterior.
     *
     * @var array|string
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * Upgrade Laravel 9: Symfony 6 ELIMINO Request::HEADER_X_FORWARDED_ALL, que
     * es lo que habia aqui y hacia que la aplicacion no arrancara (error 500 en
     * todas las rutas). Se listan las cuatro cabeceras que esa constante
     * agrupaba, que es el valor 30, identico al de la version anterior.
     *
     * OJO, COMPROBADO: Laravel 9 NO respeta una mascara combinada. Su
     * getTrustedHeaderNames() compara con un match() contra constantes sueltas,
     * y cualquier combinacion cae en el default, que devuelve el juego completo
     * (valor 62, que suma X-Forwarded-Prefix). O sea que lo declarado aqui
     * documenta la intencion, pero el framework aplica 62. Mientras $proxies
     * siga en null da igual, porque no se confia en ninguna cabecera; el dia que
     * se ponga una IP en $proxies habra que revisar este punto.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO;
}
