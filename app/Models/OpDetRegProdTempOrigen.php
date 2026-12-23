<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Trazabilidad entre etapas — RESERVA (lado temp).
 * Cada fila indica de qué lote aprobado (opdetregprod de la etapa anterior)
 * tomó material un registro temporal de producción, y cuánto (kg/cant).
 * Asignación automática por FIFO al guardar el registro del operario.
 */
class OpDetRegProdTempOrigen extends Model
{
    // Upgrade Laravel 7: conserva formato de fechas Y-m-d H:i:s en JSON
    use \App\Models\Concerns\SerializaFechasLegacy;

    protected $table = 'opdetregprodtemp_origen';

    protected $fillable = [
        'opdetregprodtemp_id',
        'opdetregprod_id',
        'kg',
        'scrap',
        'cant',
    ];

    // Registro temp de la etapa actual (hijo)
    public function opdetregprodtemp()
    {
        return $this->belongsTo(OpDetRegProdTemp::class, 'opdetregprodtemp_id');
    }

    // Lote aprobado de la etapa anterior (padre/origen)
    public function lote()
    {
        return $this->belongsTo(OpDetRegProd::class, 'opdetregprod_id');
    }

    /**
     * Asigna automáticamente (FIFO) los lotes de la etapa anterior que consume
     * un registro temporal de producción. Borra las asignaciones previas del temp
     * y las recrea según los kg de entrada actuales (kgent).
     *
     * Reglas:
     *  - FIFO: lote aprobado más antiguo primero (id ASC; la regla de aprobación
     *    ASC garantiza que id menor = aprobado antes).
     *  - saldo lote = kgprod − consumos definitivos − reservas de temps vigentes
     *    (ver reservasVigentes(): no eliminados y aun sin aprobar, NULL incluido;
     *    los aprobados ya tienen su fila definitiva y cuentan como consumo).
     *  - Primera etapa (sin etapa anterior): no asigna nada.
     *  - Si los lotes no cubren kgent (ej. datos históricos sin detalle), asigna
     *    lo que alcance y el resto queda sin origen. NUNCA lanza excepción:
     *    la trazabilidad es contabilidad paralela, no debe bloquear al operario.
     *
     * Debe llamarse DENTRO de la transacción de guardar/actualizar.
     */
    public static function asignarFifo(OpDetRegProdTemp $temp)
    {
        // R1: las muestras físicas no consumen lotes de la etapa anterior
        if ($temp->es_muestra) {
            self::where('opdetregprodtemp_id', $temp->id)->delete();
            return;
        }

        // Reasignación limpia: borrar reservas previas de este temp (si las hay)
        self::where('opdetregprodtemp_id', $temp->id)->delete();

        // Ubicar la etapa anterior del mismo op (misma lógica de "orden" que usa
        // OpDetRegProdTempAprobSupController para hallar la etapa siguiente)
        $opdet = $temp->opdet;
        if (!$opdet || !$opdet->areaproduccionsucetapaprod) return;
        $ordenActual = $opdet->areaproduccionsucetapaprod->orden;

        $opdetAnterior = null;
        $ordenAnterior = null;
        foreach ($opdet->op->opdets as $od) {
            $orden = $od->areaproduccionsucetapaprod ? $od->areaproduccionsucetapaprod->orden : null;
            // La etapa anterior es la de mayor orden entre las menores al actual
            if ($orden !== null && $orden < $ordenActual
                && ($ordenAnterior === null || $orden > $ordenAnterior)) {
                $ordenAnterior = $orden;
                $opdetAnterior = $od;
            }
        }
        if (!$opdetAnterior) return; // primera etapa: el origen vendrá del módulo MP (futuro)

        // Lotes aprobados de la etapa anterior, FIFO (más antiguo primero).
        // Se excluyen muestras físicas (es_muestra=1): no son producción disponible.
        $lotes = OpDetRegProd::where('opdet_id', $opdetAnterior->id)
            ->where('es_muestra', 0)
            ->whereNull('deleted_at')
            ->orderBy('id', 'asc')
            ->get();

        $restanteKg = (float) $temp->kgent;   // lo que esta etapa consume de la anterior
        $kgentTotal = (float) $temp->kgent;   // base para prorratear cantent

        foreach ($lotes as $lote) {
            if ($restanteKg <= 0) break;

            /* Era la TERCERA copia del mismo calculo -consumos definitivos mas
               reservas de temps vigentes-, escrita aqui palabra por palabra. Se
               llama al unico sitio que lo define, para que el FIFO y lo que el
               operario ve en pantalla no puedan contar distinto. Sin
               $excludeTempId porque unas lineas mas arriba ya se borraron las
               reservas previas de este temp: no hay nada propio que excluir. */
            $disponible = self::saldoDeLote($lote)['disponible'];
            if ($disponible <= 0) continue;

            $tomarKg = min($disponible, $restanteKg);
            self::create([
                'opdetregprodtemp_id' => $temp->id,
                'opdetregprod_id'     => $lote->id,
                'kg'                  => round($tomarKg, 2),
                // cantent prorrateada según los kg tomados de este lote
                'cant'                => $kgentTotal > 0
                    ? round((float) $temp->cantent * $tomarKg / $kgentTotal, 2)
                    : 0,
            ]);
            $restanteKg -= $tomarKg;
        }
        // Si $restanteKg > 0: lotes sin detalle suficiente (histórico) — queda sin origen.
    }

