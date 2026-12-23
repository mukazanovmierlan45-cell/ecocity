<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $events = Event::published()->orderBy('id')->get(['id', 'updated_at']);
        $lastEvent = $events->max('updated_at');

        // Главная и список меняются вместе с мероприятиями, остальные — вместе с шаблоном.
        $pages = [
            route('home') => $lastEvent ?? $this->templateDate('home'),
            route('about') => $this->templateDate('about'),
            route('events.index') => $lastEvent ?? $this->templateDate('events/index'),
            route('volunteer') => $this->templateDate('volunteer/show'),
        ];

        return response()->view('seo.sitemap', compact('pages', 'events'))->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response()->view('seo.robots')->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function templateDate(string $view): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp(filemtime(resource_path("views/$view.blade.php")));
    }
}
