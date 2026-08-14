<?php

declare(strict_types=1);

http_response_code(200);
header('Content-Type: text/plain');
header('Cache-Control: no-store');
echo 'healthy';
