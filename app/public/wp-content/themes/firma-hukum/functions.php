<?php
/** Core setup for the reusable Firma Hukum theme. */
if (!defined('ABSPATH')) { exit; }

function fh_setup() {
    load_theme_textdomain('firma-hukum', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form','comment-form','comment-list','gallery','caption','style','script'));
    add_theme_support('custom-logo', array('height'=>100,'width'=>300,'flex-height'=>true,'flex-width'=>true));
    register_nav_menus(array('primary'=>__('Menu Utama','firma-hukum'),'footer'=>__('Menu Footer','firma-hukum')));
}
add_action('after_setup_theme', 'fh_setup');
function fh_category_archive_page_size($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_category()) {
        return;
    }
    $query->set('posts_per_page', 9);
}
add_action('pre_get_posts', 'fh_category_archive_page_size');

function fh_assets() {
    wp_enqueue_style('firma-hukum-style', get_stylesheet_uri(), array(), wp_get_theme()->get('Version'));
    wp_enqueue_script('firma-hukum-navigation', get_template_directory_uri().'/assets/theme.js', array(), wp_get_theme()->get('Version'), true);
}
add_action('wp_enqueue_scripts','fh_assets');

// Browsers/proxies should revalidate HTML so theme/CSS changes are not served stale.
add_action('send_headers', function () {
    if (is_admin() || is_user_logged_in() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    $accept = isset($_SERVER['HTTP_ACCEPT']) ? wp_unslash($_SERVER['HTTP_ACCEPT']) : '';
    if (strpos($accept, 'text/html') === false) {
        return;
    }
    header('Cache-Control: no-cache, must-revalidate, max-age=0');
    header('Expires: 0');
});

// Small, self-contained content types make the admin useful without a page builder or paid plugin.
function fh_register_content() {
    $types = array(
        'layanan' => array('Layanan Hukum','Layanan Hukum','dashicons-awards', false), // archive disabled; services shown on homepage #layanan
        'advokat' => array('Tim Advokat','Advokat','dashicons-businessperson', true),
        'testimoni' => array('Testimoni','Testimoni','dashicons-format-quote', false),
        'dokumentasi' => array('Dokumentasi','Foto Dokumentasi','dashicons-format-gallery', false),
    );
    foreach ($types as $slug=>$data) {
        // Dokumentasi uses a title, featured image, and a dedicated caption field.
        $supports = ($slug === 'dokumentasi')
            ? array('title','thumbnail','page-attributes')
            : array('title','editor','thumbnail','excerpt','page-attributes');
        // Dokumentasi and testimonials are managed in wp-admin but have no public pages.
        // Layanan also has no public archive (services shown on homepage).
        $is_doc = ($slug === 'dokumentasi');
        $is_non_public = $is_doc || $slug === 'testimoni' || $slug === 'layanan';
        register_post_type($slug, array(
            'labels'=>array('name'=>__($data[0],'firma-hukum'),'singular_name'=>__($data[1],'firma-hukum'),'add_new_item'=>sprintf(__('Tambah %s','firma-hukum'),$data[1]),'edit_item'=>sprintf(__('Edit %s','firma-hukum'),$data[1])),
            'public'=>!$is_non_public, 'show_ui'=>true, 'show_in_menu'=>false, 'show_in_rest'=>true,
            'publicly_queryable'=>!$is_non_public, 'has_archive'=>$is_non_public ? false : $data[3], 'menu_icon'=>$data[2],
            'supports'=>$supports, 'rewrite'=>$is_non_public ? false : array('slug'=>$slug),
        ));
    }
}

// Redirect /layanan/ to homepage #layanan section (archive disabled)
add_action('init', function() {
    add_rewrite_rule('^layanan/?$', 'index.php?fh_redirect_layanan=1', 'top');
});
add_action('template_redirect', function() {
    if (get_query_var('fh_redirect_layanan')) {
        wp_redirect(home_url('/#layanan'), 301);
        exit;
    }
});

// Flush rewrite rules once to remove /layanan/ archive
add_action('init', function() {
    if (get_option('fh_layanan_rewrite_flushed') !== '2') {
        flush_rewrite_rules();
        update_option('fh_layanan_rewrite_flushed', '2');
    }
}, 99);
add_action('init','fh_register_content');
// Tidak ada redirect canonical keluar dari URL /dokumentasi/.
add_filter('redirect_canonical', function($redirect_url, $requested_url){ if (is_string($requested_url) && strpos($requested_url, '/dokumentasi/') !== false) return false; return $redirect_url; }, 10, 2);
// Sekali flush rewrite supaya permalink Dokumentasi yang sudah tersimpan dihapus.
add_action('init', function(){ if (get_option('fh_doc_rewrite_flushed') !== '1') { flush_rewrite_rules(); update_option('fh_doc_rewrite_flushed','1'); } }, 99);
add_action('init', function(){ if (get_option('fh_testimonial_rewrite_flushed') !== '1') { flush_rewrite_rules(); update_option('fh_testimonial_rewrite_flushed','1'); } }, 99);

function fh_register_content_dashboard_widget() {
    if (current_user_can('edit_posts')) {
        wp_add_dashboard_widget('fh_content_quick_links', 'Input Konten Website', 'fh_render_content_dashboard_widget');
    }
}
add_action('wp_dashboard_setup', 'fh_register_content_dashboard_widget');

function fh_render_content_dashboard_widget() {
    $content_types = fh_content_admin_types();
    echo '<p>Kelola konten situs dengan formulir khusus, tanpa editor artikel WordPress.</p>';
    echo '<ul>';
    foreach ($content_types as $post_type => $label) {
        if (!post_type_exists($post_type) || !current_user_can(get_post_type_object($post_type)->cap->edit_posts)) {
            continue;
        }
        echo '<li><strong>' . esc_html($label) . '</strong>: ';
        echo '<a href="' . esc_url(fh_content_admin_url($post_type, 'add')) . '">Tambah</a> | ';
        echo '<a href="' . esc_url(fh_content_admin_url($post_type)) . '">Kelola</a></li>';
    }
    if (current_user_can('manage_options')) {
        echo '<li><strong>Kontak &amp; Maps</strong>: <a href="' . esc_url(admin_url('admin.php?page=fh-contact-maps')) . '">Atur informasi kantor</a></li>';
        echo '<li><strong>Beranda</strong>: <a href="' . esc_url(admin_url('admin.php?page=fh-home-content')) . '">Edit tulisan Beranda</a></li>';
        echo '<li><strong>Tentang Kami</strong>: <a href="' . esc_url(admin_url('admin.php?page=fh-about-page')) . '">Edit isi dan foto</a></li>';
    }
    echo '</ul>';
}

function fh_content_admin_types() {
    return array(
        'layanan' => 'Layanan Hukum',
        'advokat' => 'Tim Advokat',
        'testimoni' => 'Testimoni',
        'dokumentasi' => 'Dokumentasi',
    );
}

function fh_content_admin_url($post_type, $action = '', $post_id = 0) {
    $args = array('page' => 'fh-content-' . $post_type);
    if ($action !== '') {
        $args['action'] = $action;
    }
    if ($post_id) {
        $args['id'] = absint($post_id);
    }
    return add_query_arg($args, admin_url('admin.php'));
}

function fh_register_content_admin_pages() {
    $types = fh_content_admin_types();
    add_menu_page('Konten Website', 'Konten Website', 'edit_posts', 'fh-content-home', 'fh_render_content_admin_home', 'dashicons-admin-site-alt3', 25);
    add_submenu_page('fh-content-home', 'Ringkasan Input', 'Ringkasan Input', 'edit_posts', 'fh-content-home', 'fh_render_content_admin_home');

    foreach ($types as $post_type => $label) {
        add_submenu_page('fh-content-home', $label, $label, 'edit_posts', 'fh-content-' . $post_type, function () use ($post_type) {
            fh_render_content_admin_page($post_type);
        });
    }
    add_submenu_page('fh-content-home', 'Kontak & Maps', 'Kontak & Maps', 'manage_options', 'fh-contact-maps', 'fh_render_contact_maps_page');
    add_submenu_page('fh-content-home', 'Beranda', 'Beranda', 'manage_options', 'fh-home-content', 'fh_render_home_admin_page');
    add_submenu_page('fh-content-home', 'Tentang Kami', 'Tentang Kami', 'manage_options', 'fh-about-page', 'fh_render_about_admin_page');
    add_submenu_page(null, 'Beranda', 'Beranda', 'manage_options', 'fh-home-about', 'fh_redirect_legacy_home_about_admin_page');
}
add_action('admin_menu', 'fh_register_content_admin_pages', 20);
function fh_redirect_legacy_home_about_admin_page() {
    echo '<div class="wrap"><h1>Pengaturan Beranda</h1><p>Formulir ini sudah dipisah. Silakan lanjutkan di <a href="' . esc_url(admin_url('admin.php?page=fh-home-content')) . '">menu Beranda</a>.</p></div>';
}
function fh_maybe_redirect_legacy_home_about_admin_page() {
    if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'fh-home-about') {
        wp_safe_redirect(admin_url('admin.php?page=fh-home-content'));
        exit;
    }
}
add_action('admin_init', 'fh_maybe_redirect_legacy_home_about_admin_page', 9);

function fh_render_content_admin_home() {
    $types = fh_content_admin_types();
    $descriptions = array(
        'layanan' => 'Kelola nama layanan, ringkasan, uraian, dan foto.',
        'advokat' => 'Kelola profil, spesialisasi, biografi, dan foto.',
        'testimoni' => 'Kelola testimoni manual dan pengaturan sinkronisasi Google Review.',
        'dokumentasi' => 'Kelola foto kegiatan dan keterangannya.',
    );
    echo '<div class="wrap fh-content-admin"><h1>Konten Website</h1>';
    echo '<p>Gunakan formulir khusus di bawah ini untuk memperbarui konten. Tidak perlu membuat Pos atau membuka editor artikel.</p>';
    echo '<div class="fh-content-cards">';
    foreach ($types as $post_type => $label) {
        if (!current_user_can(get_post_type_object($post_type)->cap->edit_posts)) {
            continue;
        }
        echo '<section class="fh-content-card"><h2>' . esc_html($label) . '</h2><p>' . esc_html($descriptions[$post_type]) . '</p>';
        echo '<a class="button button-primary" href="' . esc_url(fh_content_admin_url($post_type, 'add')) . '">Tambah</a> ';
        echo '<a class="button" href="' . esc_url(fh_content_admin_url($post_type)) . '">Kelola</a></section>';
    }
    if (current_user_can('manage_options')) {
        echo '<section class="fh-content-card"><h2>Kontak &amp; Maps</h2><p>Atur alamat, telepon, WhatsApp, jam operasional, dan peta kantor.</p>';
        echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=fh-contact-maps')) . '">Atur Kontak &amp; Maps</a></section>';
        echo '<section class="fh-content-card"><h2>Beranda</h2><p>Edit judul, deskripsi, label, tombol, dan statistik yang tampil di halaman depan.</p>';
        echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=fh-home-content')) . '">Edit Beranda</a></section>';
        echo '<section class="fh-content-card"><h2>Tentang Kami</h2><p>Edit isi halaman, paragraf ringkasan Beranda, dan foto di bagian Tentang Kami.</p>';
        echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=fh-about-page')) . '">Edit Tentang Kami</a></section>';
    }
    echo '</div></div>';
}

