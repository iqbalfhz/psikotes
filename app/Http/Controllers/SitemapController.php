<?php

namespace App\Http\Controllers;

use App\Support\TestCatalog;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $tests = TestCatalog::all()->where('status', TestCatalog::STATUS_AVAILABLE);

        $urls = [
            route('home'),
            route('tests.index'),
            route('about'),
            route('disclaimer'),
            ...$tests->map(fn (array $test): string => route('tests.show', $test['slug'])),
        ];

        return response()->view('sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin\n\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
