<?php defined('ABSPATH') || exit; ?>
<footer class="site-footer">
    <div class="container container--wide site-footer__grid">
        <section class="footer-col footer-col--about" aria-labelledby="footer-about">
            <h2 id="footer-about" class="footer-title">Coco Marshmallow Books</h2>
            <p><?php echo esc_html(trim((string) cm_field('footer_blurb', 'option')) ?: 'Gentle picture books promoting early emotional intelligence through stories and mindfulness activities. By Bath author Lysha Goode and Illustrator Amy Chandler.'); ?></p>
            <?php echo cm_follow_us('follow-block--footer'); ?>
        </section>

        <nav class="footer-col" aria-labelledby="footer-explore">
            <h2 id="footer-explore" class="footer-title"><?php esc_html_e('Explore', 'cocomarshmallow'); ?></h2>
            <?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'menu_class' => 'footer-menu', 'fallback_cb' => 'cm_default_menu', 'depth' => 1]); ?>
            <?php if ($postage = cm_postage_url()) : ?><ul class="footer-menu"><li class="menu-item"><a href="<?php echo esc_url($postage); ?>"><?php esc_html_e('Postage and delivery', 'cocomarshmallow'); ?></a></li></ul><?php endif; ?>
        </nav>

        <section class="footer-col" aria-labelledby="footer-contact">
            <h2 id="footer-contact" class="footer-title"><?php esc_html_e('Get in touch', 'cocomarshmallow'); ?></h2>
            <address class="footer-address">
                <?php $loc = cm_field('contact_location', 'option') ?: 'Bath, Somerset'; ?>
                <?php $mail = cm_contact_email(); ?>
                <span><?php echo esc_html($loc); ?></span><br>
                <?php if ($mail) : ?><a href="mailto:<?php echo esc_attr(antispambot($mail)); ?>"><?php echo esc_html(antispambot($mail)); ?></a><?php endif; ?>
            </address>
            <p><a class="button button--small" href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('Send a message', 'cocomarshmallow'); ?></a> <?php echo cm_mailing_list_button('button button--small button--ghost'); ?></p>
        </section>
    </div>

    <div class="site-footer__legal">
        <div class="container container--wide site-footer__legal-inner">
            <p>&copy; <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?>. <?php esc_html_e('All rights reserved.', 'cocomarshmallow'); ?></p>
            <nav aria-label="<?php esc_attr_e('Legal', 'cocomarshmallow'); ?>">
                <?php
                wp_nav_menu([
                    'theme_location' => 'legal',
                    'container'      => false,
                    'menu_class'     => 'legal-menu',
                    'depth'          => 1,
                    'fallback_cb'    => static function () {
                        $privacy = get_privacy_policy_url();
                        echo '<ul class="legal-menu">';
                        if ($privacy) {
                            printf('<li><a href="%s">%s</a></li>', esc_url($privacy), esc_html__('Privacy policy', 'cocomarshmallow'));
                        }
                        echo '</ul>';
                    },
                ]);
                ?>
            </nav>
            <a class="site-credit" href="https://greencrown.studio" rel="noopener"><?php esc_html_e('Website by Greencrown Studio', 'cocomarshmallow'); ?></a>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
