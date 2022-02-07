<?php

    namespace App\Libraries;

    class GpsPointLocationLibrary extends LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;

        ///
        /// Checar si el punto se encuentra exactamente en uno de los vértices?
        ///
        var $pointOnVertex = TRUE;


        function pointInPolygon($point, $polygon, $pointOnVertex = TRUE)
        {
            $this->function      = __FUNCTION__;
            $this->pointOnVertex = $pointOnVertex;
            ///
            /// Transformar la cadena de coordenadas en matrices con valores "x" e "y"
            ///
            $point    = $this->pointStringToCoordinates($point);
            $vertices = [];
            foreach($polygon as $vertex)
            {
                $vertices[] = $this->pointStringToCoordinates($vertex);
            }
            ///
            /// Checar si el punto se encuentra exactamente en un vértice
            ///
            if($this->pointOnVertex == TRUE and $this->pointOnVertex($point, $vertices) == TRUE)
            {
                return "vertex";
            }

            ///
            /// Checar si el punto está adentro del poligono o en el borde
            ///
            $intersections  = 0;
            $vertices_count = count($vertices);

            for($i = 1; $i < $vertices_count; $i++)
            {
                $vertex1 = $vertices[$i - 1];
                $vertex2 = $vertices[$i];
                if($vertex1['y'] == $vertex2['y'] and $vertex1['y'] == $point['y'] and $point['x'] > min($vertex1['x'], $vertex2['x']) and $point['x'] < max($vertex1['x'], $vertex2['x']))
                {
                    ///
                    /// Checar si el punto está en un segmento horizontal
                    ///
                    return "boundary";
                }
                if($point['y'] > min($vertex1['y'], $vertex2['y']) and $point['y'] <= max($vertex1['y'], $vertex2['y']) and $point['x'] <= max($vertex1['x'], $vertex2['x']) and $vertex1['y'] != $vertex2['y'])
                {
                    $xinters = ($point['y'] - $vertex1['y']) * ($vertex2['x'] - $vertex1['x']) / ($vertex2['y'] - $vertex1['y']) + $vertex1['x'];
                    if($xinters == $point['x'])
                    {
                        ///
                        /// Checar si el punto está en un segmento (otro que horizontal)
                        ///
                        return "boundary";
                    }
                    if($vertex1['x'] == $vertex2['x'] || $point['x'] <= $xinters)
                    {
                        $intersections++;
                    }
                }
            }
            ///
            /// Si el número de intersecciones es impar, el punto está dentro del poligono.
            ///
            if($intersections % 2 != 0)
            {
                return "inside";
            }
            else
            {
                return "outside";
            }
        }

        function pointOnVertex($point, $vertices)
        {
            $this->function = __FUNCTION__;
            foreach($vertices as $vertex)
            {
                if($point == $vertex)
                {
                    return TRUE;
                }
            }

        }

        function pointStringToCoordinates($pointString)
        {
            $this->function = __FUNCTION__;
            $coordinates    = explode(" ", $pointString);

            return [
                "x" => $coordinates[0],
                "y" => $coordinates[1],
            ];
        }

    }

    /*
           $polygon_temp = json_decode($polygon);
                                $polygon_x    = [];
                                $polygon_y    = [];
                                $polygon_xy   = [];

                                for($i = 0 ; $i < count($polygon_temp) ; $i++)
                                {
                                    $polygon_x[$i]  = $polygon_temp[$i]->lat;
                                    $polygon_y[$i]  = $polygon_temp[$i]->lng;
                                    $polygon_xy[$i] = $polygon_temp[$i]->lat.' '.$polygon_temp[$i]->lng;
                                }

                                $pointLocation = new GpsPointLocationLibrary();
                                $location      = $pointLocation->pointInPolygon($point, $polygon_xy);

    */
