<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SimulationResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (HttpResponseException $exception) {
            $response = $exception->getResponse();
        } catch (HttpExceptionInterface $exception) {
            $response = response()->json([
                'metaData' => ['code' => (string) $exception->getStatusCode(), 'message' => $exception->getMessage()],
                'response' => null,
            ], $exception->getStatusCode(), $exception->getHeaders());
        }

        $response->headers->set('X-Gateway-Mode', 'mock-simulation');

        if ($response->getStatusCode() >= 400) {
            $body = json_decode($response->getContent(), true);
            if (!isset($body['metaData']['code'])) {
                $response = response()->json([
                    'metaData' => [
                        'code' => (string) $response->getStatusCode(),
                        'message' => $body['message'] ?? Response::$statusTexts[$response->getStatusCode()] ?? 'Kesalahan simulator.',
                    ],
                    'response' => null,
                ], $response->getStatusCode(), $response->headers->all());
            }
        }
        return $response;
    }
}
