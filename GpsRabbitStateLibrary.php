<?php

    namespace App\Libraries;


    use App\Events\TicketStateEvent;
    use App\Models\Bsa\Pgsql\GpsBsa\TicketModel;
    use App\Models\GpsJob\Ticket\TicketMovementModel;
    use App\Models\GpsJob\Ticket\TicketStateModel;
    use App\Models\GpsJob\Vehicle\VehicleModel;
    use App\Models\Web\DeviceMovementsHistoryModel;
    use App\Models\Web\GeofenceModel;
    use Illuminate\Http\Request;
    use Amqp;
    use Log;

    class GpsRabbitStateLibrary
    {

        protected $cola;
        protected $cola_bk;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;

        public function __construct()
        {
            $this->cola    = env('RABBITMQ_QUEUE_TRUCK_STATUS', 'truck_status');
            $this->cola_bk = env('RABBITMQ_QUEUE_TRUCK_STATUS_BACKUP', 'truck_status_backup');
        }


        /**
         * @param null $ticket_id
         * @param null $latitude
         * @param null $longitude
         * @param null $state
         * @param int  $transmission_automatic
         */
        public function stateTransmit($ticket_id = NULL, $latitude = NULL, $longitude = NULL, $state = NULL, $transmission_automatic = 1)
        {
            try
            {

                if($this->isDebugInfo)
                {
                    Log::info('TICKET _> '.$ticket_id.' | Ejecutando: '.__CLASS__.' -> '.__FUNCTION__);
                }

                $ticket       = TicketModel::find($ticket_id);
                $ticket_state = TicketStateModel::firstOrCreate(['tickets_id' => $ticket_id]);

                if(!empty($ticket))
                {
                    ///
                    /// Se busca si este ticket ya envio este estado con anterioridad
                    ///
                    $search_ticket_movement = TicketMovementModel::where('tickets_id', $ticket_id)
                                                                 ->where('state', $state)
                                                                 ->first();

                    ///
                    /// Si no encuentra el estadp para el ticket, entonces procede a enviarlo.
                    ///
                    if(empty($search_ticket_movement))
                    {

                        date_default_timezone_set("America/Santiago");
                        $date      = date('Y-m-d');
                        $time      = date('H:i:s');
                        $date_time = $date.' '.$time;

                        /**
                         * seteamos la fecha y hora a UTC
                         */

                        $date_time = $date.'T'.$time;
                        $the_date  = strtotime($date);
                        date_default_timezone_set("UTC");
                        $utc_date      = date('Y-m-d');
                        $utc_time      = date('H:i:s');
                        $utc_date_time = $utc_date.'T'.$utc_time;
                        date_default_timezone_set("America/Santiago");

                        $lat_lng = gps_DECtoDMS($latitude, $longitude);

                        $data = [
                            'id'                           => '{'.create_guid().'}',
                            'vehicle_unit_code'            => $ticket->vehicle->truck_code,
                            'vehicle_ip_address'           => '',
                            'signal_unit_code'             => env('COMMANDS_SIGNAL_UNIT_CODE'),
                            'gps_track_msg_inbound_new_id' => $ticket->gps_track_msg_inbound_new_id,
                            'transaction'                  => [
                                'date_time' => $date_time,
                                'origin'    => 'VEH',
                                'category'  => 'SIN',
                                'type'      => 'STA',
                                'subtype'   => $state,
                                'message'   => [
                                    'utc_date_time' => $utc_date_time,
                                    'gps'           => [
                                        'latitude'              => $lat_lng['latitude']['inDegrees'].$lat_lng['latitude']['minutes'].'.'.$lat_lng['latitude']['seconds'],
                                        'latitude_hemisphere'   => $lat_lng['latitude']['direction'],
                                        'longitude'             => $lat_lng['longitude']['inDegrees'].$lat_lng['longitude']['minutes'].'.'.$lat_lng['longitude']['seconds'],
                                        'longitude_hemisphere'  => $lat_lng['longitude']['direction'],
                                        'satellites'            => '10',
                                        'speed'                 => '0',
                                        'speed_unit_of_measure' => 'KPH',
                                        'heading'               => '',
                                    ],
                                ],
                            ],
                        ];


                        $date = date('Y-m-d H:i:s');

                        ///
                        /// Segun el estado se setearan diferentes campos en la base de datos
                        ///
                        #ISV: In-service
                        #LDS: Loading Started
                        #LDC: Loading Complete
                        #TJB: To Job
                        #AJB: Arrive Job
                        #POU: Pouring
                        #WSH: Washing
                        #TPL: To Plant
                        #IYD: In Yard
                        #OSV: Out of Service
                        #DRV: Driver ACK
                        switch($state)
                        {

                            ///
                            /// A OBRA
                            ///
                            case "TJB":
                                {
                                    ///
                                    /// Actualizamos colores y estado en TICKETS / PGSQL
                                    ///
                                    $ticket->state                = env('STATUS_COMMANDS_JOB_TO');
                                    $ticket->polygon_color        = env('COMMANDS_STATUS_TJB_COLOR');
                                    $ticket->polygon_color_tag    = env('COMMANDS_STATUS_TJB_COLOR_TAG');
                                    $ticket->polygon_color_border = env('COMMANDS_STATUS_TJB_COLOR_BORDER');
                                    $ticket->save();

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $geofence = GeofenceModel::find($ticket->geofences_id);
                                    if(!empty($geofence))
                                    {
                                        $geofence->polygon_color = $ticket->polygon_color;
                                        $geofence->save();
                                    }

                                    ///
                                    /// Actualizamos fecha en transmisión de estados TICKETS_STATUS / PGSQL
                                    ///
                                    $ticket_state->ack_end      = $date;
                                    $ticket_state->to_job       = $transmission_automatic;
                                    $ticket_state->to_job_start = $date;
                                    $ticket_state->save();

                                    ///
                                    /// Actualizamos el estado en el vehiculo
                                    ///
                                    $vehicle = VehicleModel::find($ticket->vehicles_id);
                                    if(!empty($vehicle))
                                    {
                                        $vehicle->state = env('STATUS_COMMANDS_JOB_TO');
                                        $vehicle->save();
                                    }

                                    ///
                                    /// Ingresamos nuevo movimiento a la base de dato TICKETS_MOVEMENTS / PGSQL
                                    ///
                                    $ticket_movement                       = new TicketMovementModel();
                                    $ticket_movement->state                = 'TJB';
                                    $ticket_movement->vehicles_id          = $ticket->vehicles_id;
                                    $ticket_movement->plants_id            = $ticket->plants_id;
                                    $ticket_movement->tickets_id           = $ticket->id;
                                    $ticket_movement->latitude             = $latitude;
                                    $ticket_movement->longitude            = $longitude;
                                    $ticket_movement->polygon_color        = env('COMMANDS_STATUS_TJB_COLOR');
                                    $ticket_movement->polygon_color_tag    = env('COMMANDS_STATUS_TJB_COLOR_TAG');
                                    $ticket_movement->polygon_color_border = env('COMMANDS_STATUS_TJB_COLOR_BORDER');
                                    $ticket_movement->save();
                                    try
                                    {
                                        event(new TicketStateEvent($ticket));
                                    }
                                    catch(\Exception $ex)
                                    {
                                        if($this->isDebugCatch)
                                        {
                                            Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                                        }
                                    }
                                    break;
                                }
                            ///
                            /// EN OBRA
                            ///
                            case "AJB":
                                {
                                    ///
                                    /// Actualizamos colores y estado en TICKETS / PGSQL
                                    ///
                                    $ticket->state                = env('STATUS_COMMANDS_JOB_ARRIVE');
                                    $ticket->polygon_color        = env('COMMANDS_STATUS_AJB_COLOR');
                                    $ticket->polygon_color_tag    = env('COMMANDS_STATUS_AJB_COLOR_TAG');
                                    $ticket->polygon_color_border = env('COMMANDS_STATUS_AJB_COLOR_BORDER');
                                    $ticket->save();

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $geofence = GeofenceModel::find($ticket->geofences_id);
                                    if(!empty($geofence))
                                    {
                                        $geofence->polygon_color = $ticket->polygon_color;
                                        $geofence->save();
                                    }

                                    ///
                                    /// Actualizamos fecha en transmisión de estados TICKETS_STATUS / PGSQL
                                    ///
                                    $ticket_state->to_job_end = $date;
                                    $ticket_state->job        = $transmission_automatic;
                                    $ticket_state->job_start  = $date;
                                    $ticket_state->save();

                                    ///
                                    /// Actualizamos el estado en el vehiculo
                                    ///
                                    $vehicle = VehicleModel::find($ticket->vehicles_id);
                                    if(!empty($vehicle))
                                    {
                                        $vehicle->state = env('STATUS_COMMANDS_JOB_ARRIVE');
                                        $vehicle->save();
                                    }

                                    ///
                                    /// Ingresamos nuevo movimiento a la base de dato TICKETS_MOVEMENTS / PGSQL
                                    ///
                                    $ticket_movement                       = new TicketMovementModel();
                                    $ticket_movement->state                = 'AJB';
                                    $ticket_movement->vehicles_id          = $ticket->vehicles_id;
                                    $ticket_movement->plants_id            = $ticket->plants_id;
                                    $ticket_movement->tickets_id           = $ticket->id;
                                    $ticket_movement->latitude             = $latitude;
                                    $ticket_movement->longitude            = $longitude;
                                    $ticket_movement->polygon_color        = env('COMMANDS_STATUS_AJB_COLOR');
                                    $ticket_movement->polygon_color_tag    = env('COMMANDS_STATUS_AJB_COLOR_TAG');
                                    $ticket_movement->polygon_color_border = env('COMMANDS_STATUS_AJB_COLOR_BORDER');
                                    $ticket_movement->save();
                                    try
                                    {
                                        event(new TicketStateEvent($ticket));
                                    }
                                    catch(\Exception $ex)
                                    {
                                        if($this->isDebugCatch)
                                        {
                                            Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                                        }
                                    }
                                    break;
                                }
                            ///
                            /// DESCARGANDO
                            ///
                            case "POU":
                                {
                                    ///
                                    /// Actualizamos colores y estado en TICKETS / PGSQL
                                    ///
                                    $ticket->state                = env('STATUS_COMMANDS_JOB_DOWNLOAD');
                                    $ticket->polygon_color        = env('COMMANDS_STATUS_POU_COLOR');
                                    $ticket->polygon_color_tag    = env('COMMANDS_STATUS_POU_COLOR_TAG');
                                    $ticket->polygon_color_border = env('COMMANDS_STATUS_POU_COLOR_BORDER');
                                    $ticket->save();

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $geofence = GeofenceModel::find($ticket->geofences_id);
                                    if(!empty($geofence))
                                    {
                                        $geofence->polygon_color = $ticket->polygon_color;
                                        $geofence->save();
                                    }

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $ticket_state->job_end      = $date;
                                    $ticket_state->unload       = $transmission_automatic;
                                    $ticket_state->unload_start = $date;
                                    $ticket_state->save();

                                    ///
                                    /// Actualizamos el estado en el vehiculo
                                    ///
                                    $vehicle = VehicleModel::find($ticket->vehicles_id);
                                    if(!empty($vehicle))
                                    {
                                        $vehicle->state = env('STATUS_COMMANDS_JOB_DOWNLOAD');
                                        $vehicle->save();
                                    }

                                    ///
                                    /// Ingresamos nuevo movimiento a la base de dato TICKETS_MOVEMENTS / PGSQL
                                    ///
                                    $ticket_movement                       = new TicketMovementModel();
                                    $ticket_movement->state                = 'POU';
                                    $ticket_movement->vehicles_id          = $ticket->vehicles_id;
                                    $ticket_movement->plants_id            = $ticket->plants_id;
                                    $ticket_movement->tickets_id           = $ticket->id;
                                    $ticket_movement->latitude             = $latitude;
                                    $ticket_movement->longitude            = $longitude;
                                    $ticket_movement->polygon_color        = env('COMMANDS_STATUS_POU_COLOR');
                                    $ticket_movement->polygon_color_tag    = env('COMMANDS_STATUS_POU_COLOR_TAG');
                                    $ticket_movement->polygon_color_border = env('COMMANDS_STATUS_POU_COLOR_BORDER');
                                    $ticket_movement->save();
                                    try
                                    {
                                        event(new TicketStateEvent($ticket));
                                    }
                                    catch(\Exception $ex)
                                    {
                                        if($this->isDebugCatch)
                                        {
                                            Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                                        }
                                    }
                                    break;
                                }
                            ///
                            /// A PLANTA
                            ///
                            case "TPL":
                                {
                                    ///
                                    /// Actualizamos colores y estado en TICKETS / PGSQL
                                    ///
                                    $ticket->state                = env('STATUS_COMMANDS_TO_PLANT');
                                    $ticket->polygon_color        = env('COMMANDS_STATUS_TPL_COLOR');
                                    $ticket->polygon_color_tag    = env('COMMANDS_STATUS_TPL_COLOR_TAG');
                                    $ticket->polygon_color_border = env('COMMANDS_STATUS_TPL_COLOR_BORDER');
                                    $ticket->save();

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $geofence = GeofenceModel::find($ticket->geofences_id);
                                    if(!empty($geofence))
                                    {
                                        $geofence->polygon_color = $ticket->polygon_color;
                                        $geofence->save();
                                    }

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $ticket_state->unload_end     = $date;
                                    $ticket_state->to_plant       = $transmission_automatic;
                                    $ticket_state->to_plant_start = $date;
                                    $ticket_state->save();

                                    ///
                                    /// Actualizamos el estado en el vehiculo
                                    ///
                                    $vehicle = VehicleModel::find($ticket->vehicles_id);
                                    if(!empty($vehicle))
                                    {
                                        $vehicle->state = env('STATUS_COMMANDS_TO_PLANT');
                                        $vehicle->save();
                                    }

                                    ///
                                    /// Ingresamos nuevo movimiento a la base de dato TICKETS_MOVEMENTS / PGSQL
                                    ///
                                    $ticket_movement                       = new TicketMovementModel();
                                    $ticket_movement->state                = 'TPL';
                                    $ticket_movement->vehicles_id          = $ticket->vehicles_id;
                                    $ticket_movement->plants_id            = $ticket->plants_id;
                                    $ticket_movement->tickets_id           = $ticket->id;
                                    $ticket_movement->latitude             = $latitude;
                                    $ticket_movement->longitude            = $longitude;
                                    $ticket_movement->polygon_color        = env('COMMANDS_STATUS_TPL_COLOR');
                                    $ticket_movement->polygon_color_tag    = env('COMMANDS_STATUS_TPL_COLOR_TAG');
                                    $ticket_movement->polygon_color_border = env('COMMANDS_STATUS_TPL_COLOR_BORDER');
                                    $ticket_movement->save();
                                    try
                                    {
                                        event(new TicketStateEvent($ticket));
                                    }
                                    catch(\Exception $ex)
                                    {
                                        if($this->isDebugCatch)
                                        {
                                            Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                                        }
                                    }
                                    break;
                                }
                            ///
                            /// EN PLANTA
                            ///
                            case "IYD":
                                {
                                    ///
                                    /// Actualizamos colores y estado en TICKETS / PGSQL
                                    ///
                                    $ticket->state                = env('STATUS_COMMANDS_PLANT');
                                    $ticket->polygon_color        = env('COMMANDS_STATUS_IYD_COLOR');
                                    $ticket->polygon_color_tag    = env('COMMANDS_STATUS_IYD_COLOR_TAG');
                                    $ticket->polygon_color_border = env('COMMANDS_STATUS_IYD_COLOR_BORDER');
                                    $ticket->save();

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $geofence = GeofenceModel::find($ticket->geofences_id);
                                    if(!empty($geofence))
                                    {
                                        $geofence->polygon_color = $ticket->polygon_color;
                                        $geofence->save();
                                    }

                                    ///
                                    /// Actualizamos color en GEOFENCES / MARIADB
                                    ///
                                    $ticket_state->to_plant_end = $date;
                                    $ticket_state->plant        = $transmission_automatic;
                                    $ticket_state->plant_start  = $date;
                                    $ticket_state->save();

                                    ///
                                    /// Actualizamos el estado en el vehiculo y se borra la asignacion del ticket.
                                    ///
                                    $vehicle = VehicleModel::find($ticket->vehicles_id);
                                    if(!empty($vehicle))
                                    {
                                        $vehicle->state      = env('STATUS_COMMANDS_PLANT');
                                        $vehicle->tickets_id = NULL;
                                        $vehicle->save();
                                    }

                                    ///
                                    /// Ingresamos nuevo movimiento a la base de dato TICKETS_MOVEMENTS / PGSQL
                                    ///
                                    $ticket_movement                       = new TicketMovementModel();
                                    $ticket_movement->state                = 'IYD';
                                    $ticket_movement->vehicles_id          = $ticket->vehicles_id;
                                    $ticket_movement->plants_id            = $ticket->plants_id;
                                    $ticket_movement->tickets_id           = $ticket->id;
                                    $ticket_movement->latitude             = $latitude;
                                    $ticket_movement->longitude            = $longitude;
                                    $ticket_movement->polygon_color        = env('COMMANDS_STATUS_IYD_COLOR');
                                    $ticket_movement->polygon_color_tag    = env('COMMANDS_STATUS_IYD_COLOR_TAG');
                                    $ticket_movement->polygon_color_border = env('COMMANDS_STATUS_IYD_COLOR_BORDER');
                                    $ticket_movement->save();

                                    try
                                    {
                                        event(new TicketStateEvent($ticket));
                                    }
                                    catch(\Exception $ex)
                                    {
                                        if($this->isDebugCatch)
                                        {
                                            Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                                        }
                                    }
                                    break;
                                }

                        }

                        try
                        {
                            ///
                            /// Enviado mensaje a la cola productiva
                            ///
                            Amqp::publish(env('RABBITMQ_QUEUE_TRUCK_STATUS_ROUTING_KEY', 'routing-key'), json_encode($data), [
                                'queue'            => $this->cola,
                                'exchange'         => env('RABBITMQ_QUEUE_TRUCK_STATUS_EXCHANGE', 'exchange_'.$this->cola),
                                'exchange_durable' => TRUE,
                                'queue_durable'    => TRUE,
                                'exchange_type'    => 'direct',

                            ]);
                        }
                        catch(\Exception $ex)
                        {
                            if($this->isDebugCatch)
                            {
                                Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                            }
                        }

                        if($this->isDebugInfo)
                        {
                            Log::info('TICKET _> '.$ticket_id.' | SEND RABBIT: '.$this->cola.' | TRUCK CODE :'.$ticket->vehicle->truck_code.' | STATE : '.$state);
                        }

                        try
                        {
                            ///
                            /// Enviado mensaje a la cola productiva backup
                            ///
                            Amqp::publish(env('RABBITMQ_QUEUE_TRUCK_STATUS_ROUTING_KEY_BACKUP', 'routing-key'), json_encode($data), [
                                'queue'            => $this->cola_bk,
                                'exchange'         => env('RABBITMQ_QUEUE_TRUCK_STATUS_EXCHANGE_BACKUP', 'exchange_'.$this->cola_bk),
                                'exchange_durable' => TRUE,
                                'queue_durable'    => TRUE,
                                'exchange_type'    => 'direct',
                            ]);
                        }
                        catch(\Exception $ex)
                        {
                            if($this->isDebugCatch)
                            {
                                Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                            }
                        }

                        if($this->isDebugInfo)
                        {
                            Log::info('TICKET _> '.$ticket_id.' | SEND RABBIT: '.$this->cola_bk.' | TRUCK CODE :'.$ticket->vehicle->truck_code.' | STATE : '.$state);
                        }
                    }
                    else
                    {
                        if($this->isDebugInfo)
                        {
                            Log::info('TICKET _> '.$ticket_id.' | TRUCK CODE :'.$ticket->vehicle->truck_code.' | STATE: '.$state.' -> ENVIADO ANTERIORMENTE.');
                        }
                    }
                }
                else
                {
                    if($this->isDebugError)
                    {
                        Log::error('No existe el ticket ID: '.$ticket_id);
                    }
                }

            }
            catch(\Exception $ex)
            {
                if($this->isDebugCatch)
                {
                    Log::error('Ups!!! ocurrio una excepción '.__CLASS__.' -> '.__FUNCTION__.': '.$ex->getMessage());
                }
            }
        }

    }
