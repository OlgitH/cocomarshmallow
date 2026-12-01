<?php
defined('ABSPATH') || exit;

/**
 * One-off content additions (runs once per site, then never again):
 * - Bravery cover as the Bravery book image (only if the book has no image yet)
 * - Photo of Happiness with colouring sheets added to the Happiness book's gallery
 * - "My Bravery tree" colouring sheet (thumbnail + A4 PDF download), unless one with that title exists
 * Files come from the theme (assets/img/seed) and are copied into the media library; edit them in the dashboard afterwards.
 */
add_action('init', static function () {
    if (get_option('cm_content_seed_v1') || !post_type_exists('cm_activity') || !function_exists('wc_get_product')) {
        return;
    }
    update_option('cm_content_seed_v1', 1); // set first so a failed upload can never loop

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $sideload = static function (string $file, int $parent, string $title, string $alt = '') {
        $src = get_theme_file_path('assets/img/seed/' . $file);
        if (!file_exists($src)) {
            return 0;
        }
        $tmp = wp_tempnam($src);
        copy($src, $tmp);
        $att = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], $parent, $title);
        if (is_wp_error($att)) {
            return 0;
        }
        if ($alt !== '') {
            update_post_meta($att, '_wp_attachment_image_alt', $alt);
        }
        return (int) $att;
    };
    $product_id = static function (string $slug): int {
        $p = get_page_by_path($slug, OBJECT, 'product');
        return $p ? (int) $p->ID : 0;
    };

    // Bravery book cover
    if (($id = $product_id('bravery')) && !get_post_thumbnail_id($id)) {
        if ($att = $sideload('bravery-cover.jpg', $id, 'Bravery cover', 'Cover of Bravery: Coco Marshmallow in a teal dress and cape among autumn leaves')) {
            set_post_thumbnail($id, $att);
        }
    }

    // Happiness book: extra gallery photo
    if ($id = $product_id('happiness')) {
        if ($att = $sideload('happiness-with-colouring-sheets.jpg', $id, 'Happiness with colouring sheets', 'The Happiness book on a table with Coco colouring sheets and coloured pencils')) {
            $gallery   = array_filter(array_map('intval', explode(',', (string) get_post_meta($id, '_product_image_gallery', true))));
            $gallery[] = $att;
            update_post_meta($id, '_product_image_gallery', implode(',', array_unique($gallery)));
        }
    }

    // My Bravery tree colouring sheet
    $title = 'My Bravery tree colouring sheet';
    $exists = get_posts(['post_type' => 'cm_activity', 'post_status' => 'any', 'title' => $title, 'posts_per_page' => 1, 'fields' => 'ids']);
    if (!$exists) {
        $max_order = (int) ($GLOBALS['wpdb']->get_var("SELECT MAX(menu_order) FROM {$GLOBALS['wpdb']->posts} WHERE post_type = 'cm_activity'") ?? 0);
        $post_id = wp_insert_post([
            'post_type'    => 'cm_activity',
            'post_status'  => 'publish',
            'post_title'   => $title,
            'post_excerpt' => 'Every time you feel brave, colour a leaf. Soon you will have your very own colourful tree to feel proud of!',
            'menu_order'   => $max_order + 1,
        ]);
        if ($post_id && !is_wp_error($post_id)) {
            wp_set_object_terms($post_id, 'colouring-sheets', 'cm_activity_type');
            if ($img = $sideload('bravery-tree-colouring-sheet.jpg', $post_id, 'My Bravery tree colouring sheet', 'My Bravery tree: a big oak tree with leaves to colour, and Coco catching falling leaves')) {
                set_post_thumbnail($post_id, $img);
            }
            if ($pdf = $sideload('bravery-tree-colouring-sheet.pdf', $post_id, 'My Bravery tree colouring sheet (PDF)')) {
                update_post_meta($post_id, 'activity_file', $pdf);
                update_post_meta($post_id, '_activity_file', 'field_cm_activity_file');
            }
        }
    }
}, 40);

/**
 * One-off amends (30 November list):
 * - Remove the "Meadow friends poster (sample)" activity (moved to the bin, so it can be restored)
 * - Swap the old Gmail address for hello@cocomarshmallow.co.uk in the contact email setting and in page text
 */
