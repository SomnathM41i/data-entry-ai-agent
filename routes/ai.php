<?php

use App\Http\Middleware\AuthenticateClaudeConnector;
use App\Mcp\Servers\DataEntryServer;
use Laravel\Mcp\Facades\Mcp;

// Claude connector for admins. The secret in the link identifies the admin;
// it is created and revoked on the "Connect Claude" page.
Mcp::web('/mcp/{token}', DataEntryServer::class)
    ->middleware([AuthenticateClaudeConnector::class, 'throttle:60,1']);
