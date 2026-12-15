<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;

/**
 * Who may do what with an article (PLAN › Editorial workflow): permissions,
 * never role names. Writers edit their own drafts; editing anyone's needs
 * content.edit_any; publishing needs content.publish, or content.publish_own
 * for one's own story.
 */
final class ArticleRules
{
    public static function owns(User $user, Article $article): bool
    {
        return $article->created_by === $user->id
            || $article->authors()->whereKey(Author::query()->where('user_id', $user->id)->select('id'))->exists();
    }

    /**
     * A writer edits their own story only while it is a draft: once an editor
     * has scheduled or published it, changes need content.edit_any.
     */
    public static function canEdit(User $user, Article $article): bool
    {
        if ($article->legal_hold_at !== null) {
            return false;
        }

        return $user->can(Permission::ContentEditAny->value)
            || ($user->can(Permission::ContentCreate->value) && self::owns($user, $article) && ! in_array($article->status, [ArticleStatus::Published, ArticleStatus::Scheduled], true));
    }

    public static function canPublish(User $user, Article $article): bool
    {
        return $article->legal_hold_at === null
            && ($user->can(Permission::ContentPublish->value) || ($user->can(Permission::ContentPublishOwn->value) && self::owns($user, $article)));
    }

    public static function canUnpublish(User $user, Article $article): bool
    {
        return $article->legal_hold_at === null
            && ($user->can(Permission::ContentUnpublish->value) || ($user->can(Permission::ContentPublishOwn->value) && self::owns($user, $article)));
    }

    /** Taking a story down for a legal reason: one that has been published and is not already held. */
    public static function canTakeDown(User $user, Article $article): bool
    {
        return $user->can(Permission::LegalManage->value) && $article->first_published_at !== null && $article->legal_hold_at === null;
    }

    public static function canCorrect(User $user): bool
    {
        return $user->can(Permission::ContentCorrect->value) || $user->can(Permission::ContentPublish->value);
    }
}
