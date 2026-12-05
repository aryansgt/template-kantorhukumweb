<?php get_header(); ?>
<main id="main-content">
<?php $home_whatsapp_url = fh_whatsapp_url(); ?>
<section class="hero"><div class="wrap"><div class="hero-inner"><span class="eyebrow"><?php echo esc_html(fh_home_copy_value('fh_home_hero_eyebrow','Layanan Hukum | Advokat & Konsultan')); ?></span><h1><?php echo esc_html(fh_t(fh_get('fh_hero_title','Pendamping Hukum Tepercaya untuk Masa Depan Anda'),'Trusted Legal Counsel for Your Future')); ?></h1><p><?php echo esc_html(fh_t(fh_get('fh_hero_text','Kami membantu individu dan perusahaan mengambil langkah hukum dengan percaya diri.'),'We help individuals and businesses move forward with confidence.')); ?></p><div class="actions"><?php if ($home_whatsapp_url !== '') : ?><a class="button" href="<?php echo esc_url($home_whatsapp_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t(fh_get('fh_cta','Konsultasi via WhatsApp'),'Consult via WhatsApp')); ?> &nbsp; →</a><?php endif; ?><a class="button button-outline" href="<?php echo esc_url(home_url('/#layanan')); ?>"><?php echo esc_html(fh_t('Lihat Layanan','View Services')); ?></a></div></div></div></section>
<section class="section" id="layanan">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow"><?php echo esc_html(fh_t('Keahlian Kami','Our Expertise')); ?></span>
      <h2><?php echo esc_html(fh_t('Layanan hukum yang menjawab kebutuhan Anda','Legal services for your needs')); ?></h2>
      <p><?php echo esc_html(fh_t('Solusi yang terukur, komunikasi yang jelas, dan pendampingan pada setiap tahap.','Practical solutions, clear communication, and guidance at every step.')); ?></p>
    </div>
    <div class="grid">
      <?php
      $services = new WP_Query(array('post_type' => 'layanan', 'posts_per_page' => 6, 'orderby' => array('menu_order' => 'ASC', 'date' => 'DESC')));
      if ($services->have_posts()) :
          while ($services->have_posts()) :
              $services->the_post();
      ?>
        <article class="card service-card">
          <?php if (has_post_thumbnail()) : ?><div class="service-thumb"><?php the_post_thumbnail('medium_large'); ?></div><?php else : ?><span class="service-icon" aria-hidden="true">§</span><?php endif; ?>
          <h3><?php the_title(); ?></h3>
          <p><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 25)); ?></p>
          <a class="text-link" href="<?php the_permalink(); ?>"><?php echo esc_html(fh_t('Pelajari layanan','Learn about this service')); ?> →</a>
        </article>
      <?php
          endwhile;
          wp_reset_postdata();
      else :
      ?>
        <p><?php echo esc_html(fh_t('Layanan hukum belum ditambahkan.','No legal services have been added yet.')); ?></p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php
