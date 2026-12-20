<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostUser
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public string $email = '',
        public ?string $profile_image = null,
        public ?string $cover_image = null,
        public ?string $bio = null,
        public ?string $website = null,
        public ?string $location = null,
        public ?string $facebook = null,
        public ?string $twitter = null,
        public ?string $threads = null,
        public ?string $bluesky = null,
        public ?string $mastodon = null,
        public ?string $tiktok = null,
        public ?string $youtube = null,
        public ?string $instagram = null,
        public ?string $linkedin = null,
        public string $accessibility = '',
        public EnumGhostUserStatus $status = EnumGhostUserStatus::Active,
        public ?string $locale = null,
        public EnumGhostVisibility $visibility = EnumGhostVisibility::Public,
        public ?string $meta_title = null,
        public ?string $meta_description = null,
        public ?DateTime $last_seen = null,
        public bool $comment_notifications = false,
        public bool $free_member_signup_notification = false,
        public bool $paid_subscription_started_notification = false,
        public bool $paid_subscription_canceled_notification = false,
        public bool $mention_notifications = false,
        public bool $recommendation_notifications = false,
        public bool $milestone_notifications = false,
        public bool $donation_notifications = false,
        public bool $gift_subscription_notifications = false,
        public ?DateTime $created_at = null,
        public ?DateTime $updated_at = null
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $text = fn (string $key) => isset($data[$key]) ? (string)$data[$key] : null;
        $date = fn (string $key) => isset($data[$key]) ? new DateTime((string)$data[$key]) : null;
        return new self(
            id: (string)($data['id'] ?? ''),
            name: (string)($data['name'] ?? ''),
            slug: (string)($data['slug'] ?? ''),
            email: (string)($data['email'] ?? ''),
            profile_image: $text('profile_image'),
            cover_image: $text('cover_image'),
            bio: $text('bio'),
            website: $text('website'),
            location: $text('location'),
            facebook: $text('facebook'),
            twitter: $text('twitter'),
            threads: $text('threads'),
            bluesky: $text('bluesky'),
            mastodon: $text('mastodon'),
            tiktok: $text('tiktok'),
            youtube: $text('youtube'),
            instagram: $text('instagram'),
            linkedin: $text('linkedin'),
            accessibility: (string)($data['accessibility'] ?? ''),
            status: EnumGhostUserStatus::tryFrom((string)($data['status'] ?? 'active')) ?? EnumGhostUserStatus::Active,
            locale: $text('locale'),
            visibility: EnumGhostVisibility::tryFrom((string)($data['visibility'] ?? 'public')) ?? EnumGhostVisibility::Public,
            meta_title: $text('meta_title'),
            meta_description: $text('meta_description'),
            last_seen: $date('last_seen'),
            comment_notifications: (bool)($data['comment_notifications'] ?? false),
            free_member_signup_notification: (bool)($data['free_member_signup_notification'] ?? false),
            paid_subscription_started_notification: (bool)($data['paid_subscription_started_notification'] ?? false),
            paid_subscription_canceled_notification: (bool)($data['paid_subscription_canceled_notification'] ?? false),
            mention_notifications: (bool)($data['mention_notifications'] ?? false),
            recommendation_notifications: (bool)($data['recommendation_notifications'] ?? false),
            milestone_notifications: (bool)($data['milestone_notifications'] ?? false),
            donation_notifications: (bool)($data['donation_notifications'] ?? false),
            gift_subscription_notifications: (bool)($data['gift_subscription_notifications'] ?? false),
            created_at: $date('created_at'),
            updated_at: $date('updated_at')
        );
    }
}
