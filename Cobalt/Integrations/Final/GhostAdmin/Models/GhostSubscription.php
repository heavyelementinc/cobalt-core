<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostSubscription
{
    public function __construct(
        public string $id,
        public GhostMemberTier $tier,
        public GhostMember $customer,
        public GhostPlan $plan,
        public EnumGhostSubscriptionStatus $status,
        public ?DateTime $start_date,
        public ?string $default_payment_card_last4,
        public bool $cancel_at_period_end,
        public ?string $cancellation_reason,
        public ?DateTime $current_period_end,
        public ?GhostPrice $price,
        public ?GhostOffer $offer,
        /** @var list<GhostOfferRedemption> */
        public array $offer_redemptions,
        public ?GhostSubscriptionNextPayment $next_payment,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $tierData = is_array($data['tier'] ?? null) ? $data['tier'] : [];
        $customerData = is_array($data['customer'] ?? null) ? $data['customer'] : [];
        $planData = is_array($data['plan'] ?? null) ? $data['plan'] : [];
        $priceData = is_array($data['price'] ?? null) ? $data['price'] : null;
        $offerData = is_array($data['offer'] ?? null) ? $data['offer'] : null;
        $nextPaymentData = is_array($data['next_payment'] ?? null) ? $data['next_payment'] : null;

        $offerRedemptions = [];
        foreach (is_array($data['offer_redemptions'] ?? null) ? $data['offer_redemptions'] : [] as $offerRedemption) {
            if (is_array($offerRedemption)) {
                $offerRedemptions[] = GhostOfferRedemption::fromArray($offerRedemption);
            }
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            tier: GhostMemberTier::fromArray($tierData),
            customer: GhostMember::fromArray($customerData),
            plan: GhostPlan::fromArray($planData),
            status: EnumGhostSubscriptionStatus::tryFrom((string) ($data['status'] ?? '')) ?? EnumGhostSubscriptionStatus::Active,
            start_date: isset($data['start_date']) ? new DateTime((string) $data['start_date']) : null,
            default_payment_card_last4: isset($data['default_payment_card_last4']) ? (string) $data['default_payment_card_last4'] : null,
            cancel_at_period_end: (bool) ($data['cancel_at_period_end'] ?? false),
            cancellation_reason: isset($data['cancellation_reason']) ? (string) $data['cancellation_reason'] : null,
            current_period_end: isset($data['current_period_end']) ? new DateTime((string) $data['current_period_end']) : null,
            price: $priceData === null ? null : GhostPrice::fromArray($priceData),
            offer: $offerData === null ? null : GhostOffer::fromArray($offerData),
            offer_redemptions: $offerRedemptions,
            next_payment: $nextPaymentData === null ? null : GhostSubscriptionNextPayment::fromArray($nextPaymentData),
        );
    }
}
