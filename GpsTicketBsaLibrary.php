<?php

    namespace App\Libraries;

    use App\Models\Web\AlertDeviceModel;
    use App\Models\Web\AlertGeofenceModel;
    use App\Models\Web\AlertModel;
    use App\Models\Web\GeofenceModel;
    use DB;
    use Log;

    class GpsTicketBsaLibrary
    {
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;


        /**
         *
         * Función encargada de eliminar una geocerca que este en la base de dato MariaDB
         *
         * @param $ticket
         *
         * @param $origen
         *
         * @return void
         */
        public function deleteGeofenceDb($ticket, $origen)
        {
            try
            {
                if($this->isDebugInfo)
                {
                    Log::info('Geofence ID -> '.$ticket->geofences_id.' IN -> '.$ticket->alert_geofence_id_in.' OUT ->'.$ticket->alert_geofence_id_out.' alert_device_id -> '.$ticket->alert_device_id);
                }
                ///
                /// Buscar relación de BD MariaDB (alert_geofence) y elimina correlacion.
                ///
                ///
                $delete_alert_geofence_in  = FALSE;
                $delete_alert_geofence_out = FALSE;

                try
                {
                    $delete_alert_geofence_in = AlertGeofenceModel::where('alert_id', $ticket->alert_geofence_id_in)
                                                                  ->where('geofence_id', $ticket->geofences_id)
                                                                  ->first();

                    if(!is_null($delete_alert_geofence_in))
                    {

                        DB::connection('web_mysql')
                          ->unprepared("DELETE FROM alert_geofence WHERE alert_id = ".$ticket->alert_geofence_id_in." AND geofence_id = '{$ticket->geofences_id}'");

                        if($this->isDebugInfo)
                        {
                            Log::alert('Eliminada ALERT GEOFENCE IN: '.$ticket->alert_geofence_id_in);
                        }
                    }

                    $delete_alert_geofence_out = AlertGeofenceModel::where('alert_id', $ticket->alert_geofence_id_out)
                                                                   ->where('geofence_id', $ticket->geofences_id)
                                                                   ->first();

                    if(!is_null($delete_alert_geofence_out))
                    {
                        DB::connection('web_mysql')
                          ->unprepared("DELETE FROM alert_geofence WHERE alert_id = ".$ticket->alert_geofence_id_out." AND geofence_id = '{$ticket->geofences_id}'");

                        if($this->isDebugInfo)
                        {
                            Log::alert('Eliminada ALERT GEOFENCE OUT: '.$ticket->alert_geofence_id_out);
                        }
                    }

                }
                catch(\Exception$ex)
                {
                    if($this->isDebugCatch)
                    {
                        Log::error("Se produjo un error no controlado en la eliminacion de AlertGeofenceModel | TICKET ID _> ".$ticket->id." | ERROR : ".$ex->getMessage());
                    }
                }

                if(($delete_alert_geofence_in) && ($delete_alert_geofence_out))
                {
                    $ticket->alert_geofence  = FALSE;
                    $ticket->delete_geofence = $origen;

                    if($ticket->save())
                    {
                        try
                        {
                            $delete_geofence = GeofenceModel::find($ticket->geofences_id);

                            if(!is_null($delete_geofence))
                            {
                                if($delete_geofence->delete())
                                {
                                    if($this->isDebugInfo)
                                    {
                                        Log::alert('Eliminada GEOFENCE: '.$ticket->geofences_id);
                                    }
                                }
                                else
                                {
                                    if($this->isDebugInfo)
                                    {
                                        Log::alert('No pudo ser Eliminada GEOFENCE: '.$ticket->geofences_id);
                                    }
                                }
                            }
                            else
                            {
                                if($this->isDebugInfo)
                                {
                                    Log::alert('No existe GEOFENCE: '.$ticket->geofences_id);
                                }
                            }
                        }
                        catch(\Exception $e)
                        {
                            if($this->isDebugCatch)
                            {
                                Log::error('Error al buscar GEOCERCA -> '.$ticket->geofences_id);
                                Log::error('Exception: '.$e->getMessage());
                            }
                        }
                    }
                }
                else
                {
                    if($this->isDebugInfo)
                    {
                        Log::info('No pudo ser eliminada INTEGRIDAD ALERT GEOFENCE.');
                    }
                }

                try
                {
                    ///
                    /// Buscar relación de BD MariaDB (alert_device) y elimina correlacion.
                    ///
                    $delete_alert_device_in = AlertDeviceModel::where('alert_id', $ticket->alert_geofence_id_in)
                                                              ->where('device_id', $ticket->alert_device_id)
                                                              ->first();

                    if(!is_null($delete_alert_device_in))
                    {
                        DB::connection('web_mysql')
                          ->unprepared("DELETE FROM alert_device WHERE alert_id = ".$ticket->alert_geofence_id_in." AND device_id = '{$ticket->alert_device_id}'");
                    }

                    $delete_alert_device_out = AlertDeviceModel::where('alert_id', $ticket->alert_geofence_id_out)
                                                               ->where('device_id', $ticket->alert_device_id)
                                                               ->first();

                    if(!is_null($delete_alert_device_out))
                    {
                        DB::connection('web_mysql')
                          ->unprepared("DELETE FROM alert_device WHERE alert_id = ".$ticket->alert_geofence_id_out." AND device_id = '{$ticket->alert_device_id}'");
                    }
                }
                catch(\Exception $ex)
                {
                    if($this->isDebugCatch)
                    {
                        Log::error("Se produjo un error no controlado en la eliminacion de AlertDeviceModel | TICKET ID _> ".$ticket->id);
                    }
                }

                if(($delete_alert_device_in) || ($delete_alert_device_out))
                {
                    $ticket->alert_device    = FALSE;
                    $ticket->delete_geofence = $origen;

                    if($ticket->save())
                    {
                        ///
                        /// Buscar relación de BD MariaDB (alerts) y elimina.
                        ///
                        try
                        {
                            $update_alert_in = AlertModel::find($ticket->alert_geofence_id_in);

                            if(!is_null($update_alert_in))
                            {
                                if($update_alert_in->delete())
                                {
                                    if($this->isDebugInfo)
                                    {
                                        Log::alert('Eliminada ALERT DEVICE IN: '.$ticket->alert_geofence_id_in);
                                    }
                                }
                                else
                                {
                                    if($this->isDebugInfo)
                                    {
                                        Log::alert('No pudo ser Eliminada ALERT DEVICE IN: '.$ticket->alert_geofence_id_in);
                                    }
                                }
                            }
                            else
                            {
                                if($this->isDebugInfo)
                                {
                                    Log::alert('No existe ALERT DEVICE IN: '.$ticket->alert_geofence_id_in);
                                }
                            }
                        }
                        catch(\Exception $e)
                        {
                            if($this->isDebugCatch)
                            {
                                Log::error('Error al eliminar ALERTA GEOFENCE ID IN -> '.$ticket->alert_geofence_id_in);
                                Log::error('Exception: '.$e->getMessage());
                            }
                        }

                        try
                        {
                            $update_alert_out = AlertModel::find($ticket->alert_geofence_id_out);

                            if(!is_null($update_alert_out))
                            {
                                if($update_alert_out->delete())
                                {
                                    if($this->isDebugInfo)
                                    {
                                        Log::alert('Eliminada ALERT DEVICE OUT: '.$ticket->alert_geofence_id_out);
                                    }
                                }
                                else
                                {
                                    if($this->isDebugInfo)
                                    {
                                        Log::alert('No pudo ser Eliminada ALERT DEVICE OUT: '.$ticket->alert_geofence_id_out);
                                    }
                                }
                            }
                            else
                            {
                                if($this->isDebugInfo)
                                {
                                    Log::alert('No existe ALERT DEVICE OUT: '.$ticket->alert_geofence_id_out);
                                }
                            }
                        }
                        catch(\Exception $e)
                        {
                            if($this->isDebugCatch)
                            {
                                Log::error('Error al eliminar ALERTA GEOFENCE ID OUT -> '.$ticket->alert_geofence_id_out);
                                Log::error('Exception: '.$e->getMessage());
                            }
                        }
                    }
                }
                else
                {
                    if($this->isDebugInfo)
                    {
                        Log::error('No pudo ser eliminada INTEGRIDAD ALERT DEVICE.');
                    }
                }
            }
            catch(\Exception $ex)
            {
                if($this->isDebugCatch)
                {
                    Log::error("OCURRIO UN ERROR NO CONTROLADO | GpsTicketBsaLibrary: ".$ex->getMessage());
                }
            }
        }
    }
