<?php

namespace App\Inertia;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

class InertiaMiddleware implements MiddlewareInterface
{
    public function __construct(private InertiaManager $inertia) {}

    public function process(Request $request, Handler $handler): ResponseInterface
    {
        // Attach current request for this cycle
        $this->inertia->setCurrentRequest($request);

        // Handle asset version mismatch (force full reload)
        if ($this->inertia->isInertiaRequest($request) && !$this->inertia->versionsMatch($request)) {
            return $this->inertia->locationResponse($request->getUri()->__toString());
        }

        $response = $handler->handle($request);

        // Normalize redirects for non-GET Inertia requests
        if ($this->inertia->isInertiaRequest($request)) {
            $status = $response->getStatusCode();
            $method = strtoupper($request->getMethod());
            if (in_array($status, [301, 302]) && $method !== 'GET') {
                $response = $response->withStatus(303);
            }
        }

        return $response;
    }
}

