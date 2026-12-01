<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Admins create a private connector link here and add it to their own
 * Claude account. Only a hash is stored, so the link is shown just once.
 */
class ConnectClaudeController extends Controller
{
    public function show(Request $request)
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST);

        return view('claude.connect', [
            'user' => $request->user(),
            'link' => session('connector_link'),
            // claude.ai can't reach a site that only runs on this computer
            'isLocal' => in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with((string) $host, '.test'),
        ]);
    }

    public function store(Request $request)
    {
        $token = Str::random(48);

        $request->user()->forceFill([
            'mcp_token_hash' => hash('sha256', $token),
            'mcp_token_created_at' => now(),
        ])->save();

        return redirect()->route('claude.connect')
            ->with('connector_link', rtrim(config('app.url'), '/') . '/mcp/' . $token);
    }

    public function destroy(Request $request)
    {
        $request->user()->forceFill(['mcp_token_hash' => null, 'mcp_token_created_at' => null])->save();

        return redirect()->route('claude.connect')->with('status', 'Claude is disconnected. The old link no longer works.');
    }
}
