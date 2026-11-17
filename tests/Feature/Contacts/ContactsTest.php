<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Support\Facades\DB;

it('keeps phone and e-mail encrypted and hidden until asked, and logs every view', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $this->actingAs($reporter)->post(route('admin.contacts.store'), ['name' => 'Elena Popescu', 'organisation' => 'ISU Delta', 'role' => 'Purtător de cuvânt', 'email' => 'elena@isu.example', 'phone' => '+40 740 000 000'])->assertRedirect();
    $contact = Contact::query()->firstOrFail();

    expect(DB::table('contacts')->value('phone'))->not->toContain('740');

    $colleague = adminUser(SystemRole::Reporter);
    $this->actingAs($colleague)->get(route('admin.contacts.show', $contact))->assertOk()->assertSee('ISU Delta')->assertDontSee('elena@isu.example');
    $this->actingAs($colleague)->post(route('admin.contacts.reveal', $contact))->assertRedirect();
    $this->actingAs($colleague)->get(route('admin.contacts.show', $contact))->assertSee('elena@isu.example');

    expect(DB::table('activity_log')->where('log_name', 'contacts')->where('description', 'viewed phone and e-mail')->where('causer_id', $colleague->id)->exists())->toBeTrue();
    $this->actingAs($colleague)->get(route('admin.contacts.show', $contact))->assertDontSee('elena@isu.example');
});

it('hides protected sources from everyone but their author and contact managers', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $this->actingAs($reporter)->post(route('admin.contacts.store'), ['name' => 'Sursa din primărie', 'is_sensitive' => '1']);
    $contact = Contact::query()->firstOrFail();

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.contacts.index'))->assertDontSee('Sursa din primărie');
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.contacts.show', $contact))->assertNotFound();
    $this->actingAs(adminUser(SystemRole::DeskEditor))->get(route('admin.contacts.show', $contact))->assertOk();
});

it('suggests contacts on the story\'s section and links them to the story', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $section = resolve(SaveCategory::class)->handle(new Category, ['parent_id' => null, 'name' => ['ro' => 'Mediu']]);
    $this->actingAs($editor)->post(route('admin.contacts.store'), ['name' => 'Ion Hidrologul', 'category_ids' => [$section->id]]);
    $contact = Contact::query()->firstOrFail();
    $article = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Apele cresc', 'body' => paragraphs('Text.'), 'category_id' => $section->id], $editor->id);

    $this->actingAs($editor)->get(route('admin.content.articles.edit', $article))->assertSeeInOrder(['Pe aceeași temă', 'Ion Hidrologul']);
    $this->actingAs($editor)->post(route('admin.contacts.link', $article->id), ['contact_id' => $contact->id])->assertRedirect();
    $this->actingAs($editor)->get(route('admin.contacts.show', $contact))->assertSee('Apele cresc');
});

it('exports and erases a contact for those who manage contacts only', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->post(route('admin.contacts.store'), ['name' => 'Maria Ionescu', 'phone' => '0740']);
    $contact = Contact::query()->firstOrFail();

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.contacts.export', $contact))->assertForbidden();
    $this->actingAs($editor)->get(route('admin.contacts.export', $contact))->assertOk()->assertJsonPath('phone', '0740');
    $this->actingAs($editor)->delete(route('admin.contacts.destroy', $contact))->assertRedirect();

    expect(Contact::query()->count())->toBe(0);
});

it('never fills the details into the edit form, and keeps them when the fields stay empty', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $this->actingAs($reporter)->post(route('admin.contacts.store'), ['name' => 'Elena Popescu', 'phone' => '+40 740 111 222']);
    $contact = Contact::query()->firstOrFail();

    $this->actingAs($reporter)->get(route('admin.contacts.edit', $contact))->assertOk()->assertDontSee('740 111 222');
    $this->actingAs($reporter)->put(route('admin.contacts.update', $contact), ['name' => 'Elena Popescu', 'role' => 'Purtător de cuvânt'])->assertRedirect();

    expect($contact->refresh()->phone)->toBe('+40 740 111 222');
});
