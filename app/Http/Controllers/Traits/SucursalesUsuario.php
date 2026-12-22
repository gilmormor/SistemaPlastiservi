<?php

namespace App\Http\Controllers\Traits;

use App\Models\Seguridad\Usuario;

/**
 * Sucursales a las que el usuario conectado tiene acceso.
 *
 * Existe para que las pantallas de CC acoten SIEMPRE lo que muestran a las
 * sucursales del usuario. Ojo con la trampa de siempre: filtrar el select de
 * sucursal no es el permiso. Aunque la pantalla no ofrezca una sucursal ajena,
 * la peticion puede traerla a mano, y si el WHERE solo la aplica "cuando viene"
 * entonces quien no manda nada termina viendo todas. El WHERE tiene que volver
 * a exigir las del usuario en todos los casos.
 *
 * Va en un trait nuevo y no en los modelos Usuario o Sucursal, que existen en
 * la rama de produccion: asi este codigo no la alcanza.
 */
trait SucursalesUsuario
{
    /**
     * IDs de las sucursales del usuario conectado.
     *
     * Devuelve [0] cuando no tiene ninguna asignada: un IN () vacio es un error
     * de sintaxis en MySQL, y con [0] la consulta no devuelve nada, que es lo
     * correcto para un usuario sin sucursales.
     */
    protected function sucursalesDelUsuario()
    {
        $aux_ids = Usuario::findOrFail(auth()->id())->sucursales->pluck('id')->toArray();
        return !empty($aux_ids) ? array_map('intval', $aux_ids) : [0];
    }

    /**
     * Trozo de SQL "campo IN (?,?,...)" con sus parametros, ya acotado.
     * Si la peticion pide una sucursal y es suya, se usa esa sola; si pide una
     * ajena -o no pide ninguna- se usan todas las suyas, nunca el universo.
     *
     * @return array [string $sql, array $params]
     */
    protected function condicionSucursal($campo, $sucursalPedida = null)
    {
        $aux_ids = $this->sucursalesDelUsuario();
        if ($sucursalPedida && in_array((int) $sucursalPedida, $aux_ids)) {
            $aux_ids = [(int) $sucursalPedida];
        }
        $aux_ph = implode(',', array_fill(0, count($aux_ids), '?'));
        return ["{$campo} IN ({$aux_ph})", $aux_ids];
    }
}
