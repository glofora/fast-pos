<?php

namespace App\Http\Controllers;

use App\Support\FastPosInfo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PublicMcpController extends Controller
{
    private const PROTOCOLS = ['2025-11-25', '2025-06-18', '2025-03-26'];

    private function metadata(string $protocol): array
    {
        return [
            'protocolVersion' => $protocol,
            'serverInfo' => ['name' => 'fastpos-public', 'title' => 'FastPOS public information', 'version' => '1.0.0'],
            'capabilities' => ['tools' => (object) []],
        ];
    }

    public function card(): Response
    {
        return response()->json([
            'version' => '1.0',
            ...$this->metadata(self::PROTOCOLS[0]),
            'description' => FastPosInfo::DESCRIPTION,
            'transport' => ['type' => 'streamable-http', 'endpoint' => url('/mcp')],
            'authentication' => ['required' => false],
            'tools' => [FastPosInfo::tool()],
        ], 200, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    // Stateless Streamable HTTP. No sessions, account operations or store queries.
    public function handle(Request $request): Response
    {
        if ($request->hasHeader('Origin') && $request->header('Origin') !== rtrim(config('app.url'), '/')) {
            return response()->json(['error' => 'Origin not allowed'], 403);
        }
        if (!$request->isJson()) {
            return response()->json(['error' => 'Expected application/json'], 415);
        }
        if (strlen($request->getContent()) > 16384) {
            return response()->noContent(413);
        }
        if (!in_array($request->header('MCP-Protocol-Version', self::PROTOCOLS[0]), self::PROTOCOLS, true)) {
            return response()->json(['error' => 'Unsupported MCP protocol version'], 400);
        }

        try {
            $rpc = json_decode($request->getContent(), false, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->error(null, -32700, 'Parse error', 400);
        }

        if (!is_object($rpc) || ($rpc->jsonrpc ?? null) !== '2.0' || !is_string($rpc->method ?? null)) {
            return $this->error(null, -32600, 'Invalid request', 400);
        }
        if (!property_exists($rpc, 'id') && str_starts_with($rpc->method, 'notifications/')) {
            return response()->noContent(202);
        }
        $id = $rpc->id ?? null;
        if (!is_int($id) && !is_string($id)) {
            return $this->error(null, -32600, 'Invalid request ID', 400);
        }
        $params = $rpc->params ?? (object) [];
        if (!is_object($params)) {
            return $this->error($id, -32602, 'Invalid parameters');
        }

        switch ($rpc->method) {
            case 'initialize':
                $version = $params->protocolVersion ?? null;
                $result = $this->metadata(in_array($version, self::PROTOCOLS, true) ? $version : self::PROTOCOLS[0]);
                break;
            case 'ping':
                $result = (object) [];
                break;
            case 'tools/list':
                $result = ['tools' => [FastPosInfo::tool()]];
                break;
            case 'tools/call':
                $arguments = $params->arguments ?? (object) [];
                if (($params->name ?? null) !== FastPosInfo::tool()['name'] || !is_object($arguments) || (array) $arguments !== []) {
                    return $this->error($id, -32602, 'Expected the public information tool with no arguments');
                }
                $result = ['content' => [['type' => 'text', 'text' => FastPosInfo::markdown()]]];
                break;
            default:
                return $this->error($id, -32601, 'Method not found');
        }

        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    private function error(int|string|null $id, int $code, string $message, int $status = 200): Response
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => compact('code', 'message')], $status);
    }
}
