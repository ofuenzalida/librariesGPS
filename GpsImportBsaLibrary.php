<?php

    namespace App\Libraries;

    use App\Models\Bsa\Pgsql\GpsBsa\TicketModel;
    use App\Models\GpsJob\Ticket\TicketStateModel;
    use Log;

    class GpsImportBsaLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;

        /**
         * @param $_ticket_code
         * @param $_cod_obra
         * @param $_mixer
         * @param $_order_date
         *
         * @return void
         * @throws \GuzzleHttp\Exception\GuzzleException
         */
        public function stateLoadTicket($_ticket_code = NULL, $_cod_obra = NULL, $_mixer = NULL, $_order_date = NULL)
        {
            $this->function = __FUNCTION__;

            try
            {
                $text = '_ticket_code: '.$_ticket_code.' _cod_obra: '.$_cod_obra.' _mixer: '.$_mixer.' _order_date: '.$_order_date;

                $this->lineLog('PARAMETROS _> '.$text.' | Ejecutando: '.__CLASS__.' -> '.__FUNCTION__);

                // Solicitud de token a traves de consola de comando.
                // curl -k --location --request POST 'https://190.54.27.46:35221/token?grant_type=client_credentials'
                // --header 'Content-Type: application/x-www-form-urlencoded'
                // --header 'Cache-Control: no-cache'
                // --header 'Authorization: Basic S0JkeUFmQ3V4Nkh3QURaaWk4UWcxZnpVUjMwYTpsNl9tX0h2UV9qeGJ4ZEtkMDU5UkRtOUlJWm9h'
                // --header 'Cookie: PHPSESSID=ld81lvjvbbqhdv39unhtt6eopc'

                // Respuesta del servidor:
                // {"access_token":"f434185e-c9bb-3a1d-9236-6533b278ed1c","scope":"am_application_scope default","token_type":"Bearer","expires_in":3600}


                // Consulta de informacion de la API.
                // curl -k --location --request GET 'https://190.54.27.46:35221/truck/tracking/1.0/145188/139348/476/20200304'
                // --header 'Content-Type: accept: application/json'
                // --header 'Authorization: Bearer f434185e-c9bb-3a1d-9236-6533b278ed1c'
                // --header 'Cookie: PHPSESSID=ld81lvjvbbqhdv39unhtt6eopc'

                // Respuesta del servidor:
                // {"code":"0","message":"INFO: All OK","values":[
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"Impreso","Hora":"2020-03-04 06:24:15","Usuario":"SEBASTIAN.MATUS     "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"Cargando","Hora":"2020-03-04 06:24:53","Usuario":"CSIS                "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"Fin Carga","Hora":"2020-03-04 06:36:34","Usuario":"CSIS                "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"A Obra","Hora":"2020-03-04 07:00:33","Usuario":"CSIS                "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"En Obra","Hora":"2020-03-04 08:02:39","Usuario":"CSIS                "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"A Planta","Hora":"2020-03-04 08:05:26","Usuario":"CSIS                "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"A Planta","Hora":"2020-03-04 08:53:10","Usuario":"CSIS                "},
                //  {"Guias":145188,"Cod_Obra":139348,"Fecha":"2020-03-04","Codigo_Pedido":1013,"Mixer":476,"Sucursal":402,"Botonera":20,"Estado":"En Planta","Hora":"2020-03-04 09:38:33","Usuario":"CSIS                "}
                // ]}

                // Habilitar url para consulta desde maquina local y VPN
                //$url = 'https://192.168.10.90:8243/token?grant_type=client_credentials';
                //$url2 = 'https://192.168.10.90:8243/truck/tracking/1.0/'.$_ticket_code.'/'.$_cod_obra.'/'.$_mixer.'/'.$_order_date;


                // Habilitar url (pública) para consulta desde maquina (produccion, desarrollo y azurian)
                $url  = env('WSO2_URL_SERVICE_BSA').'/token?grant_type=client_credentials';
                $url2 = env('WSO2_URL_SERVICE_BSA').'/truck/tracking/1.0/'.$_ticket_code.'/'.$_cod_obra.'/'.$_mixer.'/'.$_order_date;


                $this->lineLog("Ejecutando: ".$url);

                $clientId = 'KBdyAfCux6HwADZii8Qg1fzUR30a';
                $secret   = 'l6_m_HvQ_jxbxdKd059RDm9IIZoa';

                $client   = new \GuzzleHttp\Client();
                $response = $client->request('POST', $url, [
                    'headers' => [
                        'Accept'          => 'application/json',
                        'Accept-Language' => 'en_US',
                        'Content-Type'    => 'application/x-www-form-urlencoded',
                    ],
                    'body'    => 'grant_type=client_credentials',
                    'verify'  => FALSE,

                    'auth' => [
                        $clientId,
                        $secret,
                        'basic',
                    ],
                ]);

                $data = json_decode($response->getBody(), TRUE);

                // Se obtiene token para autentificar a la API de Bsa
                $access_token = $data['access_token'];
                $this->lineLog("TOKEN: ".$access_token);
                $this->lineLog("Ejecutando: ".$url2);

                $client_2   = new \GuzzleHttp\Client();
                $response_2 = $client_2->request('GET', $url2, [
                    'headers' => [
                        'Authorization' => 'Bearer '.$access_token,
                        'Accept'        => 'application/json',
                    ],
                    'verify'  => FALSE,
                ]);

                if($response_2->getStatusCode() === 200)
                {
                    $data3 = json_decode($response_2->getBody()
                                                    ->getContents(), FALSE, 512, JSON_THROW_ON_ERROR);
                    //dd($data3); // si
                    //dd($data3->{'values'}); // Si
                    //dd($data3->{'values'}[0]); // Si
                    //dd($data3->{'values'}[0]->{'Guias'}); // Si
                    //dd($data3->{'values'}[0]->{'Cod_obra'}); // Si

                    /*
                     * $url2 = 'https://192.168.10.90:8243/truck/tracking/1.0/$dat->{'Guias'}/$dat->{'Cod_Obra'}/$dat->{'Mixer'}/$dat->{'Fecha'}';
                     *    +"Guias": 145188
                          +"Cod_Obra": 139348
                          +"Fecha": "2020-03-04"
                          +"Codigo_Pedido": 1013
                          +"Mixer": 476
                          +"Sucursal": 402
                          +"Botonera": 20
                          +"Estado": "Impreso"
                          +"Hora": "2020-03-04 06:24:15"
                          +"Usuario": "SEBASTIAN.MATUS     "
                     */

                    if(isset($data3->{'values'}))
                    {
                        $i = 0;
                        foreach($data3->{'values'} as $dat)
                        {
                            if(isset($dat))
                            {
                                $guia          = trim($dat->{'Guias'});
                                $cod_obra      = trim($dat->{'Cod_Obra'});
                                $fecha         = trim($dat->{'Fecha'});
                                $codigo_pedido = trim($dat->{'Codigo_Pedido'});
                                $mixer         = trim($dat->{'Mixer'});
                                $sucursal      = trim($dat->{'Sucursal'});
                                $botonera      = trim($dat->{'Botonera'});
                                $hora          = trim($dat->{'Hora'});
                                $estado        = trim($dat->{'Estado'});
                                $usuario       = trim($dat->{'Usuario'});

                                $i++;

                                /*
                                $this->line("Registro ->> ".$i);
                                $this->line("Guia     ->> ".$guia);
                                $this->line("Obra     ->> ".$cod_obra);
                                $this->line("Fecha    ->> ".$fecha);
                                $this->line("Pedido   ->> ".$codigo_pedido);
                                $this->line("Mixer    ->> ".$mixer);
                                $this->line("Sucursal ->> ".$sucursal);
                                $this->line("Botonera ->> ".$botonera);
                                $this->line("Hora     ->> ".$hora);
                                $this->line("Estado   ->> ".$estado);
                                $this->line("Usuario  ->> ".$usuario);
                                $this->line("<<-                              ->> ");*/

                                // Buscar en ticket,
                                // t_m_tp_ji_ticket_code == $dat->{'Guias'}
                                // t_m_tp_sj_a_postal_code == $dat->{'Cod_Obra'}
                                // t_m_tp_ji_order_code == $dat->{'Codigo_Pedido'}
                                // t_m_tp_ji_order_date == $dat->{'Fecha'}
                                // t_m_tp_sd_id == $dat->{'Sucursal'}
                                // vehicle_unit_code == $dat->{'Mixer'}

                                /*
                                 * Impreso
                                 * Cargando
                                 * Fin Carga
                                 * A Obra
                                 * En Obra
                                 * A Planta
                                 * A Planta
                                 * En Planta
                                 * */

                                if(($estado == 'Cargando') || ($estado == 'Fin Carga'))
                                {
                                    $_fecha = str_replace('-', '', $fecha);

                                    $ticket = TicketModel::where('t_m_tp_ji_ticket_code', (int)trim($guia))
                                                         ->where('t_m_tp_sj_a_postal_code', (int)trim($cod_obra))
                                        //->where('t_m_tp_ji_order_code', (int)trim($codigo_pedido))
                                        //->where('t_m_tp_sd_id', (int)trim($sucursal))
                                        //->where('t_m_tp_ss_id', (int)trim($sucursal))
                                                         ->where('vehicle_unit_code', (int)trim($mixer))
                                                         ->where('t_m_tp_ji_order_date', (int)trim($_fecha))
                                                         ->first();


                                    if(isset($ticket))
                                    {

                                        $ticket_status = TicketStateModel::where('tickets_id', $ticket->id)
                                                                         ->first();

                                        if(isset($ticket_status))
                                        {
                                            $update_ticket_status               = TicketStateModel::find($ticket_status->id);
                                            $update_ticket_status->load_message = $data3->{'values'};

                                            if($usuario == 'CSIS')
                                            {
                                                $update_ticket_status->load = 1;  /// Informacion del sistema Command.
                                            }
                                            /*else
                                            {
                                                $update_ticket_status->load = 2;  /// Informacion modificada por usuario.
                                            }*/

                                            if(($estado == 'Cargando') && ($usuario == 'CSIS'))
                                            {
                                                $update_ticket_status->load_start = $hora;
                                                if($update_ticket_status->save())
                                                {
                                                    $this->lineLog("ID TICKET ->> ".$ticket->id." GUIA ->> ".$guia." estado ->> ".$estado.' USUARIO ->> '.$usuario);
                                                }
                                                else
                                                {
                                                    $this->lineLog("ID TICKET ->> ".$ticket->id." GUIA ->> ".$guia." estado ->> ".$estado.' USUARIO ->> '.$usuario);
                                                }
                                            }
                                            else
                                            {
                                                if($usuario == 'CSIS')
                                                {
                                                    $update_ticket_status->load_end = $hora;
                                                    if($update_ticket_status->save())
                                                    {
                                                        $this->lineLog("ID TICKET ->> ".$ticket->id." GUIA ->> ".$guia." estado ->> ".$estado.' USUARIO ->> '.$usuario);
                                                    }
                                                    else
                                                    {
                                                        $this->lineLog("ID TICKET ->> ".$ticket->id." GUIA ->> ".$guia." estado ->> ".$estado.' USUARIO ->> '.$usuario);
                                                    }
                                                }
                                            }
                                        }
                                        else
                                        {
                                            // Se creara el registro del ticket en la tabla de estados del ticket
                                            $new_ticket_status               = new TicketStateModel();
                                            $new_ticket_status->start_or_end = 1;
                                            $new_ticket_status->load         = 1;
                                            $new_ticket_status->tickets_id   = $ticket->id;

                                            if($estado == 'Cargando')
                                            {
                                                $new_ticket_status->load_start = $hora;
                                            }
                                            else
                                            {
                                                $new_ticket_status->load_end = $hora;
                                            }

                                            if($new_ticket_status->save())
                                            {
                                                $this->lineLog("El estado de la guía se creo ->> ".$guia." estado ->> ".$estado);
                                            }
                                            else
                                            {
                                                $this->lineLog("El estado de la guía no se creo ->> ".$guia." estado ->> ".$estado);
                                            }
                                        }
                                    }
                                    else
                                    {
                                        $this->lineLog("No se encuentra informacion en los TICKET.");
                                    }
                                }
                            }
                        }
                    }
                    else
                    {
                        $this->lineLog("No se encuentra informacion en la API.");
                    }
                }
                else
                {
                    $this->lineLog("Error en ejecución, no se pudo acceder a la API.");
                }

            }
            catch(\Exception $ex)
            {
                $this->lineLog('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
            }
        }
    }
