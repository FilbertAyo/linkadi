<?php

namespace App\Enums;

enum EventType: string
{
    case Wedding = 'wedding';
    case Engagement = 'engagement';
    case SendOff = 'send_off';
    case KitchenParty = 'kitchen_party';
    case Memorial = 'memorial';
    case Birthday = 'birthday';
    case Anniversary = 'anniversary';
    case Graduation = 'graduation';
    case Baptism = 'baptism';
    case PriestlyAnniversary = 'priestly_anniversary';
    case Corporate = 'corporate';
    case SocialGathering = 'social_gathering';
    case Celebration = 'celebration';

    public function label(): string
    {
        return match ($this) {
            self::Wedding => 'Weddings',
            self::Engagement => 'Engagements',
            self::SendOff => 'Send-Offs',
            self::KitchenParty => 'Kitchen Parties',
            self::Memorial => 'Memorial',
            self::Birthday => 'Birthday',
            self::Anniversary => 'Anniversary',
            self::Graduation => 'Graduation',
            self::Baptism => 'Baptism',
            self::PriestlyAnniversary => 'Priestly Anniversary',
            self::Corporate => 'Corporate Events',
            self::SocialGathering => 'Social Gathering',
            self::Celebration => 'Celebrations',
        };
    }

    public function requiresCouple(): bool
    {
        return $this === self::Wedding;
    }

    public function requiresPerson(): bool
    {
        return ! $this->requiresCouple() && ! in_array($this, [self::SocialGathering, self::Celebration], true);
    }

    public function personLabel(): string
    {
        return match ($this) {
            self::Wedding => 'Couple',
            self::Engagement, self::SendOff, self::KitchenParty => 'Honoree Name',
            self::Memorial => 'In Memory Of',
            self::Birthday, self::Anniversary => 'Celebrant Name',
            self::Graduation => 'Graduate Name',
            self::Baptism => 'Name of Person',
            self::PriestlyAnniversary => 'Priest / Celebrant Name',
            self::Corporate => 'Organization / Honoree',
            self::SocialGathering, self::Celebration => 'Group / Host Name',
        };
    }

    public function personHint(): ?string
    {
        return match ($this) {
            self::PriestlyAnniversary => 'e.g. Fr. John Doe — celebrating years of priestly service',
            self::Memorial => 'Name of the person being remembered',
            self::SendOff, self::KitchenParty => 'Name of the person being celebrated',
            self::Corporate => 'Company, group, or person being honored',
            self::SocialGathering, self::Celebration => 'Optional — leave blank when this gathering is for a group, not one celebrated person',
            default => null,
        };
    }

    /**
     * Short label used where the honoree is listed beside other event details.
     */
    public function honoreeLabel(): string
    {
        return match ($this) {
            self::Wedding => 'Couple',
            self::Engagement, self::SendOff, self::KitchenParty, self::Corporate => 'Honoree',
            self::Memorial => 'In Memory Of',
            self::Birthday, self::Anniversary, self::PriestlyAnniversary => 'Celebrant',
            self::Graduation => 'Graduate',
            self::Baptism => 'Baptized',
            self::SocialGathering, self::Celebration => 'Host',
        };
    }

    /**
     * Public label for the people guests can contact about the event.
     */
    public function committeeLabel(): string
    {
        return match ($this) {
            self::Wedding => 'Wedding Committee',
            self::Engagement => 'Engagement Committee',
            self::SendOff => 'Send-Off Committee',
            self::KitchenParty => 'Kitchen Party Committee',
            self::Memorial => 'Memorial Committee',
            self::Birthday => 'Birthday Committee',
            self::Anniversary => 'Anniversary Committee',
            self::Graduation => 'Graduation Committee',
            self::Baptism => 'Baptism Committee',
            self::PriestlyAnniversary => 'Anniversary Committee',
            self::Corporate => 'Event Committee',
            self::SocialGathering => 'Organizing Committee',
            self::Celebration => 'Celebration Committee',
        };
    }

    public function usesGoldAccent(): bool
    {
        return in_array($this, [self::Wedding, self::Engagement, self::Anniversary], true);
    }

    public function badgeClass(): string
    {
        return 'bg-gray-100 text-gray-600';
    }

    public function defaultInviteIconAsset(): string
    {
        return 'images/events/'.$this->value.'.svg';
    }
}
