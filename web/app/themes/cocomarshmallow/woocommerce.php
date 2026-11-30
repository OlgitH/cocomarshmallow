<?php
/** Wrapper for all WooCommerce templates (shop = "Books", product, cart, checkout, account). */
defined('ABSPATH') || exit;
get_header();
?>
<main id="main" tabindex="-1">
    <?php
    $banner_page = is_shop() ? wc_get_page_id('shop') : (is_page() ? get_the_ID() : 0);
    $pink_hero   = is_product() || ($banner_page > 0 && !cm_show_banner($banner_page));
    ?>
    <header class="page-hero<?php echo $pink_hero ? ' page-hero--pink' . cm_hero_swatch($banner_page > 0 ? $banner_page : (int) wc_get_page_id('shop')) : ''; ?>">
        <div class="container container--wide">
            <?php cm_breadcrumbs(); ?>
            <?php if (!is_product()) : // the product template supplies its own H1 (the book's name) ?>
            <h1 class="page-hero__title">
                <?php
                if (is_shop()) {
                    esc_html_e('Books', 'cocomarshmallow');
                } elseif (is_product_taxonomy()) {
                    single_term_title();
                } else {
                    the_title();
                }
                ?>
            </h1>
            <?php endif; ?>
        </div>
    </header>
    <div class="section">
        <div class="container container--wide shop-wrap">
            <?php woocommerce_content(); ?>
        </div>
    </div>
</main>
<?php get_footer();