function fh_redirect_default_content_screens() {
    if (!is_admin() || !isset($_SERVER['PHP_SELF'])) {
        return;
    }
    $script = basename(sanitize_text_field(wp_unslash($_SERVER['PHP_SELF'])));
    $types = array_keys(fh_content_admin_types());
    $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
    $target = '';

    if (in_array($script, array('edit.php', 'post-new.php'), true) && in_array($post_type, $types, true)) {
        $target = fh_content_admin_url($post_type, $script === 'post-new.php' ? 'add' : '');
    } elseif ($script === 'post.php' && isset($_GET['post'])) {
        $post = get_post(absint($_GET['post']));
        if ($post && in_array($post->post_type, $types, true)) {
            $target = fh_content_admin_url($post->post_type, 'edit', $post->ID);
        }
    }

    if ($target !== '') {
        wp_safe_redirect($target);
        exit;
    }
}
add_action('admin_init', 'fh_redirect_default_content_screens');

function fh_enqueue_content_admin_assets($hook_suffix) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || (strpos($screen->id, 'fh-content-') === false && strpos($screen->id, 'fh-home-content') === false && strpos($screen->id, 'fh-about-page') === false)) {
        return;
    }
    wp_enqueue_style('fh-content-admin', get_template_directory_uri() . '/assets/admin-content.css', array(), wp_get_theme()->get('Version'));
    if ((strpos($screen->id, 'fh-content-') !== false || strpos($screen->id, 'fh-about-page') !== false) && current_user_can('upload_files')) {
        wp_enqueue_media();
        wp_enqueue_script('fh-content-admin', get_template_directory_uri() . '/assets/admin-content.js', array('jquery'), wp_get_theme()->get('Version'), true);
    }
}
add_action('admin_enqueue_scripts', 'fh_enqueue_content_admin_assets');

function fh_render_content_admin_page($post_type) {
    $types = fh_content_admin_types();
    if (!isset($types[$post_type]) || !current_user_can(get_post_type_object($post_type)->cap->edit_posts)) {
        wp_die('Anda tidak memiliki izin untuk mengelola konten ini.');
    }

    $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
    $post_id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    $post = null;
    if ($action === 'edit' && $post_id) {
        $post = get_post($post_id);
        if (!$post || $post->post_type !== $post_type || !current_user_can('edit_post', $post_id)) {
            wp_die('Data yang diminta tidak ditemukan atau tidak dapat diedit.');
        }
    } elseif ($action === 'add') {
        if (!current_user_can(get_post_type_object($post_type)->cap->create_posts)) {
            wp_die('Anda tidak memiliki izin untuk menambah data ini.');
        }
    } else {
        $action = '';
    }

    echo '<div class="wrap fh-content-admin">';
    echo '<h1>' . esc_html($types[$post_type]) . '</h1>';
    if (isset($_GET['updated'])) {
        echo '<div class="notice notice-success is-dismissible"><p>Data berhasil disimpan.</p></div>';
    } elseif (isset($_GET['trashed'])) {
        echo '<div class="notice notice-success is-dismissible"><p>Data dipindahkan ke Sampah.</p></div>';
    }

    if ($action === 'edit' || $action === 'add') {
        fh_render_content_form($post_type, $post);
    } else {
        if ($post_type === 'testimoni' && current_user_can('manage_options')) {
            fh_render_google_reviews_admin_panel();
        }
        fh_render_content_list($post_type, $types[$post_type]);
    }
    echo '</div>';
}

function fh_render_content_form($post_type, $post) {
    $post_id = $post ? $post->ID : 0;
    $title = $post ? $post->post_title : '';
    $description = $post ? get_post_field('post_content', $post_id) : '';
    $order = $post ? $post->menu_order : 0;
    $status = $post ? $post->post_status : 'publish';
    $summary = $post ? get_post_meta($post_id, '_fh_summary', true) : '';
    $subtitle = $post ? get_post_meta($post_id, '_fh_subtitle', true) : '';
    $caption = $post ? get_post_meta($post_id, '_fh_caption', true) : '';
    if ($post_type === 'layanan' && $summary === '' && $post) {
        $summary = $post->post_excerpt;
    }
    if ($post_type === 'dokumentasi' && $caption === '' && $post) {
        $caption = $post->post_excerpt;
    }
    $image_id = $post ? get_post_thumbnail_id($post_id) : 0;
    if (!$image_id && $post_type === 'dokumentasi' && $post) {
        $legacy_content = get_post_field('post_content', $post_id);
        if ($legacy_content && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $legacy_content, $matches)) {
            $image_id = attachment_url_to_postid($matches[1]);
        }
    }
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : 'id';
    if (function_exists('pll_get_post_language') && $post) {
        $language = pll_get_post_language($post_id, 'slug');
    }
    $form_title = $post ? 'Edit ' . $title : 'Tambah ' . fh_content_admin_types()[$post_type];

    echo '<h2>' . esc_html($form_title) . '</h2>';
    echo '<p class="description">Isi kolom yang diperlukan, lalu pilih Simpan. Perubahan akan langsung digunakan oleh situs jika statusnya Terbit.</p>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="fh-content-form fh-content-form-' . esc_attr($post_type) . '">';
    echo '<input type="hidden" name="action" value="fh_save_content">';
    echo '<input type="hidden" name="fh_post_type" value="' . esc_attr($post_type) . '">';
    echo '<input type="hidden" name="fh_post_id" value="' . esc_attr($post_id) . '">';
    wp_nonce_field('fh_save_content_' . $post_type);

    echo '<table class="form-table" role="presentation"><tbody>';
    if ($post_type === 'testimoni') {
        echo '<tr><th scope="row"><label for="fh_title">Nama</label></th><td><input class="regular-text" required type="text" id="fh_title" name="fh_title" value="' . esc_attr($title) . '"><p class="description">Nama pemberi testimoni.</p></td></tr>';
    } else {
        echo '<tr><th scope="row"><label for="fh_title">Nama / Judul</label></th><td><input class="regular-text" required type="text" id="fh_title" name="fh_title" value="' . esc_attr($title) . '"></td></tr>';
    }

    if ($post_type === 'layanan') {
        echo '<tr><th scope="row"><label for="fh_summary">Ringkasan</label></th><td><textarea class="large-text" rows="3" id="fh_summary" name="fh_summary">' . esc_textarea($summary) . '</textarea><p class="description">Tampil pada kartu layanan. Jika dikosongkan, ringkasan diambil dari uraian.</p></td></tr>';
        echo '<tr><th scope="row"><label for="fh_description">Uraian layanan</label></th><td><textarea class="large-text" rows="8" id="fh_description" name="fh_description">' . esc_textarea($description) . '</textarea></td></tr>';
        fh_render_content_image_field($image_id, 'Foto tampil pada kartu dan halaman detail layanan.');
    } elseif ($post_type === 'advokat') {
        echo '<tr><th scope="row"><label for="fh_subtitle">Jabatan / Spesialisasi</label></th><td><input class="regular-text" type="text" id="fh_subtitle" name="fh_subtitle" value="' . esc_attr($subtitle) . '"></td></tr>';
        echo '<tr><th scope="row"><label for="fh_description">Biografi</label></th><td><textarea class="large-text" rows="8" id="fh_description" name="fh_description">' . esc_textarea($description) . '</textarea></td></tr>';
        fh_render_content_image_field($image_id, 'Gunakan foto potret vertikal (rasio 4:5). Foto mendatar akan dipotong agar sesuai kartu profil.');
    } elseif ($post_type === 'testimoni') {
        echo '<tr><th scope="row"><label for="fh_subtitle">Jabatan (opsional)</label></th><td><input class="regular-text" type="text" id="fh_subtitle" name="fh_subtitle" value="' . esc_attr($subtitle) . '"><p class="description">Jabatan atau gelar pemberi testimoni. Jika dikosongkan, hanya nama yang ditampilkan.</p></td></tr>';
        echo '<tr><th scope="row"><label for="fh_quote">Isi Testimoni</label></th><td><textarea class="large-text" rows="6" required id="fh_quote" name="fh_quote">' . esc_textarea($description) . '</textarea></td></tr>';
        fh_render_content_image_field($image_id, 'Foto pemberi testimoni. Jika dikosongkan, akan menggunakan inisial nama sebagai placeholder.');
    } else {
        echo '<tr><th scope="row"><label for="fh_caption">Keterangan Foto</label></th><td><textarea class="large-text" rows="3" id="fh_caption" name="fh_caption">' . esc_textarea($caption) . '</textarea></td></tr>';
        fh_render_content_image_field($image_id);
    }

    if (function_exists('pll_languages_list') && function_exists('pll_set_post_language')) {
        $languages = pll_languages_list(array('fields' => 'slug'));
        $language_names = pll_languages_list(array('fields' => 'name'));
        if (count($languages) > 1) {
            echo '<tr><th scope="row"><label for="fh_language">Bahasa</label></th><td><select id="fh_language" name="fh_language">';
            foreach ($languages as $index => $slug) {
                $name = isset($language_names[$index]) ? $language_names[$index] : strtoupper($slug);
                echo '<option value="' . esc_attr($slug) . '"' . selected($language, $slug, false) . '>' . esc_html($name) . '</option>';
            }
            echo '</select></td></tr>';
        }
    }

    if ($post_type !== 'testimoni') {
        echo '<tr><th scope="row"><label for="fh_order">Urutan Tampil</label></th><td><input type="number" id="fh_order" name="fh_order" value="' . esc_attr($order) . '" class="small-text"><p class="description">Angka lebih kecil tampil lebih dulu.</p></td></tr>';
    }
    echo '<tr><th scope="row"><label for="fh_status">Status</label></th><td><select id="fh_status" name="fh_status">';
    echo '<option value="publish"' . selected($status, 'publish', false) . '>Terbit</option>';
    echo '<option value="draft"' . selected($status, 'draft', false) . '>Draf</option>';
    echo '</select></td></tr>';
    echo '</tbody></table>';
    submit_button($post ? 'Simpan Perubahan' : 'Simpan Data');
    echo ' <a class="button button-secondary" href="' . esc_url(fh_content_admin_url($post_type)) . '">Batal</a>';
    echo '</form>';
}

function fh_render_content_image_field($image_id, $description = '') {
    if (!current_user_can('upload_files')) {
        return;
    }
    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
    echo '<tr><th scope="row">Foto</th><td><div class="fh-media-field">';
    echo '<input type="hidden" name="fh_featured_image_id" value="' . esc_attr($image_id) . '">';
    echo '<img class="fh-media-preview" src="' . esc_url($image_url) . '" alt=""' . ($image_url ? '' : ' hidden') . '>';
    echo '<div><button type="button" class="button fh-select-media">Pilih / Unggah Foto</button> ';
    echo '<button type="button" class="button-link-delete fh-remove-media"' . ($image_url ? '' : ' hidden') . '>Hapus Foto</button></div>';
    if ($description !== '') {
        echo '<p class="description">' . esc_html($description) . '</p>';
    }
    echo '</div></td></tr>';
}