$about_page = fh_about_page_for_current_language();
$show_about_home = $about_page && trim(wp_strip_all_tags($about_page->post_content)) !== '';
?>
<?php if ($show_about_home) : ?>
<section class="section section-soft"><div class="wrap split"><div class="visual about-visual"><?php if ($about_page && has_post_thumbnail($about_page->ID)) : ?><?php echo wp_get_attachment_image(get_post_thumbnail_id($about_page->ID), 'large', false, array('class' => 'about-photo', 'loading' => 'lazy', 'alt' => get_the_title($about_page))); ?><?php else : ?><span aria-hidden="true">§</span><?php endif; ?></div><div><span class="eyebrow"><?php echo esc_html(fh_t(fh_get('fh_home_about_eyebrow','Tentang Kami'),'About Us')); ?></span><h2><?php echo esc_html(fh_t(fh_get('fh_home_about_title','Nasihat hukum yang jernih. Pendampingan yang teguh.'),'Clear legal advice. Steadfast support.')); ?></h2><?php
$about_stats = array();
foreach (range(1, 4) as $stat_number) {
    $default_value = '';
    $default_label = '';
    $about_stats[] = array(
        'value' => fh_get('fh_home_about_stat_' . $stat_number . '_value', $default_value),
        'label' => fh_get('fh_home_about_stat_' . $stat_number . '_label', $default_label),
        'english_value' => $default_value !== '' ? $default_value : fh_get('fh_home_about_stat_' . $stat_number . '_value', ''),
        'english_label' => $stat_number === 1 ? 'Holistic approach' : ($stat_number === 2 ? 'Personal guidance' : fh_get('fh_home_about_stat_' . $stat_number . '_label', '')),
    );
}
?><div class="stats"><?php foreach ($about_stats as $stat) : ?><?php if (trim($stat['value']) !== '' && trim($stat['label']) !== '') : ?><div class="stat"><strong><?php echo esc_html(fh_t($stat['value'], $stat['english_value'])); ?></strong><span><?php echo esc_html(fh_t($stat['label'], $stat['english_label'])); ?></span></div><?php endif; ?><?php endforeach; ?></div><p><a class="text-link" href="<?php echo esc_url(fh_page_url('tentang-kami')); ?>"><?php echo esc_html(fh_t(fh_get('fh_home_about_link','Kenali kami'),'Learn more')); ?> →</a></p></div></div></section>
<?php endif; ?>
<section id="tim" class="section"><div class="wrap">
  <div class="section-head">
    <span class="eyebrow"><?php echo esc_html(fh_t('Tim Kami','Our Team')); ?></span>
    <h2><?php echo esc_html(fh_t('Advokat yang siap mendampingi','Attorneys ready to support you')); ?></h2>
    <p><?php echo esc_html(fh_t('Berpengalaman dan berkomitmen menjaga kepentingan klien.','Experienced and committed to protecting our clients\' interests.')); ?></p>
  </div>
  <?php
  $team = new WP_Query(array(
      'post_type' => 'advokat',
      'post_status' => 'publish',
      'posts_per_page' => -1,
      'orderby' => array('menu_order' => 'ASC', 'date' => 'DESC'),
  ));
  if ($team->have_posts()) :
      $team_count = $team->post_count;
  ?>
    <div class="team-carousel" data-team-carousel data-autoplay="true" data-autoplay-speed="5000" aria-roledescription="carousel" aria-label="<?php echo esc_attr(fh_t('Tim Advokat','Our Attorneys')); ?>">
      <button type="button" class="team-arrow team-prev" data-team-prev hidden aria-label="<?php echo esc_attr(fh_t('Anggota tim sebelumnya','Previous team member')); ?>">&#8249;</button>
      <div class="team-viewport" data-team-viewport>
        <div class="team-track" data-team-track>
          <?php $team_index = 0; ?>
          <?php while ($team->have_posts()) : $team->the_post(); ?>
            <article class="card team-card" data-team-slide aria-roledescription="slide" aria-label="<?php echo esc_attr(($team_index + 1) . ' / ' . $team_count); ?>">
              <div class="team-photo"><?php if (has_post_thumbnail()) : ?><?php the_post_thumbnail('medium'); ?><?php else : ?><span aria-hidden="true">§</span><?php endif; ?></div>
              <div class="team-info">
                <h3><?php the_title(); ?></h3>
                <p><?php echo esc_html(get_post_meta(get_the_ID(), '_fh_subtitle', true)); ?></p>
              </div>
            </article>
            <?php $team_index++; ?>
          <?php endwhile; wp_reset_postdata(); ?>
        </div>
      </div>
      <button type="button" class="team-arrow team-next" data-team-next hidden aria-label="<?php echo esc_attr(fh_t('Anggota tim berikutnya','Next team member')); ?>">&#8250;</button>
    </div>
  <?php else : ?>
    <div class="grid">
      <article class="card team-card">
        <div class="team-photo"><span aria-hidden="true">§</span></div>
        <div class="team-info">
          <h3><?php echo esc_html(fh_t('Profil Advokat','Attorney profile')); ?></h3>
          <p><?php echo esc_html(fh_t('Tambahkan tim melalui menu Advokat di admin.','Add attorneys from the Attorneys menu in the dashboard.')); ?></p>
        </div>
      </article>
    </div>
  <?php endif; ?>