    /**
     * Encuentra la etapa (opdet) anterior a la del opdet dado, dentro del mismo OP.
     * Misma lógica que usa asignarFifo() para ubicar la etapa de origen.
     */
    public static function opdetAnterior(OpDet $opdet)
    {
        if (!$opdet->areaproduccionsucetapaprod) return null;
        $ordenActual = $opdet->areaproduccionsucetapaprod->orden;

        $opdetAnterior = null;
        $ordenAnterior = null;
        foreach ($opdet->op->opdets as $od) {
            $orden = $od->areaproduccionsucetapaprod ? $od->areaproduccionsucetapaprod->orden : null;
            if ($orden !== null && $orden < $ordenActual
                && ($ordenAnterior === null || $orden > $ordenAnterior)) {
                $ordenAnterior = $orden;
                $opdetAnterior = $od;
            }
        }
        return $opdetAnterior;
    }

    /**
     * Las reservas que todavia pesan sobre un lote: las de registros vivos que
     * aun no aprueba el supervisor. Devuelve el BUILDER, no el total, porque
     * hay dos usos -sumar los kg y listar quien los tiene- y escribir la
     * condicion dos veces es pedir que un dia dejen de cuadrar entre si: el
     * texto diria "apartado por 300 kg" y el desglose sumaria otra cosa.
     */
    public static function reservasVigentes($opdetregprod_id, $excludeTempId = null)
    {
        $aux_query = self::where('opdetregprod_id', $opdetregprod_id)
            ->whereHas('opdetregprodtemp', function ($q) {
                /* El NULL hay que nombrarlo: en MySQL `aprobstatus != 2` es
                   NULL -o sea, falso- cuando el campo esta en NULL.

                   Y en NULL nace TODO registro: la columna es nullable sin
                   default, ningun formulario la envia y create($request->all())
                   no la fija; se queda asi hasta que enviaraprob() la pone en 1.
                   Con el != 2 a secas, entonces, NINGUN registro sin enviar
                   apartaba nada: el operario A registraba el lote entero, no lo
                   enviaba, y el operario B lo veia con saldo completo. Los dos
                   consumian el mismo material.

                   El resto del proyecto ya cuenta asi -la trazabilidad y los
                   destinos del lote incluyen los NULL-, de modo que esa pantalla
                   mostraba el lote consumido mientras esta lo daba libre. */
                $q->whereNull('deleted_at')
                  ->where(function ($q2) {
                      $q2->whereNull('aprobstatus')->orWhere('aprobstatus', '<>', 2);
                  });
            });
        if ($excludeTempId) {
            $aux_query->where('opdetregprodtemp_id', '!=', $excludeTempId);
        }
        return $aux_query;
    }