function fh_render_content_list($post_type, $label) {
    $orderby = ($post_type === 'testimoni') ? array('date' => 'DESC') : array('menu_order' => 'ASC', 'date' => 'DESC');
    $query_args = array(
        'post_type' => $post_type,
        'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
        'posts_per_page' => 100,
        'orderby' => $orderby,
    );
    if (function_exists('pll_languages_list')) {
        $query_args['lang'] = '';
    }
    $items = get_posts($query_args);
    echo '<p><a class="page-title-action" href="' . esc_url(fh_content_admin_url($post_type, 'add')) . '">Tambah ' . esc_html($label) . '</a></p>';
    if ($post_type === 'testimoni') {
        echo '<table class="widefat striped fh-content-list"><thead><tr><th>No</th><th>Nama / Keterangan</th><th>Status</th><th>Bahasa</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>';
    } else {
        echo '<table class="widefat striped fh-content-list"><thead><tr><th>No</th><th>Nama / Keterangan</th><th>Status</th><th>Bahasa</th><th>Urutan</th><th>Aksi</th></tr></thead><tbody>';
    }
    if (!$items) {
        echo '<tr><td colspan="6">Belum ada data. Pilih Tambah ' . esc_html($label) . ' untuk mulai mengisi.</td></tr>';
    } else {
        $counter = 1;
        foreach ($items as $item) {
            $summary = '';
            if ($post_type === 'layanan') {
                $summary = get_post_meta($item->ID, '_fh_summary', true);
                if ($summary === '') {
                    $summary = $item->post_excerpt;
                }
                if ($summary === '') {
                    $summary = $item->post_content;
                }
            } elseif ($post_type === 'advokat' || $post_type === 'testimoni') {
                $summary = get_post_meta($item->ID, '_fh_subtitle', true);
                if ($post_type === 'testimoni') {
                    $summary = trim($summary . ' — ' . wp_strip_all_tags($item->post_content), ' —');
                }
            } else {
                $summary = get_post_meta($item->ID, '_fh_caption', true);
                if ($summary === '') {
                    $summary = $item->post_excerpt;
                }
            }
            $language = function_exists('pll_get_post_language') ? pll_get_post_language($item->ID, 'name') : '—';
            $status_label = $item->post_status === 'publish' ? 'Terbit' : 'Draf';
            $date_label = date_i18n('d M Y H:i', strtotime($item->post_date));
            echo '<tr><td>' . esc_html($counter) . '</td>';
            echo '<td><strong>' . esc_html($item->post_title) . '</strong>';
            if ($summary !== '') {
                echo '<br><span class="description">' . esc_html(wp_trim_words(wp_strip_all_tags($summary), 18)) . '</span>';
            }
            echo '</td><td>' . esc_html($status_label) . '</td><td>' . esc_html($language) . '</td>';
            if ($post_type === 'testimoni') {
                echo '<td>' . esc_html($date_label) . '</td>';
            } else {
                echo '<td>' . esc_html($item->menu_order) . '</td>';
            }
            echo '<td>';
            $counter++;
            echo '<a class="button button-small" href="' . esc_url(fh_content_admin_url($post_type, 'edit', $item->ID)) . '">Edit</a> ';
            if (current_user_can('delete_post', $item->ID)) {
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="fh-inline-form" onsubmit="return confirm(\'Pindahkan data ini ke Sampah?\')">';
                echo '<input type="hidden" name="action" value="fh_trash_content"><input type="hidden" name="fh_post_type" value="' . esc_attr($post_type) . '"><input type="hidden" name="fh_post_id" value="' . esc_attr($item->ID) . '">';
                wp_nonce_field('fh_trash_content_' . $item->ID);
                echo '<button class="button button-small" type="submit">Hapus</button></form>';
            }
            echo '</td></tr>';
        }
    }
    echo '</tbody></table>';
    if (count($items) >= 100) {
        echo '<p class="description">Menampilkan 100 data terbaru. Hubungi pengelola untuk daftar arsip lebih besar.</p>';
    }
}

function fh_save_content_form() {
    $post_type = isset($_POST['fh_post_type']) ? sanitize_key(wp_unslash($_POST['fh_post_type'])) : '';
    $types = fh_content_admin_types();
    if (!isset($types[$post_type])) {
        wp_die('Jenis konten tidak valid.');
    }
    check_admin_referer('fh_save_content_' . $post_type);

    $post_id = isset($_POST['fh_post_id']) ? absint($_POST['fh_post_id']) : 0;
    $post_type_object = get_post_type_object($post_type);
    if ($post_id) {
        $existing = get_post($post_id);
        if (!$existing || $existing->post_type !== $post_type || !current_user_can('edit_post', $post_id)) {
            wp_die('Data tidak dapat diedit.');
        }
    } elseif (!current_user_can($post_type_object->cap->create_posts)) {
        wp_die('Anda tidak memiliki izin untuk menambah data ini.');
    }

    $title = isset($_POST['fh_title']) ? sanitize_text_field(wp_unslash($_POST['fh_title'])) : '';
    if ($title === '') {
        wp_die('Nama atau judul wajib diisi.');
    }
    $status = isset($_POST['fh_status']) ? sanitize_key(wp_unslash($_POST['fh_status'])) : '';
    if (!in_array($status, array('draft', 'publish'), true)) {
        wp_die('Status konten tidak valid.');
    }
    $content = '';
    $excerpt = '';
    if ($post_type === 'layanan' || $post_type === 'advokat') {
        $content = isset($_POST['fh_description']) ? wp_kses_post(wp_unslash($_POST['fh_description'])) : '';
    } elseif ($post_type === 'testimoni') {
        $content = isset($_POST['fh_quote']) ? sanitize_textarea_field(wp_unslash($_POST['fh_quote'])) : '';
    } elseif ($post_type === 'dokumentasi' && $post_id) {
        $content = get_post_field('post_content', $post_id);
    }
    if ($post_type === 'layanan') {
        $excerpt = isset($_POST['fh_summary']) ? sanitize_textarea_field(wp_unslash($_POST['fh_summary'])) : '';
    } elseif ($post_type === 'dokumentasi') {
        $excerpt = isset($_POST['fh_caption']) ? sanitize_textarea_field(wp_unslash($_POST['fh_caption'])) : '';
    }
    $image_id = 0;
    if (isset($_POST['fh_featured_image_id']) && current_user_can('upload_files')) {
        $image_id = absint($_POST['fh_featured_image_id']);
        if ($image_id && (get_post_type($image_id) !== 'attachment' || !wp_attachment_is_image($image_id) || !current_user_can('edit_post', $image_id))) {
            wp_die('Foto yang dipilih tidak valid atau Anda tidak memiliki izin untuk menggunakannya.');
        }
    }

    $data = array(
        'post_type' => $post_type,
        'post_status' => $status,
        'post_title' => $title,
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'menu_order' => isset($_POST['fh_order']) ? absint($_POST['fh_order']) : 0,
    );
    if ($post_id) {
        $data['ID'] = $post_id;
    }
    $saved_id = wp_insert_post($data, true);
    if (is_wp_error($saved_id)) {
        wp_die(esc_html($saved_id->get_error_message()));
    }

    if ($post_type === 'layanan') {
        update_post_meta($saved_id, '_fh_summary', $excerpt);
    } elseif ($post_type === 'advokat' || $post_type === 'testimoni') {
        $subtitle = isset($_POST['fh_subtitle']) ? sanitize_text_field(wp_unslash($_POST['fh_subtitle'])) : '';
        update_post_meta($saved_id, '_fh_subtitle', $subtitle);
    } elseif ($post_type === 'dokumentasi') {
        update_post_meta($saved_id, '_fh_caption', $excerpt);
    }

    if (isset($_POST['fh_featured_image_id']) && current_user_can('upload_files')) {
        if ($image_id) {
            set_post_thumbnail($saved_id, $image_id);
        } else {
            delete_post_thumbnail($saved_id);
        }
    }

    if (function_exists('pll_set_post_language') && isset($_POST['fh_language'])) {
        $language = sanitize_key(wp_unslash($_POST['fh_language']));
        $languages = function_exists('pll_languages_list') ? pll_languages_list(array('fields' => 'slug')) : array();
        if (in_array($language, $languages, true)) {
            pll_set_post_language($saved_id, $language);
        }
    }

    wp_safe_redirect(add_query_arg('updated', '1', fh_content_admin_url($post_type)));
    exit;
}
add_action('admin_post_fh_save_content', 'fh_save_content_form');

function fh_trash_content_form() {
    $post_type = isset($_POST['fh_post_type']) ? sanitize_key(wp_unslash($_POST['fh_post_type'])) : '';
    $post_id = isset($_POST['fh_post_id']) ? absint($_POST['fh_post_id']) : 0;
    if (!isset(fh_content_admin_types()[$post_type]) || !$post_id) {
        wp_die('Data yang diminta tidak valid.');
    }
    check_admin_referer('fh_trash_content_' . $post_id);
    $post = get_post($post_id);
    if (!$post || $post->post_type !== $post_type || !current_user_can('delete_post', $post_id)) {
        wp_die('Data tidak dapat dihapus.');
    }
    if (!wp_trash_post($post_id)) {
        wp_die('Data gagal dipindahkan ke Sampah.');
    }
    wp_safe_redirect(add_query_arg('trashed', '1', fh_content_admin_url($post_type)));
    exit;
}
add_action('admin_post_fh_trash_content', 'fh_trash_content_form');

// Kalau gambar disisipkan di konten tapi Featured Image belum diset, ambil otomatis.
function fh_dokumentasi_auto_featured($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    if (has_post_thumbnail($post_id)) return;
    $content = get_post_field('post_content', $post_id);
    if (!$content || !preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m)) return;
    $attachment_id = attachment_url_to_postid($m[1]);
    if ($attachment_id) set_post_thumbnail($post_id, $attachment_id);
}
add_action('save_post_dokumentasi','fh_dokumentasi_auto_featured');

function fh_customize($wp_customize) {
    $wp_customize->add_section('fh_firm',array('title'=>__('Identitas Kantor Hukum','firma-hukum'),'priority'=>30,'description'=>__('Nama yang tampil di website diatur melalui Pengaturan → Umum → Judul Situs. Bagian ini mengatur slogan dan teks halaman depan.','firma-hukum')));
    $fields = array(
        'fh_tagline'=>array('Slogan','Pendamping Hukum Tepercaya'),
        'fh_hero_title'=>array('Judul utama halaman depan','Pendamping Hukum Tepercaya untuk Masa Depan Anda'),
        'fh_hero_text'=>array('Deskripsi halaman depan','Kami membantu individu dan perusahaan mengambil langkah hukum dengan percaya diri.'),
        'fh_cta'=>array('Teks tombol konsultasi','Konsultasi via WhatsApp'),
    );
    foreach($fields as $id=>$info){
        $wp_customize->add_setting($id,array('default'=>$info[1],'sanitize_callback'=>'sanitize_text_field'));
        $wp_customize->add_control($id,array('label'=>__($info[0],'firma-hukum'),'section'=>'fh_firm','type'=>'text'));
    }
    $wp_customize->add_setting('fh_primary_color',array('default'=>'#10243b','sanitize_callback'=>'sanitize_hex_color'));
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize,'fh_primary_color',array('label'=>__('Warna utama','firma-hukum'),'section'=>'fh_firm')));

}
add_action('customize_register','fh_customize');

