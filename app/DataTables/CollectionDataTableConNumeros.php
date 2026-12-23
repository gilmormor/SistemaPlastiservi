<?php

namespace App\DataTables;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Yajra\DataTables\CollectionDataTable;

/**
 * Upgrade Laravel 10 / yajra 10: restaura la busqueda global por numeros.
 *
 * yajra 9 convertia a texto los valores numericos antes de buscarlos:
 *
 *     if (! $value || is_array($value)) {
 *         if (! is_numeric($value)) { continue; }
 *         $value = (string) $value;
 *     }
 *
 * yajra 10 los descarta sin mas (CollectionDataTable::globalSearch):
 *
 *     if (! is_string($value)) { continue; }
 *
 * Como DB::select() devuelve enteros de verdad, con yajra 10 la caja de busqueda
 * de la grilla dejaba de encontrar CUALQUIER columna numerica: N de cotizacion,
 * de nota de venta, de OT, folios, cantidades y precios. Medido contra la rama de
 * trabajo: buscar un numero daba 14 filas con yajra 9 y 0 filas con yajra 10,
 * mientras que la busqueda por texto daba 50 en las dos.
 *
 * Afecta a las ~190 llamadas datatables($array) y a las 6 datatables()->collection()
 * del proyecto, es decir casi todas las pantallas de consulta. Se arregla en un
 * solo punto registrando este motor en config('datatables.engines.collection')
 * desde AppServiceProvider, en vez de tocar 150 controladores.
 *
 * La busqueda POR COLUMNA y el motor ->eloquent() no estaban afectados: alli el
 * filtro se hace en SQL con LIKE.
 */
class CollectionDataTableConNumeros extends CollectionDataTable
{
    /**
     * Igual que el de yajra 10, pero convirtiendo a texto los valores numericos
     * en lugar de descartarlos.
     *
     * @param  string  $keyword
     * @return void
     */
    protected function globalSearch(string $keyword): void
    {
        $keyword = $this->config->isCaseInsensitive() ? Str::lower($keyword) : $keyword;

        $this->collection = $this->collection->filter(function ($row) use ($keyword) {
            $data = $this->serialize($row);
            foreach ($this->request->searchableColumnIndex() as $index) {
                $column = $this->getColumnName($index);
                $value = Arr::get($data, $column);

                if (! is_string($value)) {
                    // Lo que hacia yajra 9: un numero se busca como texto.
                    if (! is_numeric($value)) {
                        continue;
                    }
                    $value = (string) $value;
                }

                $value = $this->config->isCaseInsensitive() ? Str::lower($value) : $value;

                if (Str::contains($value, $keyword)) {
                    return true;
                }
            }

            return false;
        });
    }
}
