<?php
$footer_email = sanitize_email(fh_get('fh_email', ''));
$footer_phone = trim((string) fh_get('fh_phone', ''));
$footer_address = trim((string) fh_get('fh_address', ''));
$footer_whatsapp_url = fh_whatsapp_url();
$privacy_page = get_page_by_path('kebijakan-privasi', OBJECT, 'page');
?>
<footer class="site-footer"><div class="wrap"><div class="footer-grid">
  <div><a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><span class="brand-mark" aria-hidden="true">§</span><span><span class="brand-title"><?php echo esc_html(get_bloginfo('name')); ?></span><span class="brand-sub"><?php echo esc_html(fh_t('Advokat & Konsultan Hukum','Attorneys & Legal Consultants')); ?></span></span></a><p><?php echo esc_html(fh_t(fh_get('fh_tagline','Pendamping Hukum Tepercaya'),'Trusted legal counsel')); ?></p></div>
  <?php if ($footer_email !== '' || $footer_phone !== '' || $footer_address !== '') : ?>
  <div><h3><?php echo esc_html(fh_t('Hubungi Kami','Contact Us')); ?></h3><p><?php if ($footer_address !== '') : ?><?php echo esc_html($footer_address); ?><?php endif; ?><?php if ($footer_address !== '' && ($footer_email !== '' || $footer_phone !== '')) : ?><br><?php endif; ?><?php if ($footer_email !== '') : ?><a href="mailto:<?php echo esc_attr($footer_email); ?>"><?php echo esc_html($footer_email); ?></a><?php endif; ?><?php if ($footer_email !== '' && $footer_phone !== '') : ?><br><?php endif; ?><?php if ($footer_phone !== '') : ?><a href="tel:<?php echo esc_attr(fh_phone_link()); ?>"><?php echo esc_html($footer_phone); ?></a><?php endif; ?></p></div>
  <?php endif; ?>
  <div><h3><?php echo esc_html(fh_t('Informasi','Information')); ?></h3><?php wp_nav_menu(array('theme_location'=>'footer','container'=>false,'fallback_cb'=>'fh_menu_fallback')); ?><?php if ($privacy_page) : ?><p><a href="<?php echo esc_url(get_permalink($privacy_page)); ?>"><?php echo esc_html(fh_t('Kebijakan Privasi','Privacy Policy')); ?></a></p><?php endif; ?></div>
</div><div class="footer-bottom"><span>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?></span><span><?php echo esc_html(fh_t('Informasi di situs ini bersifat umum dan bukan nasihat hukum.','Information on this site is general and not legal advice.')); ?></span></div></div></footer>
<?php
$fh_wa_prefill = fh_get('fh_wa_prefill', 'Halo, saya ingin berkonsultasi hukum.');
$fh_wa_greeting = fh_t(
    fh_get('fh_wa_greeting', 'Halo, ada persoalan hukum yang ingin Anda konsultasikan? Tulis pesan singkat Anda di bawah ini.'),
    'Hello, do you have a legal matter you would like to discuss? Please write a brief message below.'
);
?>
<?php if ($footer_whatsapp_url !== '') : ?>
<div class="wa-float" data-wa-base="<?php echo esc_url(fh_whatsapp_url()); ?>" data-wa-default="<?php echo esc_attr($fh_wa_prefill); ?>">
  <div class="wa-box" id="wa-chat-box" role="dialog" aria-labelledby="wa-chat-title" hidden>
    <div class="wa-box-head">
      <div>
        <strong id="wa-chat-title"><?php echo esc_html(get_bloginfo('name')); ?></strong>
        <span><?php echo esc_html(fh_t('Konsultasi via WhatsApp','Consult via WhatsApp')); ?></span>
      </div>
      <button type="button" class="wa-close" aria-label="<?php echo esc_attr(fh_t('Tutup chat WhatsApp','Close WhatsApp chat')); ?>">×</button>
    </div>
    <div class="wa-box-body">
      <p class="wa-bubble"><?php echo esc_html($fh_wa_greeting); ?></p>
      <p class="wa-note"><?php echo esc_html(fh_t('Hindari mengirim dokumen rahasia sebelum konsultasi dimulai.','Avoid sending confidential documents before the consultation begins.')); ?></p>
      <label class="screen-reader-text" for="wa-chat-message"><?php echo esc_html(fh_t('Pesan WhatsApp','WhatsApp message')); ?></label>
      <textarea id="wa-chat-message" class="wa-input" rows="3" placeholder="<?php echo esc_attr(fh_t('Tulis pertanyaan singkat Anda...','Write your brief question...')); ?>"></textarea>
      <a class="wa-send" href="<?php echo esc_url(fh_whatsapp_url($fh_wa_prefill)); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(fh_t('Kirim via WhatsApp →','Send via WhatsApp →')); ?></a>
    </div>
  </div>
  <button type="button" class="wa-toggle" aria-expanded="false" aria-controls="wa-chat-box" aria-label="<?php echo esc_attr(fh_t('Buka chat WhatsApp','Open WhatsApp chat')); ?>">
    <svg class="wa-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.08c-.25.7-1.45 1.34-2.01 1.42-.51.08-1.15.11-1.86-.12-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07 0-1.46.77-2.18 1.04-2.48.27-.3.6-.37.8-.37.2 0 .4 0 .58.01.19.01.44-.07.69.53.25.6.86 2.09.94 2.24.08.15.13.33.03.53-.1.2-.15.33-.3.5-.15.17-.32.39-.45.52-.15.15-.31.31-.13.61.18.3.8 1.32 1.72 2.14 1.18 1.05 2.18 1.38 2.48 1.53.3.15.48.13.66-.08.18-.2.75-.88.95-1.18.2-.3.4-.25.68-.15.28.1 1.77.83 2.07.98.3.15.5.23.57.35.08.13.08.73-.17 1.43z"/></svg>
  </button>
</div>
<?php endif; ?>
<?php wp_footer(); ?></body></html>
