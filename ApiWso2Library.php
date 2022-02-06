<?php

    namespace App\Libraries;

    use Log;

    class ApiWso2Library
    {
        protected $isDebugInfo  = FALSE;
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
            $data = NULL;

            try
            {
                echo "Ejecutando: ".$url;
                Log::info("Ejecutando: ".$url);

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
                Log::alert("Error en ejecución ".$this->name." -> create_geofence: ".$ex->getMessage());

            }

            return $data;
        }

    }