<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ValidarEmailAntesDeSendListener
{
    /**
     * Handle the event.
     *
     * Valida formato y DNS de cada destinatario antes de que Laravel envíe el correo.
     * Si algún correo es inválido, cancela el envío (return false) y notifica a los
     * administradores. El flujo del sistema nunca se interrumpe.
     *
     * @param  \Illuminate\Mail\Events\MessageSending  $event
     * @return bool|null  Retornar false cancela el envío
     */
    public function handle(MessageSending $event)
    {
        // Correos de alerta interna: se excluyen de la validación para evitar bucle infinito
        $alertEmails = ['gmoreno@plastiservi.cl', 'bjuica@plastiservi.cl'];

        // Upgrade Laravel 9: MessageSending::$message dejo de ser Swift_Message y paso
        // a ser Symfony\Component\Mime\Email. SwiftMailer devolvia ['correo' => 'Nombre'],
        // por eso bastaba array_keys(); Symfony devuelve una LISTA de objetos Address, asi
        // que array_keys() daba [0,1,2...] y filter_var lo rechazaba: el listener cancelaba
        // TODOS los correos del sistema en silencio. Se extrae la direccion de cada
        // destinatario contemplando las dos formas, para que el codigo siga valiendo si se
        // combina con una rama anterior a Laravel 9.
        $destinatarios = [];
        foreach (($event->message->getTo() ?: []) as $clave => $valor) {
            $destinatarios[] = (is_object($valor) && method_exists($valor, 'getAddress'))
                ? $valor->getAddress()   // Laravel 9: Symfony\Component\Mime\Address
                : $clave;                // Laravel 6/8: SwiftMailer, la clave es el correo
        }

        foreach ($destinatarios as $email) {
            // Los correos de alerta interna se omiten de la validación
            if (in_array($email, $alertEmails)) {
                continue;
            }

            $emailValido = filter_var($email, FILTER_VALIDATE_EMAIL)
                        && checkdnsrr(substr(strrchr($email, "@"), 1), 'MX');

            if (!$emailValido) {
                $asunto = $event->message->getSubject() ?? '(sin asunto)';
                Log::warning('ValidarEmailAntesDeSendListener: correo inválido "' . $email . '" — envío cancelado. Asunto: ' . $asunto);
                try {
                    Mail::raw(
                        "Correo inválido detectado — envío cancelado.\nCorreo: {$email}\nAsunto original: {$asunto}",
                        function ($m) use ($alertEmails) {
                            $m->to($alertEmails)->subject('Correo inválido detectado');
                        }
                    );
                } catch (\Throwable $e) { // Upgrade L9: Symfony Mailer lanza TypeError (no es \Exception) si el destinatario trae email null
                    Log::warning('ValidarEmailAntesDeSendListener: no se pudo enviar alerta — ' . $e->getMessage());
                }
                return false;
            }
        }
    }
}
