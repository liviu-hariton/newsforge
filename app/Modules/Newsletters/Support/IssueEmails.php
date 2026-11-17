<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Support;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Newsletters\Data\OutgoingEmail;
use App\Modules\Newsletters\Models\Issue;

/**
 * An issue as an e-mail for one subscriber. Stories appear by headline,
 * standfirst and link only, so premium text never leaves the paywall
 * (CLAUDE.md › Access and paywall); every e-mail carries one-click
 * unsubscribe headers (RFC 8058).
 */
final readonly class IssueEmails
{
    public function __construct(private Articles $articles, private Emails $emails, private Links $links) {}

    /** @return list<ArticleSummary> the issue's stories still live, in its order */
    public function stories(Issue $issue): array
    {
        return $this->articles->many(Ids::of($issue->article_ids));
    }

    /** @param list<ArticleSummary>|null $stories passed in when sending many, to read them once */
    public function for(Issue $issue, string $email, ?int $subscriptionId, ?array $stories = null): OutgoingEmail
    {
        $unsubscribe = $subscriptionId !== null ? $this->links->unsubscribe($subscriptionId) : null;

        return $this->emails->make('newsletters.mail.issue', 'newsletters.mail.issue-text', $email, $issue->subject, $issue->list->locale, [
            'issue' => $issue,
            'stories' => $stories ?? $this->stories($issue),
            'preheader' => $issue->preheader,
            'unsubscribe' => $unsubscribe,
            'footer' => __('newsletters.mail.why', ['list' => $issue->list->name]),
        ], $unsubscribe !== null ? ['List-Unsubscribe' => '<'.$unsubscribe.'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'] : [], 'issue-'.$issue->id.($subscriptionId !== null ? '-sub-'.$subscriptionId : '-test'));
    }
}
