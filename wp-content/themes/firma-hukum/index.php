<?php
$is_english = function_exists('pll_current_language') && pll_current_language('slug') === 'en';
$archive_heading = is_home()
    ? ($is_english ? 'Legal Insights' : 'Wawasan Hukum')
    : (is_category() ? single_cat_title('', false) : wp_get_document_title());
$read_more_label = $is_english ? 'Read more' : 'Baca selengkapnya';
$empty_label = $is_english ? 'No articles found.' : 'Belum ada artikel.';
get_header();
?>
<main id="main-content">
    <section class="page-title">
        <div class="wrap">
            <span class="eyebrow"><?php echo esc_html($is_english ? 'Articles, News & Information' : 'Artikel, Berita, dan Informasi'); ?></span>
            <h1><?php echo esc_html($archive_heading); ?></h1>
        </div>
    </section>
    <section class="content">
        <div class="wrap">
            <?php if (have_posts()) : ?>
                <div class="grid">
                    <?php while (have_posts()) : the_post(); ?>
                        <article class="card article-card">
                            <?php if (has_post_thumbnail()) : ?>
                                <a class="article-thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium_large'); ?></a>
                            <?php endif; ?>
                            <div class="article-body">
                                <div class="article-meta"><?php echo esc_html(get_the_date()); ?></div>
                                <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                                <p><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 22)); ?></p>
                                <a class="text-link" href="<?php the_permalink(); ?>"><?php echo esc_html($read_more_label); ?> →</a>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
                <?php the_posts_pagination(); ?>
            <?php else : ?>
                <p><?php echo esc_html($empty_label); ?></p>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>
