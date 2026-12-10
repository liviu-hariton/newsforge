<?php

declare(strict_types=1);

use App\Website\Docs\DocsLibrary;

beforeEach(function (): void {
    config(['newsforge.website.enabled' => true]);
});

it('serves the documentation index with the guide list from docs/README.md', function (): void {
    $this->get('/docs')->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('Newsforge documentation')
        ->assertSee('href="'.url('/docs/admin/stories').'"', false)
        ->assertSee('href="'.url('/docs/development/security').'"', false)
        ->assertSee('<link rel="canonical" href="'.url('/docs').'">', false);
});

it('serves a guide with site links, heading anchors and its Markdown', function (): void {
    $this->get('/docs/deployment')->assertOk()
        ->assertSee('<h2 id="what-the-server-needs">', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('/blob/main/docs/deployment.md', false);

    // A link from a nested page up to another folder: admin/x.md → ../deployment.md.
    $html = resolve(DocsLibrary::class)->find('admin/stories')?->html ?? '';
    expect($html)->not->toContain('.md"');

    $this->get('/docs/deployment.md')->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertSee('# Deployment');
    $this->get('/docs.md')->assertOk()->assertSee('# Newsforge documentation');
});

it('answers 404 for missing pages, paths outside docs/ and installs that are not the website', function (): void {
    $this->get('/docs/nothing-here')->assertNotFound();
    $this->get('/docs/../composer')->assertNotFound();
    $this->get('/docs/README')->assertNotFound();
    expect(resolve(DocsLibrary::class)->find('../composer'))->toBeNull();

    config(['newsforge.website.enabled' => false]);
    $this->get('/docs')->assertNotFound();
});

it('keeps raw HTML in the Markdown out of the page', function (): void {
    $root = sys_get_temp_dir().'/nf-docs-'.bin2hex(random_bytes(4));
    mkdir($root);
    file_put_contents($root.'/README.md', "# Index\n");
    file_put_contents($root.'/page.md', "# Page\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1)) [next](README.md#top)\n");

    $page = new DocsLibrary($root)->find('page');

    expect($page?->html)->not->toContain('<script')->not->toContain('javascript:')
        ->toContain('href="'.url('/docs').'#top"');
});

it('lists the sections of a guide and gives its code blocks a copy button', function (): void {
    $page = resolve(DocsLibrary::class)->find('installation');

    expect($page?->headings)->toContain(['id' => 'from-the-command-line', 'title' => 'From the command line'])
        ->and($page?->html)->toContain('<div class="nf-code" data-bs-theme="dark">')
        ->toContain('<pre tabindex="0"><code class="language-bash">');

    $this->get('/docs/installation')->assertOk()
        ->assertSee('data-nf-docs-sections', false)
        ->assertSee('<a href="#from-the-command-line">From the command line</a>', false);
});
