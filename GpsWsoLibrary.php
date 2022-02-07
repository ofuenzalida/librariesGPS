<?php

    namespace App\Libraries;

    use Log;


    class GpsWsoLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;


        public function searchApiLoadingManualMovement($ticket_code, $mixer, $date_ticket)
        {
            $this->function = __FUNCTION__;

            $url = env('WSO2_URL_SERVICE_GPS').'/guias/loading?fecha='.$date_ticket.'&mixer='.$mixer.'&guia='.$ticket_code;

            $this->lineLog("API | RUN | URL: ".$url);

            try
            {
                $client   = new \GuzzleHttp\Client();
                $response = $client->request('GET', $url, [
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ]);

                if($response->getStatusCode() === 200)
                {
                    $data = json_decode($response->getBody()
                                                 ->getContents(), FALSE, 512, JSON_THROW_ON_ERROR);

                    $this->lineLog("API | RUN | RECIBIENDO LOS DATOS...");


                    if(isset($data->DATOS, $data->DATOS->DATA))
                    {
                        return $data->DATOS->DATA;
                    }
                }
            }
            catch(\Exception $ex)
            {
                $this->lineLog("Error en ejecución ".$this->name." -> create_geofence: ".$ex->getMessage());
            }

            return FALSE;
        }

        public function GpsConvertHex($latlng, $type = 'dec')
        {
            $this->function = __FUNCTION__;
            $url            = env('WSO2_URL_SERVICE_GPS').'/convert/'.$type.'?LATLNG='.$latlng;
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
                            $this->lineLog('No se encontraron datos al procesar el API $data->DATOS->DATA DATA: '.print_r($data, TRUE));
                        }
                    }
                    else
                    {
                        $this->lineLog('No se encontraron datos al procesar el API $data->DATOS DATA:'.print_r($data, TRUE));
                    }
                }
                else
                {
                    $this->lineLog('Ocurrio un error en el codigo entregado por el API '.print_r($data, TRUE));
                }

                return FALSE;
            }
            catch(\Exception $ex)
            {
                $this->lineLog("Error en Controller:  WsoController -> GpsConvertHex: ".$ex->getMessage());
            }
        }
    }
