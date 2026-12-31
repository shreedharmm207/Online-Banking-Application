<?php
// Lightweight Render Health Check Endpoint
declare(strict_types=1);

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status' => 'ok',
    'service' => 'WEBANK',
    'timestamp' => date('c')
]);
