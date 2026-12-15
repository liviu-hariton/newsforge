<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Ai\Data\ProviderAnswer;
use App\Modules\Ai\Models\AiAssistRecord;
use App\Modules\Ai\Providers\FakeAiProvider;
use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Actions\TranslateArticle;
use App\Modules\Content\Ai\Translation;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleTranslation;
use App\Modules\Content\Support\Glossary;
use App\Modules\Content\Support\Segments;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;

/*
| AI translation (PLAN › AI › Translation): a draft for another edition, filled
| in the background with the glossary's terms, reviewed by the first editor who
| saves it (Art. 50), never over a version someone already started.
*/

function translationOn(array $answers = []): FakeAiProvider
{
    $fake = FakeAiProvider::swap($answers);
    resolve(Drivers::class)->register(new DriverDefinition(DriverFamily::Ai, 'fake', 'Fake', FakeAiProvider::class));
    Integration::query()->create(['family' => DriverFamily::Ai, 'driver' => 'fake', 'is_enabled' => true, 'credentials' => []]);
    $settings = resolve(AiSettings::class);
    $settings->features = [Translation::KEY => ['enabled' => true, 'provider' => 'fake', 'model' => 'model-mare']];
    $settings->glossary = "# Instituții\nConsiliul Județean Tulcea = Tulcea County Council\nGazeta Deltei\n";
    $settings->save();

    return $fake;
}

function storyToTranslate(): Article
{
    return resolve(SaveArticle::class)->handle(new Article, [
        'locale' => 'ro',
        'headline' => 'Consiliul Județean Tulcea repară digul',
        'standfirst' => 'Lucrările încep luni.',
        'key_points' => ['Digul a cedat pe 30 de metri.'],
        'body' => ['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Apa a urcat '], ['type' => 'text', 'text' => 'cu 40 de centimetri', 'marks' => [['type' => 'bold']]], ['type' => 'text', 'text' => ' peste noapte.']]],
            ['type' => 'nfPullquote', 'attrs' => ['text' => 'Nu am mai văzut așa ceva.', 'cite' => 'un pescar']],
        ]],
    ]);
}

it('splits a body into segments and puts translations back in the same places', function (): void {
    $doc = storyToTranslate()->body;
    $segments = Segments::extract($doc);

    expect($segments)->toBe(['b1' => 'Apa a urcat ', 'b2' => 'cu 40 de centimetri', 'b3' => ' peste noapte.', 'b4' => 'Nu am mai văzut așa ceva.', 'b5' => 'un pescar']);

    $back = Segments::apply($doc, ['b1' => 'The water rose', 'b2' => 'by 40 centimetres', 'b3' => 'overnight.', 'b4' => 'I have never seen anything like it.']);
    expect($back['content'][0]['content'][0]['text'])->toBe('The water rose ')
        ->and($back['content'][0]['content'][1])->toBe(['type' => 'text', 'text' => 'by 40 centimetres', 'marks' => [['type' => 'bold']]])
        ->and($back['content'][0]['content'][2]['text'])->toBe(' overnight.')
        ->and($back['content'][1]['attrs'])->toBe(['text' => 'I have never seen anything like it.', 'cite' => 'un pescar']);

    expect(Glossary::parse("# note\nA = B\nNume\n\n = gol"))->toBe([['A', 'B'], ['Nume', null]])
        ->and(Glossary::forText([['Consiliul Județean Tulcea', 'Tulcea County Council'], ['Nume', null], ['Altceva', 'Other']], 'consiliul județean tulcea și Nume'))
        ->toBe("Consiliul Județean Tulcea = Tulcea County Council\nNume (keep as written)");
});

