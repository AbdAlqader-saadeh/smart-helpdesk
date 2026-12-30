<?php

use App\Mcp\HelpdeskServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', HelpdeskServer::class)
    ->middleware(['throttle:api', 'auth:sanctum', 'mcp.staff']);
