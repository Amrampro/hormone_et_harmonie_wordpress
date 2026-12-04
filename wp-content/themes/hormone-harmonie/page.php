<?php defined('ABSPATH') || exit; get_header();
while(have_posts()) : the_post();
$key=get_post_meta(get_the_ID(),'_hh_foundation_page',true);
if(!$key) { $key=array_search(get_the_ID(),get_option('hh_page_ids',array())); }
?>
<article <?php post_class('hh-page'); ?>><div class="hh-page-heading"><h1><?php the_title(); ?></h1></div>
<?php if('approach' === $key) { ?>
<section class="hh-section hh-white"><div class="hh-container"><h2 class="hh-section-title hh-gold">Comment sont composés nos packs ?</h2><p class="hh-section-lead">Nos packs associent trois piliers complémentaires, sélectionnés selon les besoins de chaque profil.</p><div class="hh-grid hh-grid-three">
<?php foreach(array('1. Phytothérapie'=>'Nous utilisons les bienfaits des plantes, notamment à travers nos tisanes, sélectionnées et formulées selon des besoins spécifiques.','2. Gemmothérapie'=>"Elle utilise des macérats issus de bourgeons et de jeunes pousses. Ils sont sélectionnés pour compléter l’accompagnement selon les besoins de chaque profil.",'3. Nutrithérapie'=>"Elle repose sur une sélection ciblée de vitamines, minéraux, acides gras et antioxydants afin de compléter les apports nutritionnels et soutenir le fonctionnement normal de l’organisme.") as $title=>$description) { ?><section class="hh-card hh-botanical"><?php echo hh_icon('leaf'); ?><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($description); ?></p></section><?php } ?></div><p class="hh-note">Notre objectif : associer ces trois piliers de façon cohérente afin de proposer un accompagnement global et adapté à chaque profil.</p></div></section>
<?php } elseif('about' === $key) { ?>
<section class="hh-section"><div class="hh-container hh-story"><h2>Mon Histoire</h2><div class="hh-prose"><?php echo wpautop(esc_html(hh_design('story'))); ?></div></div></section>
<section class="hh-section hh-white"><div class="hh-container"><h2 class="hh-section-title">Nos engagements</h2><p class="hh-section-lead">Une démarche naturelle et structurée autour de l'équilibre hormonal, du cycle féminin, du confort intime et de la fertilité.</p><div class="hh-grid hh-grid-four">
<?php foreach(array('Écoute'=>'Comprendre les symptômes, le terrain et les besoins réels.','Naturelle'=>'Des solutions douces, globales et respectueuses du corps.','Personnalisée'=>"Chaque accompagnement s’adapte au profil et aux priorités.",'Complète'=>'Produits, conseils et rendez-vous.') as $title=>$description) { ?><div class="hh-card hh-feature"><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($description); ?></p></div><?php } ?></div></div></section>
<section class="hh-section"><div class="hh-container hh-story"><h2>Qui sommes-nous ?</h2><?php foreach(array('vision'=>'Notre vision','mission'=>'Notre mission','expertise'=>'Notre expertise') as $field=>$label) { if(hh_design($field)) { ?><h3><?php echo esc_html($label); ?></h3><div class="hh-prose"><?php echo wpautop(esc_html(hh_design($field))); ?></div><?php } } ?></div></section>
<?php } elseif('fidelity' === $key) { ?><div class="hh-container hh-section"><img class="hh-fidelity" src="<?php echo esc_url(hh_asset('fidelity.jpg')); ?>" alt="Programme de fidélité Hormone et Harmonie" loading="lazy"></div><?php } ?>
<div class="hh-container hh-page-content"><?php the_content(); wp_link_pages(); ?></div></article>
<?php endwhile; get_footer(); ?>
