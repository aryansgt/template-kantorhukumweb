<?php
/**
 * Create the bilingual structure for a fresh installation of this template.
 * Run from the WordPress root with: wp eval-file tools/template-setup.php
 */

if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

if (
    !function_exists('pll_languages_list')
    || !function_exists('pll_insert_post')
    || !function_exists('pll_get_post_language')
    || !function_exists('pll_set_post_language')
    || !function_exists('pll_save_post_translations')
    || !function_exists('pll_get_term_language')
    || !function_exists('pll_set_term_language')
    || !function_exists('pll_save_term_translations')
    || !function_exists('pll_home_url')
) {
    WP_CLI::error('Activate the Polylang plugin before running this setup.');
}

if (!function_exists('PLL')) {
    WP_CLI::error('The Polylang API is unavailable. Check that the plugin is active.');
}

$languages = pll_languages_list();
$language_defaults = array(
    'id' => array(
        'name' => 'Bahasa Indonesia',
        'slug' => 'id',
        'locale' => 'id_ID',
        'rtl' => false,
        'flag' => 'id',
        'term_group' => 0,
        'no_default_cat' => true,
    ),
    'en' => array(
        'name' => 'English',
        'slug' => 'en',
        'locale' => 'en_US',
        'rtl' => false,
        'flag' => 'us',
        'term_group' => 1,
        'no_default_cat' => true,
    ),
);

foreach ($language_defaults as $language_slug => $language_args) {
    if (in_array($language_slug, $languages, true)) {
        continue;
    }

    // Polylang does not expose a public helper for creating languages.
    $language = PLL()->model->add_language($language_args);
    if (is_wp_error($language)) {
        WP_CLI::error(sprintf('Could not add the %s language: %s', $language_slug, $language->get_error_message()));
    }
}

$default_post = get_page_by_path('hello-world', OBJECT, 'post');
if ($default_post && $default_post->post_title === 'Hello world!') {
    if (!wp_delete_post($default_post->ID, true)) {
        WP_CLI::error('Could not remove the default WordPress sample post.');
    }
}

$sample_page = get_page_by_path('sample-page', OBJECT, 'page');
if ($sample_page && $sample_page->post_title === 'Sample Page') {
    if (!wp_delete_post($sample_page->ID, true)) {
        WP_CLI::error('Could not remove the default WordPress sample page.');
    }
}

$ensure_page = function ($slug, $title, $language, $content = '') {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if (!$page) {
        $existing_pages = get_posts(array(
            'post_type' => 'page',
            'post_status' => 'any',
            'numberposts' => -1,
            'lang' => $language,
        ));
        foreach ($existing_pages as $existing_page) {
            if ($existing_page->post_title === $title) {
                $page = $existing_page;
                break;
            }
        }
    }

    if ($page) {
        $page_language = pll_get_post_language($page->ID, 'slug');
        if ($page_language && $page_language !== $language) {
            WP_CLI::error(sprintf('The existing page "%s" is assigned to language "%s"; it was left unchanged.', $slug, $page_language));
        }
        if (!$page_language) {
            pll_set_post_language($page->ID, $language);
        }

        if (
            $slug === 'privacy-policy'
            && $page->post_status === 'draft'
            && trim($page->post_content) === ''
        ) {
            $updated_page = wp_update_post(array(
                'ID' => $page->ID,
                'post_status' => 'publish',
            ), true);
            if (is_wp_error($updated_page)) {
                WP_CLI::error('Could not publish the blank Privacy Policy page.');
            }
        }

        return (int) $page->ID;
    }

    $page_id = pll_insert_post(array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
        'post_content' => $content,
    ), $language);

    if (is_wp_error($page_id)) {
        WP_CLI::error(sprintf('Could not create the "%s" page: %s', $slug, $page_id->get_error_message()));
    }

    return (int) $page_id;
};

$page_definitions = array(
    'about' => array(
        'id' => array('slug' => 'tentang-kami', 'title' => 'Tentang Kami'),
        'en' => array('slug' => 'about-us', 'title' => 'About Us'),
    ),
    'insights' => array(
        'id' => array('slug' => 'wawasan-hukum', 'title' => 'Wawasan Hukum'),
        'en' => array('slug' => 'legal-insights', 'title' => 'Legal Insights'),
    ),
    'contact' => array(
        'id' => array('slug' => 'kontak', 'title' => 'Kontak', 'content' => '[info_kontak_firma]'),
        'en' => array('slug' => 'contact', 'title' => 'Contact', 'content' => '[info_kontak_firma]'),
    ),
    'privacy' => array(
        'id' => array('slug' => 'kebijakan-privasi', 'title' => 'Kebijakan Privasi'),
        'en' => array('slug' => 'privacy-policy', 'title' => 'Privacy Policy'),
    ),
);

$pages = array();
foreach ($page_definitions as $key => $translations) {
    foreach ($translations as $language => $definition) {
        $content = isset($definition['content']) ? $definition['content'] : '';
        $pages[$key][$language] = $ensure_page(
            $definition['slug'],
            $definition['title'],
            $language,
            $content
        );
    }

    $saved_translations = pll_save_post_translations($pages[$key]);
    if (count($saved_translations) !== 2) {
        WP_CLI::error(sprintf('Could not link the Indonesian and English versions of the "%s" page.', $key));
    }
}

