<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); ?>
<main id="main" tabindex="-1">
    <article <?php post_class('entry'); ?>>
        <header class="page-hero<?php echo cm_show_banner() ? '' : ' page-hero--pink' . cm_hero_swatch(); ?>">
            <div class="container container--narrow">
                <?php cm_breadcrumbs(); ?>
                <?php
                $banner_title = cm_show_banner() ? trim((string) get_post_meta(get_the_ID(), 'banner_title', true)) : '';
                ?>
                <h1 class="page-hero__title"><?php echo $banner_title !== '' ? esc_html($banner_title) : get_the_title(); ?></h1>
            </div>
        </header>
        <?php
        $follow = is_page('about')
            ? array_filter(cm_social_links(), static fn ($s) => in_array($s['key'], ['instagram', 'facebook'], true))
            : [];
        ?>
        <?php $is_about = is_page('about'); $has_sections = !$is_about && !empty(cm_field('page_sections')); ?>
        <?php if ($has_sections) : cm_render_sections(); else : ?>
        <div class="container container--wide section<?php echo $is_about ? ' about-main' : ''; ?>">
            <?php
            // About page: pull the photo gallery out of the copy and show it in the right-hand column.
            $photos = [];
            $more = '';
            $about_intro = $is_about ? trim((string) cm_field('about_intro')) : '';
            $render_photos = static function ($rows): array {
                $out = [];
                foreach ((array) $rows as $row) {
                    $id = (int) ($row['image'] ?? 0);
                    if (!$id) {
                        continue;
                    }
                    $caption = trim((string) ($row['caption'] ?? ''));
                    $out[] = '<figure class="wp-block-image">' . wp_get_attachment_image($id, 'large')
                        . ($caption !== '' ? '<figcaption class="wp-element-caption">' . esc_html($caption) . '</figcaption>' : '') . '</figure>';
                }
                return $out;
            };
            if ($is_about && $about_intro !== '') {
                // Content comes from the ACF fields (About page content).
                $photos = $render_photos(cm_field('about_photos'));
                $more = implode('', $render_photos(cm_field('about_more_photos')));
                $body = apply_filters('the_content', $about_intro);
            } elseif ($is_about) {
                // Fallback: legacy editor content with a gallery block.
                $kept = [];
                foreach (parse_blocks(get_the_content()) as $block) {
                    if (($block['blockName'] ?? '') === 'core/gallery' && str_contains($block['attrs']['className'] ?? '', 'about-photos')) {
                        // Individual portraits go in the right column; the rest in a section below.
                        foreach ($block['innerBlocks'] as $img) {
                            $file = basename((string) get_attached_file((int) ($img['attrs']['id'] ?? 0)));
                            if (str_starts_with($file, 'about-story-time') || str_starts_with($file, 'about-illustration')) {
                                $photos[] = render_block($img);
                            } else {
                                $more .= render_block($img);
                            }
                        }
                    } else {
                        $kept[] = $block;
                    }
                }
                $body = apply_filters('the_content', serialize_blocks($kept));
            } else {
                $body = apply_filters('the_content', get_the_content());
            }
            ?>
            <?php if ($is_about && $photos) :
                // About page: each portrait sits beside the paragraph it belongs with (first paragraph with the
                // first portrait, and so on), alternating sides. Headings stay with the paragraph after them;
                // any paragraphs beyond the number of portraits follow as a centred closing note under the pairs.
                preg_match_all('#<(p|h[2-6]|ul|ol|blockquote|figure)\b.*?</\1>#s', $body, $m);
                $chunks = [];
                $pending = '';
                foreach ($m[0] as $el) {
                    if (preg_match('#^<h[2-6]#', $el)) { $pending .= $el; continue; }
                    $chunks[] = $pending . $el;
                    $pending = '';
                }
                if ($pending !== '') { $chunks[] = $pending; }
                if (!$chunks) { $chunks = [$body]; }
                $n = min(count($photos), count($chunks));
                $groups = array_slice($chunks, 0, $n);
                $outro  = implode('', array_slice($chunks, $n));
                ?>
                <div class="about-story">
                    <?php foreach ($groups as $i => $text) : ?>
                        <div class="about-story__row<?php echo $i % 2 ? ' about-story__row--flip' : ''; ?>">
                            <div class="about-story__photo"><?php echo $photos[$i]; ?></div>
                            <div class="about-story__text entry__content prose">
                                <?php echo $text; ?>
                                <?php if ($i === count($groups) - 1 && count($photos) > $n) : // spare portraits go under the last paragraph ?>
                                    <div class="about-story__extra"><?php echo implode('', array_slice($photos, $n)); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($outro !== '') : ?><div class="about-story__outro entry__content prose"><?php echo $outro; ?></div><?php endif; ?>
                    <?php if ($follow) : ?>
                <aside class="follow-us" aria-labelledby="follow-us-heading">
                    <h2 id="follow-us-heading" class="follow-us__title"><?php esc_html_e('Follow us on socials', 'cocomarshmallow'); ?></h2>
                    <ul class="social" role="list">
                        <?php foreach ($follow as $s) : ?>
                            <li>
                                <a href="<?php echo esc_url($s['url']); ?>" rel="noopener me" target="_blank">
                                    <?php echo cm_icon($s['key']); ?>
                                    <span class="screen-reader-text"><?php echo esc_html($s['label']); ?> <?php esc_html_e('(opens in a new tab)', 'cocomarshmallow'); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </aside>
                    <?php endif; ?>
                </div>
            <?php else : ?>
            <div class="entry__content prose"><?php echo $body; ?></div>
            <?php endif; ?>
        </div>
        <?php endif; /* sections vs content */ ?>
        <?php if (!empty($more)) : ?>
            <section class="container container--wide section about-more" aria-label="<?php esc_attr_e('More photos', 'cocomarshmallow'); ?>">
                <div class="about-more__grid"><?php echo $more; ?></div>
            </section>
        <?php endif; ?>
    </article>
</main>
<?php endwhile;
get_footer();
