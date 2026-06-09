<!-- <?php

//  require __DIR__ . '/includes/vendor/autoload.php';
//     $pusher = new Pusher\Pusher(
//         "149d5000036ee6d6283a",
//         "fa142b0e381d8edff81a",
// 	 "1952604",    
//         ['cluster' => 'ap2']
//     );





// return $pusher;
?> -->



<?php
//                ── pusher_config.php ─────────────────────────────────
require_once __DIR__ . '/includes/vendor/autoload.php';
require_once __DIR__ . '/env.php';

$pusher = new Pusher\Pusher(
   env('PUSHER_APP_KEY'),
   env('PUSHER_APP_SECRET'),
   env('PUSHER_APP_ID'),
   ['cluster' => env('PUSHER_CLUSTER', 'ap2')]
);

return $pusher;
?>
