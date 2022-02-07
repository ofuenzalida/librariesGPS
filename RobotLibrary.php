<?php

    namespace App\Libraries;

    use Log;


    class RobotLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;

        public function sendWhatsappOutPlant($ticket_id)
        {
            $this->function = __FUNCTION__;
            $url            = env('API_URL_WHATSAPP').'/send/ticket/'.$ticket_id;
            $this->lineLog("URL: ".$url);

            try
            {
                $client   = new \GuzzleHttp\Client();
                $response = $client->request('GET', $url, [
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ]);

                $data = json_decode($response->getBody()
                                             ->getContents(), FALSE, 512, JSON_THROW_ON_ERROR);

                if($response->getStatusCode() === 200)
                {
                    if(isset($data->DATOS))
                    {
                        $this->lineLog("WHATSAPP | Mensaje enviado con exito: ".$ticket_id);
                    }
                    else
                    {
                        $this->lineLog("WHATSAPP | Mensaje no pudo ser enviado con exito: ".$ticket_id);
                    }
                }
                else
                {
                    $this->lineLog("WHATSAPP | Mensaje no pudo ser enviado con exito: ".$ticket_id);
                }

                return FALSE;
            }
            catch(\Exception $ex)
            {
                $this->lineLog("WHATSAPP | ERROR: ".$ex->getMessage());
            }
        }
    }
