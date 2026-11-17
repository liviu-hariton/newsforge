<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * Story genres (PLAN › Article page and story genres). Each maps to an IPTC
 * genre NewsCode and a schema.org type; opinion, analysis, sponsored and
 * press releases always show a visible label (Trust Project indicators).
 */
enum Genre: string
{
    case News = 'news';
    case Opinion = 'opinion';
    case Analysis = 'analysis';
    case Interview = 'interview';
    case Explainer = 'explainer';
    case Review = 'review';
    case Recipe = 'recipe';
    case Obituary = 'obituary';
    case Sponsored = 'sponsored';
    case PressRelease = 'press_release';

    public function label(): string
    {
        $label = __('content.genres.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** Readers must be told what they are reading: shown above the headline. */
    public function isLabelled(): bool
    {
        return in_array($this, [self::Opinion, self::Analysis, self::Sponsored, self::PressRelease, self::Review, self::Obituary], true);
    }

    /** The editorial label style (_docs/design editorial colours), if any. */
    public function labelStyle(): ?string
    {
        return match ($this) {
            self::Opinion => 'opinion',
            self::Analysis => 'analysis',
            self::Sponsored => 'sponsored',
            default => null,
        };
    }

    /** IPTC genre NewsCode (cv.iptc.org/newscodes/genre). */
    public function iptc(): string
    {
        return match ($this) {
            self::News => 'genre:Current',
            self::Opinion => 'genre:Opinion',
            self::Analysis => 'genre:Analysis',
            self::Interview => 'genre:Interview',
            self::Explainer => 'genre:Background',
            self::Review => 'genre:Review',
            self::Recipe => 'genre:Feature',
            self::Obituary => 'genre:Obituary',
            self::Sponsored => 'genre:AdvertiserSupplied',
            self::PressRelease => 'genre:PressRelease',
        };
    }

    /** The schema.org type of the article. */
    public function schemaType(): string
    {
        return match ($this) {
            self::Opinion => 'OpinionNewsArticle',
            self::Analysis => 'AnalysisNewsArticle',
            self::Explainer => 'BackgroundNewsArticle',
            self::Review => 'ReviewNewsArticle',
            self::Sponsored => 'AdvertiserContentArticle',
            default => 'NewsArticle',
        };
    }

    /**
     * The genre's own fields, kept in genre_data.
     *
     * @return list<string>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Review => ['item_name', 'item_type', 'rating'],
            self::Recipe => ['yield', 'prep_minutes', 'cook_minutes', 'ingredients', 'steps'],
            self::Sponsored => ['sponsor_name', 'sponsor_url'],
            self::Obituary => ['born_on', 'died_on'],
            default => [],
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $genre): string => $genre->value, self::cases());
    }
}