function fh_home_copy_fields() {
    $fields = array(
        'Identitas & Hero' => array(
            'fh_tagline' => array('label' => 'Slogan', 'default' => 'Pendamping Hukum Tepercaya', 'type' => 'text'),
            'fh_home_hero_eyebrow' => array('label' => 'Keterangan kecil di atas judul', 'default' => 'Layanan Hukum | Advokat & Konsultan', 'type' => 'text', 'copy' => 'Layanan Hukum | Advokat & Konsultan'),
            'fh_hero_title' => array('label' => 'Judul utama', 'default' => 'Pendamping Hukum Tepercaya untuk Masa Depan Anda', 'type' => 'text'),
            'fh_hero_text' => array('label' => 'Deskripsi utama', 'default' => 'Kami membantu individu dan perusahaan mengambil langkah hukum dengan percaya diri.', 'type' => 'textarea'),
            'fh_cta' => array('label' => 'Teks tombol konsultasi', 'default' => 'Konsultasi via WhatsApp', 'type' => 'text'),
            'fh_home_services_button' => array('label' => 'Teks tombol Lihat Layanan', 'default' => 'Lihat Layanan', 'type' => 'text', 'copy' => 'Lihat Layanan'),
        ),
        'Bagian Layanan' => array(
            'fh_home_services_eyebrow' => array('label' => 'Label bagian', 'default' => 'Keahlian Kami', 'type' => 'text', 'copy' => 'Keahlian Kami'),
            'fh_home_services_title' => array('label' => 'Judul bagian', 'default' => 'Layanan hukum yang menjawab kebutuhan Anda', 'type' => 'text', 'copy' => 'Layanan hukum yang menjawab kebutuhan Anda'),
            'fh_home_services_intro' => array('label' => 'Deskripsi bagian', 'default' => 'Solusi yang terukur, komunikasi yang jelas, dan pendampingan pada setiap tahap.', 'type' => 'textarea', 'copy' => 'Solusi yang terukur, komunikasi yang jelas, dan pendampingan pada setiap tahap.'),
            'fh_home_service_card_link' => array('label' => 'Teks tautan kartu layanan', 'default' => 'Pelajari layanan', 'type' => 'text', 'copy' => 'Pelajari layanan'),
        ),
        'Bagian Tim Kami' => array(
            'fh_home_team_eyebrow' => array('label' => 'Label bagian', 'default' => 'Tim Kami', 'type' => 'text', 'copy' => 'Tim Kami'),
            'fh_home_team_title' => array('label' => 'Judul bagian', 'default' => 'Advokat yang siap mendampingi', 'type' => 'text', 'copy' => 'Advokat yang siap mendampingi'),
            'fh_home_team_intro' => array('label' => 'Deskripsi bagian', 'default' => 'Berpengalaman dan berkomitmen menjaga kepentingan klien.', 'type' => 'textarea', 'copy' => 'Berpengalaman dan berkomitmen menjaga kepentingan klien.'),
            'fh_home_team_empty_title' => array('label' => 'Judul jika belum ada profil', 'default' => 'Profil Advokat', 'type' => 'text', 'copy' => 'Profil Advokat'),
            'fh_home_team_empty_text' => array('label' => 'Pesan jika belum ada profil', 'default' => 'Tambahkan tim melalui menu Advokat di admin.', 'type' => 'textarea', 'copy' => 'Tambahkan tim melalui menu Advokat di admin.'),
        ),
        'Bagian Dokumentasi' => array(
            'fh_home_docs_eyebrow' => array('label' => 'Label bagian', 'default' => 'Dokumentasi', 'type' => 'text', 'copy' => 'Dokumentasi'),
            'fh_home_docs_title' => array('label' => 'Judul bagian', 'default' => 'Dokumentasi Kegiatan', 'type' => 'text', 'copy' => 'Dokumentasi Kegiatan'),
            'fh_home_docs_intro' => array('label' => 'Deskripsi bagian', 'default' => 'Momen kegiatan dan edukasi hukum dari tim kami.', 'type' => 'textarea', 'copy' => 'Momen kegiatan dan edukasi hukum dari tim kami.'),
            'fh_home_docs_empty' => array('label' => 'Pesan jika belum ada foto', 'default' => 'Foto dokumentasi akan ditampilkan di sini.', 'type' => 'textarea', 'copy' => 'Foto dokumentasi akan ditampilkan di sini.'),
        ),
        'Bagian Testimoni' => array(
            'fh_home_testimonials_eyebrow' => array('label' => 'Label bagian', 'default' => 'Dipercaya Klien', 'type' => 'text', 'copy' => 'Dipercaya Klien'),
            'fh_home_testimonials_title' => array('label' => 'Judul bagian', 'default' => 'Hubungan yang dibangun dengan kepercayaan', 'type' => 'text', 'copy' => 'Hubungan yang dibangun dengan kepercayaan'),
        ),
        'Bagian Artikel' => array(
            'fh_home_articles_eyebrow' => array('label' => 'Label bagian', 'default' => 'Wawasan Hukum', 'type' => 'text', 'copy' => 'Wawasan Hukum'),
            'fh_home_articles_title' => array('label' => 'Judul bagian', 'default' => 'Artikel Terbaru', 'type' => 'text', 'copy' => 'Artikel Terbaru'),
            'fh_home_articles_intro' => array('label' => 'Deskripsi bagian', 'default' => 'Informasi hukum terkini dan panduan praktis untuk membantu Anda memahami hak serta kewajiban.', 'type' => 'textarea', 'copy' => 'Informasi hukum terkini dan panduan praktis untuk membantu Anda memahami hak serta kewajiban.'),
            'fh_home_article_read_more' => array('label' => 'Teks tautan baca artikel', 'default' => 'Baca selengkapnya', 'type' => 'text', 'copy' => 'Baca selengkapnya'),
            'fh_home_articles_empty_title' => array('label' => 'Judul jika belum ada artikel', 'default' => 'Belum ada artikel', 'type' => 'text', 'copy' => 'Belum ada artikel'),
            'fh_home_articles_empty_text' => array('label' => 'Pesan jika belum ada artikel', 'default' => 'Tambahkan artikel melalui menu Pos di dashboard admin WordPress.', 'type' => 'textarea', 'copy' => 'Tambahkan artikel melalui menu Pos di dashboard admin WordPress.'),
            'fh_home_articles_button' => array('label' => 'Teks tombol semua artikel', 'default' => 'Lihat Semua Artikel', 'type' => 'text', 'copy' => 'Lihat Semua Artikel'),
        ),
        'Ajakan Konsultasi' => array(
            'fh_home_cta_eyebrow' => array('label' => 'Label bagian', 'default' => 'Mulai Percakapan', 'type' => 'text', 'copy' => 'Mulai Percakapan'),
            'fh_home_cta_title' => array('label' => 'Judul ajakan', 'default' => 'Ada persoalan hukum yang perlu dibahas?', 'type' => 'text', 'copy' => 'Ada persoalan hukum yang perlu dibahas?'),
            'fh_home_cta_button' => array('label' => 'Teks tombol', 'default' => 'Hubungi Kantor Kami', 'type' => 'text', 'copy' => 'Hubungi Kantor Kami'),
        ),
    );
    $english_defaults = array(
        'fh_tagline' => 'Trusted Legal Counsel',
        'fh_home_hero_eyebrow' => 'Legal Services | Attorneys & Counsel',
        'fh_hero_title' => 'Trusted Legal Counsel for Your Future',
        'fh_hero_text' => 'We help individuals and businesses move forward with confidence.',
        'fh_cta' => 'Consult via WhatsApp',
        'fh_home_services_button' => 'View Services',
        'fh_home_services_eyebrow' => 'Our Expertise',
        'fh_home_services_title' => 'Legal services for your needs',
        'fh_home_services_intro' => 'Practical solutions, clear communication, and guidance at every step.',
        'fh_home_service_card_link' => 'Learn about this service',
        'fh_home_team_eyebrow' => 'Our Team',
        'fh_home_team_title' => 'Attorneys ready to support you',
        'fh_home_team_intro' => 'Experienced and committed to protecting our clients\' interests.',
        'fh_home_team_empty_title' => 'Attorney profile',
        'fh_home_team_empty_text' => 'Add attorneys from the Attorneys menu in the dashboard.',
        'fh_home_docs_eyebrow' => 'Documentation',
        'fh_home_docs_title' => 'Our Activities',
        'fh_home_docs_intro' => 'Highlights from our legal education and community activities.',
        'fh_home_docs_empty' => 'Documentation photos will appear here.',
        'fh_home_testimonials_eyebrow' => 'Client Trust',
        'fh_home_testimonials_title' => 'Relationships built on trust',
        'fh_home_articles_eyebrow' => 'Legal Insights',
        'fh_home_articles_title' => 'Latest Articles',
        'fh_home_articles_intro' => 'Legal updates and practical guidance to help you understand your rights and obligations.',
        'fh_home_article_read_more' => 'Read more',
        'fh_home_articles_empty_title' => 'No articles yet',
        'fh_home_articles_empty_text' => 'Add articles from Posts in the WordPress dashboard.',
        'fh_home_articles_button' => 'View All Articles',
        'fh_home_cta_eyebrow' => 'Start a Conversation',
        'fh_home_cta_title' => 'Have a legal matter to discuss?',
        'fh_home_cta_button' => 'Contact Our Office',
    );
    foreach ($fields as &$section_fields) {
        foreach ($section_fields as $field_id => &$field) {
            $field['english_default'] = isset($english_defaults[$field_id])
                ? $english_defaults[$field_id]
                : $field['default'];
        }
        unset($field);
    }
    unset($section_fields);
    return $fields;
}

function fh_home_copy_value($field_id, $default = '') {
    $id_value = fh_get($field_id, $default);
    if (!function_exists('pll_current_language') || pll_current_language('slug') !== 'en') {
        return $id_value;
    }
    foreach (fh_home_copy_fields() as $fields) {
        if (isset($fields[$field_id])) {
            return get_theme_mod($field_id . '_en', $fields[$field_id]['english_default']);
        }
    }
    return $id_value;
}

