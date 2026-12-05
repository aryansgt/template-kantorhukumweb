<?php
if (post_password_required()) {
    return;
}
?>
<section id="comments" class="comments-area">
    <?php if (have_comments()) : ?>
        <h2 class="comments-title">Komentar (<?php echo esc_html(number_format_i18n(get_comments_number())); ?>)</h2>
        <ol class="comment-list">
            <?php
            wp_list_comments(array(
                'style' => 'ol',
                'short_ping' => true,
                'avatar_size' => 44,
            ));
            ?>
        </ol>
        <?php the_comments_navigation(); ?>
    <?php endif; ?>

    <?php if (comments_open()) : ?>
        <?php
        $remove_website_field = function ($fields) {
            unset($fields['url']);
            return $fields;
        };
        add_filter('comment_form_default_fields', $remove_website_field);
        comment_form();
        remove_filter('comment_form_default_fields', $remove_website_field);
        ?>
    <?php elseif (get_comments_number()) : ?>
        <p class="no-comments">Komentar untuk artikel ini sudah ditutup.</p>
    <?php endif; ?>
</section>
