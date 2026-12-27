<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Shelly-Weiche',
    'bibliothek' => 'html/sw_lib.php',
    'lage' => 'sw_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('shelly.json' => '.backup.json'),
);
