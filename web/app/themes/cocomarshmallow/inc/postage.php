<?php
defined('ABSPATH') || exit;

/**
 * Postage and delivery page: created once (never overwritten, so edits in the dashboard stick),
 * linked from the footer, plus a "we post on Wednesday and Saturday" notice before purchase.
 */
add_action('init', static function () {
    if (get_option('cm_postage_page_v1') || get_page_by_path('postage-and-delivery')) {
        return;
    }
    $content = "<h2>UK delivery</h2>\n<p>We post orders on Wednesday and Saturday each week, via Royal Mail. At checkout you can choose 2nd class (aims for 2-3 working days after dispatch), 1st class (aims for next working day after dispatch) or free local collection. Delivery times are a guide and not guaranteed. It is the customer's responsibility to order in good time.</p>\n<h2>Christmas orders</h2>\n<p>To ensure delivery before Christmas, please place your order before <strong>Friday 18th December</strong>.</p>";
    if (wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Postage and delivery', 'post_name' => 'postage-and-delivery', 'post_content' => $content])) {
        update_option('cm_postage_page_v1', 1);
    }
}, 30);

function cm_postage_url(): string
{
    $page = get_page_by_path('postage-and-delivery');
    return $page && $page->post_status === 'publish' ? get_permalink($page) : '';
}

function cm_postage_notice(): void
{
    if (function_exists('is_product') && is_product() && cm_is_coming_soon(get_the_ID())) {
        return;
    }
    $url = cm_postage_url();
    echo '<p class="cm-post-days">' . esc_html__('We post out on a Wednesday and Saturday each week.', 'cocomarshmallow');
    if ($url) {
        echo ' <a href="' . esc_url($url) . '">' . esc_html__('Postage and delivery', 'cocomarshmallow') . '</a>';
    }
    echo '</p>';
}
add_action('woocommerce_single_product_summary', 'cm_postage_notice', 35);
add_action('woocommerce_before_cart', 'cm_postage_notice');
add_action('woocommerce_before_checkout_form', 'cm_postage_notice', 5);

/** Postage page: a small picture of Missy beside the Christmas orders note (any heading that mentions Christmas). */
add_filter('the_content', static function (string $content): string {
    if (!is_page('postage-and-delivery') || !in_the_loop() || str_contains($content, 'postage-missy')) {
        return $content;
    }
    $img = '<img class="postage-missy" src="' . esc_url(cm_asset('img/missy.jpg')) . '" width="330" height="500" alt="' . esc_attr__('Missy the mouse in her mustard dungaree dress', 'cocomarshmallow') . '" loading="lazy">';
    return preg_replace('#(<h[2-4][^>]*>[^<]*Christmas[^<]*</h[2-4]>)#i', $img . '$1', $content, 1) ?? $content;
}, 20);
