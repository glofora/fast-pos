<?php

use App\Http\Controllers\PublicMcpController;
use App\Support\FastPosInfo;
use Illuminate\Support\Facades\Route;

Route::view('/pricing', 'pricing')->name('pricing');

Route::get('/robots.txt', function () {
    $policy = [
        'User-agent: *',
        'Content-Signal: search=yes, ai-train=no',
        'Allow: /',
        'Disallow: /admin',
        'Disallow: /superadmin',
        'Disallow: /pos',
        'Disallow: /shift',
        'Disallow: /profile',
        'Disallow: /receipt/',
        'Disallow: /livewire',
        'Disallow: /reset-password',
        'Disallow: /forgot-password',
        'Disallow: /verify-email',
        '',
        'Sitemap: '.url('/sitemap.xml'),
    ];

    return response(implode("\n", $policy)."\n")->header('Content-Type', 'text/plain; charset=utf-8');
});

Route::get('/sitemap.xml', function () {
    // /login is a duplicate of the public homepage. Never enumerate tenant URLs.
    $xml = new XMLWriter;
    $xml->openMemory();
    $xml->startDocument('1.0', 'UTF-8');
    $xml->startElementNS(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    foreach (['/', '/register-store', '/pricing'] as $path) {
        $xml->startElement('url');
        $xml->writeElement('loc', url($path));
        $xml->endElement();
    }
    $xml->endDocument();

    return response($xml->outputMemory())->header('Content-Type', 'application/xml; charset=utf-8');
});

Route::get('/llms.txt', fn () => response(FastPosInfo::markdown())
    ->header('Content-Type', 'text/markdown; charset=utf-8'));

Route::get('/.well-known/mcp/server-card.json', [PublicMcpController::class, 'card']);
Route::post('/mcp', [PublicMcpController::class, 'handle'])->middleware('throttle:60,1');