</div></section>
<section class="section section-soft documentation-section" id="dokumentasi"><div class="wrap"><div class="section-head"><span class="eyebrow"><?php echo esc_html(fh_t('Dokumentasi','Documentation')); ?></span><h2><?php echo esc_html(fh_t('Dokumentasi Kegiatan','Our Activities')); ?></h2><p><?php echo esc_html(fh_home_copy_value('fh_home_docs_intro','Momen kegiatan dan edukasi hukum dari tim kami.')); ?></p></div>
<?php
$gallery_language = function_exists('pll_current_language') ? pll_current_language('slug') : 'id';
$all_gallery_ids = get_posts(array(
    'post_type' => 'dokumentasi',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => array('menu_order' => 'ASC', 'date' => 'DESC'),
    'fields' => 'ids',
    'lang' => '',
));
$gallery_ids = array();
foreach ($all_gallery_ids as $gallery_id) {
    $document_language = function_exists('pll_get_post_language') ? pll_get_post_language($gallery_id, 'slug') : '';
    if (($document_language === $gallery_language || (!$document_language && $gallery_language === 'id'))
        && has_post_thumbnail($gallery_id)) {
        $gallery_ids[] = (int) $gallery_id;
    }
}
$gallery = new WP_Query(array(
    'post_type' => 'dokumentasi',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'orderby' => array('menu_order' => 'ASC', 'date' => 'DESC'),
    'post__in' => $gallery_ids ? $gallery_ids : array(0),
    'lang' => '',
));
if ($gallery->have_posts()) : ?>
<div class="doc-slider" data-doc-slider data-autoplay="true" data-loop="true" data-autoplay-speed="5000" aria-roledescription="carousel" aria-label="<?php echo esc_attr(fh_t('Dokumentasi','Documentation')); ?>">
  <button type="button" class="doc-arrow doc-prev" data-doc-prev aria-label="<?php echo esc_attr(fh_t('Foto sebelumnya','Previous photo')); ?>">&#8249;</button>
  <div class="doc-track" data-doc-track>
    <?php $doc_index = 0; ?>
    <?php while ($gallery->have_posts()) : $gallery->the_post();
      $doc_title = get_the_title();
      $doc_desc  = wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 18);
      $doc_img = has_post_thumbnail();
    ?>
      <figure class="doc-slide<?php echo $doc_index === 0 ? ' is-active' : ' is-hidden'; ?>" aria-label="<?php echo esc_attr($doc_title); ?>" aria-hidden="<?php echo $doc_index === 0 ? 'false' : 'true'; ?>">
        <?php if ($doc_img) : ?><?php echo wp_get_attachment_image(get_post_thumbnail_id(), 'large', false, array('class'=>'doc-photo','loading'=>'lazy','data-no-lazy'=>'1','sizes'=>'(max-width:650px) 100vw, 1160px','alt'=>$doc_title)); ?><?php else : ?><div class="doc-photo doc-photo-empty" aria-hidden="true"></div><?php endif; ?>
        <figcaption class="doc-caption">
          <span class="doc-title"><?php echo esc_html($doc_title); ?></span>
          <?php if ($doc_desc !== '') : ?><span class="doc-desc"><?php echo esc_html($doc_desc); ?></span><?php endif; ?>
        </figcaption>
      </figure>
      <?php $doc_index++; ?>
    <?php endwhile; wp_reset_postdata(); ?>
  </div>
  <button type="button" class="doc-arrow doc-next" data-doc-next aria-label="<?php echo esc_attr(fh_t('Foto berikutnya','Next photo')); ?>">&#8250;</button>
