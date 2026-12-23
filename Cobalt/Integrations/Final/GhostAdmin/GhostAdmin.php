<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin;

use Cobalt\Integrations\Final\Ghost\Ghost;
use Cobalt\Integrations\Final\Ghost\GhostConfig;
use Cobalt\Integrations\Final\GhostAdmin\Models\EnumGhostMemberStatus;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostMember;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostMembersResponse;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostMemberTier;
use Cobalt\Integrations\Final\GhostAdmin\Models\EnumGhostSubscriptionStatus;
use Cobalt\Integrations\Final\GhostAdmin\Models\GhostSubscription;
use Cobalt\Membership\Enums\PaymentCadence;
use Cobalt\Membership\Enums\Platform;
use Cobalt\Membership\Membership;
use DateTime;
use Exceptions\HTTP\NotImplemented;
use MongoDB\BSON\UTCDateTime;

class GhostAdmin extends Ghost {
    public function __construct() {
        parent::__construct();
        $this->config->setMode(GhostConfig::MODE_ADMIN);
    }

    /**
     * Summary of get_member_by_email
     * @param string $email
     * @param array $include
     * @return GhostMembersResponse|null
     */
    public function fetchMemberByEmailAddress(string $email, array $include = ['tiers', 'subscriptions'])
    {
        throw new NotImplemented("Not implemented");
    }

    public function publicName(): string {
        return "Ghost Admin";
    }

    public function updateJWTkey():string {
        $response = $this->fetch(
            method: 'GET',
            action: $this->get_host() . '/members/.well-known/jwks.json',
            authenticate: false
        );
        $jwks = $response['response'];
        if(!is_array($jwks) || !isset($jwks['keys']) || !is_array($jwks['keys']) || $jwks['keys'] === []) {
            throw new \RuntimeException('Ghost returned an invalid member signing key set');
        }

        $jwksJson = json_encode($jwks, JSON_THROW_ON_ERROR);
        $expiresAt = new UTCDateTime(new DateTime('+12 hour'));
        $this->updateOne(
            ['__token_name' => $this->get_unique_token()],
            ['$set' => [
                'jwks_member_key' => $jwksJson,
                'jwks_member_expires' => $expiresAt,
            ]]
        );

        return $jwksJson;
    }

    public const MEMBER_STATUS__ACTIVE = "active";
    public const MEMBER_INTERVAL__YEAR = "year";
    public const MEMBER_INTERVAL__MONTH = "month";
    /**
     * Returns the newest active subscription, or null when none is active.
     */
    public static function isActiveMembership(GhostMember $member, bool $countCompedMembersAsActive = false,): ?GhostSubscription {
        if (!$member->subscribed) return null;

        $activeSubscription = null;
        foreach ($member->subscriptions as $subscription) {
            if (!$subscription instanceof GhostSubscription) continue;

            if ($subscription->status !== EnumGhostSubscriptionStatus::Active) continue;

            if (!$countCompedMembersAsActive
                && ($member->comped || $member->status === EnumGhostMemberStatus::Comped)
            ) continue;

            if ($activeSubscription === null) {
                $activeSubscription = $subscription;
                continue;
            }

            if ($subscription->start_date !== null
                && ($activeSubscription->start_date === null
                    || $subscription->start_date > $activeSubscription->start_date)
            ) {
                $activeSubscription = $subscription;
            }
        }

        return $activeSubscription;
    }

    public static function toMembership(array|false $md): Membership
    {
        $membership = new Membership();
        if ($md === false) {
            $membership->nullish();
            return $membership;
        }
        $membership->bsonUnserialize([
            'platform' => Platform::GHOST->value,
            'cents' => $md['price']['amount'],
            'is_active' => $md['status'] == self::MEMBER_STATUS__ACTIVE,
            'start_date' => new UTCDateTime(strtotime($md['tier']['created_at'])),
            'end_date'   => new UTCDateTime(strtotime($md['current_period_end'])),
            'next_pledge' => null,
            'cadence' => match($md['price']['interval']) {
                "month" => PaymentCadence::MONTHLY->value,
                "year"  => PaymentCadence::ANNUAL->value,
            },
        ]);
        return $membership;
    }

}