    /**
     * Saldo de UN lote: lo que produjo, menos lo que ya consumieron los
     * registros aprobados, menos lo que tienen apartado los registros que aun
     * esperan al supervisor. Vive aqui, en un solo sitio, porque lo usan dos
     * caminos que tienen que contar igual: la lista de lotes disponibles y el
     * mensaje que explica por que un lote no esta en ella.
     *
     * $excludeTempId: al EDITAR un registro, su propia reserva no cuenta (se
     * re-crea al guardar), igual que en lotesDisponibles().
     */
    public static function saldoDeLote($lote, $excludeTempId = null)
    {
        $aux_consumido = (float) OpDetRegProdOrigen::where('opdetregprod_origen_id', $lote->id)->sum('kg');
        $aux_reservado = (float) self::reservasVigentes($lote->id, $excludeTempId)->sum('kg');

        return [
            'kgprod'     => (float) $lote->kgprod,
            'consumido'  => $aux_consumido,
            'reservado'  => $aux_reservado,
            'disponible' => max((float) $lote->kgprod - $aux_consumido - $aux_reservado, 0),
        ];
    }

    /**
     * Nombre de quien hizo un registro de produccion, temporal o definitivo.
     *
     * Primero el OPERARIO, que es quien responde: a la maquina se entra con un
     * usuario compartido por turno -"mezclas", "extrusion"-, asi que el nombre
     * del usuario no dice quien fue. El usuario va detras, que sirve para saber
     * desde donde se registro, y solo si aporta algo distinto.
     *
     * Una sola definicion para las dos pantallas que lo muestran: el desglose
     * de lo apartado y el selector de lotes de origen.
     *
     * Espera un registro de produccion -OpDetRegProdTemp u OpDetRegProd- con
     * las relaciones usuario() y operario(). Devuelve null si no hay ninguno
     * de los dos nombres: el llamador decide que poner en su lugar.
     */
    public static function quienRegistro($registro)
    {
        $aux_oper = optional($registro->operario)->nombre;
        $aux_usu  = optional($registro->usuario)->nombre;

        if ($aux_oper and $aux_usu and $aux_oper != $aux_usu) {
            /* Con guion y no entre parentesis: detras puede ir el estado, que
               ya los usa, y dos parentesis seguidos se leen mal. */
            return $aux_oper . ' — usuario ' . $aux_usu;
        }
        return $aux_oper ?: ($aux_usu ?: null);
    }

    /**
     * Quien tiene apartado un lote y en que estado, una frase por registro.
     * Devuelve [] si no hay nada apartado.
     *
     * Vive aparte de motivoNoDisponible() porque la ficha de confirmacion de
     * regprodlote lo muestra TAMBIEN cuando queda saldo -para que el operario
     * sepa con cuanto cuenta antes de ir a la maquina-, y ese metodo solo habla
     * cuando ya no queda nada.
     */
    public static function detalleReservas($lote, $excludeTempId = null)
    {
        $aux_num = function ($n) { return number_format($n, 2, ',', '.'); };

        $aux_quien = [];
        foreach (self::reservasVigentes($lote->id, $excludeTempId)
                     ->with(['opdetregprodtemp.usuario', 'opdetregprodtemp.operario'])
                     ->get() as $aux_r) {
            $aux_t = $aux_r->opdetregprodtemp;
            if (!$aux_t) { continue; }
            /* aprobstatus: null/0 = registrado sin enviar; 1 = esperando al
               supervisor; 3 = rechazado, el operario tiene que corregirlo. */
            if ($aux_t->aprobstatus == 1)      { $aux_est = 'esperando aprobación'; }
            /* Rechazado se dice como "pendiente de corregir": al operario que
               pregunta le basta saber a quien acudir, y no hace falta airear a
               media planta que a un compañero le rechazaron su registro. */
            elseif ($aux_t->aprobstatus == 3)  { $aux_est = 'pendiente de corregir'; }
            else                               { $aux_est = 'registrado, sin enviar a aprobación'; }

            $aux_nom = self::quienRegistro($aux_t) ?: 'otro operario';

            $aux_quien[] = $aux_num((float) $aux_r->kg) . ' kg por ' . $aux_nom
                         . ' (' . $aux_est . ')';
        }
        return $aux_quien;
    }

