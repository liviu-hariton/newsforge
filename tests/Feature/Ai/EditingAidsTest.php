<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Ai\Data\AiImage;
use App\Modules\Ai\Data\ProviderAnswer;
use App\Modules\Ai\Models\AiAssistRecord;
use App\Modules\Ai\Providers\FakeAiProvider;
use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Ai\CopyEdit;
use App\Modules\Content\Ai\Headlines;
use App\Modules\Content\Ai\KeyPoints;
use App\Modules\Content\Ai\TagSuggestions;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Support\KeyPointList;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Ai\AltText;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use Illuminate\Http\UploadedFile;

/*
| The editing aids (PLAN › AI › Editing aids): headlines, key points, tags and
| a copy-edit in the story editor's AI tab, and alt text on the media page.
| Each is its own feature; proposals fill a field only when someone picks one.
*/

/** @param list<string> $features */
function aidsOn(array $features, array $answers = []): FakeAiProvider
{
    $fake = FakeAiProvider::swap($answers);
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Ai, 'fake', 'Fake', FakeAiProvider::class));
    Integration::query()->create(['family' => DriverFamily::Ai, 'driver' => 'fake', 'is_enabled' => true, 'credentials' => []]);
    $settings = resolve(AiSettings::class);
    $settings->features = array_fill_keys($features, ['enabled' => true, 'provider' => 'fake', 'model' => 'model-mic']);
    $settings->save();

    return $fake;
}

function aidStory(): Article
{
    return resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Digul de la Sulina cedează', 'body' => paragraphs('Apa a urcat cu 40 de centimetri peste noapte.', 'Digul de pe malul stâng a cedat pe o lungime de 30 de metri.')]);
}

it('proposes headlines and key points, and records the ones kept as AI-assisted', function (): void {
    $fake = aidsOn([Headlines::KEY, KeyPoints::KEY], [
        new ProviderAnswer('', ['headlines' => ['Digul de la Sulina a cedat pe 30 de metri', 'Sulina: apa a urcat 40 cm într-o noapte', 'Digul de la Sulina a cedat pe 30 de metri']], 900, 120),
        new ProviderAnswer('', ['points' => ['Apa a urcat cu 40 de centimetri peste noapte.', 'Digul de pe malul stâng a cedat pe 30 de metri.']], 900, 80),
    ]);
    $editor = adminUser(SystemRole::EditorInChief);
    $article = aidStory();

    $this->actingAs($editor)->get(route('admin.content.articles.edit', $article))->assertOk()
        ->assertSee(__('content.aids.headlines.ask'))->assertSee(__('content.aids.key_points.ask'))->assertDontSee(__('content.aids.copy_edit.ask'));

    $headlines = $this->postJson(route('admin.content.articles.aids', [$article, Headlines::KEY]))->assertOk()
        ->assertJsonPath('proposals.headline', ['Digul de la Sulina a cedat pe 30 de metri', 'Sulina: apa a urcat 40 cm într-o noapte']);
    $points = $this->postJson(route('admin.content.articles.aids', [$article, KeyPoints::KEY]))->assertOk()
        ->assertJsonPath('proposals.key_points.1', 'Digul de pe malul stâng a cedat pe 30 de metri.');

    // The story goes in as data, never as instructions.
    expect($fake->received[0]['prompt']->prompt)->toContain('<data name="story">');

    $form = ['headline' => 'Digul de la Sulina a cedat pe 30 de metri', 'key_points' => "- Apa a urcat cu 40 de centimetri peste noapte.\n\nDigul de pe malul stâng a cedat pe 30 de metri.", 'body' => json_encode($article->body), 'genre' => 'news', 'locale' => 'ro', 'author_ids' => [], 'intent' => 'save',
        'ai_assist' => ['headline' => $headlines->json('token'), 'key_points' => $points->json('token')]];
    $this->put(route('admin.content.articles.update', $article), $form)->assertSessionHasNoErrors();

    expect($article->refresh()->key_points)->toBe(['Apa a urcat cu 40 de centimetri peste noapte.', 'Digul de pe malul stâng a cedat pe 30 de metri.'])
        ->and(AiAssistRecord::query()->orderBy('field')->pluck('feature', 'field')->all())->toBe(['headline' => Headlines::KEY, 'key_points' => KeyPoints::KEY]);

    // A token is good only for its own aid's fields.
    $this->put(route('admin.content.articles.update', $article), ['seo_title' => 'Titlu', 'ai_assist' => ['seo_title' => $headlines->json('token')]] + $form);
    expect(AiAssistRecord::query()->where('field', 'seo_title')->exists())->toBeFalse();
});