it('translates a story into a draft in the background, and the first save records its reviewer', function (): void {
    enableEditions('ro', 'en');
    $source = storyToTranslate();
    $fake = translationOn([new ProviderAnswer('', ['segments' => [
        ['id' => 'h', 'text' => 'Tulcea County Council repairs the dyke'],
        ['id' => 'sf', 'text' => 'Work starts on Monday.'],
        ['id' => 'k1', 'text' => 'The dyke gave way over 30 metres.'],
        ['id' => 'b1', 'text' => 'The water rose'],
        ['id' => 'b2', 'text' => 'by 40 centimetres'],
        ['id' => 'b3', 'text' => 'overnight.'],
        ['id' => 'b4', 'text' => 'I have never seen anything like it.'],
        ['id' => 'nu-exista', 'text' => 'ignored'],
    ]], 3000, 900)]);
    $editor = adminUser(SystemRole::EditorInChief);

    $this->actingAs($editor)->get(route('admin.content.articles.edit', $source))->assertOk()->assertSee(__('content.translate_ai.button', ['edition' => 'EN']));
    $this->post(route('admin.content.articles.translate', $source), ['locale' => 'en', 'ai' => '1'])->assertRedirect();

    $draft = Article::query()->where('locale', 'en')->sole();
    $run = ArticleTranslation::query()->sole();
    expect($run->status)->toBe(ArticleTranslation::DONE)->and($run->missing)->toBe(1)
        ->and($draft->headline)->toBe('Tulcea County Council repairs the dyke')
        ->and($draft->key_points)->toBe(['The dyke gave way over 30 metres.'])
        ->and($draft->translation_group)->toBe($source->translation_group)
        ->and($draft->body['content'][1]['attrs']['cite'])->toBe('un pescar');

    // Only the glossary entries the story uses go with it, as data.
    $prompt = $fake->received[0]['prompt']->prompt;
    expect($prompt)->toContain('Consiliul Județean Tulcea = Tulcea County Council')->not->toContain('Gazeta Deltei')->toContain('<data name="segments">');

    $page = $this->get(route('admin.content.articles.edit', $draft))->assertOk()->assertSee(__('content.translate_ai.done', ['model' => 'model-mare']))->assertSee('data-nf-reload', false);
    expect(substr_count($page->getContent(), 'name="ai_assist[body]"'))->toBe(1);

    $this->put(route('admin.content.articles.update', $draft), ['headline' => $draft->headline, 'standfirst' => $draft->standfirst, 'key_points' => 'The dyke gave way over 30 metres.', 'body' => json_encode($draft->body), 'genre' => 'news', 'locale' => 'en', 'author_ids' => [], 'intent' => 'save',
        'ai_assist' => array_fill_keys(TranslateArticle::FIELDS, $run->token)])->assertSessionHasNoErrors();

    expect(AiAssistRecord::query()->where('subject_id', $draft->id)->orderBy('field')->pluck('field')->all())->toBe(['body', 'headline', 'key_points', 'standfirst'])
        ->and($run->refresh()->reviewed_by)->toBe($editor->id);
    $this->get(route('admin.content.articles.edit', $draft))->assertDontSee('data-nf-reload', false);
});

it('never translates over an existing version, and stops when the draft was edited first', function (): void {
    enableEditions('ro', 'en');
    $source = storyToTranslate();
    translationOn();
    $this->actingAs(adminUser(SystemRole::EditorInChief));

    $this->post(route('admin.content.articles.translate', $source), ['locale' => 'en'])->assertRedirect();
    $this->post(route('admin.content.articles.translate', $source), ['locale' => 'en', 'ai' => '1'])->assertSessionHasErrors('locale');
    expect(ArticleTranslation::query()->count())->toBe(0);

    $draft = Article::query()->where('locale', 'en')->sole();
    $run = ArticleTranslation::query()->create(['article_id' => $draft->id, 'source_id' => $source->id, 'requested_by' => null, 'status' => ArticleTranslation::QUEUED, 'created_at' => now()->subMinute()]);
    resolve(TranslateArticle::class)->handle($run->load('article'));

    expect($run->refresh()->only(['status', 'reason']))->toBe(['status' => ArticleTranslation::FAILED, 'reason' => 'edited']);
    $this->get(route('admin.content.articles.edit', $draft))->assertOk()->assertSee(__('content.translate_ai.reasons.edited'));
});