    /**
     * Por que un lote no se puede tomar, dicho en palabras y con los numeros.
     * Devuelve cadena vacia si SI se puede tomar.
     *
     * Antes el operario recibia "El lote X no esta disponible" a secas y no
     * tenia como saber si el lote estaba agotado o si otro compañero lo tenia
     * apartado con un registro sin aprobar. Un usuario perdio un dia entero
     * por eso.
     */
    public static function motivoNoDisponible($lote, $excludeTempId = null)
    {
        $aux_s = self::saldoDeLote($lote, $excludeTempId);
        /* round(,2) y no el valor crudo: es EXACTAMENTE la misma puerta que usa
           lotesDisponibles() para dejar un lote fuera de la lista. Con el valor
           crudo, un lote con 0,004 kg quedaba fuera de la lista pero aqui daba
           "si esta disponible", y el operario terminaba leyendo que su lote no
           era de esa etapa, lo cual era falso. */
        if (round($aux_s['disponible'], 2) > 0) {
            return '';
        }

        $aux_num = function ($n) { return number_format($n, 2, ',', '.'); };

        /* Un lote que nunca tuvo kilos no esta "procesado por completo": no se
           puede repartir en kg lo que se conto solo en unidades. Decirle al
           operario que se consumieron 0,00 de 0,00 kg seria mentirle, y este
           mensaje existe justamente para que deje de pasar eso. */
        if ($aux_s['kgprod'] <= 0) {
            return 'no tiene kilos registrados en la etapa anterior, así que no hay'
                 . ' material que repartir. Consulte con el supervisor.';
        }

        /* Agotado: se lo llevaron registros YA aprobados. No hay vuelta atras
           por pantalla; el lote dio todo lo que tenia. */
        if ($aux_s['reservado'] <= 0) {
            return 'ya fue procesado por completo: de ' . $aux_num($aux_s['kgprod'])
                 . ' kg producidos se consumieron ' . $aux_num($aux_s['consumido'])
                 . ' kg y no le queda saldo.';
        }

        /* Apartado: hay registros esperando al supervisor. Esto SE DESHACE solo
           -al aprobarlos, corregirlos o eliminarlos-, asi que se dice quien lo
           tiene y en que estado, que es lo que el operario necesita para saber
           a quien preguntar. */
        $aux_quien = self::detalleReservas($lote, $excludeTempId);

        $aux_txt = 'está apartado por ' . $aux_num($aux_s['reservado'])
                 . ' kg en registros que todavía no aprueba el supervisor';
        if (count($aux_quien)) {
            $aux_txt .= ': ' . implode('; ', $aux_quien);
        }
        if ($aux_s['consumido'] > 0) {
            $aux_txt .= '. Ya se le habían consumido ' . $aux_num($aux_s['consumido']) . ' kg';
        }
        return $aux_txt . '.';
    }

