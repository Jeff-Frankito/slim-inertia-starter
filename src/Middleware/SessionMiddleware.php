<?php
namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

class SessionMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): ResponseInterface
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $name = getenv('SESSION_NAME') ?: 'slim_session';
            $secure = filter_var(getenv('SESSION_SECURE') ?: 'false', FILTER_VALIDATE_BOOLEAN);
            $httpOnly = filter_var(getenv('SESSION_HTTP_ONLY') ?: 'true', FILTER_VALIDATE_BOOLEAN);
            $sameSite = getenv('SESSION_SAME_SITE') ?: 'Lax';
            $path = getenv('APP_BASE_PATH') ?: '/';

            // Start PHP session with cookie options
            @session_start([
                'name' => $name,
                'cookie_lifetime' => 0,
                'cookie_path' => $path,
                'cookie_secure' => $secure,
                'cookie_httponly' => $httpOnly,
                'cookie_samesite' => in_array($sameSite, ['Lax','Strict','None'], true) ? $sameSite : 'Lax',
                'use_strict_mode' => 1,
            ]);
        }

        $response = $handler->handle($request);

        // Optionally close session early to free the lock
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        return $response;
    }
}