function fh_about_home_fields() {
    return array(
        'fh_home_about_eyebrow' => array('label' => 'Label bagian', 'default' => 'Tentang Kami', 'type' => 'text', 'copy' => 'Tentang Kami'),
        'fh_home_about_title' => array('label' => 'Judul bagian', 'default' => 'Nasihat hukum yang jernih. Pendampingan yang teguh.', 'type' => 'text', 'copy' => 'Nasihat hukum yang jernih. Pendampingan yang teguh.'),
        'fh_home_about_stat_1_value' => array('label' => 'Nilai 1', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_1_label' => array('label' => 'Keterangan 1', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_2_value' => array('label' => 'Nilai 2', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_2_label' => array('label' => 'Keterangan 2', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_3_value' => array('label' => 'Nilai 3', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_3_label' => array('label' => 'Keterangan 3', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_4_value' => array('label' => 'Nilai 4', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_stat_4_label' => array('label' => 'Keterangan 4', 'default' => '', 'type' => 'text', 'required' => false),
        'fh_home_about_link' => array('label' => 'Teks tautan Tentang Kami', 'default' => 'Kenali kami', 'type' => 'text', 'copy' => 'Kenali kami'),
    );
}

function fh_render_home_admin_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Anda tidak memiliki izin untuk mengelola konten ini.');
    }

    ?>
    <div class="wrap fh-content-admin">
      <h1>Beranda</h1>
      <p>Ubah judul, deskripsi, label, tombol, dan statistik yang tampil di halaman depan. Layanan, tim, testimoni, dokumentasi, dan artikel dikelola dari menu masing-masing.</p>
      <?php if (isset($_GET['updated'])) : ?>
        <div class="notice notice-success is-dismissible"><p>Tulisan Beranda berhasil disimpan.</p></div>
      <?php endif; ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="fh-content-form fh-content-form-home">
        <input type="hidden" name="action" value="fh_save_home_copy">
        <?php wp_nonce_field('fh_save_home_copy'); ?>
        <?php foreach (fh_home_copy_fields() as $section => $fields) : ?>
          <h2><?php echo esc_html($section); ?></h2>
          <table class="form-table fh-home-bilingual-table" role="presentation">
            <thead><tr><th scope="col"></th><th scope="col">Bahasa Indonesia</th><th scope="col">English</th></tr></thead>
            <tbody>
            <?php foreach ($fields as $field_id => $field) :
                $value = fh_get($field_id, $field['default']);
                $english_field_id = $field_id . '_en';
                $english_value = get_theme_mod($english_field_id, $field['english_default']);
            ?>
              <tr>
                <th scope="row"><label for="<?php echo esc_attr($field_id); ?>"><?php echo esc_html($field['label']); ?></label></th>
                <td>
                  <label class="fh-home-language-label" for="<?php echo esc_attr($field_id); ?>">Bahasa Indonesia</label>
                  <?php if ($field['type'] === 'textarea') : ?>
                    <textarea class="large-text" required rows="3" id="<?php echo esc_attr($field_id); ?>" name="<?php echo esc_attr($field_id); ?>"><?php echo esc_textarea($value); ?></textarea>
                  <?php else : ?>
                    <input class="large-text" required type="text" id="<?php echo esc_attr($field_id); ?>" name="<?php echo esc_attr($field_id); ?>" value="<?php echo esc_attr($value); ?>">
                  <?php endif; ?>
                </td>
                <td>
                  <label class="fh-home-language-label" for="<?php echo esc_attr($english_field_id); ?>">English</label>
                  <label class="screen-reader-text" for="<?php echo esc_attr($english_field_id); ?>"><?php echo esc_html($field['label'] . ' (English)'); ?></label>
                  <?php if ($field['type'] === 'textarea') : ?>
                    <textarea class="large-text" required rows="3" id="<?php echo esc_attr($english_field_id); ?>" name="<?php echo esc_attr($english_field_id); ?>"><?php echo esc_textarea($english_value); ?></textarea>
                  <?php else : ?>
                    <input class="large-text" required type="text" id="<?php echo esc_attr($english_field_id); ?>" name="<?php echo esc_attr($english_field_id); ?>" value="<?php echo esc_attr($english_value); ?>">
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody></table>
        <?php endforeach; ?>
        <?php submit_button('Simpan Perubahan'); ?>
      </form>
    </div>
    <?php
}

function fh_save_home_copy_form() {
    if (!current_user_can('manage_options')) {
        wp_die('Anda tidak memiliki izin untuk mengelola konten ini.');
    }
    check_admin_referer('fh_save_home_copy');

    $values = array();
    foreach (fh_home_copy_fields() as $fields) {
        foreach ($fields as $field_id => $field) {
            foreach (array($field_id, $field_id . '_en') as $input_id) {
                if (!isset($_POST[$input_id])) {
                    wp_die('Formulir konten Beranda tidak lengkap. Muat ulang halaman, lalu coba lagi.');
                }
                $raw_value = wp_unslash($_POST[$input_id]);
                $value = $field['type'] === 'textarea' ? sanitize_textarea_field($raw_value) : sanitize_text_field($raw_value);
                if (trim($value) === '') {
                    $language_label = substr($input_id, -3) === '_en' ? ' (English)' : '';
                    wp_die(esc_html($field['label'] . $language_label . ' wajib diisi.'));
                }
                $values[$input_id] = $value;
            }
        }
    }

    foreach ($values as $field_id => $value) {
        set_theme_mod($field_id, $value);
    }

    wp_safe_redirect(add_query_arg('updated', '1', admin_url('admin.php?page=fh-home-content')));
    exit;
}
add_action('admin_post_fh_save_home_copy', 'fh_save_home_copy_form');

function fh_render_about_admin_page() {
    if (!current_user_can('manage_options')) {
        wp_die('Anda tidak memiliki izin untuk mengelola konten ini.');
    }

    $about_page = get_page_by_path('tentang-kami', OBJECT, 'page');
    if ($about_page && !current_user_can('edit_post', $about_page->ID)) {
        wp_die('Anda tidak memiliki izin untuk mengedit halaman Tentang Kami.');
    }
    ?>
    <div class="wrap fh-content-admin">
      <h1>Tentang Kami</h1>
      <p>Kelola isi halaman Tentang Kami serta foto yang digunakan pada bagian Tentang Kami di Beranda.</p>
      <?php if (isset($_GET['updated'])) : ?>
        <div class="notice notice-success is-dismissible"><p>Halaman Tentang Kami berhasil disimpan.</p></div>
      <?php endif; ?>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="fh-content-form fh-content-form-about">
        <input type="hidden" name="action" value="fh_save_about_page">
        <?php wp_nonce_field('fh_save_about_page'); ?>
      <h2>Bagian Tentang Kami di Beranda</h2>
      <p>Atur judul, nilai, keterangan, dan tautan bagian ini dari sini. Isi paragraf halaman Tentang Kami tidak ditampilkan sebagai ringkasan di Beranda.</p>
      <table class="form-table" role="presentation"><tbody>
        <?php foreach (fh_about_home_fields() as $field_id => $field) : ?>
          <tr>
            <th scope="row"><label for="<?php echo esc_attr($field_id); ?>"><?php echo esc_html($field['label']); ?></label></th>
            <td><input class="large-text" <?php echo !isset($field['required']) || $field['required'] ? 'required' : ''; ?> type="text" id="<?php echo esc_attr($field_id); ?>" name="<?php echo esc_attr($field_id); ?>" value="<?php echo esc_attr(fh_get($field_id, $field['default'])); ?>"></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table>
      <h2>Isi Halaman Tentang Kami</h2>
        <p><label for="fh_about_page_title"><strong>Judul halaman</strong></label><br>
          <input class="large-text" required type="text" id="fh_about_page_title" name="fh_about_page_title" value="<?php echo esc_attr($about_page ? $about_page->post_title : ''); ?>"></p>
        <?php
        wp_editor($about_page ? do_blocks($about_page->post_content) : '', 'fh_about_page_content', array(
            'textarea_name' => 'fh_about_page_content',
            'textarea_rows' => 14,
            'media_buttons' => false,
        ));
        fh_render_content_image_field($about_page ? get_post_thumbnail_id($about_page->ID) : 0, 'Foto ini tampil di samping bagian Tentang Kami pada Beranda.');
        ?>
        <?php submit_button('Simpan Perubahan'); ?>
      </form>
    </div>
    <?php
}

function fh_save_about_page_form() {
    if (!current_user_can('manage_options')) {
        wp_die('Anda tidak memiliki izin untuk mengelola konten ini.');
    }
    check_admin_referer('fh_save_about_page');

    $about_page = get_page_by_path('tentang-kami', OBJECT, 'page');
    if ($about_page && !current_user_can('edit_post', $about_page->ID)) {
        wp_die('Anda tidak memiliki izin untuk mengedit halaman Tentang Kami.');
    }
    $page_title = isset($_POST['fh_about_page_title']) ? sanitize_text_field(wp_unslash($_POST['fh_about_page_title'])) : '';
    $page_content = isset($_POST['fh_about_page_content']) ? wp_kses_post(wp_unslash($_POST['fh_about_page_content'])) : '';
    if ($page_title === '' || trim(wp_strip_all_tags($page_content)) === '') {
        wp_die('Judul dan isi halaman Tentang Kami wajib diisi.');
    }
    $about_home_values = array();
    foreach (fh_about_home_fields() as $field_id => $field) {
        if (!isset($_POST[$field_id])) {
            wp_die('Formulir bagian Tentang Kami tidak lengkap. Muat ulang halaman, lalu coba lagi.');
        }
        $value = sanitize_text_field(wp_unslash($_POST[$field_id]));
        if ((!isset($field['required']) || $field['required']) && trim($value) === '') {
            wp_die(esc_html($field['label'] . ' wajib diisi.'));
        }
        $about_home_values[$field_id] = $value;
    }

    $image_id = 0;
    if (isset($_POST['fh_featured_image_id']) && current_user_can('upload_files')) {
        $image_id = absint($_POST['fh_featured_image_id']);
        if ($image_id && (get_post_type($image_id) !== 'attachment' || !wp_attachment_is_image($image_id) || !current_user_can('edit_post', $image_id))) {
            wp_die('Foto yang dipilih tidak valid atau Anda tidak memiliki izin untuk menggunakannya.');
        }
    }

    $about_page_data = array(
        'post_title' => $page_title,
        'post_content' => $page_content,
        'post_type' => 'page',
    );
    if ($about_page) {
        $about_page_data['ID'] = $about_page->ID;
    } else {
        $about_page_data['post_name'] = 'tentang-kami';
        $about_page_data['post_status'] = 'publish';
    }
    $updated_page = $about_page
        ? wp_update_post($about_page_data, true)
        : wp_insert_post($about_page_data, true);
    if (is_wp_error($updated_page)) {
        wp_die(esc_html($updated_page->get_error_message()));
    }
    $about_page_id = $about_page ? $about_page->ID : (int) $updated_page;
    if (isset($_POST['fh_featured_image_id']) && current_user_can('upload_files')) {
        if ($image_id) {
            set_post_thumbnail($about_page_id, $image_id);
        } else {
            delete_post_thumbnail($about_page_id);
        }
    }

    foreach ($about_home_values as $field_id => $value) {
        set_theme_mod($field_id, $value);
    }
    wp_safe_redirect(add_query_arg('updated', '1', admin_url('admin.php?page=fh-about-page')));
    exit;
}
add_action('admin_post_fh_save_about_page', 'fh_save_about_page_form');

function fh_get($key,$default='') { return get_theme_mod($key,$default); }
function fh_about_page_for_current_language() {
    $about_page = get_page_by_path('tentang-kami', OBJECT, 'page');
    if ($about_page && function_exists('pll_get_post') && function_exists('pll_current_language')) {
        $language = pll_current_language('slug');
        $translated_id = $language ? pll_get_post($about_page->ID, $language) : 0;
        if ($translated_id) {
            $about_page = get_post($translated_id);
        }
    }
    return $about_page;
}

function fh_custom_content_excerpt($excerpt, $post) {
    if (!($post instanceof WP_Post)) {
        return $excerpt;
    }
    if ($post->post_type === 'layanan') {
        $summary = get_post_meta($post->ID, '_fh_summary', true);
        return $summary !== '' ? $summary : $excerpt;
    }
    if ($post->post_type === 'dokumentasi') {
        $caption = get_post_meta($post->ID, '_fh_caption', true);
        return $caption !== '' ? $caption : $excerpt;
    }
    return $excerpt;
}
add_filter('get_the_excerpt', 'fh_custom_content_excerpt', 10, 2);
function fh_testimonial_order($query) {
    if (is_admin() || !($query instanceof WP_Query) || $query->get('post_type') !== 'testimoni') {
        return;
    }
    if (!$query->get('orderby')) {
        $query->set('orderby', array('menu_order' => 'ASC', 'date' => 'DESC'));
    }
}
add_action('pre_get_posts', 'fh_testimonial_order');

function fh_google_reviews_widget_shortcode() {
    $place_id = trim((string) fh_get('fh_google_place_id', ''));
    if ($place_id === '' || !shortcode_exists('grw')) {
        return '';
    }

    $feed_ids = get_posts(array(
        'post_type' => 'grw_feed',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ));
    foreach ($feed_ids as $feed_id) {
        $feed = get_post((int) $feed_id);
        $settings = $feed ? json_decode($feed->post_content) : null;
        if (!is_object($settings) || empty($settings->connections) || !is_array($settings->connections)) {
            continue;
        }
        foreach ($settings->connections as $connection) {
            if (is_object($connection) && isset($connection->id, $connection->platform) && $connection->platform === 'google' && (string) $connection->id === $place_id) {
                return '[grw id="' . absint($feed_id) . '"]';
            }
        }
    }
    return '';
}

// Shortcode untuk menampilkan testimoni manual (hanya yang status Terbit) - Carousel
function fh_manual_testimonials_shortcode($atts) {
    $atts = shortcode_atts(array(
        'limit' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
        'show_avatar' => 'true',
        'autoplay' => 'true',
        'autoplay_speed' => '5000',
    ), $atts, 'fh_manual_testimonials');

    $limit = ($atts['limit'] === '' || (int) $atts['limit'] < 0) ? -1 : absint($atts['limit']);

    $query = new WP_Query(array(
        'post_type' => 'testimoni',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => sanitize_key($atts['orderby']),
        'order' => sanitize_key($atts['order']),
        'no_found_rows' => true,
    ));

    if (!$query->have_posts()) {
        return '';
    }

    $unique_id = 'fh-testimonials-' . wp_rand(1000, 9999);
    $autoplay = $atts['autoplay'] === 'true' ? 'true' : 'false';
    $autoplay_speed = absint($atts['autoplay_speed']);

    // Add inline styles for manual testimonials carousel - Two Card Layout
    $output = '<style>
.fh-testimonials-carousel { position: relative; --fh-card-h: 320px; }
.fh-testimonials-viewport { overflow: hidden; }
.fh-testimonials-track { display: flex; align-items: stretch; transition: transform 0.5s ease; will-change: transform; }

/* Each testimoni = a pair of cards (quote + author) joined as one visual unit - FIXED HEIGHT */
.fh-testimonial-pair { display: flex; flex-direction: column; min-width: 0; flex: 0 0 calc((100% - 72px) / 4); max-width: calc((100% - 72px) / 4); box-sizing: border-box; margin-right: 24px; height: 310px; }
.fh-testimonial-pair:last-child { margin-right: 0; }

/* Quote Card - Card 1 (top) - FIXED HEIGHT 220px */
.fh-testi-quote-card { position: relative; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px 14px 0 0; border-bottom: none; padding: 16px; display: flex; flex-direction: column; justify-content: flex-start; height: 220px; box-shadow: 0 10px 26px #11243b0d; margin-bottom: 0; flex-shrink: 0; }
.fh-testi-quote-card::before,
.fh-testi-quote-card::after { display: none; }
.fh-testi-quote { position: relative; z-index: 1; font-family: Georgia, "Times New Roman", serif; font-size: 15px; line-height: 1.6; color: #1e293b; margin: 0; overflow-wrap: break-word; text-align: left; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 8; overflow: hidden; }

/* Author Card - Card 2 (bottom) - FIXED HEIGHT 90px */
.fh-testi-author-card { position: relative; background: #fff; border: 1px solid #e2e8f0; border-radius: 0 0 14px 14px; border-top: none; padding: 16px 24px; display: flex; align-items: center; gap: 14px; height: 90px; flex-shrink: 0; }
.fh-testi-avatar { width: 56px; height: 56px; min-width: 56px; border-radius: 50%; overflow: hidden; background: linear-gradient(135deg, #eef2f7, #dbe4ec); color: #10243b; display: flex; align-items: center; justify-content: center; font: 700 20px/1 Georgia, "Times New Roman", serif; flex-shrink: 0; }
.fh-testi-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
.fh-testi-meta { min-width: 0; flex: 1; text-align: left; }
.fh-testi-name { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; font-style: normal; font-weight: 700; color: #10243b; font-size: 16px; line-height: 1.3; }
.fh-testi-role { display: block; margin-top: 4px; color: #667586; font-size: 13px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* Unified shadow for the pair - remove double shadow */
.fh-testimonial-pair .fh-testi-quote-card { box-shadow: 0 10px 26px #11243b0d; }
.fh-testimonial-pair .fh-testi-author-card { box-shadow: none; }

.fh-testi-dots { display: flex; justify-content: center; gap: 8px; margin-top: 16px; }
.fh-testi-dots[hidden] { display: none; }
.fh-testi-dot { width: 8px; height: 8px; min-width: 8px; padding: 0; border: 0; border-radius: 999px; background: #cbd5e1; cursor: pointer; transition: width 0.2s ease, background-color 0.2s ease; }
.fh-testi-dot:hover { background: #94a3b8; }
.fh-testi-dot.is-active { width: 22px; background: #10243b; }
.fh-testi-dot:focus-visible { outline: 2px solid #10243b; outline-offset: 2px; }
.fh-testimonial-nav { position: absolute; top: calc(var(--fh-card-h) / 2); transform: translateY(-50%); width: 44px; height: 44px; border-radius: 50%; background: #fff; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.08); z-index: 10; transition: all 0.2s ease; }
.fh-testimonial-nav:hover { background: #f8fafc; border-color: #cbd5e1; box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
.fh-testimonial-nav:focus { outline: 2px solid #3b82f6; outline-offset: 2px; }
.fh-testimonial-nav.prev { left: 8px; }
.fh-testimonial-nav.next { right: 8px; }
.fh-testimonial-nav svg { width: 20px; height: 20px; color: #1e293b; }
.fh-testimonial-nav.disabled { opacity: 0.4; pointer-events: none; }

/* Responsive: pair widths */
@media (max-width: 1024px) {
    .fh-testimonial-pair { flex: 0 0 calc((100% - 48px) / 3); max-width: calc((100% - 48px) / 3); }
}
@media (max-width: 768px) {
    .fh-testimonial-pair { flex: 0 0 calc((100% - 24px) / 2); max-width: calc((100% - 24px) / 2); }
}
@media (max-width: 480px) {
    .fh-testimonial-pair { flex: 0 0 100%; max-width: 100%; margin-right: 0; }
    .fh-testimonial-nav.prev { left: 4px; }
    .fh-testimonial-nav.next { right: 4px; }
}
</style>';

    $output .= '<div class="fh-testimonials-carousel" data-autoplay="' . esc_attr($autoplay) . '" data-autoplay-speed="' . esc_attr($autoplay_speed) . '" id="' . esc_attr($unique_id) . '">';
    $output .= '<button class="fh-testimonial-nav prev" aria-label="Testimoni sebelumnya" type="button"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg></button>';
    $output .= '<button class="fh-testimonial-nav next" aria-label="Testimoni selanjutnya" type="button"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg></button>';
    $output .= '<div class="fh-testimonials-viewport">';
    $output .= '<div class="fh-testimonials-track">';

    while ($query->have_posts()) {
        $query->the_post();
        $subtitle = get_post_meta(get_the_ID(), '_fh_subtitle', true);
        $name = get_the_title();
        $quote = wp_strip_all_tags(get_the_content());
        $quote = trim($quote);
        $image_id = get_post_thumbnail_id();

        $name_parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (count($name_parts) >= 2) {
            $first_part = $name_parts[0];
            $last_part = end($name_parts);
            $first_letter = function_exists('mb_substr') ? mb_substr($first_part, 0, 1) : substr($first_part, 0, 1);
            $last_letter = function_exists('mb_substr') ? mb_substr($last_part, 0, 1) : substr($last_part, 0, 1);
            $initials = function_exists('mb_strtoupper') ? mb_strtoupper($first_letter . $last_letter) : strtoupper($first_letter . $last_letter);
        } elseif (count($name_parts) === 1) {
            $first_letter = function_exists('mb_substr') ? mb_substr($name_parts[0], 0, 1) : substr($name_parts[0], 0, 1);
            $initials = function_exists('mb_strtoupper') ? mb_strtoupper($first_letter) : strtoupper($first_letter);
        } else {
            $initials = '?';
        }

        $output .= '<div class="fh-testimonial-pair">';
        // Card 1: Quote
        $output .= '<div class="fh-testi-quote-card"><blockquote class="fh-testi-quote">"' . esc_html($quote) . ' "</blockquote></div>';
        // Card 2: Author
        $output .= '<div class="fh-testi-author-card">';
        $output .= '<div class="fh-testi-avatar">';
        if ($image_id) {
            $output .= wp_get_attachment_image($image_id, 'thumbnail', false, array('alt' => esc_attr($name), 'class' => 'fh-testi-avatar-img'));
        } else {
            $output .= '<span>' . esc_html($initials) . '</span>';
        }
        $output .= '</div>';
        $output .= '<div class="fh-testi-meta">';
        $output .= '<cite class="fh-testi-name">' . esc_html($name) . '</cite>';
        if ($subtitle !== '') {
            $output .= '<span class="fh-testi-role">' . esc_html($subtitle) . '</span>';
        }
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
    }

    $output .= '</div>';
    $output .= '</div>';
    $output .= '<div class="fh-testi-dots" data-testi-dots hidden></div>';
    $output .= '</div>';
    wp_reset_postdata();

    // Add inline script for carousel functionality
    $output .= '<script>
(function() {
    var carousel = document.getElementById("' . esc_js($unique_id) . '");
    if (!carousel) return;

    var track = carousel.querySelector(".fh-testimonials-track");
    var prevBtn = carousel.querySelector(".fh-testimonial-nav.prev");
    var nextBtn = carousel.querySelector(".fh-testimonial-nav.next");
    var dots = carousel.querySelector(".fh-testi-dots");
    var pairs = track.querySelectorAll(".fh-testimonial-pair");
    var pairCount = pairs.length;
    var cardsPerView = 4;
    var currentIndex = 0;
    var autoplay = carousel.dataset.autoplay === "true";
    var autoplaySpeed = parseInt(carousel.dataset.autoplaySpeed, 10) || 5000;
    var autoplayTimer = null;
    var isAnimating = false;

    updateCardsPerView();
    buildDots();

    if (pairCount <= cardsPerView) {
        prevBtn.style.display = "none";
        nextBtn.style.display = "none";
        return;
    }

    function getCardWidth() {
        var pair = pairs[0];
        if (!pair) return 0;
        var style = window.getComputedStyle(pair);
        var marginRight = parseFloat(style.marginRight) || 0;
        return pair.offsetWidth + marginRight;
    }

    function getMaxIndex() {
        return Math.max(0, pairCount - cardsPerView);
    }

    function updateButtons() {
        var maxIndex = getMaxIndex();
        prevBtn.classList.toggle("disabled", currentIndex <= 0);
        nextBtn.classList.toggle("disabled", currentIndex >= maxIndex);
    }

    function updateDots() {
        if (!dots) return;
        Array.prototype.forEach.call(dots.children, function (dot, index) {
            dot.classList.toggle("is-active", index === currentIndex);
        });
    }

    function buildDots() {
        if (!dots) return;
        dots.innerHTML = "";
        var maxIndex = getMaxIndex();
        if (maxIndex <= 0) {
            dots.hidden = true;
            return;
        }
        dots.hidden = false;
        for (var i = 0; i <= maxIndex; i++) {
            (function (page) {
                var dot = document.createElement("button");
                dot.type = "button";
                dot.className = "fh-testi-dot";
                dot.setAttribute("aria-label", "Lihat testimoni ke " + (page + 1));
                dot.addEventListener("click", function () {
                    stopAutoplay();
                    goToIndex(page);
                    startAutoplay();
                });
                dots.appendChild(dot);
            })(i);
        }
        updateDots();
    }

    function goToIndex(index) {
        var maxIndex = getMaxIndex();
        index = Math.max(0, Math.min(index, maxIndex));
        if (index === currentIndex) return;
        currentIndex = index;
        var cardWidth = getCardWidth();
        track.style.transform = "translateX(" + (-currentIndex * cardWidth) + "px)";
        updateButtons();
        updateDots();
    }

    function next() {
        goToIndex(currentIndex + 1);
    }

    function prev() {
        goToIndex(currentIndex - 1);
    }

    function startAutoplay() {
        if (!autoplay) return;
        stopAutoplay();
        autoplayTimer = setInterval(function() {
            var maxIndex = getMaxIndex();
            if (currentIndex >= maxIndex) {
                goToIndex(0);
            } else {
                next();
            }
        }, autoplaySpeed);
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    // Event listeners
    prevBtn.addEventListener("click", function() {
        stopAutoplay();
        prev();
        startAutoplay();
    });

    nextBtn.addEventListener("click", function() {
        stopAutoplay();
        next();
        startAutoplay();
    });

    // Pause on hover
    carousel.addEventListener("mouseenter", stopAutoplay);
    carousel.addEventListener("mouseleave", startAutoplay);

    // Touch/swipe support
    var touchStartX = 0;
    var touchEndX = 0;
    track.addEventListener("touchstart", function(e) {
        touchStartX = e.changedTouches[0].screenX;
        stopAutoplay();
    }, { passive: true });
    track.addEventListener("touchend", function(e) {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
        startAutoplay();
    }, { passive: true });

    function handleSwipe() {
        var diff = touchStartX - touchEndX;
        if (Math.abs(diff) > 50) {
            if (diff > 0) {
                next();
            } else {
                prev();
            }
        }
    }

    // Responsive: recalculate cardsPerView on resize
    var resizeTimer;
    window.addEventListener("resize", function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            updateCardsPerView();
            buildDots();
            if (getMaxIndex() <= 0) {
                prevBtn.style.display = "none";
                nextBtn.style.display = "none";
            } else {
                prevBtn.style.display = "";
                nextBtn.style.display = "";
            }
            goToIndex(currentIndex); // Reposition
        }, 100);
    });

    function updateCardsPerView() {
        var width = carousel.offsetWidth;
        if (width <= 480) {
            cardsPerView = 1;
        } else if (width <= 768) {
            cardsPerView = 2;
        } else if (width <= 1024) {
            cardsPerView = 3;
        } else {
            cardsPerView = 4;
        }
    }

    // Initialize
    updateCardsPerView();
    updateButtons();
    startAutoplay();
})();
</script>';

    return $output;
}
add_shortcode('fh_manual_testimonials', 'fh_manual_testimonials_shortcode');

function fh_render_google_reviews_admin_panel() {
    $place_id = trim((string) fh_get('fh_google_place_id', ''));
    echo '<section class="fh-google-reviews-settings"><h2>Google Review melalui Plugin</h2>';
    echo '<p>Testimoni manual tetap tersimpan di admin, tetapi tidak ditampilkan di website. Beranda hanya menampilkan widget Google Review yang cocok dengan Place ID di Kontak &amp; Maps.</p>';
    if ($place_id === '') {
        echo '<div class="notice notice-warning inline"><p>Place ID belum diisi di menu Kontak &amp; Maps.</p></div>';
    } elseif (fh_google_reviews_widget_shortcode() === '') {
        echo '<div class="notice notice-warning inline"><p>Belum ada widget plugin Terbit yang memakai Place ID di Kontak &amp; Maps.</p></div>';
    } else {
        echo '<div class="notice notice-success inline"><p>Widget plugin dengan Place ID yang sama siap ditampilkan di Beranda.</p></div>';
    }
    echo '<p><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=fh-contact-maps')) . '">Atur Place ID di Kontak &amp; Maps</a> ';
    if (shortcode_exists('grw')) {
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=grw-widget')) . '">Buat / Kelola Widget Google Reviews</a> ';
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=grw-settings')) . '">Pengaturan API Key Plugin</a>';
    } else {
        echo '<span>Plugin Google Reviews belum aktif.</span>';
    }
    echo '</p><p class="description">Pembaruan harian memerlukan Google Places API key dan billing yang aktif di pengaturan plugin.</p></section>';
}

function fh_t($indonesian, $english) {
    if (function_exists('pll_current_language') && pll_current_language('slug') === 'en') {
        static $home_copy_en_map = null;
        if ($home_copy_en_map === null) {
            $home_copy_en_map = array();
            foreach (fh_home_copy_fields() as $fields) {
                foreach ($fields as $field_id => $field) {
                    if (isset($field['english_default'])) {
                        $key = strtolower(trim($field['english_default']));
                        $home_copy_en_map[$key] = array($field_id, $field['english_default']);
                    }
                }
            }
        }
        $key = strtolower(trim($english));
        if (isset($home_copy_en_map[$key])) {
            return get_theme_mod($home_copy_en_map[$key][0] . '_en', $home_copy_en_map[$key][1]);
        }
        return $english;
    }
    if (is_front_page()) {
        static $home_copy_map = null;
        if ($home_copy_map === null) {
            $home_copy_map = array();
            $home_copy_groups = fh_home_copy_fields();
            $home_copy_groups['Bagian Tentang Kami'] = fh_about_home_fields();
            foreach ($home_copy_groups as $fields) {
                foreach ($fields as $field_id => $field) {
                    if (isset($field['copy'])) {
                        $home_copy_map[$field['copy']] = array($field_id, $field['default']);
                    }
                }
            }
        }
        if (isset($home_copy_map[$indonesian])) {
            return fh_get($home_copy_map[$indonesian][0], $home_copy_map[$indonesian][1]);
        }
    }
    return $indonesian;
}
function fh_language_switcher() {
    if (!function_exists('pll_the_languages')) return '';
    $languages = pll_the_languages(array('raw'=>1, 'hide_if_empty'=>0, 'hide_if_no_translation'=>0));
    if (!is_array($languages) || !$languages) return '';
    $current_language = function_exists('pll_current_language') ? pll_current_language('slug') : '';
    $category_term_id = is_category() ? (int) get_queried_object_id() : 0;
    $html = '<div class="language-switcher" aria-label="' . esc_attr(fh_t('Pilih bahasa','Choose language')) . '">';
    foreach ($languages as $language) {
        if (empty($language['slug']) || empty($language['url'])) continue;
        $slug = strtolower($language['slug']);
        if (!in_array($slug, array('id','en'), true)) continue;
        $url = $language['url'];
        if ($category_term_id && $current_language && $slug !== $current_language && function_exists('pll_get_term')) {
            $translated_term_id = pll_get_term($category_term_id, $slug);
            if ($translated_term_id) {
                $translated_term_url = get_term_link((int) $translated_term_id, 'category');
                if (!is_wp_error($translated_term_url)) {
                    $url = $translated_term_url;
                }
            }
        }
        $label = $slug === 'id' ? 'ID' : 'EN';
        $active = !empty($language['current_lang']);
        $html .= '<a href="' . esc_url($url) . '" lang="' . esc_attr($slug) . '"' . ($active ? ' aria-current="page" class="is-active"' : '') . '>' . esc_html($label) . '</a>';
    }
    return $html . '</div>';
}
function fh_phone_link(){ return preg_replace('/[^0-9+]/','',fh_get('fh_phone','')); }
function fh_whatsapp_url($text = '') {
    $n = preg_replace('/\D/', '', fh_get('fh_whatsapp', ''));
    if ($n === '') {
        return '';
    }
    $url = 'https://wa.me/' . rawurlencode($n);
    if ($text !== '') {
        $url = add_query_arg('text', $text, $url);
    }
    return $url;
}
function fh_page_url($slug) {
    $page = get_page_by_path($slug);
    if ($page) {
        if (function_exists('pll_get_post') && function_exists('pll_current_language')) {
            $lang = pll_current_language('slug');
            if ($lang) {
                $translated = pll_get_post($page->ID, $lang);
                if ($translated) {
                    return get_permalink($translated);
                }
            }
        }
        return get_permalink($page);
    }
    $is_en = function_exists('pll_current_language') && pll_current_language('slug') === 'en';
    return home_url(($is_en ? '/en/' : '/') . ltrim($slug, '/') . '/');
}
function fh_articles_url() {
    $posts_page_id = (int) get_option('page_for_posts');
    if ($posts_page_id > 0) {
        if (function_exists('pll_get_post') && function_exists('pll_current_language')) {
            $lang = pll_current_language('slug');
            if ($lang) {
                $translated = pll_get_post($posts_page_id, $lang);
                if ($translated) {
                    return get_permalink($translated);
                }
            }
        }
        return get_permalink($posts_page_id);
    }
    if (function_exists('pll_current_language') && pll_current_language('slug') === 'en') {
        return home_url('/en/legal-insights/');
    }
    return home_url('/wawasan-hukum/');
}
function fh_redirect_legacy_articles_urls() {
    if (is_admin() || !is_404() || empty($_SERVER['REQUEST_URI'])) {
        return;
    }
    $request_path = untrailingslashit((string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH));
    $legacy_routes = array(
        '/artikel' => '/wawasan-hukum',
        '/en/articles' => '/en/legal-insights',
    );
    foreach ($legacy_routes as $old_path => $new_path) {
        $old_url_path = untrailingslashit((string) wp_parse_url(home_url($old_path), PHP_URL_PATH));
        if ($request_path !== $old_url_path && strpos($request_path, $old_url_path . '/') !== 0) {
            continue;
        }
        $suffix = substr($request_path, strlen($old_url_path));
        $destination_path = untrailingslashit($new_path) . $suffix . '/';
        wp_safe_redirect(home_url($destination_path), 301);
        exit;
    }
}
add_action('template_redirect', 'fh_redirect_legacy_articles_urls', 1);
function fh_sanitize_map_embed($value) {
    $raw = trim((string) $value);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $matches)) {
        $raw = trim($matches[1]);
    }
    $url = esc_url_raw($raw, array('https'));
    if ($url === '') {
        return '';
    }
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    $allowed = preg_match('/(^|\.)(google\.[a-z.]+|openstreetmap\.org)$/', $host);
    return $allowed ? $url : '';
}
function fh_map_query_value() {
    $query = trim((string) fh_get('fh_map_query', ''));
    if ($query !== '') {
        return $query;
    }
    return trim((string) fh_get('fh_address', ''));
}
function fh_map_embed_src() {
    $custom = fh_sanitize_map_embed(fh_get('fh_map_embed_url', ''));
    if ($custom !== '') {
        return $custom;
    }
    $query = fh_map_query_value();
    if ($query === '') {
        return '';
    }
    return 'https://www.google.com/maps?q=' . rawurlencode($query) . '&output=embed';
}
function fh_map_external_url() {
    $custom = esc_url_raw((string) fh_get('fh_map_link', ''), array('http', 'https'));
    if ($custom !== '') {
        return $custom;
    }
    $query = fh_map_query_value();
    if ($query === '') {
        return '';
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
}
function fh_contact_shortcode() {
    $email = sanitize_email(fh_get('fh_email',''));
    $phone = trim((string) fh_get('fh_phone',''));
    $address = trim((string) fh_get('fh_address',''));
    $hours = trim((string) fh_get('fh_hours',''));
    $whatsapp_url = fh_whatsapp_url();
    $map_enabled = (bool) fh_get('fh_map_enabled', false) && fh_map_embed_src() !== '';
    $cf7_form = '';
    if (shortcode_exists('contact-form-7')) {
        $cf7_posts = get_posts(array('post_type' => 'wpcf7_contact_form', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids'));
        if (!empty($cf7_posts)) {
            $cf7_form = do_shortcode('[contact-form-7 id="' . intval($cf7_posts[0]) . '"]');
        }
    }
    ob_start(); ?>
    <div class="contact-grid">
      <div>
        <h2><?php echo esc_html(fh_t('Informasi Kantor','Office Information')); ?></h2>
        <?php if ($address !== '') : ?>
          <p><strong><?php echo esc_html(fh_t('Alamat','Address')); ?></strong><br><?php echo esc_html($address); ?></p>
        <?php endif; ?>
        <?php if ($phone !== '') : ?>
          <p><strong><?php echo esc_html(fh_t('Telepon','Phone')); ?></strong><br><a href="tel:<?php echo esc_attr(fh_phone_link()); ?>"><?php echo esc_html($phone); ?></a></p>
        <?php endif; ?>
        <?php if ($email !== '') : ?>
          <p><strong>Email</strong><br><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></p>
        <?php endif; ?>
        <?php if ($hours !== '') : ?>
          <p><strong><?php echo esc_html(fh_t('Jam Operasional','Office Hours')); ?></strong><br><?php echo esc_html($hours); ?></p>
        <?php endif; ?>
        <?php if ($whatsapp_url !== '') : ?>
          <p><a class="button" href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t('Konsultasi via WhatsApp','Consult via WhatsApp')); ?></a></p>
        <?php endif; ?>
      </div>
      <div>
        <h2><?php echo esc_html(fh_t('Kirim Pesan','Send a Message')); ?></h2>
        <p><?php echo esc_html(fh_t('Sampaikan ringkasan kebutuhan Anda. Hindari mengirim dokumen rahasia atau data sensitif sebelum ada arahan dari kantor hukum.','Share a brief summary of your needs. Avoid sending confidential documents or sensitive data before receiving guidance from our legal team.')); ?></p>
        <?php if ($cf7_form !== '') : ?>
          <div class="contact-form-wrap"><?php echo $cf7_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CF7 renders its own sanitized form HTML. ?></div>
        <?php elseif ($whatsapp_url !== '') : ?>
          <p><a class="button" href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t('Hubungi melalui WhatsApp','Contact via WhatsApp')); ?></a></p>
        <?php else : ?>
          <p><?php echo esc_html(fh_t('Formulir kontak belum dikonfigurasi.','The contact form has not been configured yet.')); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($map_enabled) : ?>
      <div class="contact-map-section">
        <div class="contact-map-head">
          <div>
            <span class="eyebrow"><?php echo esc_html(fh_t('Peta Lokasi','Location Map')); ?></span>
            <h2><?php echo esc_html(fh_t('Lokasi Kantor','Office Location')); ?></h2>
            <?php if ($address !== '') : ?><p class="muted"><?php echo esc_html($address); ?></p><?php endif; ?>
          </div>
          <?php if (fh_map_external_url() !== '') : ?><a class="text-link" href="<?php echo esc_url(fh_map_external_url()); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t('Buka di Google Maps →','Open in Google Maps →')); ?></a><?php endif; ?>
        </div>
        <div class="contact-map-frame">
          <iframe
            title="<?php echo esc_attr(sprintf(fh_t('Peta lokasi %s','%s location map'), get_bloginfo('name'))); ?>"
            src="<?php echo esc_url(fh_map_embed_src()); ?>"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen></iframe>
        </div>
      </div>
    <?php endif; ?>
    <?php return ob_get_clean();
}
add_shortcode('info_kontak_firma','fh_contact_shortcode');

function fh_save_contact_maps_settings() {
    if (!isset($_POST['fh_contact_maps_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fh_contact_maps_nonce'])), 'fh_save_contact_maps')) {
        return false;
    }
    if (!current_user_can('manage_options')) {
        return false;
    }
    $text_fields = array('fh_phone', 'fh_address', 'fh_hours', 'fh_map_query', 'fh_google_place_id', 'fh_wa_greeting', 'fh_wa_prefill');
    foreach ($text_fields as $field) {
        if (isset($_POST[$field])) {
            set_theme_mod($field, sanitize_text_field(wp_unslash($_POST[$field])));
        }
    }
    if (isset($_POST['fh_email'])) {
        set_theme_mod('fh_email', sanitize_email(wp_unslash($_POST['fh_email'])));
    }
    if (isset($_POST['fh_whatsapp'])) {
        set_theme_mod('fh_whatsapp', preg_replace('/\D/', '', sanitize_text_field(wp_unslash($_POST['fh_whatsapp']))));
    }
    set_theme_mod('fh_map_enabled', isset($_POST['fh_map_enabled']) ? true : false);
    if (isset($_POST['fh_map_embed_url'])) {
        set_theme_mod('fh_map_embed_url', fh_sanitize_map_embed(wp_unslash($_POST['fh_map_embed_url'])));
    }
    if (isset($_POST['fh_map_link'])) {
        set_theme_mod('fh_map_link', esc_url_raw(trim((string) wp_unslash($_POST['fh_map_link'])), array('http', 'https')));
    }
    if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
    }
    if (!get_page_by_path('kontak', OBJECT, 'page')) {
        $contact_page_id = wp_insert_post(array(
            'post_title' => 'Kontak',
            'post_name' => 'kontak',
            'post_content' => '[info_kontak_firma]',
            'post_type' => 'page',
            'post_status' => 'publish',
        ), true);
        if (is_wp_error($contact_page_id)) {
            wp_die(esc_html($contact_page_id->get_error_message()));
        }
    }
    return true;
}

function fh_render_contact_maps_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $save_attempted = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fh_contact_maps_nonce']);
    $saved = fh_save_contact_maps_settings();
    $save_failed = $save_attempted && !$saved;
    $phone = fh_get('fh_phone', '');
    $whatsapp = fh_get('fh_whatsapp', '');
    $email = fh_get('fh_email', '');
    $address = fh_get('fh_address', '');
    $hours = fh_get('fh_hours', '');
    $wa_greeting = fh_get('fh_wa_greeting', 'Halo, ada persoalan hukum yang ingin Anda konsultasikan? Tulis pesan singkat Anda di bawah ini.');
    $wa_prefill = fh_get('fh_wa_prefill', 'Halo, saya ingin berkonsultasi hukum.');
    $map_enabled = (bool) fh_get('fh_map_enabled', false);
    $map_query = fh_get('fh_map_query', '');
    $google_place_id = fh_get('fh_google_place_id', '');
    $map_embed_url = fh_get('fh_map_embed_url', '');
    $map_link = fh_get('fh_map_link', '');
    $contact_page = get_page_by_path('kontak');
    $contact_url = $contact_page ? get_permalink($contact_page) : home_url('/kontak/');
    ?>
    <div class="wrap">
      <h1>Kontak &amp; Maps Kantor Hukum</h1>
      <p>Sesuaikan informasi kontak, WhatsApp, dan peta lokasi kantor. Perubahan di sini langsung memperbarui halaman <a href="<?php echo esc_url($contact_url); ?>" target="_blank" rel="noopener noreferrer">Kontak</a>, header, footer, dan widget WhatsApp.</p>
      <?php if ($saved) : ?>
        <div class="notice notice-success is-dismissible"><p>Pengaturan kontak dan peta lokasi berhasil disimpan.</p></div>
      <?php endif; ?>
      <?php if ($save_failed) : ?>
        <div class="notice notice-error"><p>Pengaturan tidak tersimpan. Muat ulang halaman, lalu coba simpan kembali.</p></div>
      <?php endif; ?>
      <form method="post" action="">
        <?php wp_nonce_field('fh_save_contact_maps', 'fh_contact_maps_nonce'); ?>
        <h2>Informasi Kontak &amp; WhatsApp</h2>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row"><label for="fh_phone">Telepon / Tampilan WhatsApp</label></th>
            <td><input name="fh_phone" type="text" id="fh_phone" value="<?php echo esc_attr($phone); ?>" class="regular-text"></td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_whatsapp">Nomor WhatsApp (angka saja)</label></th>
            <td>
              <input name="fh_whatsapp" type="text" id="fh_whatsapp" value="<?php echo esc_attr($whatsapp); ?>" class="regular-text" placeholder="62xxxxxxxxxx">
              <p class="description">Gunakan kode negara tanpa tanda + atau spasi.</p>
            </td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_email">Email Kantor</label></th>
            <td><input name="fh_email" type="email" id="fh_email" value="<?php echo esc_attr($email); ?>" class="regular-text"></td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_address">Alamat Kantor</label></th>
            <td><input name="fh_address" type="text" id="fh_address" value="<?php echo esc_attr($address); ?>" class="large-text"></td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_hours">Jam Operasional</label></th>
            <td><input name="fh_hours" type="text" id="fh_hours" value="<?php echo esc_attr($hours); ?>" class="regular-text"></td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_wa_greeting">Sapaan Chat WhatsApp Mengambang</label></th>
            <td><input name="fh_wa_greeting" type="text" id="fh_wa_greeting" value="<?php echo esc_attr($wa_greeting); ?>" class="large-text"></td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_wa_prefill">Teks Pesan Awal WhatsApp</label></th>
            <td><input name="fh_wa_prefill" type="text" id="fh_wa_prefill" value="<?php echo esc_attr($wa_prefill); ?>" class="large-text"></td>
          </tr>
        </table>

        <h2>Pengaturan Peta Lokasi (Maps)</h2>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row">Tampilkan Peta</th>
            <td><label><input name="fh_map_enabled" type="checkbox" value="1" <?php checked($map_enabled); ?>> Tampilkan peta lokasi di halaman Kontak</label></td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_map_query">Lokasi / Koordinat Peta</label></th>
            <td>
              <input name="fh_map_query" type="text" id="fh_map_query" value="<?php echo esc_attr($map_query); ?>" class="large-text" placeholder="Nama jalan, kota, atau koordinat">
              <p class="description">Jika dikosongkan, peta otomatis mencari berdasarkan <strong>Alamat Kantor</strong> di atas.</p>
            </td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_google_place_id">Google Place ID (Ulasan)</label></th>
            <td>
              <input name="fh_google_place_id" type="text" id="fh_google_place_id" value="<?php echo esc_attr($google_place_id); ?>" class="large-text" placeholder="Contoh: ChIJ...">
              <p class="description">Gunakan Place ID untuk lokasi kantor yang sama dengan peta. Hubungkan profil yang sama di plugin Google Reviews agar ulasan dan rating yang tampil di Beranda cocok dengan peta.</p>
            </td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_map_embed_url">URL Embed Google Maps (Opsional)</label></th>
            <td>
              <textarea name="fh_map_embed_url" id="fh_map_embed_url" rows="3" class="large-text" placeholder="https://www.google.com/maps/embed?pb=..."><?php echo esc_textarea($map_embed_url); ?></textarea>
              <p class="description">Untuk pin yang presisi: buka Google Maps → <strong>Bagikan</strong> → <strong>Sematkan peta</strong>, lalu salin URL pada atribut <code>src</code> dan tempel di sini. URL harus berasal dari Google Maps atau OpenStreetMap.</p>
            </td>
          </tr>
          <tr>
            <th scope="row"><label for="fh_map_link">Tautan Google Maps Langsung (Opsional)</label></th>
            <td>
              <input name="fh_map_link" type="url" id="fh_map_link" value="<?php echo esc_attr($map_link); ?>" class="large-text" placeholder="https://maps.app.goo.gl/...">
              <p class="description">Dipakai pada tombol <strong>Buka di Google Maps →</strong>.</p>
            </td>
          </tr>
        </table>
        <?php submit_button(__('Simpan Pengaturan Kontak & Maps', 'firma-hukum')); ?>
      </form>

      <?php if ($map_enabled && fh_map_embed_src() !== '') : ?>
        <h2>Pratinjau Peta Saat Ini</h2>
        <?php if (fh_map_external_url() !== '') : ?><p><a class="button" href="<?php echo esc_url(fh_map_external_url()); ?>" target="_blank" rel="noopener noreferrer">Buka di Google Maps →</a></p><?php endif; ?>
        <div style="max-width:820px;border:1px solid #ccd0d4;background:#fff;border-radius:8px;overflow:hidden;">
          <iframe title="Pratinjau Peta Kantor" src="<?php echo esc_url(fh_map_embed_src()); ?>" style="width:100%;height:340px;border:0;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
      <?php endif; ?>
    </div>
    <?php
}
function fh_menu_fallback(){
    $is_en = function_exists('pll_current_language') && pll_current_language('slug') === 'en';
    $home = $is_en && function_exists('pll_home_url') ? pll_home_url('en') : home_url('/');
    $pages = array(
        array('id' => 'Beranda', 'en' => 'Home', 'url' => $home),
        array('id' => 'Layanan', 'en' => 'Services', 'url' => $home . '#layanan'),
        array('id' => 'Tentang Kami', 'en' => 'About Us', 'slug' => 'tentang-kami', 'optional' => true),
        array('id' => 'Tim', 'en' => 'Team', 'url' => $home . '#tim'),
        array('id' => 'Wawasan Hukum', 'en' => 'Legal Insights', 'slug' => 'wawasan-hukum'),
        array('id' => 'Kontak', 'en' => 'Contact', 'slug' => 'kontak', 'optional' => true),
    );
    echo '<ul>';
    foreach ($pages as $item) {
        $label = $is_en ? $item['en'] : $item['id'];
        $url = isset($item['url']) ? $item['url'] : '';
        if ($url === '' && isset($item['archive'])) {
            $url = get_post_type_archive_link($item['archive']);
        }
        if ($url === '' && isset($item['slug'])) {
            $p = get_page_by_path($item['slug']);
            if (!$p && !empty($item['optional'])) {
                continue;
            }
            if ($p && $is_en && function_exists('pll_get_post')) {
                $tr = pll_get_post($p->ID, 'en');
                if ($tr) { $p = get_post($tr); }
            }
            $url = $p ? get_permalink($p) : home_url('/' . $item['slug'] . '/');
        }
        echo '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
}

add_filter('xmlrpc_enabled', '__return_false');
add_filter('pings_open', '__return_false', 10, 2);
add_filter('wp_headers', function ($headers) {
    unset($headers['X-Pingback']);
    return $headers;
});
