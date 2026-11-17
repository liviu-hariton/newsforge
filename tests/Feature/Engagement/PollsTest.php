<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Audience\Models\Reader;
use App\Modules\Content\Models\Article;
use App\Modules\Engagement\Models\Poll;
use Illuminate\Support\Facades\DB;

/*
| Polls (PLAN › Engagement): written in the admin, embedded in a story as a
| body block, one vote per reader account, results after voting or at close.
*/
function storyWithPoll(Poll $poll): Article
{
    return publishedArticle(['headline' => 'Digurile de la Sulina', 'body' => ['type' => 'doc', 'content' => [
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Primul paragraf.']]],
        ['type' => 'nfPoll', 'attrs' => ['pollId' => $poll->id]],
    ]]]);
}

function pollVoter(string $email = 'ana@example.ro'): Reader
{
    return Reader::query()->create(['email' => $email, 'name' => 'Ana Vasile', 'email_verified_at' => now()]);
}

it('is written in the admin and voted on from the story, once per account', function (): void {
    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->post(route('admin.polls.store'), ['question' => 'Consolidăm digurile sau mutăm casele?', 'answers' => "Consolidăm digurile\nMutăm casele\n\nNu știu", 'results' => 'after_vote', 'locale' => 'ro'])->assertRedirect();
    $poll = Poll::query()->with('options')->sole();
    expect($poll->options->pluck('label')->all())->toBe(['Consolidăm digurile', 'Mutăm casele', 'Nu știu']);
    $this->actingAs($editor)->getJson(route('admin.polls.choices'))->assertJsonPath('0.question', 'Consolidăm digurile sau mutăm casele?');

    $story = storyWithPoll($poll);
    $this->get('/'.$story->slug)->assertSee('Consolidăm digurile sau mutăm casele?')->assertSee('Intră în cont ca să votezi')->assertDontSee('nf-poll__results', false);

    $reader = pollVoter();
    $this->actingAs($reader, 'reader')->get('/'.$story->slug)->assertSee('Un vot pe cont');
    $this->post(route('polls.vote', $poll), ['options' => [$poll->options[1]->id], 'return' => '/'.$story->slug])->assertRedirect(url('/'.$story->slug).'#poll-'.$poll->id);
    $this->post(route('polls.vote', $poll), ['options' => [$poll->options[0]->id], 'return' => '/'.$story->slug])->assertSessionHas('poll_status.'.$poll->id, __('engagement.vote.already'));

    expect($poll->options()->pluck('votes')->all())->toBe([0, 1, 0]);
    $this->get('/'.$story->slug)->assertSee('100%')->assertSee('votul tău')->assertSee('Un vot');
});

it('refuses answers from another poll, too many choices and closed polls', function (): void {
    $poll = Poll::query()->create(['question' => 'Ce vă lipsește?', 'multiple' => true, 'max_choices' => 2, 'results' => 'after_vote']);
    $other = Poll::query()->create(['question' => 'Alt sondaj', 'results' => 'after_vote']);
    $ids = collect(['Apă', 'Curent', 'Hrană'])->map(fn (string $label, int $i): int => $poll->options()->create(['label' => $label, 'position' => $i])->id)->all();
    $foreign = $other->options()->create(['label' => 'Altceva'])->id;
    $this->actingAs(pollVoter(), 'reader');

    $this->post(route('polls.vote', $poll), ['options' => [$foreign]])->assertSessionHas('poll_status.'.$poll->id, __('engagement.vote.invalid'));
    $this->post(route('polls.vote', $poll), ['options' => $ids])->assertSessionHas('poll_status.'.$poll->id, __('engagement.vote.invalid'));
    $this->post(route('polls.vote', $poll), ['options' => [$ids[0], $ids[2]]])->assertSessionHas('poll_status.'.$poll->id, __('engagement.vote.voted'));
    expect(DB::table('poll_votes')->count())->toBe(2)->and(DB::table('poll_voters')->count())->toBe(1);

    $other->update(['closes_at' => now()->subMinute()]);
    $this->post(route('polls.vote', $other), ['options' => [$foreign]])->assertSessionHas('poll_status.'.$other->id, __('engagement.vote.closed'));
});

it('keeps the results hidden until the poll closes when asked to', function (): void {
    $poll = Poll::query()->create(['question' => 'Cine câștigă?', 'results' => 'at_close']);
    $yes = $poll->options()->create(['label' => 'Primarul în funcție', 'position' => 0]);
    $poll->options()->create(['label' => 'Contracandidatul', 'position' => 1]);
    $story = storyWithPoll($poll);

    $this->actingAs(pollVoter(), 'reader')->post(route('polls.vote', $poll), ['options' => [$yes->id]]);
    $this->get('/'.$story->slug)->assertSee('Rezultatele apar după ce sondajul se închide')->assertDontSee('nf-poll__results', false);

    $this->actingAs(adminUser(SystemRole::EditorInChief))->post(route('admin.polls.close', $poll));
    $this->flushSession();
    $this->get('/'.$story->slug)->assertSee('100%')->assertSee('închis');
});

it('keeps the voted answers when the poll is edited after votes', function (): void {
    $poll = Poll::query()->create(['question' => 'Da sau nu?', 'results' => 'after_vote']);
    $yes = $poll->options()->create(['label' => 'Da', 'position' => 0]);
    $poll->options()->create(['label' => 'Nu', 'position' => 1]);
    $this->actingAs(pollVoter(), 'reader')->post(route('polls.vote', $poll), ['options' => [$yes->id]]);

    $this->actingAs(adminUser(SystemRole::DeskEditor))->put(route('admin.polls.update', $poll), ['question' => 'Da sau nu?', 'answers' => "Da, sigur\nNu\nPoate", 'results' => 'after_vote', 'locale' => 'ro'])->assertSessionHas('status', __('engagement.admin.saved_voted'));

    expect($poll->options()->pluck('label')->all())->toBe(['Da, sigur', 'Nu'])->and($yes->refresh()->votes)->toBe(1);
});

it('is managed only with the polls permission, and an erased reader leaves only the count', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.polls.index'))->assertForbidden();

    $poll = Poll::query()->create(['question' => 'Da sau nu?', 'results' => 'after_vote']);
    $yes = $poll->options()->create(['label' => 'Da', 'position' => 0]);
    $reader = pollVoter();
    $this->actingAs($reader, 'reader')->post(route('polls.vote', $poll), ['options' => [$yes->id]]);
    $this->delete('/cont/datele-mele', ['confirm' => '1']);

    expect(DB::table('poll_votes')->whereNotNull('reader_id')->count())->toBe(0)->and($yes->refresh()->votes)->toBe(1);
});