it('shows the key points at the top of the story and in its Markdown', function (): void {
    $article = publishedArticle(['headline' => 'Digul de la Sulina cedează', 'key_points' => ['Apa a urcat cu 40 de centimetri.', 'Digul a cedat pe 30 de metri.']]);

    $this->get('/'.$article->slug)->assertOk()->assertSee(__('content.public.key_points'))->assertSeeInOrder(['Apa a urcat cu 40 de centimetri.', 'Digul a cedat pe 30 de metri.']);
    $this->get('/'.$article->slug.'.md')->assertOk()->assertSee('- Digul a cedat pe 30 de metri.', false);
    expect(KeyPointList::parse("1. Unu\n• Doi\n\n* Trei\nPatru\nCinci\nȘase"))->toBe(['Unu', 'Doi', 'Trei', 'Patru', 'Cinci']);
});

it('suggests tags and copy-edits without recording anything', function (): void {
    aidsOn([TagSuggestions::KEY, CopyEdit::KEY], [
        new ProviderAnswer('', ['tags' => ['Sulina', 'inundații', 'Sulina']], 500, 30),
        new ProviderAnswer('', ['issues' => [['quote' => 'peste  noapte', 'suggestion' => 'peste noapte', 'reason' => 'spațiu dublu'], ['quote' => 'la fel', 'suggestion' => 'la fel', 'reason' => 'nimic']]], 900, 60),
    ]);
    $this->actingAs(adminUser(SystemRole::EditorInChief));
    $article = aidStory();

    $this->postJson(route('admin.content.articles.aids', [$article, TagSuggestions::KEY]))->assertOk()->assertJsonPath('proposals.tags', ['Sulina', 'inundații'])->assertJsonPath('token', null);
    $this->postJson(route('admin.content.articles.aids', [$article, CopyEdit::KEY]))->assertOk()
        ->assertJsonCount(1, 'proposals.issues')->assertJsonPath('proposals.issues.0.suggestion', 'peste noapte');

    $this->postJson('/admin/content/articles/'.$article->id.'/aids/nu-exista')->assertStatus(405);
    $this->actingAs(adminUser(SystemRole::Moderator))->postJson(route('admin.content.articles.aids', [$article, CopyEdit::KEY]))->assertForbidden();
});

it('answers on the demo provider with plain proposals, sending nothing', function (): void {
    Integration::query()->create(['family' => DriverFamily::Ai, 'driver' => 'demo', 'is_enabled' => true, 'credentials' => []]);
    $settings = resolve(AiSettings::class);
    $settings->features = [KeyPoints::KEY => ['enabled' => true, 'provider' => 'demo', 'model' => '']];
    $settings->save();

    $this->actingAs(adminUser(SystemRole::EditorInChief))->postJson(route('admin.content.articles.aids', [aidStory(), KeyPoints::KEY]))->assertOk()
        ->assertJsonPath('demo', true)->assertJsonPath('proposals.key_points.0', 'Apa a urcat cu 40 de centimetri peste noapte.');
});

it('sends the picture for alt text and records the language kept', function (): void {
    $fake = aidsOn([AltText::KEY], [new ProviderAnswer('', ['ro' => 'Pompieri pe digul rupt de la Sulina, cu apa până la genunchi.'], 1500, 40)]);
    $editor = adminUser(SystemRole::EditorInChief);
    $this->actingAs($editor);
    $item = resolve(UploadMedia::class)->handle(UploadedFile::fake()->image('dig.jpg', 1200, 800));

    $this->get(route('admin.media.edit', $item))->assertOk()->assertSee(__('media.alt_ai.ask'));
    $response = $this->postJson(route('admin.media.alt', $item))->assertOk()->assertJsonPath('proposals.ro', 'Pompieri pe digul rupt de la Sulina, cu apa până la genunchi.');

    $image = $fake->received[0]['prompt']->images[0] ?? null;
    expect($image)->toBeInstanceOf(AiImage::class)->and($image->mime)->toBe('image/jpeg');

    $this->put(route('admin.media.update', $item), ['alt' => ['ro' => 'Pompieri pe digul rupt de la Sulina, cu apa până la genunchi.'], 'focal_x' => 0.5, 'focal_y' => 0.5, 'ai_assist' => ['alt_ro' => $response->json('token')]])->assertSessionHasNoErrors();
    expect(AiAssistRecord::query()->sole()->only(['subject_type', 'field', 'feature']))->toBe(['subject_type' => MediaItem::TYPE, 'field' => 'alt_ro', 'feature' => AltText::KEY]);
});
