<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="screen-reader-text" href="#main-content"><?php echo esc_html(fh_t('Lewati ke konten','Skip to content')); ?></a>
<?php
$header_email = sanitize_email(fh_get('fh_email', ''));
$header_phone = trim((string) fh_get('fh_phone', ''));
$header_whatsapp_url = fh_whatsapp_url();
?>
<header class="site-header">
  <div class="topline"><div class="wrap"><span class="topline-tagline"><?php echo esc_html(fh_t(fh_get('fh_tagline','Pendamping Hukum Tepercaya'),'Trusted Legal Counsel')); ?></span><span class="right"><?php if ($header_email !== '' || $header_phone !== '') : ?><span class="topline-contact"><?php if ($header_email !== '') : ?><a href="mailto:<?php echo esc_attr($header_email); ?>"><?php echo esc_html($header_email); ?></a><?php endif; ?><?php if ($header_email !== '' && $header_phone !== '') : ?> &nbsp; | &nbsp; <?php endif; ?><?php if ($header_phone !== '') : ?><a href="tel:<?php echo esc_attr(fh_phone_link()); ?>"><?php echo esc_html($header_phone); ?></a><?php endif; ?></span><?php endif; ?><?php echo fh_language_switcher(); ?></span></div></div>
  <div class="wrap navrow">
    <?php if (has_custom_logo()) : ?>
      <div class="brand brand-logo"><?php the_custom_logo(); ?></div>
    <?php else : ?>
      <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
        <span class="brand-mark" aria-hidden="true">§</span><span><span class="brand-title"><?php echo esc_html(get_bloginfo('name')); ?></span><span class="brand-sub"><?php echo esc_html(fh_t('Advokat & Konsultan Hukum','Attorneys & Legal Consultants')); ?></span></span>
      </a>
    <?php endif; ?>
    <button class="menu-toggle" aria-expanded="false" aria-controls="primary-menu" aria-label="<?php echo esc_attr(fh_t('Buka menu','Open menu')); ?>" data-open-label="<?php echo esc_attr(fh_t('Buka menu','Open menu')); ?>" data-close-label="<?php echo esc_attr(fh_t('Tutup menu','Close menu')); ?>">☰</button>
    <nav class="main-nav" id="primary-menu" aria-label="<?php echo esc_attr(fh_t('Menu utama','Main menu')); ?>"><?php wp_nav_menu(array('theme_location'=>'primary','container'=>false,'fallback_cb'=>'fh_menu_fallback')); ?></nav>
    <?php if ($header_whatsapp_url !== '') : ?><a class="button nav-cta" href="<?php echo esc_url($header_whatsapp_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t(fh_get('fh_cta','Konsultasi via WhatsApp'),'Consult via WhatsApp')); ?></a><?php endif; ?>
  </div>
</header>
