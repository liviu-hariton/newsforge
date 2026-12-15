<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The fixed permission catalog. A permission exists because some code
 * enforces it: a newsroom composes them into roles but never invents one.
 * Code checks permissions, never role names.
 *
 * Adding a permission: a case here, its group, its default roles, and the
 * Romanian and English labels in lang/{ro,en}/permissions.php; then
 * `php artisan permissions:sync` (the deploy runs it). Owner and
 * Administrator always hold every permission.
 */
enum Permission: string
{
    // Access
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';

    // Settings
    case SettingsManage = 'settings.manage';
    case SchedulerManage = 'scheduler.manage';

    // Content
    case ContentCreate = 'content.create';
    case ContentEditAny = 'content.edit_any';
    case ContentPublish = 'content.publish';
    case ContentPublishOwn = 'content.publish_own';
    case ContentCorrect = 'content.correct';
    case ContentUnpublish = 'content.unpublish';
    case AuthorsManage = 'authors.manage';
    case PagesManage = 'pages.manage';
    case TrustManage = 'trust.manage';
    case DesksManage = 'desks.manage';
    case EditorialOverride = 'editorial.override';
    case PlanningView = 'planning.view';
    case PlanningManage = 'planning.manage';
    case LivePost = 'live.post';
    case TipsRead = 'tips.read';
    case TipsManage = 'tips.manage';
    case ContactsView = 'contacts.view';
    case ContactsManage = 'contacts.manage';
    case LegalManage = 'legal.manage';
    case WireView = 'wire.view';
    case WireManage = 'wire.manage';
    case PodcastsManage = 'podcasts.manage';
    case TranscriptsUse = 'transcripts.use';
    case TranscriptsManage = 'transcripts.manage';
    case SocialPost = 'social.post';
    case StorylinesManage = 'storylines.manage';
    case TaxonomyManage = 'taxonomy.manage';
    case FrontsManage = 'fronts.manage';
    case MediaUpload = 'media.upload';
    case MediaManage = 'media.manage';
    case ReadersView = 'readers.view';
    case ReadersManage = 'readers.manage';
    case NewslettersManage = 'newsletters.manage';
    case NewslettersSend = 'newsletters.send';
    case MembershipManage = 'membership.manage';
    case MembersView = 'members.view';
    case CommentsModerate = 'comments.moderate';
    case CommentsManage = 'comments.manage';
    case PollsManage = 'polls.manage';
    case QuestionsManage = 'questions.manage';
    case SubmissionsManage = 'submissions.manage';
    case ListingsModerate = 'listings.moderate';
    case ListingsManage = 'listings.manage';
    case AdsManage = 'ads.manage';
    case AnalyticsView = 'analytics.view';

    // System
    case SystemView = 'system.view';
    case ImportRun = 'import.run';
    case ApiManage = 'api.manage';
    case AiManage = 'ai.manage';
    case SyndicationManage = 'syndication.manage';

    public function group(): PermissionGroup
    {
        return match ($this) {
            self::UsersManage, self::RolesManage => PermissionGroup::Access,
            self::SettingsManage, self::SchedulerManage, self::AiManage => PermissionGroup::Settings,
            self::TranscriptsUse, self::TranscriptsManage, self::SocialPost, self::ContentCreate, self::ContentEditAny, self::ContentPublish, self::ContentPublishOwn, self::ContentCorrect, self::ContentUnpublish, self::AuthorsManage, self::PagesManage, self::TrustManage, self::DesksManage, self::EditorialOverride, self::PlanningView, self::PlanningManage, self::LivePost, self::TipsRead, self::TipsManage, self::ContactsView, self::ContactsManage, self::TaxonomyManage, self::FrontsManage, self::MediaUpload, self::MediaManage, self::LegalManage, self::WireView, self::WireManage, self::PodcastsManage, self::StorylinesManage => PermissionGroup::Content,
            self::ReadersView, self::ReadersManage, self::NewslettersManage, self::NewslettersSend, self::MembershipManage, self::MembersView, self::CommentsModerate, self::CommentsManage, self::PollsManage, self::QuestionsManage, self::SubmissionsManage, self::ListingsModerate, self::ListingsManage, self::AdsManage, self::AnalyticsView => PermissionGroup::Readers,
            self::SystemView, self::ImportRun, self::ApiManage, self::SyndicationManage => PermissionGroup::System,
        };
    }

    /**
     * System roles that receive this permission when it first appears (or
     * when the role is first created). Owner and Administrator are implied.
     *
     * @return list<SystemRole>
     */
    public function defaultRoles(): array
    {
        return match ($this) {
            self::UsersManage, self::RolesManage, self::SettingsManage, self::SchedulerManage, self::SystemView, self::ImportRun, self::ApiManage, self::AiManage, self::SyndicationManage => [],
            self::ContentCreate => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer, SystemRole::Contributor],
            self::ContentEditAny, self::ContentCorrect => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor],
            self::ContentPublish, self::ContentUnpublish => [SystemRole::EditorInChief, SystemRole::DeskEditor],
            self::ContentPublishOwn => [],
            self::AuthorsManage, self::PagesManage, self::TrustManage, self::DesksManage, self::EditorialOverride, self::TipsRead, self::TipsManage, self::LegalManage, self::WireManage => [SystemRole::EditorInChief],
            self::WireView => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter],
            self::TaxonomyManage, self::FrontsManage, self::PlanningManage, self::PodcastsManage, self::StorylinesManage => [SystemRole::EditorInChief, SystemRole::DeskEditor],
            self::LivePost => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer],
            self::ContactsView => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer],
            self::ContactsManage => [SystemRole::EditorInChief, SystemRole::DeskEditor],
            self::PlanningView => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer],
            self::MediaUpload => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer, SystemRole::Contributor],
            self::MediaManage => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::Photographer],
            self::ReadersView => [SystemRole::AudienceManager, SystemRole::Moderator],
            self::ReadersManage => [SystemRole::AudienceManager],
            self::NewslettersManage => [SystemRole::EditorInChief, SystemRole::AudienceManager],
            self::NewslettersSend => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::AudienceManager],
            self::MembershipManage => [SystemRole::AudienceManager],
            self::MembersView => [SystemRole::AudienceManager, SystemRole::Accountant],
            self::CommentsModerate => [SystemRole::Moderator, SystemRole::EditorInChief, SystemRole::DeskEditor],
            self::CommentsManage => [SystemRole::Moderator, SystemRole::EditorInChief],
            self::AdsManage => [SystemRole::AdManager],
            self::AnalyticsView => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::AudienceManager, SystemRole::AdManager],
            self::PollsManage, self::QuestionsManage => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::AudienceManager],
            self::SubmissionsManage => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::Photographer],
            self::TranscriptsUse => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer],
            self::TranscriptsManage => [SystemRole::EditorInChief],
            self::SocialPost => [SystemRole::EditorInChief, SystemRole::DeskEditor],
            self::ListingsModerate => [SystemRole::Moderator, SystemRole::EditorInChief, SystemRole::AudienceManager],
            self::ListingsManage => [SystemRole::EditorInChief, SystemRole::AudienceManager],
        };
    }

    /**
     * Read from the `names` array directly: the translator splits keys on
     * dots, so `permissions.names.users.manage` would not resolve.
     */
    public function label(): string
    {
        $names = __('permissions.names');

        return is_array($names) && is_string($names[$this->value] ?? null) ? $names[$this->value] : $this->value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $permission): string => $permission->value, self::cases());
    }
}
