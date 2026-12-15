<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Models\Article;
use App\Modules\Storylines\Models\Storyline;

/*
| Storylines (PLAN › Developing-story timeline): several stories on one
| developing subject, one timeline page, and a box on each story that
| points to the latest others. Unpublished stories never show.
*/

it('lets the desk build a storyline and shows readers its timeline', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $first = publishedArticle(['headline' => 'Dunărea a crescut cu 40 de centimetri']);
    $second = publishedArticle(['headline' => 'Evacuări preventive la Mila 23']);
    $draft = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Bilanțul pagubelor', 'body' => paragraphs('Ciornă.')]);

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.storylines.index'))->assertForbidden();
    $this->actingAs($editor)->post(route('admin.storylines.store'), ['title' => 'Inundațiile din Delta Dunării', 'summary' => 'Apele au crescut după ploile din amonte.', 'status' => 'active', 'locale' => 'ro'])->assertRedirect();
    $storyline = Storyline::query()->sole();
    expect($storyline->slug)->toBe('inundatiile-din-delta-dunarii');

    // No live story yet: no public page.
    $this->get('/cronologie/inundatiile-din-delta-dunarii')->assertNotFound();

    $this->actingAs($editor)->post(route('admin.storylines.attach', $storyline), ['article_id' => 999999])->assertSessionHasErrors('article_id', null, 'attach');
    // A draft cannot be added: only published stories.
    $this->actingAs($editor)->post(route('admin.storylines.attach', $storyline), ['article_id' => $draft->id])->assertSessionHasErrors('article_id', null, 'attach');

    foreach ([$first, $second] as $story) {
        $this->actingAs($editor)->post(route('admin.storylines.attach', $storyline), ['article_id' => $story->id]);
    }

    $this->actingAs($editor)->get(route('admin.storylines.edit', $storyline))->assertOk()->assertSee('Evacuări preventive la Mila 23');
    $this->actingAs($editor)->get(route('admin.storylines.edit', ['storyline' => $storyline, 'q' => 'Dunărea']))->assertOk();

    $this->get('/cronologie/inundatiile-din-delta-dunarii')->assertOk()
        ->assertSee('Inundațiile din Delta Dunării')
        ->assertSee('Apele au crescut după ploile din amonte.')
        ->assertSee('Dunărea a crescut cu 40 de centimetri')
        ->assertSee('Evacuări preventive la Mila 23')
        ->assertDontSee('Bilanțul pagubelor')
        ->assertSee('"@type":"CollectionPage"', false);
    $this->get('/cronologie')->assertOk()->assertSee('Inundațiile din Delta Dunării');

    // Each story points to the others.
    $this->get('/'.$first->slug)->assertOk()->assertSee('nf-storyline-box', false)->assertSee('Evacuări preventive la Mila 23');

    $this->get(url('sitemaps/storylines-ro-1.xml'))->assertOk()->assertSee($storyline->url(), false);
});

it('keeps an old address as a redirect and drops a removed story', function (): void {
    $editor = adminUser(SystemRole::EditorInChief);
    $first = publishedArticle(['headline' => 'Primul']);
    $second = publishedArticle(['headline' => 'Al doilea']);
    $this->actingAs($editor)->post(route('admin.storylines.store'), ['title' => 'Bugetul local', 'status' => 'active', 'locale' => 'ro']);
    $storyline = Storyline::query()->sole();
    $this->actingAs($editor)->post(route('admin.storylines.attach', $storyline), ['article_id' => $first->id]);
    $this->actingAs($editor)->post(route('admin.storylines.attach', $storyline), ['article_id' => $second->id]);

    $this->actingAs($editor)->put(route('admin.storylines.update', $storyline), ['title' => 'Bugetul local pe 2027', 'slug' => 'buget-2027', 'status' => 'closed', 'locale' => 'ro'])->assertRedirect();
    $this->get('/cronologie/bugetul-local')->assertRedirect(url('cronologie/buget-2027'))->assertStatus(301);
    $this->get('/cronologie/buget-2027')->assertOk()->assertDontSee(__('storylines.public.developing'));

    $this->actingAs($editor)->delete(route('admin.storylines.detach', [$storyline, $second->id]))->assertRedirect();
    // A storyline with one story left gives that story no box: there is nothing else to point to.
    $this->get('/'.$first->slug)->assertOk()->assertDontSee('nf-storyline-box', false);

    $this->actingAs($editor)->delete(route('admin.storylines.destroy', $storyline))->assertRedirect(route('admin.storylines.index'));
    $this->get('/cronologie/buget-2027')->assertNotFound();
    $this->get('/'.$first->slug)->assertOk();
});