    public static function lotesDisponibles(OpDet $opdet, $excludeTempId = null)
    {
        $opdetAnterior = self::opdetAnterior($opdet);
        if (!$opdetAnterior) return collect();

        $lotes = OpDetRegProd::where('opdet_id', $opdetAnterior->id)
            ->where('es_muestra', 0)
            ->whereNull('deleted_at')
            /* Las dos de una vez: la lista nombra a quien registro cada lote y
               sin esto se consultaba una por lote y por relacion. */
            ->with(['usuario', 'operario'])
            ->orderBy('id', 'asc')
            ->get();

        /* Codigo OT-OP-Lote de todos los lotes de una vez: la pantalla lo
           muestra en lugar del id suelto y asi no se consulta uno por uno. */
        $aux_codigos = OpDetRegProd::codigosDeIds($lotes->pluck('id')->all());

        return $lotes->map(function ($lote) use ($excludeTempId, $aux_codigos) {
            /* Una sola definicion del saldo: la misma que usa el diagnostico de
               por que un lote NO aparece en esta lista (ver saldoDeLote). */
            $aux_saldo  = self::saldoDeLote($lote, $excludeTempId);
            $disponible = $aux_saldo['disponible'];

            /* Cuantas unidades representan esos kg, en la UM con que el lote
               salio de su etapa. Es solo informativo: el reparto entre lotes
               se sigue haciendo en kg. */
            $dispCant = 0;
            if ((float) $lote->kgprod > 0) {
                $dispCant = round($disponible * (float) $lote->cantprod / (float) $lote->kgprod, 2);
            }
            $umLote = $lote->unidadmedidasal_id
                    ? \App\Models\UnidadMedida::find($lote->unidadmedidasal_id)
                    : null;

            /* Unidades que el operario conto aparte en la etapa anterior
               (cantunid). Es el dato que sirve cuando esa etapa salio en
               kilos: ahi cantprod son kilos y dividirlo por kgprod da 1,
               que no dice nada. Queda en null si el lote no las tenia. */
            $dispUnid    = null;
            $unidPorKgCont = null;
            $umCont      = null;
            if ((float) $lote->kgprod > 0 and (float) $lote->cantunid > 0) {
                $unidPorKgCont = round((float) $lote->cantunid / (float) $lote->kgprod, 6);
                $dispUnid      = round($disponible * $unidPorKgCont, 2);
                $umCont        = $lote->cantunid_unidadmedida_id
                               ? \App\Models\UnidadMedida::find($lote->cantunid_unidadmedida_id)
                               : null;
            }

            return [
                'id'             => $lote->id,
                /* Codigo con que el operario ve el lote en todo el modulo
                   (OT-OP-Lote). El id se mantiene: es el que viaja al guardar. */
                'codigo'         => isset($aux_codigos[$lote->id]) ? $aux_codigos[$lote->id] : (string) $lote->id,
                'disponible_kg'  => round($disponible, 2),
                'disponible_cant'=> $dispCant,
                /* unidades por kilo del lote: con esto la etapa siguiente sabe
                   cuantas unidades representa cada kilo que tome de aqui */
                'unid_por_kg'    => (float) $lote->kgprod > 0
                                    ? round((float) $lote->cantprod / (float) $lote->kgprod, 6)
                                    : 0,
                'um_nombre'      => $umLote ? $umLote->nombre : null,
                /* Unidades contadas aparte. Separadas de disponible_cant a
                   proposito: aquella sigue alimentando la sugerencia de
                   cantidad producida y no debe cambiar de significado. */
                'disponible_unid'  => $dispUnid,
                'unid_por_kg_cont' => $unidPorKgCont,
                'um_cont_nombre'   => $umCont ? $umCont->nombre : null,
                /* El operario, no el usuario del turno: misma definicion que
                   usa el desglose de lo apartado. */
                'registrado_por' => self::quienRegistro($lote),
                'fecha_hora'     => $lote->aprobfechahora ? date('d/m/Y H:i', strtotime($lote->aprobfechahora)) : ($lote->created_at ? $lote->created_at->format('d/m/Y H:i') : null),
            ];
        })->filter(function ($l) {
            return $l['disponible_kg'] > 0;
        })->values();
    }

    /**
     * Asigna manualmente los lotes de origen elegidos por el operario, con el
     * detalle de cuánto de cada lote fue a producción buena y cuánto a scrap.
     * $selecciones: [opdetregprod_id => ['kg' => produccion, 'scrap' => scrap], ...]
     * 'kg' se guarda como el TOTAL consumido del lote (produccion + scrap), igual
     * semántica que ya usaba asignarFifo(); 'scrap' es la porción declarada scrap.
     */
    public static function asignarManual(OpDetRegProdTemp $temp, array $selecciones)
    {
        self::where('opdetregprodtemp_id', $temp->id)->delete();

        $kgentTotal = (float) $temp->kgent;
        foreach ($selecciones as $loteId => $datos) {
            $prod  = (float) ($datos['kg'] ?? 0);
            $scrap = (float) ($datos['scrap'] ?? 0);
            $total = $prod + $scrap;
            if ($total <= 0) continue;
            self::create([
                'opdetregprodtemp_id' => $temp->id,
                'opdetregprod_id'     => $loteId,
                'kg'                  => round($total, 2),
                'scrap'               => round($scrap, 2),
                'cant'                => $kgentTotal > 0
                    ? round((float) $temp->cantent * $total / $kgentTotal, 2)
                    : 0,
            ]);
        }
    }
}
