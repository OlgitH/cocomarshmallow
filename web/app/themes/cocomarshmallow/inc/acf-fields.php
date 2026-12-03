<?php
/**
 * ACF field groups, registered in code so they are version controlled.
 * Everything here is skipped silently if ACF Pro is not installed yet;
 * the theme falls back to plain post meta via cm_field().
 */
defined('ABSPATH') || exit;

add_action('acf/init', static function () {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    if (function_exists('acf_add_options_page')) {
        acf_add_options_page([
            'page_title' => __('Site settings', 'cocomarshmallow'),
            'menu_title' => __('Site settings', 'cocomarshmallow'),
            'menu_slug'  => 'cm-site-settings',
            'capability' => 'manage_options',
            'icon_url'   => 'dashicons-heart',
            'position'   => 59,
        ]);
    }

    // Page banner on/off (pages only)
    acf_add_local_field_group([
        'key'      => 'group_cm_page_banner',
        'title'    => 'Page banner',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'page']]],
        'position' => 'side',
        'fields'   => [
            ['key' => 'field_cm_show_banner', 'label' => 'Show illustrated banner', 'name' => 'show_banner', 'type' => 'true_false', 'ui' => 1, 'default_value' => 1,
             'instructions' => 'Off = plain pink header, like the Children’s activities page.'],
            ['key' => 'field_cm_hero_colour', 'label' => 'Header colour', 'name' => 'hero_colour', 'type' => 'select', 'choices' => cm_swatches(), 'default_value' => 'pink', 'return_format' => 'value',
             'instructions' => 'Background of the coloured header. Not used where the illustrated banner is shown (like About).'],
            ['key' => 'field_cm_banner_title', 'label' => 'Banner title (optional)', 'name' => 'banner_title', 'type' => 'text',
             'instructions' => 'Shown as the heading on the banner. Leave empty to use the page title.',
             'conditional_logic' => [[['field' => 'field_cm_show_banner', 'operator' => '==', 'value' => '1']]]],
        ],
    ]);

    // About page content (attached to the page with the slug "about")
    $about = get_page_by_path('about');
    if ($about) {
        $photo_fields = static fn (string $prefix) => [
            ['key' => "field_cm_{$prefix}_image", 'label' => 'Photo', 'name' => 'image', 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium', 'required' => 1, 'wrapper' => ['width' => '40']],
            ['key' => "field_cm_{$prefix}_caption", 'label' => 'Caption', 'name' => 'caption', 'type' => 'text', 'wrapper' => ['width' => '60']],
        ];
        acf_add_local_field_group([
            'key'      => 'group_cm_about',
            'title'    => 'About page content',
            'location' => [[['param' => 'page', 'operator' => '==', 'value' => (string) $about->ID]]],
            'position' => 'acf_after_title',
            'hide_on_screen' => ['the_content'],
            'fields'   => [
                ['key' => 'field_cm_about_intro', 'label' => 'Story text', 'name' => 'about_intro', 'type' => 'wysiwyg', 'tabs' => 'all', 'toolbar' => 'basic', 'media_upload' => 0,
                 'instructions' => 'The main text on the About page.'],
                ['key' => 'field_cm_about_photos', 'label' => 'Photos beside the text', 'name' => 'about_photos', 'type' => 'repeater', 'layout' => 'block', 'button_label' => 'Add photo',
                 'instructions' => 'Shown in the right-hand column (stacked on mobile).', 'sub_fields' => $photo_fields('about_photo')],
                ['key' => 'field_cm_about_more', 'label' => 'More photos', 'name' => 'about_more_photos', 'type' => 'repeater', 'layout' => 'block', 'button_label' => 'Add photo',
                 'instructions' => 'Shown in a larger grid below the text.', 'sub_fields' => $photo_fields('about_more')],
            ],
        ]);
    }

    // Book details (WooCommerce products)
    acf_add_local_field_group([
        'key'      => 'group_cm_book',
        'title'    => 'Book details',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'product']]],
        'position' => 'normal',
        'fields'   => [
            ['key' => 'field_cm_show_in_hero', 'label' => 'Appear in homepage carousel', 'name' => 'show_in_hero', 'type' => 'true_false', 'ui' => 1,
             'instructions' => 'Tick to show this book in the carousel at the top of the homepage.'],
            ['key' => 'field_cm_is_latest', 'label' => 'Latest book', 'name' => 'is_latest_book', 'type' => 'true_false', 'ui' => 1,
             'instructions' => 'The latest book comes first in the carousel. Only one book can be the latest: choosing this clears it from the others.'],
            ['key' => 'field_cm_coming_soon', 'label' => 'Coming soon', 'name' => 'coming_soon', 'type' => 'true_false', 'ui' => 1,
             'instructions' => 'Shows “Coming soon” instead of the price and the Add to basket button. Untick when the book is ready to sell.'],
            ['key' => 'field_cm_carousel_colour', 'label' => 'Carousel background colour', 'name' => 'carousel_colour', 'type' => 'select', 'choices' => ['' => 'Default (the homepage’s Header colour)'] + cm_swatches(), 'default_value' => '', 'return_format' => 'value',
             'instructions' => 'Background colour of this book’s slide in the homepage carousel.'],
            ['key' => 'field_cm_carousel_image', 'label' => 'Carousel image (optional)', 'name' => 'carousel_image', 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium',
             'instructions' => 'Square cover image for the homepage carousel. Leave empty to use the product image (or a “Cover coming soon” placeholder).'],
            ['key' => 'field_cm_blurb', 'label' => 'Blurb', 'name' => 'book_blurb', 'type' => 'textarea', 'rows' => 5, 'new_lines' => 'br',
             'instructions' => 'Shown in the hero and on book cards. Falls back to the short description.'],
            ['key' => 'field_cm_author', 'label' => 'Written by', 'name' => 'book_author', 'type' => 'text'],
            ['key' => 'field_cm_illustrator', 'label' => 'Illustrated by', 'name' => 'book_illustrator', 'type' => 'text'],
            ['key' => 'field_cm_age', 'label' => 'Age range', 'name' => 'book_age_range', 'type' => 'text', 'placeholder' => 'e.g. 3-7 years'],
            ['key' => 'field_cm_isbn', 'label' => 'ISBN', 'name' => 'book_isbn', 'type' => 'text'],
        ],
    ]);

    // Activity downloads
    acf_add_local_field_group([
        'key'      => 'group_cm_activity',
        'title'    => 'Activity download',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'cm_activity']]],
        'position' => 'acf_after_title',
        'fields'   => [
            ['key' => 'field_cm_activity_file', 'label' => 'File', 'name' => 'activity_file', 'type' => 'file', 'return_format' => 'id', 'required' => 1,
             'library' => 'all', 'mime_types' => 'pdf,zip,png,jpg,jpeg', 'instructions' => 'Upload the printable (PDF recommended).'],
            ['key' => 'field_cm_activity_age', 'label' => 'Age range', 'name' => 'activity_age_range', 'type' => 'text', 'placeholder' => 'e.g. 3-7 years'],
            ['key' => 'field_cm_activity_time', 'label' => 'Time needed', 'name' => 'activity_duration', 'type' => 'text', 'placeholder' => 'e.g. 10 minutes'],
        ],
    ]);

    // Reviews
    acf_add_local_field_group([
        'key'      => 'group_cm_review',
        'title'    => 'Review details',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'cm_review']]],
        'position' => 'normal',
        'fields'   => [
            ['key' => 'field_cm_review_rating', 'label' => 'Star rating (1-5)', 'name' => 'review_rating', 'type' => 'number', 'min' => 1, 'max' => 5, 'step' => 1, 'default_value' => 5, 'required' => 1],
            ['key' => 'field_cm_review_source', 'label' => 'Where was it posted?', 'name' => 'review_source', 'type' => 'text', 'default_value' => 'Etsy'],
            ['key' => 'field_cm_review_reply', 'label' => 'Your reply (optional)', 'name' => 'review_reply', 'type' => 'textarea', 'rows' => 3, 'new_lines' => ''],
            ['key' => 'field_cm_review_reply_by', 'label' => 'Reply signed by', 'name' => 'review_reply_by', 'type' => 'text', 'default_value' => 'Lysha and Amy'],
        ],
    ]);

    // Site-wide settings
    acf_add_local_field_group([
        'key'      => 'group_cm_settings',
        'title'    => 'Site settings',
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'cm-site-settings']]],
        'fields'   => [
            ['key' => 'field_cm_tab_appearance', 'label' => 'Appearance', 'type' => 'tab'],
            ['key' => 'field_cm_header_style', 'label' => 'Header style', 'name' => 'header_style', 'type' => 'select', 'default_value' => 'solid',
                'choices' => ['solid' => 'Solid white header', 'fade' => 'Transparent header fading over the banner'], 'return_format' => 'value'],
            ['key' => 'field_cm_banner_desktop', 'label' => 'Banner image (desktop)', 'name' => 'banner_image_desktop', 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium', 'wrapper' => ['width' => '50'],
                'instructions' => 'The illustrated banner on larger screens. Wide image, 3360 × 840 pixels. Leave empty to use the original artwork.'],
            ['key' => 'field_cm_banner_mobile', 'label' => 'Banner image (mobile)', 'name' => 'banner_image_mobile', 'type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium', 'wrapper' => ['width' => '50'],
                'instructions' => 'The illustrated banner on phones. 1200 × 482 pixels. Leave empty to use the original artwork.'],
            ['key' => 'field_cm_footer_blurb', 'label' => 'Footer description', 'name' => 'footer_blurb', 'type' => 'textarea', 'rows' => 3, 'new_lines' => '',
                'instructions' => 'Short text in the footer. Leave empty to use the site tagline.'],
            ['key' => 'field_cm_tab_contact', 'label' => 'Contact', 'type' => 'tab'],
            ['key' => 'field_cm_contact_email', 'label' => 'Email', 'name' => 'contact_email', 'type' => 'email'],
            ['key' => 'field_cm_contact_location', 'label' => 'Location', 'name' => 'contact_location', 'type' => 'text', 'default_value' => 'Bath, Somerset'],
            ['key' => 'field_cm_tab_mailing', 'label' => 'Mailing list', 'type' => 'tab'],
            ['key' => 'field_cm_mailing_url', 'label' => 'Join link (EmailOctopus form URL)', 'name' => 'mailing_list_url', 'type' => 'url',
                'instructions' => 'The hosted sign-up page from EmailOctopus. The “Join our mailing list” buttons only show once this is filled in.'],
            ['key' => 'field_cm_mailing_label', 'label' => 'Button text', 'name' => 'mailing_list_label', 'type' => 'text', 'default_value' => 'Join our mailing list'],
            ['key' => 'field_cm_mailing_list_id', 'label' => 'EmailOctopus list ID', 'name' => 'emailoctopus_list_id', 'type' => 'text',
                'instructions' => 'Optional. With this and the API key set on the server, people who tick “join the mailing list” on the downloads form are added to this list automatically.'],
            ['key' => 'field_cm_tab_social', 'label' => 'Social media', 'type' => 'tab'],
            ['key' => 'field_cm_social_instagram', 'label' => 'Instagram URL', 'name' => 'social_instagram', 'type' => 'url'],
            ['key' => 'field_cm_social_facebook', 'label' => 'Facebook URL', 'name' => 'social_facebook', 'type' => 'url'],
            ['key' => 'field_cm_social_tiktok', 'label' => 'TikTok URL', 'name' => 'social_tiktok', 'type' => 'url'],
            ['key' => 'field_cm_social_x', 'label' => 'X (Twitter) URL', 'name' => 'social_x', 'type' => 'url'],
            ['key' => 'field_cm_social_youtube', 'label' => 'YouTube URL', 'name' => 'social_youtube', 'type' => 'url'],
        ],
    ]);
});

