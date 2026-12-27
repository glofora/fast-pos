<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicDiscoveryTest extends TestCase
{
    public function test_external_web_links_open_in_a_separate_tab(): void
    {
        foreach (['/login', '/pricing', '/docs'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match_all('/<a\s[^>]*href="([^"]+)"[^>]*>/', $html, $links, PREG_SET_ORDER);
            $this->assertNotEmpty($links);
            foreach ($links as [$tag, $href]) {
                $host = parse_url($href, PHP_URL_HOST);
                if ($host && $host !== parse_url(url('/'), PHP_URL_HOST)) {
                    $this->assertStringContainsString('target="_blank"', $tag);
                    $this->assertStringContainsString('noopener', $tag);
                    $this->assertStringContainsString('noreferrer', $tag);
                } else {
                    $this->assertStringNotContainsString('target="_blank"', $tag);
                }
            }
        }
    }

    public function test_sitemap_only_lists_public_pages_with_headings_and_metadata(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'))
            ->assertSee('Content-Signal: search=yes, ai-train=no')->assertSee('Disallow: /receipt/');
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $locations = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
        $this->assertSame([url('/'), url('/register-store'), url('/pricing'), url('/docs')], $locations);
        foreach ($locations as $url) {
            $html = $this->get($url)->assertOk()->assertSee('name="description"', false)
                ->assertSee('<title>', false)
                ->assertSee('rel="canonical"', false)->assertSee('navigator.modelContext.registerTool', false)
                ->assertSee('property="og:title"', false)->assertSee('property="og:description"', false)
                ->assertSee('property="og:url" content="'.$url.'"', false)
                ->assertDontSee('fonts.googleapis.com')->assertDontSee('fonts.gstatic.com')
                ->getContent();
            $this->assertSame(1, preg_match_all('/<h1\b/i', $html));
            preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);
            $graph = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
            $this->assertSame(['Organization', 'WebSite', 'WebApplication'], array_column($graph, '@type'));
            $this->assertNotEmpty($graph[0]['sameAs']);
        }
    }

    public function test_public_guide_links_and_screenshots(): void
    {
        $this->get('/login')->assertSeeInOrder(['Register your store', '</main>', '<footer', 'Pricing</a>', 'href="'.url('/docs').'">Docs</a>'], false);
        $html = $this->get('/docs')->assertOk()->assertSeeText('FastPOS user guide')
            ->assertSeeText('cashier@pos.test')->assertDontSee('../README.md')->getContent();
        $this->assertStringContainsString('aria-label="Guide chapters"', $html);
        $this->assertStringContainsString('aria-label="Search documentation"', $html);
        preg_match_all('/href="#([^"]+)"/', $html, $anchors);
        $this->assertContains('local-demo', $anchors[1]);
        foreach ($anchors[1] as $anchor) {
            $this->assertStringContainsString('id="'.$anchor.'"', $html);
        }
        preg_match_all('/<img [^>]*src="([^"]+)"/', $html, $images);
        $this->assertCount(5, $images[1]);
        foreach ($images[1] as $image) {
            $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/png');
        }
        $this->get('/docs/images/unknown.png')->assertNotFound();
    }

    public function test_public_information_has_no_login_secrets(): void
    {
        $this->get('/')->assertHeader('Link')->assertSee('mailto:info@glofora.com')
            ->assertSee('Terms')->assertSee('Pricing')->assertDontSee('admin@pos.test');
        $this->get('/login')->assertDontSee('View FastPOS source on GitHub');
        $this->get('/pricing')->assertSeeText('Self-host for free')->assertSeeText('Cloud hosting with Glofora')
            ->assertSee('https://github.com/glofora/fast-pos#self-hosting')->assertSee('https://glofora.com/contact-us.php')
            ->assertDontSee('$49')->assertDontSee('priceCurrency');
        $markdown = $this->get('/', ['Accept' => 'text/markdown'])->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=utf-8')
            ->assertSee('cloud hosting and extra storage')->assertDontSee('USD')->assertDontSee('_token')->assertDontSee('<form', false)->assertSee('# FastPOS');
        $this->assertSame($markdown->getContent(), $this->get('/llms.txt')->assertOk()->getContent());
        $this->get('/', ['Accept' => 'text/html, text/markdown;q=0.5'])->assertSee('<form', false);
    }

    public function test_anonymous_mcp_only_returns_public_information(): void
    {
        $card = $this->getJson('/.well-known/mcp/server-card.json')->assertOk()
            ->assertJsonPath('transport.endpoint', url('/mcp'))->assertJsonCount(1, 'tools')->json();
        $rpc = ['jsonrpc' => '2.0', 'id' => 1];
        $this->postJson('/mcp', $rpc + ['method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18']])
            ->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202);
        $this->postJson('/mcp', $rpc + ['method' => 'tools/list'])->assertJsonPath('result.tools', $card['tools']);
        $call = $rpc + ['method' => 'tools/call'];
        $params = ['name' => $card['tools'][0]['name']];
        $this->postJson('/mcp', $call + ['params' => $params + ['arguments' => (object) []]])
            ->assertOk()->assertJsonPath('result.content.0.text', $this->get('/llms.txt')->getContent());
        $this->postJson('/mcp', $call + ['params' => ['name' => 'get_sales']])->assertJsonPath('error.code', -32602);
        $this->postJson('/mcp', $call + ['params' => $params + ['arguments' => ['store' => 1]]])
            ->assertJsonPath('error.code', -32602);
        $this->postJson('/mcp', $rpc + ['method' => 'ping'], ['Origin' => 'https://unrelated.example'])->assertForbidden();
    }
}
