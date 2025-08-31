<?php
namespace App\Inertia;

use Closure;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

class InertiaManager
{
    private ?Request $request = null;
    private array $shared = [];
    private ?string $version = null;

    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private $rootViewRenderer // callable(string $pageJson): string
    ) {}

    public function setCurrentRequest(Request $request): void
    {
        $this->request = $request;
    }

    public function share(array $props): void
    {
        $this->shared = array_replace($this->shared, $props);
    }

    public function setVersion(?string $version): void
    {
        $this->version = $version;
    }

    public function getVersion(): ?string
    {
        return $this->version;
    }

    public function isInertiaRequest(?Request $request = null): bool
    {
        $req = $request ?? $this->request;
        return $req ? strtolower($req->getHeaderLine('X-Inertia')) === 'true' : false;
    }

    public function versionsMatch(?Request $request = null): bool
    {
        $req = $request ?? $this->request;
        if (!$req) {
            return true;
        }
        if ($this->version === null) {
            return true; // versioning disabled
        }
        return $req->getHeaderLine('X-Inertia-Version') === $this->version;
    }

    public function locationResponse(string $url): ResponseInterface
    {
        $response = $this->responseFactory->createResponse(409);
        return $response
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Location', $url)
            ->withHeader('Vary', 'X-Inertia');
    }

    public function render(string $component, array $props = [], int $status = 200): ResponseInterface
    {
        $request = $this->request;
        $url = $request?->getUri()->getPath() ?? '/';

        $allProps = $this->mergeProps($component, $props);

        $page = [
            'component' => $component,
            'props' => $allProps,
            'url' => $url,
            'version' => $this->version,
        ];

        $pageJson = json_encode($page, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($this->isInertiaRequest($request)) {
            $response = $this->responseFactory->createResponse($status);
            $response->getBody()->write($pageJson);
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('X-Inertia', 'true')
                ->withHeader('Vary', 'X-Inertia')
                ->withHeader('X-Inertia-Version', (string)($this->version ?? ''));
        }

        $html = call_user_func($this->rootViewRenderer, $pageJson);
        $response = $this->responseFactory->createResponse($status);
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    private function mergeProps(string $component, array $pageProps): array
    {
        $request = $this->request;
        $props = array_replace($this->shared, $pageProps);

        // Partial reloads
        $isPartial = false;
        $onlyKeys = [];
        if ($request && $this->isInertiaRequest($request)) {
            $partialComponent = $request->getHeaderLine('X-Inertia-Partial-Component');
            if ($partialComponent === $component) {
                $isPartial = true;
                $only = $request->getHeaderLine('X-Inertia-Partial-Data');
                if ($only !== '') {
                    $onlyKeys = array_filter(array_map('trim', explode(',', $only)));
                }
            }
        }

        $result = [];
        foreach ($props as $key => $value) {
            if ($isPartial && !in_array($key, $onlyKeys, true)) {
                continue;
            }
            $result[$key] = $value instanceof Closure ? $value() : $value;
        }
        return $result;
    }
}

