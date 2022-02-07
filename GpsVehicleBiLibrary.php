<?php

    namespace App\Libraries;

    use Auth;
    use Log;

    class GpsVehicleBiLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;


        public function registerVehicleBi($vehicle)
        {
            $this->function = __FUNCTION__;
            if($vehicle->power_gps < env('GPS_BATTERY_MIN') && (isset($vehicle->power_gps)))
            {
                try
                {
                    $this->lineLog('INSERT | VEHICLE STATE BI -> '.$vehicle->name.' | POWER -> '.$vehicle->power_gps);
                    $vehicle_state_bi              = new VehiclesStateModel();
                    $vehicle_state_bi->plant_code  = (isset($vehicle->plant->plant_code) ? trim($vehicle->plant->plant_code) : NULL);
                    $vehicle_state_bi->plant_name  = $vehicle->plant->name;
                    $vehicle_state_bi->addr_line_1 = $vehicle->plant->addr_line_1;
                    $vehicle_state_bi->plant_zone  = $vehicle->plant->zone->name;
                    $vehicle_state_bi->truck_code  = $vehicle->truck_code;
                    $vehicle_state_bi->lic_num     = $vehicle->lic_num;
                    $vehicle_state_bi->descr       = $vehicle->descr;
                    $vehicle_state_bi->owner_name  = $vehicle->owner_name;
                    $vehicle_state_bi->gps_imei    = $vehicle->gps_imei;
                    $vehicle_state_bi->power_gps   = $vehicle->power_gps;
                    $vehicle_state_bi->power_truck = $vehicle->power_truck;
                    $vehicle_state_bi->transmit    = $vehicle->transmit;
                    $vehicle_state_bi->ignition    = $vehicle->ignition;
                    $vehicle_state_bi->driver_name = (isset($vehicle->driver->name) ? trim($vehicle->driver->name) : NULL);

                    if($vehicle_state_bi->save())
                    {
                        $this->lineLog('REGISTRO EXITOSO-.... ');
                    }
                    else
                    {
                        $this->lineLog('REGISTRO NO EXITOSO-.... ');
                    }
                }
                catch(\Exception $ex)
                {
                    $this->lineLog('ERROR -> '.$ex->getMessage());
                }
            }

        }

    }

