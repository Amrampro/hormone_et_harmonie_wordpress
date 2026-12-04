<?php defined('ABSPATH') || exit; ?></main>
<footer class="hh-footer"><div class="hh-container">
<section class="hh-newsletter" aria-labelledby="newsletter-title"><?php echo hh_icon('mail'); ?><h2 id="newsletter-title">Inscrivez-vous à la newsletter</h2><p>Recevez nos conseils, offres et nouveautés bien-être.</p>
<?php if(has_action('hh_newsletter_form')) { do_action('hh_newsletter_form'); } else { ?><p class="hh-muted">Les inscriptions seront bientôt disponibles.</p><?php } ?></section>
<div class="hh-footer-grid"><div><a href="<?php echo esc_url(home_url('/')); ?>"><img class="hh-footer-logo" src="<?php echo esc_url(hh_asset('logo-navbar.png')); ?>" width="240" height="160" alt="Hormone &amp; Harmonie" loading="lazy"></a><p>Comprendre son corps.<br>Retrouver son équilibre.<br>Avancer naturellement.</p></div>
<div><h3>Nous contacter</h3><address><p><?php echo esc_html(hh_design('address')); ?></p><p><a href="<?php echo esc_url('mailto:'.hh_design('email')); ?>"><?php echo esc_html(hh_design('email')); ?></a></p><p><a href="<?php echo esc_url('tel:'.preg_replace('/[^+0-9]/','',hh_design('phone'))); ?>"><?php echo esc_html(hh_design('phone')); ?></a></p></address><small>N° d’entreprise : <?php echo esc_html(hh_design('enterprise_number')); ?></small></div>
<nav aria-label="Liens utiles"><h3>Liens utiles</h3><?php foreach(array('shop'=>'Nos produits','approach'=>'Notre approche','about'=>'À propos','consultation'=>'Consultation','blog'=>'Conseils et événements','fidelity'=>'Fidélité','contact'=>'Contact') as $key=>$label) hh_link($key,$label); ?></nav>
<div><h3>Suivez-nous</h3><div class="hh-socials"><?php foreach(array('facebook_link'=>'Facebook','instagram_link'=>'Instagram','tiktok_link'=>'TikTok') as $key=>$label) { if(hh_design($key)) echo '<a href="'.esc_url(hh_design($key)).'" target="_blank" rel="noopener noreferrer">'.esc_html($label).'<span class="screen-reader-text"> (nouvel onglet)</span></a>'; } ?></div></div></div>
<div class="hh-footer-bottom"><?php do_action('hh_legal_links'); ?><small>© <?php echo esc_html(wp_date('Y')); ?> Hormone &amp; Harmonie. Tous droits réservés.</small><?php if(get_privacy_policy_url()) { ?><a href="<?php echo esc_url(get_privacy_policy_url()); ?>">Confidentialité</a><?php } ?></div>
</div></footer>
<?php if(is_front_page()) { ?><dialog class="hh-promotion" aria-label="Offre Hormone et Harmonie"><button class="hh-promotion-close" aria-label="Fermer l’offre">×</button><a href="<?php echo esc_url(hh_page_url('shop')); ?>"><img src="<?php echo esc_url(hh_asset('promotion.jpeg')); ?>" alt="Découvrir la boutique — offre de bienvenue : 10 % de réduction sur la première commande" width="600" height="600" loading="lazy"></a></dialog><?php } ?>
<?php wp_footer(); ?></body></html>


