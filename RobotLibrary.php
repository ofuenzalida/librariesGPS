<?php

    namespace App\Libraries;

    use Log;


    class RobotLibrary
    {

        protected $isDebugEcho  = TRUE;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;

        public function sendWhatsappOutPlant($ticket_id)
        {
            $url = env('API_URL_WHATSAPP').'/send/ticket/'.$ticket_id;
            try
            {
                $client   = new \GuzzleHttp\Client();
                $response = $client->request('GET', $url, [
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ]);

                $data = json_decode($response->getBody()
                                             ->getContents());

                if($response->getStatusCode() == 200)
                {
                    if(isset($data->DATOS))
                    {
                        Log::info("WHATSAPP | Mensaje enviado con exito: ".$ticket_id);
                    }
                    else
                    {
                        Log::error("WHATSAPP | Mensaje no pudo ser enviado con exito: ".$ticket_id);
                    }
                }
                else
                {
                    Log::error("WHATSAPP | Mensaje no pudo ser enviado con exito: ".$ticket_id);
                }

                return FALSE;
            }
            catch(\Exception $ex)
            {
                Log::error("WHATSAPP | ERROR: ".$ex->getMessage());
            }
        }
    }
