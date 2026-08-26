<?php

namespace App\Enums;

enum EventType: string
{
    case Wedding = 'wedding';
    case Engagement = 'engagement';
    case SendOff = 'send_off';
    case Memorial = 'memorial';
    case Birthday = 'birthday';
    case Anniversary = 'anniversary';
    case Graduation = 'graduation';
    case Baptism = 'baptism';
    case PriestlyAnniversary = 'priestly_anniversary';
    case Corporate = 'corporate';
    case SocialGathering = 'social_gathering';

    public function label(): string
    {
        return match ($this) {
            self::Wedding => 'Wedding',
            self::Engagement => 'Engagement',
            self::SendOff => 'Send-Off',
            self::Memorial => 'Memorial',
            self::Birthday => 'Birthday',
            self::Anniversary => 'Anniversary',
            self::Graduation => 'Graduation',
            self::Baptism => 'Baptism',
            self::PriestlyAnniversary => 'Priestly Anniversary',
            self::Corporate => 'Corporate / Other',
            self::SocialGathering => 'Social Gathering',
        };
    }

    public function requiresCouple(): bool
    {
        return $this === self::Wedding;
    }

    public function requiresPerson(): bool
    {
        return ! $this->requiresCouple() && $this !== self::SocialGathering;
    }

    public function personLabel(): string
    {
        return match ($this) {
            self::Wedding => 'Couple',
            self::Engagement => 'Honoree Name',
            self::SendOff => 'Honoree Name',
            self::Memorial => 'In Memory Of',
            self::Birthday => 'Celebrant Name',
            self::Anniversary => 'Celebrant Name',
            self::Graduation => 'Graduate Name',
            self::Baptism => 'Name of Person',
            self::PriestlyAnniversary => 'Priest / Celebrant Name',
            self::Corporate => 'Organization / Honoree',
            self::SocialGathering => 'Group / Host Name',
        };
    }

    public function personHint(): ?string
    {
        return match ($this) {
            self::PriestlyAnniversary => 'e.g. Fr. John Doe — celebrating years of priestly service',
            self::Memorial => 'Name of the person being remembered',
            self::SendOff => 'Name of the person being celebrated',
            self::Corporate => 'Company, group, or person being honored',
            self::SocialGathering => 'Optional — leave blank when this gathering is for a group, not one celebrated person',
            default => null,
        };
    }

    public function usesGoldAccent(): bool
    {
        return in_array($this, [self::Wedding, self::Engagement, self::Anniversary], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Wedding, self::Engagement, self::Anniversary => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200/80',
            self::SendOff => 'bg-teal-50 text-teal-800 ring-1 ring-teal-200/80',
            self::Memorial => 'bg-stone-100 text-stone-700 ring-1 ring-stone-200/80',
            self::Birthday => 'bg-rose-50 text-rose-800 ring-1 ring-rose-200/80',
            self::Graduation => 'bg-indigo-50 text-indigo-800 ring-1 ring-indigo-200/80',
            self::Baptism => 'bg-sky-50 text-sky-800 ring-1 ring-sky-200/80',
            self::PriestlyAnniversary => 'bg-violet-50 text-violet-800 ring-1 ring-violet-200/80',
            self::Corporate => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200/80',
            self::SocialGathering => 'bg-brand-50 text-brand-700 ring-1 ring-brand-200/80',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::Wedding, self::Engagement, self::Anniversary => 'text-[#C9A227]',
            self::SendOff => 'text-teal-600',
            self::Memorial => 'text-stone-500',
            self::Birthday => 'text-rose-500',
            self::Graduation => 'text-indigo-600',
            self::Baptism => 'text-sky-600',
            self::PriestlyAnniversary => 'text-violet-600',
            self::Corporate => 'text-slate-600',
            self::SocialGathering => 'text-brand-600',
        };
    }
}
