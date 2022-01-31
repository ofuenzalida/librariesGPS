<?php

    namespace App\Libraries;

    use Log;
    use Mail;

    class GpsMailProcessErrorLibrary
    {
        protected $isDebugInfo  = FALSE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;


        /**
         *
         * Función encargada de enviar correo por alerta de caida de un proceso.
         *
         * @param $message
         *
         * @return bool
         * @throws \GuzzleHttp\Exception\GuzzleException
         */
        public function sendErrorMail($process, $error)
        {
            $to = ['azuriantrack@azurian.com' => 'Azurian Track'];

            $cc = [
                'ofuenzalida@azurian.com'        => 'Octavio Fuenzalida',
                'vramirez@azurian.com'           => 'Victor Ramirez',
                'gestiondeflota.bsa@azurian.com' => 'Gestión de Flota',
                'emedina@azurian.com'            => 'Edgar Medina',
                'faravena@azurian.com'           => 'Francisco Aravena',
            ];

            $content = " BSA | Se ha producido un error en el proceso: ".$process;
            $title   = "Alerta proceso ".$process."\n\n".$error;

            try
            {
                Mail::raw($title, function($message) use ($to, $cc, $content)
                {
                    $message->to($to)
                            ->cc($cc)
                            ->subject($content);
                });

            }
            catch(\Exception $e)
            {
                if($this->isDebugCatch)
                {
                    Log::error('Error al enviar correo por proceso detenido -> '.$process);
                    Log::error('Exception: '.$e->getMessage());
                }
            }

        }

    }
