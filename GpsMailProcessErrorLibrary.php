<?php

    namespace App\Libraries;

    use Mail;

    class GpsMailProcessErrorLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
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
            $this->function = __FUNCTION__;
            $to             = [
                'ofuenzalida@azurian.com'        => 'Octavio Fuenzalida',
                'vramirez@azurian.com'           => 'Victor Ramirez',
                'gestiondeflota.bsa@azurian.com' => 'Gestión de Flota',
                'emedina@azurian.com'            => 'Edgar Medina',
                'faravena@azurian.com'           => 'Francisco Aravena',
                'azuriantrack@azurian.com'       => 'Azurian Track',
            ];

            $title   = "BSA | Alerta proceso ".$process;
            $content = "BSA | Se ha producido un error en el proceso: ".$process."\n\n ERROR: ".$error;

            try
            {
                /*
                Mail::raw($title, function($message) use ($to, $cc, $content)
                {
                    $message->to($to)
                            ->cc($cc)
                            ->subject($content);
                });
                */
                $email = new \SendGrid\Mail\Mail();
                $email->setFrom("azuriantrack@azurian.com", "Azurian Track");
                $email->setSubject($title);
                $email->addTos($to);
                $email->addContent("text/plain", $content);
                $email->addContent("text/html", $content);

                $sendgrid = new \SendGrid(env('SEND_GRID_API_KEY'));
                try
                {
                    $response = $sendgrid->send($email);
                    $this->lineLog($response->statusCode());
                    $this->lineLog(print_r($response->headers(), TRUE));
                    $this->lineLog($response->body());
                }
                catch(Exception $ex)
                {
                    $this->lineLog($ex->getMessage());
                }

            }
            catch(\Exception $ex)
            {
                $this->lineLog($ex->getMessage());
            }

        }

    }