</div>
<?php else : ?>
<p class="documentation-empty"><?php echo esc_html(fh_t('Foto dokumentasi akan ditampilkan di sini.','Documentation photos will appear here.')); ?></p>
<?php endif; ?>
</div></section>
<?php
$google_reviews_shortcode = fh_google_reviews_widget_shortcode();
$has_manual = (new WP_Query(array('post_type' => 'testimoni', 'post_status' => 'publish', 'posts_per_page' => 1, 'no_found_rows' => true)))->have_posts();

$show_google = $google_reviews_shortcode !== '';
$show_manual = $has_manual;
?>
<?php if ($show_google || $show_manual) : ?>
<section class="section section-dark">
  <div class="wrap">
    <div class="section-head">
      <span class="eyebrow"><?php echo esc_html(fh_t('Dipercaya Klien','Client Trust')); ?></span>
      <h2><?php echo esc_html(fh_t('Hubungan yang dibangun dengan kepercayaan','Relationships built on trust')); ?></h2>
    </div>
    <div class="testimonial-combined">
      <?php if ($show_google) : ?>
        <div class="testimonial-google-widget"><?php echo do_shortcode($google_reviews_shortcode); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
      <?php endif; ?>
      <?php if ($show_manual) : ?>
        <div class="testimonial-manual-widget"><?php echo do_shortcode('[fh_manual_testimonials]'); ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<section class="section section-soft" id="artikel"><div class="wrap"><div class="section-head"><span class="eyebrow"><?php echo esc_html(fh_t('Wawasan Hukum','Legal Insights')); ?></span><h2><?php echo esc_html(fh_t('Artikel Terbaru','Latest Articles')); ?></h2><p><?php echo esc_html(fh_t('Informasi hukum terkini dan panduan praktis untuk membantu Anda memahami hak serta kewajiban.','Legal updates and practical guidance to help you understand your rights and obligations.')); ?></p></div><div class="grid"><?php $articles=new WP_Query(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>3,'ignore_sticky_posts'=>true));if($articles->have_posts()):while($articles->have_posts()):$articles->the_post(); ?><article class="card article-card"><?php if(has_post_thumbnail()): ?><a class="article-thumb" href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium_large'); ?></a><?php endif; ?><div class="article-body"><div class="article-meta"><?php echo esc_html(get_the_date()); ?></div><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(wp_trim_words(get_the_excerpt()?:wp_strip_all_tags(get_the_content()),22)); ?></p><a class="text-link" href="<?php the_permalink(); ?>"><?php echo esc_html(fh_t('Baca selengkapnya','Read more')); ?> →</a></div></article><?php endwhile;wp_reset_postdata();else: ?><article class="card article-card"><div class="article-body"><div class="article-meta"><?php echo esc_html(fh_t('Wawasan Hukum','Legal Insights')); ?></div><h3><?php echo esc_html(fh_t('Belum ada artikel','No articles yet')); ?></h3><p><?php echo esc_html(fh_t('Tambahkan artikel melalui menu Pos di dashboard admin WordPress.','Add articles from Posts in the WordPress dashboard.')); ?></p></div></article><?php endif; ?></div><div class="section-actions"><a class="button" href="<?php echo esc_url(fh_articles_url()); ?>"><?php echo esc_html(fh_t('Lihat Semua Artikel','View All Articles')); ?> →</a></div></div></section>
<?php if ($home_whatsapp_url !== '') : ?>
<section class="section"><div class="wrap"><div class="cta"><div><span class="eyebrow"><?php echo esc_html(fh_t('Mulai Percakapan','Start a Conversation')); ?></span><h2><?php echo esc_html(fh_t('Ada persoalan hukum yang perlu dibahas?','Have a legal matter to discuss?')); ?></h2></div><a class="button" href="<?php echo esc_url($home_whatsapp_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t('Hubungi Kantor Kami','Contact Our Office')); ?> →</a></div></div></section>
<?php endif; ?>
</main><?php get_footer(); ?>
