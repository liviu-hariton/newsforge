<?php

declare(strict_types=1);

use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Models\Category;

it('ships the IPTC Media Topics, with Romanian labels for the first two levels', function (): void {
    $topics = resolve(MediaTopics::class);

    expect(count($topics->all('en')))->toBeGreaterThan(1000)
        ->and($topics->find('11000000', 'ro')?->label)->toBe('politică și guvernare')
        ->and($topics->find('20000574', 'ro')?->path)->toBe('politică și guvernare › alegeri')
        ->and($topics->find('20000574', 'en')?->qcode())->toBe('medtop:20000574')
        ->and($topics->parse('medtop:20000574 alegeri'))->toBe('20000574')
        ->and($topics->parse('20000574'))->toBe('20000574')
        ->and($topics->parse('medtop:99999999'))->toBeNull()
        ->and($topics->parse('alegeri'))->toBeNull();

    // Deeper levels fall back to English in Romanian.
    $deep = collect($topics->all('ro'))->first(fn ($topic): bool => $topic->depth === 2);
    expect($deep->label)->toBe($topics->find($deep->code, 'en')->label);
});

it('gives a category an IPTC Media Topic, and a story its own', function (): void {
    $this->actingAs(adminUser());
    $this->post(route('admin.taxonomy.categories.store'), ['name' => ['ro' => 'Politică'], 'media_topic' => 'medtop:11000000 politică și guvernare', 'is_active' => '1'])->assertRedirect();
    $category = Category::query()->where('name->ro', 'Politică')->sole();
    expect($category->media_topic)->toBe('11000000');

    $this->get(route('admin.taxonomy.categories.edit', $category))->assertOk()->assertSee('value="medtop:11000000 politică și guvernare"', false)->assertSee('<datalist id="media-topics">', false);
    $this->put(route('admin.taxonomy.categories.update', $category), ['name' => ['ro' => 'Politică'], 'media_topic' => 'nimic', 'is_active' => '1'])->assertSessionHasErrors('media_topic');

    $story = publishedArticle(['headline' => 'Turul doi la Constanța', 'category_id' => $category->id, 'media_topics' => ['20000574']]);
    expect(Article::query()->findOrFail($story->id)->media_topics)->toBe(['20000574']);

    $html = $this->get('/'.$story->slug)->assertOk()->getContent();
    expect($html)->toContain('"about"')
        ->toContain('http://cv.iptc.org/newscodes/mediatopic/20000574')
        ->toContain('http://cv.iptc.org/newscodes/mediatopic/11000000');
});

it('takes up to three topics from the story editor, and refuses one not in the list', function (): void {
    $admin = adminUser();
    $article = publishedArticle(['headline' => 'Turul doi la Constanța']);
    $save = fn (array $topics) => $this->actingAs($admin)->put(route('admin.content.articles.update', $article), ['headline' => $article->headline, 'body' => json_encode($article->body), 'genre' => 'news', 'locale' => 'ro', 'intent' => 'save', 'media_topics' => $topics]);

    $save(['medtop:20000574 alegeri', '', 'medtop:20000574 alegeri'])->assertSessionHasNoErrors();
    expect($article->refresh()->media_topics)->toBe(['20000574']);
    $this->actingAs($admin)->get(route('admin.content.articles.edit', $article))->assertSee('value="medtop:20000574 alegeri"', false);

    $save(['politica'])->assertSessionHasErrors('media_topics.0');
    $save([])->assertSessionHasNoErrors();
    expect($article->refresh()->media_topics)->toBeNull();
});
