<?php

use App\Http\Controllers\PublicMcpController;
use App\Support\FastPosInfo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;

Route::view('/pricing', 'pricing')->name('pricing');

Route::get('/docs', function () {
    $source = str_replace(
        ['](images/', '](../README.md#'],
        [']('.url('/docs/images').'/', '](https://github.com/glofora/fast-pos#'],
        file_get_contents(base_path('docs/user-guide.md'))
    );
    $guide = Str::markdown($source, [
        'html_input' => 'strip',
        'allow_unsafe_links' => false,
        'heading_permalink' => ['insert' => 'none', 'apply_id_to_heading' => true, 'id_prefix' => ''],
        'external_link' => ['internal_hosts' => [request()->getHost()], 'open_in_new_window' => true],
    ], [new HeadingPermalinkExtension, new ExternalLinkExtension]);

    // Use the rendered heading IDs so navigation stays aligned with the Markdown.
    preg_match_all('/<h2 id="([^"]+)">([^<]+)<\/h2>/', $guide, $headings);
    $sections = array_combine($headings[1], $headings[2]);
    // Replace the GitHub guide's inline contents with the website sidebar.
    $guide = preg_replace('~<p><a href="#local-demo">.*?</p>~', '', $guide, 1);
    [$intro, $body] = explode('<h2 ', $guide, 2);

    return view('docs', [
        'sections' => $sections,
        'intro' => $intro,
        'body' => '<h2 '.str_replace(
            ['<img ', '<table>', '</table>'],
            ['<img loading="lazy" decoding="async" ', '<div class="table-wrap"><table>', '</table></div>'],
            $body
        ),
    ]);
})->name('docs');

Route::get('/docs/images/{image}.png', function (string $image) {
    return response()->file(base_path("docs/images/{$image}.png"))->setPublic()->setMaxAge(86400);
})->whereIn('image', ['dashboard', 'inventory', 'terminal', 'payment', 'sales']);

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
    foreach (['/', '/register-store', '/pricing', '/docs'] as $path) {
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
