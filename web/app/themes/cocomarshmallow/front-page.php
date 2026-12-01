<?php
/** Homepage: full-bleed hero (latest book) + featured books. */
defined('ABSPATH') || exit;
get_header();

$show_banner = cm_show_banner();
$t = static fn (string $key, string $default) => trim((string) cm_field($key)) !== '' ? trim((string) cm_field($key)) : $default;
?>
<main id="main" tabindex="-1">

    <?php if ($show_banner) : ?>
    <div class="page-hero home-banner" role="img" aria-label="<?php esc_attr_e('The Adventures of Coco Marshmallow: promoting early emotional intelligence', 'cocomarshmallow'); ?>"></div>
    <?php endif; ?>

    <?php
    $books    = cm_carousel_products();
    $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
    $count    = max(1, count($books));
    $page_sw  = (string) get_post_meta(get_the_ID(), 'hero_colour', true);
    $slide_sw = static fn ($b) => cm_swatch_class((string) get_post_meta($b->get_id(), 'carousel_colour', true) ?: $page_sw); // each book's own colour, else the page's
    ?>
    <section class="hero<?php echo ($show_banner ? '' : ' hero--top') . ' hero--carousel' . ($books ? $slide_sw($books[0]) : cm_swatch_class($page_sw)); ?>" aria-label="<?php esc_attr_e('Our books', 'cocomarshmallow'); ?>">
        <div class="carousel" data-carousel role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e('Our books', 'cocomarshmallow'); ?>">
            <ul class="carousel__track" role="list">
            <?php
            // "Latest book" goes on the book flagged as latest, else the newest one that's on sale (never on a coming-soon book)
            $on_sale   = array_values(array_filter($books, static fn ($b) => !cm_is_coming_soon($b)));
            $flagged   = array_values(array_filter($on_sale, static fn ($b) => get_post_meta($b->get_id(), 'is_latest_book', true) === '1'));
            $latest_id = ($flagged[0] ?? $on_sale[0] ?? null)?->get_id();
            if ($books) : foreach ($books as $i => $book) :
                $bid    = $book->get_id();
                $soon   = cm_is_coming_soon($book);
                $blurb  = cm_field('book_blurb', $bid) ?: wp_strip_all_tags($book->get_short_description());
                $img_id = (int) cm_field('carousel_image', $bid) ?: (int) $book->get_image_id();
                $is_latest = $bid === $latest_id;
                ?>
                <li class="carousel__slide<?php echo esc_attr($slide_sw($book)); ?>" data-swatch="<?php echo esc_attr(trim($slide_sw($book))); ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr(sprintf(__('%1$d of %2$d', 'cocomarshmallow'), $i + 1, $count)); ?>">
                    <div class="container container--wide hero__inner">
                        <p class="hero__label"><?php echo cm_hand_bubble(); ?><span><?php echo esc_html($soon ? __('New book coming soon', 'cocomarshmallow') : ($is_latest ? $t('home_latest_label', 'Latest book') : __('Book', 'cocomarshmallow'))); ?></span></p>
                        <div class="hero__text">
                            <h2 class="hero__title"><?php echo esc_html($book->get_name()); ?></h2>
                            <?php if ($blurb) : ?><p class="hero__blurb"><?php echo wp_kses_post(nl2br(esc_html($blurb))); ?></p><?php endif; ?>
                            <p class="hero__actions">
                                <?php if ($soon) : ?>
                                    <span class="button button--light button--static"><?php esc_html_e('Coming soon', 'cocomarshmallow'); ?></span>
                                <?php else : ?>
                                    <a class="button button--light" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Buy now', 'cocomarshmallow'); ?><span class="screen-reader-text">: <?php echo esc_html($book->get_name()); ?></span></a>
                                <?php endif; ?>
                                <a class="button button--ghost" href="<?php echo esc_url($book->get_permalink()); ?>"><?php esc_html_e('Read more', 'cocomarshmallow'); ?><span class="screen-reader-text">: <?php echo esc_html($book->get_name()); ?></span></a>
                            </p>
                        </div>
                        <div class="hero__media">
                            <?php if ($img_id) : ?>
                                <?php echo wp_get_attachment_image($img_id, 'cm-book', false, [
                                    'class' => 'hero__cover', 'loading' => $i ? 'lazy' : 'eager', 'fetchpriority' => $i ? 'low' : 'high',
                                    'alt' => sprintf(__('Cover of %s', 'cocomarshmallow'), $book->get_name()),
                                ]); ?>
                            <?php else : ?>
                                <img class="hero__cover hero__cover--placeholder" src="<?php echo esc_url(cm_asset('img/cover-coming-soon.svg')); ?>" width="720" height="726" loading="<?php echo $i ? 'lazy' : 'eager'; ?>"
                                     alt="<?php echo esc_attr(sprintf(__('%s: cover coming soon', 'cocomarshmallow'), $book->get_name())); ?>">
                            <?php endif; ?>
                        </div>
                    </div>
                </li>
            <?php endforeach; else : ?>
                <li class="carousel__slide" role="group" aria-roledescription="slide" aria-label="1 of 1">
                    <div class="container container--wide hero__inner">
                        <p class="hero__label"><?php echo cm_hand_bubble(); ?><span><?php echo esc_html($t('home_latest_label', 'Latest book')); ?></span></p>
                        <div class="hero__text">
                            <h2 class="hero__title">Happiness</h2>
                            <p class="hero__blurb"><?php esc_html_e('Join Coco Marshmallow on a gentle adventure to discover what happiness feels like, with a fun mindfulness activity inside and free colouring sheets.', 'cocomarshmallow'); ?></p>
                            <p class="hero__actions"><a class="button button--light" href="<?php echo esc_url($shop_url); ?>"><?php esc_html_e('Buy now', 'cocomarshmallow'); ?></a></p>
                        </div>
                        <div class="hero__media">
                            <img class="hero__cover" src="<?php echo esc_url(cm_asset('img/happiness-cover.jpg')); ?>" width="720" height="726" fetchpriority="high"
                                 alt="<?php esc_attr_e('Cover of Happiness: Coco Marshmallow the cat balancing on one leg among colourful bushes', 'cocomarshmallow'); ?>">
                        </div>
                    </div>
                </li>
            <?php endif; ?>
            </ul>
            <?php if (count($books) > 1) : ?>
            <button type="button" class="carousel__btn carousel__btn--prev" data-carousel-prev aria-label="<?php esc_attr_e('Previous book', 'cocomarshmallow'); ?>"><?php echo cm_hand_arrow('left'); ?></button>
            <button type="button" class="carousel__btn carousel__btn--next" data-carousel-next aria-label="<?php esc_attr_e('Next book', 'cocomarshmallow'); ?>"><?php echo cm_hand_arrow('right'); ?></button>
            <?php endif; ?>
        </div>
    </section>

    <?php
    $intro_default = "Alongside our picture books you’ll find free colouring sheets and activities to download and print, a gallery of artwork sent in by our young readers, and resources for nurseries and preschools. Everything is designed to help little ones explore their feelings with Coco Marshmallow and her friends.";
    $links = array_filter([
        ['url' => home_url('/childrens-activities/'), 'label' => __('Free activities', 'cocomarshmallow')],
        ['url' => cm_art_gallery_url(), 'label' => __('Children’s art gallery', 'cocomarshmallow')],
        ['url' => home_url('/resources-for-nurseries/'), 'label' => __('For nurseries and preschools', 'cocomarshmallow')],
    ]);
    ?>
    <section class="section section--white home-intro" aria-labelledby="hero-heading">
        <div class="container container--wide home-intro__inner">
            <h1 id="hero-heading" class="home-intro__title"><svg class="home-intro__bubble" viewBox="0 0 400 200" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M30 12C120 3 280 6 368 14C391 17 397 40 396 92C395 150 392 186 362 189C262 197 132 196 36 188C12 186 4 160 4 100C4 44 8 16 30 12Z"/></svg><span><?php echo esc_html($t('home_kicker', 'Lovingly written and illustrated by a Bath-based team')); ?></span></h1>
            <div class="home-intro__body">
                <h2 class="home-intro__heading"><?php echo esc_html($t('home_intro_heading', 'Children’s books and resources from Bath, Somerset')); ?></h2>
                <div class="prose"><?php echo wp_kses_post(wpautop($t('home_intro', $intro_default))); ?></div>
                <ul class="home-intro__links" role="list">
                    <?php foreach ($links as $l) : ?><li><a class="button button--small button--outline" href="<?php echo esc_url($l['url']); ?>"><?php echo esc_html($l['label']); ?></a></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

    <section class="section section--white" aria-labelledby="featured-heading">
        <div class="container container--wide">
            <header class="section__header">
                <h2 id="featured-heading" class="section__title"><?php echo esc_html($t('home_featured_heading', 'Shop for books')); ?></h2>
                <a class="text-link" href="<?php echo esc_url(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/')); ?>"><?php echo esc_html($t('home_featured_link', 'See all books')); ?><span aria-hidden="true"> →</span></a>
            </header>
            <?php
            $featured = function_exists('wc_get_products') ? wc_get_products(['limit' => 4, 'status' => 'publish', 'featured' => true, 'orderby' => 'date', 'order' => 'DESC']) : [];
            if (!$featured && function_exists('wc_get_products')) {
                $featured = wc_get_products(['limit' => 4, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC']);
            }
            ?>
            <?php if ($featured) : ?>
                <div class="book-grid">
                    <?php foreach ($featured as $product) { get_template_part('template-parts/book-card', null, ['product' => $product]); } ?>
                </div>
            <?php else : ?>
                <p><?php esc_html_e('New books are on their way. Check back soon!', 'cocomarshmallow'); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <?php
    $reviews = new WP_Query(['post_type' => 'cm_review', 'posts_per_page' => 9, 'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC'], 'no_found_rows' => true]);
    $source = ''; if ($reviews->have_posts()) : ?>
    <section class="section section--reviews" aria-labelledby="reviews-heading">
        <div class="container container--wide">
            <header class="section__header">
                <h2 id="reviews-heading" class="section__title"><?php echo esc_html($t('home_reviews_heading', 'What our readers say')); ?></h2>
                <?php
                $ratings = array_filter(array_map(static fn ($r) => (float) (cm_field('review_rating', $r->ID) ?: 5), $reviews->posts));
                $avg     = $ratings ? array_sum($ratings) / count($ratings) : 0;
                if ($avg) : ?>
                    <p class="reviews__summary">
                        <?php echo cm_stars($avg); ?>
                        <span><?php echo esc_html(sprintf(_n('%1$s out of 5 from %2$d review', '%1$s out of 5 from %2$d reviews', count($ratings), 'cocomarshmallow'), number_format($avg, 1), count($ratings))); ?></span>
                    </p>
                <?php endif; ?>
            </header>
            <ul class="review-grid" role="list">
                <?php while ($reviews->have_posts()) : $reviews->the_post();
                    $reply    = cm_field('review_reply', get_the_ID());
                    $reply_by = cm_field('review_reply_by', get_the_ID()) ?: 'Lysha and Amy';
                    $source   = cm_field("review_source", get_the_ID()) ?: $source;
                    ?>
                    <li class="review">
                        <figure class="review__card">
                            <?php echo cm_stars(cm_field('review_rating', get_the_ID()) ?: 5, 'review__stars'); ?>
                            <p class="review__badge"><?php echo cm_icon('heart'); ?><span><?php esc_html_e('Recommends', 'cocomarshmallow'); ?></span></p>
                            <blockquote class="review__text"><?php echo wp_kses_post(wpautop(get_the_content())); ?></blockquote>
                            <figcaption class="review__by">
                                <span class="review__name"><?php the_title(); ?></span>
                                <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
                            </figcaption>
                            <?php if ($reply) : ?>
                                <div class="review__reply">
                                    <p class="review__reply-by"><?php echo esc_html(sprintf(__('Reply from %s', 'cocomarshmallow'), $reply_by)); ?></p>
                                    <p><?php echo esc_html($reply); ?></p>
                                </div>
                            <?php endif; ?>
                        </figure>
                    </li>
                <?php endwhile; wp_reset_postdata(); ?>
            </ul>
            <?php if ($source) : ?><p class="reviews__source"><?php echo esc_html(sprintf(__('Reviews from our %s shop.', 'cocomarshmallow'), $source)); ?></p><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php cm_render_sections(); ?>

</main>
<?php get_footer();
