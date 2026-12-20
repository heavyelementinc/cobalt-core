<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostMember implements GhostModelInterface {
    /**
     * @param list<GhostLabel> $labels
     * @param list<GhostSubscription> $subscriptions
     * @param list<GhostMemberTier> $tiers
     * @param list<GhostNewsletter> $newsletters
     * @param array<string, mixed> $commenting
     * @param array<string, mixed> $email_suppression
     */
    public function __construct(
        public string $id,
        public string $uuid,
        public string $email,
        public string $name,
        public ?string $note,
        public ?string $geolocation,
        public bool $subscribed,
        public ?DateTime $created_at,
        public ?DateTime $updated_at,
        public array $labels,
        public array $subscriptions,
        public string $avatar_image,
        public bool $comped,
        public int $email_count,
        public int $email_opened_count,
        public ?int $email_open_rate,
        public EnumGhostMemberStatus $status,
        public ?string $last_seen_at,
        public bool $enable_comment_notifications,
        public ?bool $enable_updates_and_announcements,
        public string $unsubscribe_url,
        public bool $can_comment,
        public array $commenting,
        public array $tiers,
        public ?GhostSubscription $current_subscription,
        public array $email_suppression,
        public array $newsletters,
        public ?GhostMetafields $metafields = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $labels = [];
        foreach (is_array($data['labels'] ?? null) ? $data['labels'] : [] as $item) {
            if (is_array($item)) {
                $labels[] = GhostLabel::fromArray($item);
            }
        }

        $subscriptions = [];
        foreach (is_array($data['subscriptions'] ?? null) ? $data['subscriptions'] : [] as $item) {
            if (is_array($item)) {
                $subscriptions[] = GhostSubscription::fromArray($item);
            }
        }

        $tiers = [];
        foreach (is_array($data['tiers'] ?? null) ? $data['tiers'] : [] as $item) {
            if (is_array($item)) {
                $tiers[] = GhostMemberTier::fromArray($item);
            }
        }

        $newsletters = [];
        foreach (is_array($data['newsletters'] ?? null) ? $data['newsletters'] : [] as $item) {
            if (is_array($item)) {
                $newsletters[] = GhostNewsletter::fromArray($item);
            }
        }

        $currentSubscription = is_array($data['current_subscription'] ?? null)
            ? GhostSubscription::fromArray($data['current_subscription'])
            : null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            uuid: (string) ($data['uuid'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            note: isset($data['note']) ? (string) $data['note'] : null,
            geolocation: isset($data['geolocation']) ? (string) $data['geolocation'] : null,
            subscribed: (bool) ($data['subscribed'] ?? false),
            // created_at: (string) ($data['created_at'] ?? ''),
            // updated_at: (string) ($data['updated_at'] ?? ''),
            created_at: isset($data['created_at']) ? new DateTime($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime($data['updated_at']) : null,
            labels: $labels,
            subscriptions: $subscriptions,
            avatar_image: (string) ($data['avatar_image'] ?? ''),
            comped: (bool) ($data['comped'] ?? false),
            email_count: (int) ($data['email_count'] ?? 0),
            email_opened_count: (int) ($data['email_opened_count'] ?? 0),
            email_open_rate: isset($data['email_open_rate']) ? (int) $data['email_open_rate'] : null,
            status: EnumGhostMemberStatus::tryFrom((string) ($data['status'] ?? '')) ?? EnumGhostMemberStatus::Free,
            last_seen_at: isset($data['last_seen_at']) ? (string) $data['last_seen_at'] : null,
            enable_comment_notifications: (bool) ($data['enable_comment_notifications'] ?? false),
            enable_updates_and_announcements: isset($data['enable_updates_and_announcements'])
                ? (bool) $data['enable_updates_and_announcements']
                : null,
            unsubscribe_url: (string) ($data['unsubscribe_url'] ?? ''),
            can_comment: (bool) ($data['can_comment'] ?? false),
            commenting: is_array($data['commenting'] ?? null) ? $data['commenting'] : [],
            tiers: $tiers,
            current_subscription: $currentSubscription,
            email_suppression: is_array($data['email_suppression'] ?? null) ? $data['email_suppression'] : [],
            newsletters: $newsletters,
            metafields: $data['metafields'] ?? null
        );
    }

    public function toArray():array {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'email' => $this->email,
            'name' => $this->name,
            'note' => $this->note,
            'geolocation' => $this->geolocation,
            'subscribed' => $this->subscribed,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'labels' => $this->labels,
            'subscriptions' => $this->subscriptions,
            'avatar_image' => $this->avatar_image,
            'comped' => $this->comped,
            'email_count' => $this->email_count,
            'email_opened_count' => $this->email_opened_count,
            'email_open_rate' => $this->email_open_rate,
            'status' => $this->status->value,
            'last_seen_at' => $this->last_seen_at,
            'enable_comment_notifications' => $this->enable_comment_notifications,
            'enable_updates_and_announcements' => $this->enable_updates_and_announcements,
            'unsubscribe_url' => $this->unsubscribe_url,
            'can_comment' => $this->can_comment,
            'commenting' => $this->commenting,
            'tiers' => $this->tiers,
            'current_subscription' => $this->current_subscription,
            'email_suppression' => $this->email_suppression,
            'newsletters' => $this->newsletters,
            'metafields' => $this->metafields->toArray()
        ];
    }
}
