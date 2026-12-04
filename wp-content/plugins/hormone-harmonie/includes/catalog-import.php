<?php
defined('ABSPATH') || exit;
function hh_catalog_import_report(){
 $path=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/migration/block-5-import.json';
 return is_file($path)?json_decode(file_get_contents($path),true):array();
}
add_action('admin_menu',function(){add_submenu_page('hh-foundations','Import catalogue','Import catalogue','manage_options','hh-catalog-import','hh_catalog_import_screen');});
function hh_catalog_import_screen(){
 if(!current_user_can('manage_options'))return;
 $report=hh_catalog_import_report();
 if(($report['status']??'')==='completed') {
  echo '<div class="wrap"><h1>Catalogue importé</h1><p>'.count($report['products']).' produits, '.count($report['categories']).' catégories et '.count($report['media']).' médias distincts importés. Relance désactivée pour préserver les modifications ultérieures.</p></div>';return;
 }
 echo '<div class="wrap"><h1>Import du catalogue H&H — bloc 5</h1><p>39 produits, 10 catégories. Seules les images référencées seront copiées, avec déduplication par contenu.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_catalog_import">';
 wp_nonce_field('hh_catalog_import');submit_button('Importer le catalogue réel');echo '</form></div>';
}
add_action('admin_post_hh_catalog_import',function(){
 if(!current_user_can('manage_options'))wp_die('Accès refusé');
 check_admin_referer('hh_catalog_import');
 $report=hh_catalog_import_report();
 if(($report['status']??'')==='completed')wp_die('Import déjà terminé. Relance désactivée pour préserver les modifications du catalogue.');
 $path=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/migration/import-catalog.php';
 if(!file_exists($path))wp_die('Source locale absente.');
 define('HH_AUTHORIZED_CATALOG_IMPORT',true);
 $argv=array('--apply');
 header('Content-Type: text/plain; charset=utf-8');
 require $path;
 exit;
});
