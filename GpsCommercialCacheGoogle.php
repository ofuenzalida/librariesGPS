<?php

    namespace App\Libraries;

    use App\Models\GpsJob\Cache\CacheGoogleCoordinateModel;
    use Log;

    class GpsCommercialCacheGoogle
    {
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;

        /**
         * @param $address
         *
         * @return false|\stdClass
         * @throws \GuzzleHttp\Exception\GuzzleException
         */
        protected function api_lat_lng_to_address($address)
        {
            try
            {
                ///
                /// Cargamos URL para el analisis en google API y variable de retorno de geoposicion
                ///
                $url         = env('GOOGLE_MAP_API_GEOCODE').rawurlencode($address);
                $geoposicion = new \stdClass();

                ///
                /// Validamos si esta dirección ya se encuentra en el cache de google
                /// Para la busqueda se usar hash en md5 que es mas rapido que texto sobre 32 caracteres
                ///
                if($this->isDebugInfo)
                {
                    Log::info("GpsCommercialCacheGoogle | Buscando en cache si existe la dirección ".$address);
                }

                ///
                /// Lanzamos consulta a la base de cache,
                /// omitimos espacio en blanco en derecha e izquierda, minimizamos el texto a miniscula y
                /// trasformamos a un HASH MD5 el texto de 32 bytes.
                ///
                $cache_google_coordinates = CacheGoogleCoordinateModel::where('hash', md5(strtolower(trim($address))))
                                                                      ->first();

                ///
                /// si no encontramos la dirección en la tabla de CACHE nos iremos a google a preguntar
                /// la latitud y longitud, una vez que la entregue la guardaremos en la CACHE, para la proxima
                /// consulta contar con este registro.
                ///
                if(is_null($cache_google_coordinates))
                {
                    if($this->isDebugInfo)
                    {
                        Log::info("GpsCommercialCacheGoogle | GOOGLE API | Ejecutando...");
                    }

                    ///
                    /// Cargamos conexión a API por GET
                    ///
                    $client   = new \GuzzleHttp\Client();
                    $response = $client->request('GET', $url, [
                        'headers' => [
                            'Accept' => 'application/json',
                        ],
                    ]);

                    ///
                    /// Obtenemos el resultado de la ejecución
                    ///
                    $data = json_decode($response->getBody()
                                                 ->getContents());

                    if($this->isDebugInfo)
                    {
                        Log::info("GpsCommercialCacheGoogle | Consulta ejecutada en GOOGLE HTTP CODE : ".$response->getStatusCode());
                    }

                    if($response->getStatusCode() == 200)
                    {
                        ///
                        /// Si obtuvimos un resultado de la GOOGLE API
                        ///
                        if(isset($data->results[0]))
                        {
                            ///
                            /// si dentro del resultado viene la position GEOMETRY
                            ///
                            if(isset($data->results[0]->geometry) && isset($data->results[0]->geometry->location))
                            {
                                if($this->isDebugInfo)
                                {
                                    Log::info("GpsCommercialCacheGoogle | Se encuentran resultados en GOOGLE API MAP");
                                }

                                ///
                                /// Obtenemos la Latitud y Longitud de las variables de la API
                                ///
                                $geoposicion->type = "google";
                                $geoposicion->lat  = $data->results[0]->geometry->location->lat ?? NULL;
                                $geoposicion->lng  = $data->results[0]->geometry->location->lng ?? NULL;

                                if($this->isDebugInfo)
                                {
                                    Log::info("GpsCommercialCacheGoogle | GOOGLE API | Latitud: ".$geoposicion->lat." - Longitud: ".$geoposicion->lng);
                                }

                                ///
                                /// Si se logro obtener un resultado satisfactorio desde GOOGLE
                                ///
                                if(!is_null($geoposicion->lat) && !is_null($geoposicion->lng))
                                {
                                    ///
                                    /// Como esta información no estaba en cache retornamos las coordenadas de google
                                    /// y almacenamos la información en el cache, para la proxima llamada cargue desde el cache
                                    ///
                                    $cgc            = new CacheGoogleCoordinateModel();
                                    $cgc->address   = strtolower(trim($address));
                                    $cgc->latitude  = $geoposicion->lat;
                                    $cgc->longitude = $geoposicion->lng;
                                    $cgc->hash      = md5(strtolower(trim($address)));
                                    $cgc->count     = 0;
                                    if($cgc->save())
                                    {
                                        if($this->isDebugInfo)
                                        {
                                            Log::info("GpsCommercialCacheGoogle | GOOGLE API | ID _> ".$cgc->id." | Se almacena en cache la dirección");
                                        }
                                    }
                                    else
                                    {
                                        if($this->isDebugError)
                                        {
                                            Log::error("GpsCommercialCacheGoogle | GOOGLE API | ocurrio un error al almacenar la CACHE | Dirección: ".$address);
                                        }
                                    }

                                    /*
                                    $ticket->georeference_by = 3;
                                    $ticket->save();
                                    */

                                    ///
                                    /// retornamos siempre y cuando no sea NULL la posicion
                                    ///
                                    return $geoposicion;
                                }
                            }
                        }
                        else
                        {
                            if(isset($data->status) && $data->status == 'ZERO_RESULTS')
                            {
                                if($this->isDebugError)
                                {
                                    Log::error("GpsCommercialCacheGoogle | ZERO_RESULTS | No fue posible obtener la dirección");
                                }

                                ///
                                /// La dirección no fue encontrada en Google, no existe aun, aunque este bien escrita.
                                ///
                                ///
                                /*
                                $ticket->coverage_within = 5;
                                $ticket->save();

                                $ticket->georeference_by = 0;
                                $ticket->save();
                                */ ///
                                /// Como esta información no estaba en cache retornamos las coordenadas de google
                                /// y almacenamos la información en el cache, para la proxima llamada cargue desde el cache
                                /// Al ser ZERO_RESULT, es una dirección sin latitud y longitud por que no pudo lograr una coincidencia
                                ///
                                /*
                                $cgc            = new CacheGoogleCoordinateModel();
                                $cgc->address   = strtolower(trim($address));
                                $cgc->latitude  = '';
                                $cgc->longitude = '';
                                $cgc->hash      = md5(strtolower(trim($address)));
                                $cgc->count     = 0;
                                $cgc->save();
                                */
                                $geoposicion->type = "ZERO_RESULTS";
                                $geoposicion->lat  = NULL;
                                $geoposicion->lng  = NULL;

                                return $geoposicion;
                            }
                            else
                            {
                                if($this->isDebugError)
                                {
                                    Log::error("GpsCommercialCacheGoogle | ZERO_RESULTS | No fue posible obtener una latitud y longitud para la dirección: ".$address);
                                }
                            }
                        }
                    }
                    else
                    {
                        if($this->isDebugError)
                        {
                            Log::error("GpsCommercialCacheGoogle | Ocurrio un error al recibir el estado 200 de GOOGLE API MAP | CODE: ".$response->getStatusCode());
                        }
                    }
                }
                else
                {

                    if($this->isDebugInfo)
                    {
                        Log::info("GpsCommercialCacheGoogle | CACHE | Dirección encontrada...");
                    }

                    $geoposicion->type = "cache";
                    $geoposicion->lat  = $cache_google_coordinates->latitude;
                    $geoposicion->lng  = $cache_google_coordinates->longitude;

                    ///
                    /// Actualizamos el contador de llamadas a la misma dirección
                    ///
                    $cgc        = CacheGoogleCoordinateModel::find($cache_google_coordinates->id);
                    $cgc->count = $cgc->count + 1;
                    $cgc->save();

                    /*
                    $ticket->georeference_by = 2;
                    $ticket->save();
                    */

                    if($this->isDebugInfo)
                    {
                        Log::info("GpsCommercialCacheGoogle | CACHE | Latitud: ".$geoposicion->lat." - Longitud: ".$geoposicion->lng);
                    }

                    return $geoposicion;
                }

            }
            catch(\Exception $ex)
            {
                ///
                /// Se envía correo para notificar que se ha producido una excepción.
                ///
                $gpsMailProcessErrorLibrary = new GpsMailProcessErrorLibrary();
                $gpsMailProcessErrorLibrary->sendErrorMail("GpsCommercialCacheGoogle", $ex->getMessage());

                Log::error("GpsCommercialCacheGoogle | ERROR | ".$ex->getMessage());
            }

            return FALSE;
        }


    }
