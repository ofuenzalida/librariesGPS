<?php

    namespace App\Libraries;

    use Log;

    class ApiWso2Library extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;


        /**
         * @param $url
         *
         * @return mixed|null
         * @throws \GuzzleHttp\Exception\GuzzleException
         */
        public function get($url)
        {
            $this->function = __FUNCTION__;
            $data           = NULL;

            try
            {
                $this->lineLog("Ejecutando: ".$url);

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

                }
            }
            catch(\Exception $ex)
            {
                $this->lineLog("Error en ejecución ".$this->name." -> create_geofence: ".$ex->getMessage());
            }

            return $data;
        }

    }