$posts_page_id = (int) get_option('page_for_posts');
if (!$posts_page_id) {
    update_option('page_for_posts', $pages['insights']['id']);
} elseif ($posts_page_id !== $pages['insights']['id']) {
    WP_CLI::warning('The existing Posts page setting was preserved; set it to Wawasan Hukum if desired.');
}

$home_url = function ($language) {
    return function_exists('pll_home_url') ? pll_home_url($language) : home_url('/');
};

$menu_definitions = array(
    'primary_id' => array(
        'name' => 'Menu Utama - Indonesia',
        'language' => 'id',
        'items' => array(
            array('Beranda', 'custom', $home_url('id')),
            array('Layanan', 'custom', trailingslashit($home_url('id')) . '#layanan'),
            array('Tentang Kami', 'page', $pages['about']['id']),
            array('Tim', 'custom', trailingslashit($home_url('id')) . '#tim'),
            array('Wawasan Hukum', 'page', $pages['insights']['id']),
            array('Kontak', 'page', $pages['contact']['id']),
        ),
    ),
    'primary_en' => array(
        'name' => 'Main Menu - English',
        'language' => 'en',
        'items' => array(
            array('Home', 'custom', $home_url('en')),
            array('Services', 'custom', trailingslashit($home_url('en')) . '#layanan'),
            array('About Us', 'page', $pages['about']['en']),
            array('Team', 'custom', trailingslashit($home_url('en')) . '#tim'),
            array('Legal Insights', 'page', $pages['insights']['en']),
            array('Contact', 'page', $pages['contact']['en']),
        ),
    ),
    'footer_id' => array(
        'name' => 'Menu Footer - Indonesia',
        'language' => 'id',
        'items' => array(
            array('Wawasan Hukum', 'page', $pages['insights']['id']),
            array('Kontak', 'page', $pages['contact']['id']),
            array('Kebijakan Privasi', 'page', $pages['privacy']['id']),
        ),
    ),
    'footer_en' => array(
        'name' => 'Footer Menu - English',
        'language' => 'en',
        'items' => array(
            array('Legal Insights', 'page', $pages['insights']['en']),
            array('Contact', 'page', $pages['contact']['en']),
            array('Privacy Policy', 'page', $pages['privacy']['en']),
        ),
    ),
);

$menu_ids = array();
foreach ($menu_definitions as $key => $definition) {
    $menu = wp_get_nav_menu_object(sanitize_title($definition['name']));
    $created = false;

    if (!$menu) {
        $menu_id = wp_create_nav_menu($definition['name']);
        if (is_wp_error($menu_id)) {
            WP_CLI::error(sprintf('Could not create the "%s" menu: %s', $definition['name'], $menu_id->get_error_message()));
        }
        $created = true;
    } else {
        $menu_id = (int) $menu->term_id;
    }

    $menu_language = pll_get_term_language($menu_id, 'slug');
    if ($menu_language && $menu_language !== $definition['language']) {
        WP_CLI::error(sprintf('The existing "%s" menu has a different language; it was left unchanged.', $definition['name']));
    }
    if (!$menu_language) {
        pll_set_term_language($menu_id, $definition['language']);
    }

    if ($created) {
        foreach ($definition['items'] as $item) {
            $item_args = array(
                'menu-item-title' => $item[0],
                'menu-item-status' => 'publish',
            );
            if ($item[1] === 'page') {
                $item_args['menu-item-type'] = 'post_type';
                $item_args['menu-item-object'] = 'page';
                $item_args['menu-item-object-id'] = (int) $item[2];
            } else {
                $item_args['menu-item-type'] = 'custom';
                $item_args['menu-item-url'] = $item[2];
            }

            $menu_item_id = wp_update_nav_menu_item($menu_id, 0, $item_args);
            if (is_wp_error($menu_item_id) || !$menu_item_id) {
                WP_CLI::error(sprintf('Could not add "%s" to the "%s" menu.', $item[0], $definition['name']));
            }
        }
    }

    $menu_ids[$key] = (int) $menu_id;
}

$primary_translations = pll_save_term_translations(array(
    'id' => $menu_ids['primary_id'],
    'en' => $menu_ids['primary_en'],
));
$footer_translations = pll_save_term_translations(array(
    'id' => $menu_ids['footer_id'],
    'en' => $menu_ids['footer_en'],
));
if (count($primary_translations) !== 2 || count($footer_translations) !== 2) {
    WP_CLI::error('Could not link the Indonesian and English menu translations.');
}

$locations = get_theme_mod('nav_menu_locations', array());
$locations['primary'] = $menu_ids['primary_id'];
$locations['footer'] = $menu_ids['footer_id'];
set_theme_mod('nav_menu_locations', $locations);

flush_rewrite_rules();
WP_CLI::success('Bilingual template structure is ready. Existing pages and menus were preserved.');
