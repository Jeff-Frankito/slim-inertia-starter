<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

class HomeController extends BaseController
{
    public function index(Request $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return $this->render('Home', [
            'greeting' => 'Hello, world from Slim + Inertia!'
        ]);
    }
}
