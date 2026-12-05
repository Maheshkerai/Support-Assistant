<?php

namespace MaheshKerai\SupportAssistant\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use MaheshKerai\SupportAssistant\Services\OriginValidator;
use MaheshKerai\SupportAssistant\Services\SecurityLogger;
use MaheshKerai\SupportAssistant\Services\SecuritySettings;
use Symfony\Component\HttpFoundation\Response;

class ProtectChatPayload
{
    public function __construct(
        private SecuritySettings $security,
        private OriginValidator $origins,
        private SecurityLogger $logger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $corsOrigin = $this->origins->resolveCorsOrigin($request);

        if ($request->isMethod('OPTIONS')) {
            if ($corsOrigin === null) {
                return response()->json(['message' => 'Origin not allowed.'], 403);
            }

            return $this->withCorsHeaders(response('', 204), $corsOrigin);
        }

        if ($request->isMethod('POST')) {
            if (!$request->isJson() && !str_contains(strtolower((string) $request->header('Content-Type', '')), 'application/json')) {
                return $this->withCorsHeaders(
                    response()->json(['message' => 'JSON request payload is required.', 'code' => 'invalid_content_type'], 415),
                    $corsOrigin
                );
            }

            $maxBytes = $this->security->maxPayloadBytes();
            $contentLength = (int) $request->header('Content-Length', 0);
            $rawLength = strlen((string) $request->getContent());

            if ($contentLength > $maxBytes || $rawLength > $maxBytes) {
                $this->logger->recordSuspicious('oversized_payload', $request, 3, [
                    'content_length' => $contentLength,
                    'raw_length' => $rawLength,
                    'max_bytes' => $maxBytes,
                ]);

                return $this->withCorsHeaders(
                    response()->json(['message' => 'Request payload is too large.', 'code' => 'payload_too_large'], 413),
                    $corsOrigin
                );
            }
        }

        $response = $next($request);

        return $this->withCorsHeaders($response, $corsOrigin);
    }

    private function withCorsHeaders(Response $response, ?string $corsOrigin): Response
    {
        if ($corsOrigin === null) {
            return $response;
        }

        $response->headers->set('Access-Control-Allow-Origin', $corsOrigin);
        $response->headers->set('Access-Control-Allow-Credentials', 'true');
        $response->headers->set('Access-Control-Allow-Methods', 'POST, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept, X-AI-Support-Widget, X-AI-Support-Session, X-AI-Support-Tenant, X-AI-Support-Key, Authorization');

        $existingVary = $response->headers->get('Vary');
        if ($existingVary === null) {
            $response->headers->set('Vary', 'Origin');
        } elseif (!str_contains(strtolower($existingVary), 'origin')) {
            $response->headers->set('Vary', $existingVary . ', Origin');
        }

        return $response;
    }
}
