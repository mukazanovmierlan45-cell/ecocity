<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Неизвестные адреса. Через маршрут запрос проходит группу web, поэтому страница
 * 404 знает вошедшего пользователя. Адрес, который есть только для другого
 * метода (например, GET /logout), получает 405.
 */
class FallbackController extends Controller
{
    public function __invoke(Request $request, Router $router): never
    {
        $methods = collect($router->getRoutes()->getRoutes())
            ->filter(fn (Route $route) => ! $route->isFallback && $route->matches($request, false))
            ->flatMap(fn (Route $route) => $route->methods())
            ->unique()
            ->values();

        if ($methods->isNotEmpty()) {
            throw new MethodNotAllowedHttpException($methods->all());
        }

        throw new NotFoundHttpException;
    }
}
