<?php
defined('ABSPATH') || exit;

/** Get a field via ACF when active, otherwise fall back to plain post meta / option. */
function cm_field(string $name, $post_id = null)
{
    if (function_exists('get_field')) {
        return get_field($name, $post_id);
    }
    if ($post_id === 'option') {
        return get_option("options_{$name}", '');
    }
    return get_post_meta($post_id ?: get_the_ID(), $name, true);
}

/** Public contact address (Site settings > Email, else the shared Gmail until a proper domain address is set up). */
function cm_contact_email(): string
{
    return trim((string) cm_field('contact_email', 'option')) ?: 'hello@cocomarshmallow.co.uk';
}

function cm_asset(string $path): string
{
    return get_theme_file_uri('assets/' . ltrim($path, '/'));
}

/** Inline SVG icons (decorative; always paired with visible or screen-reader text). */
function cm_icon(string $name): string
{
    $paths = [
        'instagram' => '<path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3.5a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9zm0 2a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM17.2 5.8a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>',
        'facebook'  => '<path d="M13.5 22v-8h2.7l.5-3.3h-3.2V8.6c0-.9.4-1.7 1.8-1.7h1.5V4.1S15.1 3.9 14 3.9c-2.6 0-4.2 1.6-4.2 4.4v2.4H7v3.3h2.8v8h3.7z"/>',
        'tiktok'    => '<path d="M16.6 2h-3.2v13.2a2.8 2.8 0 1 1-2.8-2.8c.3 0 .5 0 .8.1V9.2a6 6 0 1 0 5.2 5.9V8.6a7.4 7.4 0 0 0 4.3 1.4V6.8A4.3 4.3 0 0 1 16.6 2z"/>',
        'x'         => '<path d="M17.8 3h3L14.2 10.5 22 21h-6.1l-4.8-6.3L5.6 21h-3l7.1-8L2.2 3h6.2l4.3 5.7L17.8 3zm-1 16.2h1.7L7.5 4.7H5.7l11.1 14.5z"/>',
        'youtube'   => '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8zM10 15V9l5.2 3L10 15z"/>',
        'download'  => '<path d="M12 3v11.2l3.6-3.6 1.4 1.4-6 6-6-6 1.4-1.4 3.6 3.6V3h2zM4 19h16v2H4v-2z"/>',
        'heart'     => '<path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 2.8 5 6.1 5c1.9 0 3.2 1 3.9 2.2h.0C10.7 6 12 5 13.9 5c3.3 0 5.2 3.4 3.7 6.8C19.5 16.4 12 21 12 21z"/>',
        'cart'      => '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M2.5 3.5h1.7l3 11h11.6l2.2-8H5"/><circle cx="8.6" cy="19.6" r="1.9"/><circle cx="17.4" cy="19.6" r="1.9"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="icon icon--' . esc_attr($name) . '" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">' . $paths[$name] . '</svg>';
}

/** Whether a page shows the illustrated banner (default yes; the homepage defaults to no until saved). */
function cm_show_banner($post_id = null): bool
{
    $post_id = (int) ($post_id ?: get_the_ID());
    $raw     = get_post_meta($post_id, 'show_banner', true);
    if ($raw === '' || $raw === null) {
        return $post_id !== (int) get_option('page_on_front');
    }
    return (bool) (int) $raw;
}

/**
 * Brand colour swatches (see the .swatch--* classes in main.css). slug => label.
 * Reusable: add a slug here + a .swatch--slug rule in the CSS and it is available everywhere.
 */
function cm_swatches(): array
{
    return [
        'pink'   => 'Pink',
        'purple' => 'Dark purple',
        'green'  => 'Dark green',
        'orange' => 'Orange',
        'lime'   => 'Light green',
        'blue'   => 'Light blue',
        'sky'    => 'Sky blue',
    ];
}

/** CSS classes for a swatch slug, e.g. ' swatch--purple'. Light swatches also get ' swatch--light'. */
function cm_swatch_class(?string $slug): string
{
    $slug = (string) $slug;
    if (!isset(cm_swatches()[$slug])) {
        $slug = 'pink';
    }
    return ' swatch--' . $slug . (in_array($slug, ['orange', 'lime', 'blue', 'sky'], true) ? ' swatch--light' : '');
}

/** Hero colour chosen on a page (Pages > Header colour), as CSS classes. */
function cm_hero_swatch(?int $post_id = null): string
{
    return cm_swatch_class((string) get_post_meta($post_id ?: get_the_ID(), 'hero_colour', true));
}

/** Social links from the Site Settings options page. */
function cm_social_links(): array
{
    $links = [];
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'x' => 'X (Twitter)', 'youtube' => 'YouTube'] as $key => $label) {
        $url = cm_field("social_{$key}", 'option');
        if ($url) {
            $links[] = ['key' => $key, 'label' => $label, 'url' => $url];
        }
    }
    return $links;
}

