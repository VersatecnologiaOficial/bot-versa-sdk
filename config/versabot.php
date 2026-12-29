<?php

return [
    'url' => env('VERSABOT_URL'),
    'token' => env('VERSABOT_TOKEN'),
    'timeout' => (int) env('VERSABOT_TIMEOUT', 10),
    'connect_timeout' => (int) env('VERSABOT_CONNECT_TIMEOUT', 5),
    'tentativas' => (int) env('VERSABOT_TENTATIVAS', 3),
];
