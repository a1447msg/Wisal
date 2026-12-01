<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BlockType: string implements HasLabel
{
    case Hero = 'hero';
    case RichText = 'rich_text';
    case Image = 'image';
    case Cards = 'cards';
    case Steps = 'steps';
    case Stats = 'stats';
    case Faq = 'faq';
    case Files = 'files';
    case Cta = 'cta';
    case FeaturedPrograms = 'featured_programs';
    case UpcomingEvents = 'upcoming_events';
    case LatestNews = 'latest_news';
    case ContactInfo = 'contact_info';

    public function getLabel(): string
    {
        return __('enums.block_type.' . $this->value);
    }

    public function isDynamic(): bool
    {
        return in_array($this, [self::FeaturedPrograms, self::UpcomingEvents, self::LatestNews, self::ContactInfo], true);
    }
}