function cm_breadcrumbs(): void
{
    if (function_exists('rank_math_the_breadcrumbs')) {
        rank_math_the_breadcrumbs();
    }
}

/** Human readable "PDF, 1.2 MB" for an attachment ID. */
function cm_file_meta(int $attachment_id): string
{
    $path = get_attached_file($attachment_id);
    $ext  = strtoupper(pathinfo((string) $path, PATHINFO_EXTENSION));
    $size = ($path && file_exists($path)) ? size_format(filesize($path), 1) : '';
    return trim($ext . ($size ? ', ' . $size : ''), ', ');
}

/** Visual star rating, announced to screen readers as text (stars themselves are hidden). */
function cm_stars($rating, string $class = ''): string
{
    $rating = max(0, min(5, (float) $rating));
    $star   = '<path d="M12 2.5l2.9 6.1 6.6.9-4.8 4.6 1.2 6.6L12 17.5l-5.9 3.2 1.2-6.6L2.5 9.5l6.6-.9L12 2.5z"/>';
    $out    = '';
    for ($i = 1; $i <= 5; $i++) {
        $state = $rating >= $i ? 'is-full' : 'is-empty';
        $out  .= '<svg class="star ' . $state . '" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22">' . $star . '</svg>';
    }
    return sprintf(
        '<span class="stars %s" role="img" aria-label="%s">%s</span>',
        esc_attr($class),
        esc_attr(sprintf(__('Rated %s out of 5', 'cocomarshmallow'), rtrim(rtrim(number_format($rating, 1), '0'), '.'))),
        $out
    );
}

/** "Follow us on Facebook and Instagram" block (only the networks that have a URL in Site settings). Returns '' if none. */
function cm_follow_us(string $class = ''): string
{
    $links = array_values(array_filter(cm_social_links(), static fn ($s) => in_array($s['key'], ['facebook', 'instagram'], true)));
    if (!$links) {
        return '';
    }
    usort($links, static fn ($a, $b) => ($a['key'] === 'facebook' ? 0 : 1) <=> ($b['key'] === 'facebook' ? 0 : 1)); // Facebook first
    $labels  = array_column($links, 'label');
    $heading = sprintf(__('Follow us on %s', 'cocomarshmallow'), implode(__(' and ', 'cocomarshmallow'), $labels));
    $id      = wp_unique_id('follow-');
    $out     = '<div class="follow-block ' . esc_attr($class) . '" role="group" aria-labelledby="' . esc_attr($id) . '"><p class="follow-block__title" id="' . esc_attr($id) . '">' . esc_html($heading) . '</p><ul class="social" role="list">';
    foreach ($links as $s) {
        $out .= '<li><a href="' . esc_url($s['url']) . '" rel="noopener me" target="_blank">' . cm_icon($s['key'])
            . '<span class="screen-reader-text">' . esc_html($s['label']) . ' ' . esc_html__('(opens in a new tab)', 'cocomarshmallow') . '</span></a></li>';
    }
    return $out . '</ul></div>';
}

/** URL of the Art gallery page (falls back to /art-gallery/). */
function cm_art_gallery_url(): string
{
    $pages = get_posts(['post_type' => 'page', 'meta_key' => '_wp_page_template', 'meta_value' => 'page-art-gallery.php', 'posts_per_page' => 1, 'fields' => 'ids']);
    return $pages ? get_permalink($pages[0]) : home_url('/art-gallery/');
}

/** A hand-drawn arrow head (no shaft, no circle) for the homepage slider. */
function cm_hand_arrow(string $dir = 'right'): string
{
    $d = $dir === 'left'
        ? 'M20.5 4.5C17.8 9.2 13.4 14.6 7.2 20.4C12.9 25.1 17.1 30.3 20.9 35.6'
        : 'M7.5 4.5C10.2 9.2 14.6 14.6 20.8 20.4C15.1 25.1 10.9 30.3 7.1 35.6';
    return '<svg class="hand-arrow" viewBox="0 0 28 40" width="28" height="40" aria-hidden="true" focusable="false"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/** A hand-drawn, uneven bubble shape (white, no outline) to sit behind a short label. */
function cm_hand_bubble(): string
{
    return '<svg class="hand-bubble" viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M24 5.5C118 2.2 276 3.6 377 7.2C394.5 8.6 398.2 24.5 396.4 35.8C394.6 49.6 386.2 55.4 371 55.1C268 58.4 131 57.2 27.5 54.1C10.8 53.2 3.2 44.6 4.1 30.2C4.9 15.4 9.6 6.8 24 5.5Z"/></svg>';
}