/* Without ACF Pro, expose the same fields as simple meta boxes so content is still editable. */
add_action('add_meta_boxes', static function () {
    if (function_exists('acf_add_local_field_group')) {
        return;
    }
    add_meta_box('cm_book_fallback', 'Book details', static function ($post) {
        wp_nonce_field('cm_fallback', 'cm_fallback_nonce');
        foreach (['book_blurb' => 'Blurb', 'book_author' => 'Written by', 'book_illustrator' => 'Illustrated by', 'book_age_range' => 'Age range', 'book_isbn' => 'ISBN'] as $key => $label) {
            printf('<p><label><strong>%s</strong><br><input type="text" class="widefat" name="%s" value="%s"></label></p>',
                esc_html($label), esc_attr($key), esc_attr(get_post_meta($post->ID, $key, true)));
        }
        printf('<p><label><strong>Carousel background colour</strong><br><select name="carousel_colour"><option value="">Default (page colour)</option>');
        foreach (cm_swatches() as $slug => $label) {
            printf('<option value="%s"%s>%s</option>', esc_attr($slug), selected(get_post_meta($post->ID, 'carousel_colour', true), $slug, false), esc_html($label));
        }
        echo '</select></label></p>';
        foreach (['show_in_hero' => 'Appear in homepage carousel', 'is_latest_book' => 'Latest book (comes first)', 'coming_soon' => 'Coming soon'] as $key => $label) {
            printf('<p><label><input type="checkbox" name="%s" value="1" %s> %s</label></p>', esc_attr($key), checked(get_post_meta($post->ID, $key, true), '1', false), esc_html($label));
        }
    }, 'product');
    add_meta_box('cm_activity_fallback', 'Activity download', static function ($post) {
        wp_nonce_field('cm_fallback', 'cm_fallback_nonce');
        printf('<p><label><strong>File attachment ID</strong> (upload in Media, paste the ID)<br><input type="number" name="activity_file" value="%s"></label></p>',
            esc_attr(get_post_meta($post->ID, 'activity_file', true)));
        foreach (['activity_age_range' => 'Age range', 'activity_duration' => 'Time needed'] as $key => $label) {
            printf('<p><label><strong>%s</strong><br><input type="text" class="widefat" name="%s" value="%s"></label></p>',
                esc_html($label), esc_attr($key), esc_attr(get_post_meta($post->ID, $key, true)));
        }
    }, 'cm_activity');
    add_meta_box('cm_artwork_fallback', 'Artwork details', static function ($post) {
        wp_nonce_field('cm_fallback', 'cm_fallback_nonce');
        foreach (['artwork_artist' => 'Artist’s first name', 'artwork_age' => 'Age'] as $key => $label) {
            printf('<p><label><strong>%s</strong><br><input type="text" class="widefat" name="%s" value="%s"></label></p>',
                esc_html($label), esc_attr($key), esc_attr(get_post_meta($post->ID, $key, true)));
        }
    }, 'cm_artwork');
});

