<?php
$posts_page_id = (int) get_option('page_for_posts');
if ($posts_page_id && function_exists('pll_get_post') && function_exists('pll_current_language')) {
    $language = pll_current_language('slug');
    if ($language) {
        $translated_page_id = pll_get_post($posts_page_id, $language);
        if ($translated_page_id) {
            $posts_page_id = (int) $translated_page_id;
        }
    }
}
$is_articles_page = is_page() && $posts_page_id > 0 && (int) get_queried_object_id() === $posts_page_id;
$is_english = function_exists('pll_current_language') && pll_current_language('slug') === 'en';
$archive_title = $is_english ? 'Legal Insights' : 'Wawasan Hukum';
$archive_eyebrow = $is_english ? 'Articles, News & Information' : 'Artikel, Berita, dan Informasi';
$read_more_label = $is_english ? 'Read more →' : 'Baca selengkapnya →';
$empty_articles_label = $is_english ? 'No articles yet.' : 'Belum ada artikel.';
$category_args = array(
    'hide_empty' => false,
    'orderby' => 'name',
    'order' => 'ASC',
);
if (function_exists('pll_current_language')) {
    $category_args['lang'] = pll_current_language('slug');
}
$article_categories = get_categories($category_args);
$default_category_ids = array((int) get_option('default_category'));
if ($is_english && function_exists('pll_get_term')) {
    $translated_default_category_id = (int) pll_get_term($default_category_ids[0], 'en');
    if ($translated_default_category_id > 0) {
        $default_category_ids[] = $translated_default_category_id;
    }
}
$article_categories = array_values(array_filter($article_categories, function ($category) use ($default_category_ids) {
    return !in_array((int) $category->term_id, $default_category_ids, true);
}));
get_header();
?>
<main id="main-content">
    <?php if ($is_articles_page) :
        $current_page = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        $articles = new WP_Query(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => 9,
            'paged' => $current_page,
            'ignore_sticky_posts' => true,
        ));
    ?>
        <section class="page-title">
            <div class="wrap">
                <span class="eyebrow"><?php echo esc_html($archive_eyebrow); ?></span>
                <h1><?php echo esc_html($archive_title); ?></h1>
            </div>
        </section>
        <section class="content">
            <div class="wrap">
                <?php if ($article_categories) : ?>
                    <nav class="article-category-nav" aria-label="<?php echo esc_attr($is_english ? 'Filter by category' : 'Pilih kategori'); ?>">
                        <a href="<?php echo esc_url(get_permalink($posts_page_id)); ?>"><?php echo esc_html($is_english ? 'All insights' : 'Semua Wawasan Hukum'); ?></a>
                        <?php foreach ($article_categories as $category) : ?>
                            <a href="<?php echo esc_url(get_category_link($category)); ?>"><?php echo esc_html($category->name); ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>

                <?php if ($articles->have_posts()) : ?>
                    <div class="grid">
                        <?php while ($articles->have_posts()) : $articles->the_post(); ?>
                            <article class="card article-card">
                                <?php if (has_post_thumbnail()) : ?>
                                    <a class="article-thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium_large'); ?></a>
                                <?php endif; ?>
                                <div class="article-body">
                                    <div class="article-meta"><?php echo esc_html(get_the_date()); ?></div>
                                    <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                                    <p><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 22)); ?></p>
                                    <a class="text-link" href="<?php the_permalink(); ?>"><?php echo esc_html($read_more_label); ?></a>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>

                    <?php
                    $pagination = paginate_links(array(
                        'total' => $articles->max_num_pages,
                        'current' => $current_page,
                        'type' => 'list',
                    ));
                    if ($pagination) {
                        echo wp_kses_post($pagination);
                    }
                    ?>
                <?php else : ?>
                    <p><?php echo esc_html($empty_articles_label); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <?php wp_reset_postdata(); ?>
    <?php else : ?>
        <?php while (have_posts()) : the_post(); ?>
            <section class="page-title">
                <div class="wrap">
                    <h1><?php the_title(); ?></h1>
                </div>
            </section>
            <section class="content">
                <div class="wrap content-narrow"><?php the_content(); ?></div>
            </section>
        <?php endwhile; ?>
    <?php endif; ?>
</main>
<?php get_footer(); ?>
