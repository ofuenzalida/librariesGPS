<?php

    namespace App\Libraries;

    use Log;


    class GpsWsoLibrary
    {

        protected $isDebugEcho  = TRUE;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;


        public function searchApiLoadingManualMovement($ticket_code, $mixer, $date_ticket)
        {

            $url = env('WSO2_URL_SERVICE_GPS').'/guias/loading?fecha='.$date_ticket.'&mixer='.$mixer.'&guia='.$ticket_code;

            if($this->isDebugEcho)
            {
                writeln("API | RUN | URL: ".$url);
            }
            if($this->isDebugInfo)
            {
                Log::info("API | RUN | URL: ".$url);
            }

            try
            {
                $client   = new \GuzzleHttp\Client();
                $response = $client->request('GET', $url, [
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ]);

                if($response->getStatusCode() == 200)
                {
                    $data = json_decode($response->getBody()
                                                 ->getContents());

                    if($this->isDebugEcho)
                    {
                        writeln("API | RUN | RECIBIENDO LOS DATOS...");
                    }
                    if($this->isDebugInfo)
                    {
                        Log::info("API | RUN | RECIBIENDO LOS DATOS...");
                    }

                    if(isset($data->DATOS))
                    {
                        if(isset($data->DATOS->DATA))
                        {
                            return $data->DATOS->DATA;
                        }
                    }
                }
            }
            catch(\Exception $ex)
            {
                if($this->isDebugCatch)
                {
                    writeln("Error en ejecución ".$this->name." -> create_geofence: ".$ex->getMessage());
                }
            }

            return FALSE;
        }

        public function GpsConvertHex($latlng, $type = 'dec')
        {
            $url = env('WSO2_URL_SERVICE_GPS').'/convert/'.$type.'?LATLNG='.$latlng;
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
                        if(isset($data->DATOS->DATA))
                        {
                            foreach($data->DATOS->DATA as $data)
                            {
                                if(trim($data->LATLNG) != '')
                                {
                                    return $data->LATLNG;
                                }
                            }
                        }
                        else
                        {
                            Log::warning('No se encontraron datos al procesar el API $data->DATOS->DATA DATA: '.print_r($data, TRUE));
                        }
                    }
                    else
                    {
                        Log::warning('No se encontraron datos al procesar el API $data->DATOS DATA:'.print_r($data, TRUE));
                    }
                }
                else
                {
                    Log::error('Ocurrio un error en el codigo entregado por el API '.print_r($data, TRUE));
                }

                return FALSE;
            }
            catch(\Exception $ex)
            {
                Log::error("Error en Controller:  WsoController -> GpsConvertHex: ".$ex->getMessage());
            }
        }
    }