add_action('init', static function () {
    if (get_option('cm_content_seed_v2')) {
        return;
    }
    update_option('cm_content_seed_v2', 1);

    foreach (get_posts(['post_type' => 'cm_activity', 'post_status' => 'any', 'posts_per_page' => -1]) as $a) {
        if (stripos($a->post_title, 'Meadow friends poster') === 0) {
            wp_trash_post($a->ID);
        }
    }

    $old = 'cocomarshmallowbooks@gmail.com';
    $new = 'hello@cocomarshmallow.co.uk';
    if (function_exists('get_field') && strcasecmp(trim((string) get_field('contact_email', 'option')), $old) === 0) {
        update_field('contact_email', $new, 'option');
    }
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post','cm_activity') AND post_content LIKE %s", '%' . $wpdb->esc_like($old) . '%'));
    foreach ($ids as $id) {
        $p = get_post((int) $id);
        wp_update_post(['ID' => $p->ID, 'post_content' => str_ireplace($old, $new, $p->post_content)]);
    }
}, 41);

/**
 * One-off (1 December): the homepage intro bubble now reads "Lovingly written and illustrated by a Bath-based team".
 * Only replaces the old wording, so a heading the client has already rewritten is left alone.
 */
add_action('init', static function () {
    if (get_option('cm_content_seed_v3')) {
        return;
    }
    update_option('cm_content_seed_v3', 1);
    $home = (int) get_option('page_on_front');
    if ($home && trim((string) get_post_meta($home, 'home_kicker', true)) === 'Our books are written and illustrated by a Bath-based writer and illustrator') {
        update_post_meta($home, 'home_kicker', 'Lovingly written and illustrated by a Bath-based team');
    }
}, 40);

/**
 * One-off (1 December): the homepage intro bubble now reads "Lovingly written and illustrated children’s books and resources
 * from Bath, Somerset" (the separate intro heading is gone). Only replaces earlier default wording, so client rewrites stay.
 */
add_action('init', static function () {
    if (get_option('cm_content_seed_v4')) {
        return;
    }
    update_option('cm_content_seed_v4', 1);
    $home = (int) get_option('page_on_front');
    $old  = ['', 'Lovingly written and illustrated by a Bath-based team', 'Our books are written and illustrated by a Bath-based writer and illustrator'];
    if ($home && in_array(trim((string) get_post_meta($home, 'home_kicker', true)), $old, true)) {
        update_post_meta($home, 'home_kicker', 'Lovingly written and illustrated children’s books and resources from Bath, Somerset');
    }
}, 40);

/**
 * One-off (1 December): the Children's activities page header uses the photo of Happiness with the colouring sheets
 * (the client's "Activities main image"). Reuses the copy already in the media library from the Happiness gallery,
 * and only uploads it again if that copy has gone. Change it afterwards under Pages → Children's activities.
 */
add_action('init', static function () {
    if (get_option('cm_content_seed_v5')) {
        return;
    }
    update_option('cm_content_seed_v5', 1);
    $pages = get_posts(['post_type' => 'page', 'meta_key' => '_wp_page_template', 'meta_value' => 'page-childrens-activities.php', 'posts_per_page' => 1, 'post_status' => 'publish']);
    $page  = $pages ? $pages[0] : get_page_by_path('childrens-activities');
    if (!$page) {
        return;
    }
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'title' => 'Happiness with colouring sheets', 'posts_per_page' => 1, 'fields' => 'ids']);
    $att   = $found ? (int) $found[0] : 0;
    if (!$att) {
        $src = get_theme_file_path('assets/img/seed/happiness-with-colouring-sheets.jpg');
        if (!file_exists($src)) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = wp_tempnam($src);
        copy($src, $tmp);
        $att = media_handle_sideload(['name' => 'happiness-with-colouring-sheets.jpg', 'tmp_name' => $tmp], $page->ID, 'Happiness with colouring sheets');
        if (is_wp_error($att)) {
            return;
        }
        update_post_meta($att, '_wp_attachment_image_alt', 'The Happiness book on a table with Coco colouring sheets and coloured pencils');
    }
    update_post_meta($page->ID, 'act_image', (int) $att);
    update_post_meta($page->ID, '_act_image', 'field_cm_act_image');
}, 40);
