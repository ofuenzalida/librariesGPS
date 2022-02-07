<?php

    namespace App\Libraries;

    use Auth;
    use Log;

    class GpsVehicleLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;


        public function iconVehicle($vehicle)
        {
            $this->function = __FUNCTION__;

            $icon              = new \stdClass();
            $date              = date('Y-m-d H:i:s');
            $device_time       = date("Y-m-d H:i:s", strtotime("-".env('TIME_ZONE')." hour", strtotime($vehicle->device_time)));
            $minutes           = diffMinutes($device_time, $date);
            $icon->icon_az_map = url('images/bsa/mixer_blue.png');
            $icon->icon_az_bar = url('images/bsa/mixer_lado_blue.png');
            $icon->icon_map    = url('images/bsa/mixer_blue.png');
            $icon->icon_bar    = url('images/bsa/mixer_lado_blue.png');


            ///
            /// Camion se encuentra con la BATERIA INTERNA DESCONECTADA
            /// o fusible sacado para evitar transmitir posiciones
            ///
            if($vehicle->power_gps < env('GPS_BATTERY_MIN') && $vehicle->power_gps != 0)
            {
                $icon->icon_map    = url('images/bsa/mixer_error_1.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_error_1.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Camion se encuentra con la BATERIA INTERNA DESCONECTADA
            /// o fusible sacado para evitar transmitir posiciones
            ///
            elseif($minutes > env('GPS_MINUTE_NOT_TRANSMITION'))
            {
                $icon->icon_map    = url('images/bsa/mixer_error_4.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_error_4.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Camion se encuentra en TALLER Por poligono en el sistema MOVE
            ///
            elseif(!is_null($vehicle->workshops_id))
            {
                $icon->icon_map    = url('images/bsa/mixer_error_3.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_error_3.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Camion se encuentra DESACTIVADO O INHABILITADO POR COMNNAD,
            /// solo 0 o 00 es ACTIVO
            ///
            elseif($vehicle->inactive_code >= 1)
            {
                $icon->icon_map    = url('images/bsa/mixer_error_2.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_error_2.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Camion se encuentra en TALLER POR COMMAND
            ///
            elseif($vehicle->assgn_plant_code == 990 || $vehicle->assgn_plant_code == 992)
            {
                $icon->icon_map    = url('images/bsa/mixer_error_3.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_error_3.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Vehiculo se encuentra sin encendido
            ///
            elseif($vehicle->ignition == FALSE)
            {
                $icon->icon_map    = url('images/bsa/mixer_blue_not_transmition.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_blue_not_transmition.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Vehiculo se encuentra encendido pero su velocidad es 0 KM
            ///
            elseif($vehicle->ignition == TRUE && $vehicle->speed == 0 && $vehicle->state != 8)
            {
                $icon->icon_map    = url('images/bsa/mixer_blue_relenti.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_blue_relenti.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Camion se encuentra descargando...
            ///
            elseif($vehicle->state == 8)
            {
                $icon->icon_map    = url('images/bsa/mixer_red.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_red.png');
                $icon->icon_az_map = url('images/bsa/mixer_red.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_red.png');
            }
            ///
            /// Camion se encuentra a planta, se muestra disponible
            ///
            elseif($vehicle->state == 12)
            {
                $icon->icon_map    = url('images/bsa/mixer_green.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_green.png');
                $icon->icon_az_map = url('images/bsa/mixer_green.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_green.png');
            }
            ///
            /// Camión con carga o sin operar, se muestra normal
            ///
            else
            {
                $icon->icon_map    = url('images/bsa/mixer_blue.png');
                $icon->icon_bar    = url('images/bsa/mixer_lado_blue.png');
                $icon->icon_az_map = url('images/bsa/mixer_blue.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_blue.png');
            }

            ///
            /// Si el usuario es administrador Azurian
            ///

            if($vehicle->power_gps == 0)
            {
                $icon->icon_az_map = url('images/bsa/mixer_error_0.png');
                $icon->icon_az_bar = url('images/bsa/mixer_lado_error_0.png');
            }


            return $icon;
        }

    }
