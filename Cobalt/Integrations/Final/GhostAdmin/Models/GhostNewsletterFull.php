<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostNewsletterFull
{
    public function __construct(
        public string $id,
        public string $uuid,
        public string $name,
        public ?string $description,
        public bool $feedback_enabled,
        public string $slug,
        public ?string $sender_name,
        public ?string $sender_email,
        public string $sender_reply_to,
        public EnumGhostNewsletterStatus $status,
        public EnumGhostVisibility $visibility,
        public bool $subscribe_on_signup,
        public int $sort_order,
        public ?string $header_image,
        public bool $show_header_icon,
        public bool $show_header_title,
        public bool $show_excerpt,
        public string $title_font_category,
        public string $title_alignment,
        public bool $show_feature_image,
        public string $body_font_category,
        public ?string $footer_content,
        public bool $show_badge,
        public bool $show_header_name,
        public bool $show_post_title_section,
        public bool $show_comment_cta,
        public bool $show_subscription_details,
        public bool $show_latest_posts,
        public string $background_color,
        public ?string $post_title_color,
        public ?DateTime $created_at,
        public ?DateTime $updated_at,
        public string $button_corners,
        public string $button_style,
        public string $title_font_weight,
        public string $link_style,
        public string $image_corners,
        public ?string $header_background_color,
        public ?string $section_title_color,
        public ?string $divider_color,
        public string $button_color,
        public string $link_color,
        public bool $show_share_button
    ) {
    }

    /** @param array<string,mixed>
     * $data */
    public static function fromArray(array $data): self
    {
        $text = fn (string $k) => isset($data[$k]) ? (string)
        $data[$k] : null;
        $date = fn (string $k) => isset($data[$k]) ? new DateTime((string) $data[$k]) : null;
        $bool = fn (string $k) => (bool)($data[$k] ?? false);
        return new self(
            id: (string)($data['id'] ?? ''),
            uuid: (string)($data['uuid'] ?? ''),
            name: (string)($data['name'] ?? ''),
            description: $text('description'),
            feedback_enabled: $bool('feedback_enabled'),
            slug: (string)($data['slug'] ?? ''),
            sender_name: $text('sender_name'),
            sender_email: $text('sender_email'),
            sender_reply_to: (string)($data['sender_reply_to'] ?? ''),
            status: EnumGhostNewsletterStatus::tryFrom((string)($data['status'] ?? '')) ?? EnumGhostNewsletterStatus::Active,
            visibility: EnumGhostVisibility::tryFrom((string)($data['visibility'] ?? '')) ?? EnumGhostVisibility::Members,
            subscribe_on_signup: $bool('subscribe_on_signup'),
            sort_order: (int)($data['sort_order'] ?? 0),
            header_image: $text('header_image'),
            show_header_icon: $bool('show_header_icon'),
            show_header_title: $bool('show_header_title'),
            show_excerpt: $bool('show_excerpt'),
            title_font_category: (string)($data['title_font_category'] ?? ''),
            title_alignment: (string)($data['title_alignment'] ?? ''),
            show_feature_image: $bool('show_feature_image'),
            body_font_category: (string)($data['body_font_category'] ?? ''),
            footer_content: $text('footer_content'),
            show_badge: $bool('show_badge'),
            show_header_name: $bool('show_header_name'),
            show_post_title_section: $bool('show_post_title_section'),
            show_comment_cta: $bool('show_comment_cta'),
            show_subscription_details: $bool('show_subscription_details'),
            show_latest_posts: $bool('show_latest_posts'),
            background_color: (string)($data['background_color'] ?? ''),
            post_title_color: $text('post_title_color'),
            created_at: $date('created_at'),
            updated_at: $date('updated_at'),
            button_corners: (string)($data['button_corners'] ?? ''),
            button_style: (string)($data['button_style'] ?? ''),
            title_font_weight: (string)($data['title_font_weight'] ?? ''),
            link_style: (string)($data['link_style'] ?? ''),
            image_corners: (string)($data['image_corners'] ?? ''),
            header_background_color: $text('header_background_color'),
            section_title_color: $text('section_title_color'),
            divider_color: $text('divider_color'),
            button_color: (string)($data['button_color'] ?? ''),
            link_color: (string)($data['link_color'] ?? ''),
            show_share_button: $bool('show_share_button')
        );
    }
}
