<?php

    namespace App\Libraries;

    use Illuminate\Support\Facades\Log;
    use Mail;

    class LibraryController
    {
        protected $class        = __CLASS__;
        protected $method       = __METHOD__;
        protected $function     = __FUNCTION__;
        protected $isDebugEcho  = TRUE;
        protected $isDebugInfo  = TRUE;
        protected $isDebugCatch = TRUE;
        protected $isDebugError = TRUE;

        /**
         * @param null $msg
         * @param null $class
         * @param null $function
         *
         * @return void
         */
        public function logInfo($msg = NULL, $class = NULL, $function = NULL): void
        {
            if(!is_null($class))
            {
                Log::build([
                    'driver' => 'daily',
                    'path'   => storage_path("/logs/".str_replace("\\", "-", $class).".log"),
                ])
                   ->info(' FUNCTION: '.($function ?? $this->function)." | MSG: ".($msg ?? "Sin información"));
            }

            Log::info('CLASS: '.($class ?? $this->class).' FUNCTION: '.($function ?? $this->function).' MSG: '.($msg ?? 'Sin información'));
        }

        /**
         * @param $msg
         * @param $style
         * @param $verbosity
         *
         * @return void
         */
        public function lineLog($msg, $style = NULL, $verbosity = NULL): void
        {
            if($this->isDebugEcho)
            {
                parent::line(date('Y-m-d H:i:s').' | '.$this->class.' | '.print_r($msg, TRUE), $verbosity);
            }
            if($this->isDebugInfo)
            {
                $this->logInfo(print_r($msg, TRUE), $this->class);
            }
        }

    }
