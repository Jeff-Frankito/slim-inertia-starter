<?php
namespace App\Controllers;

use App\Inertia\InertiaManager;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;

abstract class BaseController
{
    public function __construct(protected ContainerInterface $container)
    {
    }

    protected function inertia(): InertiaManager
    {
        return $this->container->get(InertiaManager::class);
    }

    protected function render(string $component, array $props = [], int $status = 200): ResponseInterface
    {
        return $this->inertia()->render($component, $props, $status);
    }
}