add_action('add_meta_boxes', static function () {
    if (function_exists('acf_add_local_field_group')) {
        return;
    }
    add_meta_box('cm_review_fallback', 'Review details', static function ($post) {
        wp_nonce_field('cm_fallback', 'cm_fallback_nonce');
        foreach (['review_rating' => 'Star rating (1-5)', 'review_source' => 'Where was it posted?', 'review_reply' => 'Your reply (optional)', 'review_reply_by' => 'Reply signed by'] as $key => $label) {
            printf('<p><label><strong>%s</strong><br><input type="text" class="widefat" name="%s" value="%s"></label></p>',
                esc_html($label), esc_attr($key), esc_attr(get_post_meta($post->ID, $key, true)));
        }
    }, 'cm_review');
});

add_action('save_post', static function ($post_id) {
    if (function_exists('acf_add_local_field_group') || !isset($_POST['cm_fallback_nonce']) || !wp_verify_nonce($_POST['cm_fallback_nonce'], 'cm_fallback') || !current_user_can('edit_post', $post_id)) {
        return;
    }
    foreach (['book_blurb', 'book_author', 'book_illustrator', 'book_age_range', 'book_isbn', 'activity_file', 'activity_age_range', 'activity_duration', 'review_rating', 'review_source', 'review_reply', 'review_reply_by', 'artwork_artist', 'artwork_age', 'carousel_colour'] as $key) {
        if (isset($_POST[$key])) {
            update_post_meta($post_id, $key, sanitize_text_field(wp_unslash($_POST[$key])));
        }
    }
    if (get_post_type($post_id) === 'product') {
        foreach (['show_in_hero', 'is_latest_book', 'coming_soon'] as $key) {
            update_post_meta($post_id, $key, empty($_POST[$key]) ? '' : '1');
        }
    }
});

// The homepage defaults to no banner until someone saves the field (keeps the editor UI in line with cm_show_banner()).
add_filter('acf/load_value/name=show_banner', static function ($value, $post_id) {
    if ($value === null && (int) $post_id === (int) get_option('page_on_front')) {
        return 0;
    }
    return $value;
}, 10, 2);
