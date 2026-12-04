<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){add_submenu_page('hh-foundations','Achat et livraison','Achat et livraison','manage_woocommerce','hh-commerce','hh_commerce_screen');});
function hh_commerce_screen(){
 if(!current_user_can('manage_woocommerce'))return;
 $stripe=get_option('woocommerce_stripe_settings',array());
 echo '<div class="wrap"><h1>Achat, livraison et paiements H&H</h1><p>Configuration : '.(get_option('hh_commerce_configured')?'appliquée':'à appliquer').'. Mondial Relay : '.(hh_relay_ready()?'identifiants présents, connexion à tester':'non configuré').'.</p>';
 echo '<p>Stripe : '.esc_html(($stripe['enabled']??'no')==='yes'?'activé':'désactivé').' ; mode '.esc_html(($stripe['testmode']??'no')==='yes'?'test':'réel').'. Clés de test : '.(!empty($stripe['test_secret_key'])&&!empty($stripe['test_publishable_key'])?'présentes':'incomplètes').'. Aucun secret n’est affiché.</p>';
 echo '<p>La validation Stripe, des webhooks, des factures et des e-mails nécessite des essais distincts. Historique de fidélité : '.(get_option('hh_loyalty_history')?'compteur source repris sans importer les commandes':'à reprendre').'.</p>';
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_commerce_check">';wp_nonce_field('hh_commerce_check');submit_button('Vérifier la livraison et les connexions','secondary');echo '</form>';
 if(!get_option('hh_smtp_migrated')){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_smtp_setup">';wp_nonce_field('hh_smtp_setup');submit_button('Reprendre la configuration SMTP existante','secondary');echo '</form>';}
 if(!get_option('hh_commerce_configured')){
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_commerce_setup">';wp_nonce_field('hh_commerce_setup');submit_button('Appliquer la configuration du bloc 6');echo '</form>';
 }
 $config=hh_shipping_config();if(!$config)$config=json_decode(file_get_contents(__DIR__.'/shipping-source.json'),true);
 echo '<h2>Tarifs de livraison</h2><p>Montants et seuils en centimes. null signifie sans gratuité. Seuls les pays déclarés sont desservis.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hh_shipping_save">';wp_nonce_field('hh_shipping_save');
 echo '<textarea name="config" rows="24" cols="85" spellcheck="false">'.esc_textarea(wp_json_encode($config,JSON_PRETTY_PRINT)).'</textarea>';submit_button('Enregistrer les tarifs');echo '</form></div>';
}
add_action('admin_post_hh_shipping_save',function(){
 if(!current_user_can('manage_woocommerce'))wp_die('Accès refusé');check_admin_referer('hh_shipping_save');
 $data=json_decode(wp_unslash($_POST['config']??''),true);if(!hh_valid_shipping_config($data))wp_die('Configuration invalide. Aucun tarif modifié.');
 update_option('hh_shipping_config',$data,false);WC_Cache_Helper::get_transient_version('shipping',true);
 $zone_id=(int)get_option('hh_shipping_zone_id');if($zone_id){$zone=new WC_Shipping_Zone($zone_id);$countries=array_unique(array_merge(array_keys($data['home_delivery']['rates']),array_keys($data['mondial_relay']['rates'])));$zone->set_zone_locations(array_map(function($code){return (object)array('code'=>$code,'type'=>'country');},$countries));$zone->save();}
 wp_safe_redirect(admin_url('admin.php?page=hh-commerce'));exit;
});
add_action('admin_post_hh_commerce_check',function(){
 if(!current_user_can('manage_woocommerce'))wp_die('Accès refusé');check_admin_referer('hh_commerce_check');
 $path=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/migration/check-commerce-runtime.php';
 if(!is_file($path))wp_die('Outil de contrôle local absent.');
 require $path;exit;
});
add_action('admin_post_hh_smtp_setup',function(){
 if(!current_user_can('manage_options'))wp_die('Accès refusé');check_admin_referer('hh_smtp_setup');
 if(get_option('hh_smtp_migrated'))wp_die('Configuration déjà reprise.');
 $path='C:/Users/Katana/AppData/Local/Temp/HormoneEtHarmony-backups/block6-mail-private.json';
 $m=is_readable($path)?json_decode(file_get_contents($path),true):null;
 if(!$m||!class_exists('WPMailSMTP\\Options'))wp_die('Configuration source ou extension SMTP absente.');
 $options=\WPMailSMTP\Options::init();update_option('hh_smtp_before',$options->get_all_raw(),false);
 $options->set(array('mail'=>array('mailer'=>'smtp','from_email'=>sanitize_email($m['from']),'from_name'=>sanitize_text_field($m['name']),'from_email_force'=>true,'from_name_force'=>true),'smtp'=>array('host'=>$m['host'],'port'=>$m['port'],'encryption'=>$m['secure']?'ssl':'tls','autotls'=>true,'auth'=>true,'user'=>$m['user'],'pass'=>$m['pass'])),false,false);
 update_option('hh_smtp_migrated',gmdate('c'),false);wp_safe_redirect(admin_url('admin.php?page=hh-commerce'));exit;
});
function hh_commerce_setup(){
 if(get_option('hh_commerce_configured'))return;
 $config=json_decode(file_get_contents(__DIR__.'/shipping-source.json'),true);if(!hh_valid_shipping_config($config))throw new Exception('Tarifs source invalides.');
 // Snapshot only changed options/pages; full database backup also exists outside web root.
 $before=array('pages'=>array(),'options'=>array());
 foreach(array('woocommerce_enable_guest_checkout','woocommerce_enable_coupons') as $key)$before['options'][$key]=get_option($key);
 foreach(array('cart'=>'[woocommerce_cart]','checkout'=>'[woocommerce_checkout]') as $key=>$content){
  $id=wc_get_page_id($key);if($id<=0)throw new Exception('Page WooCommerce absente : '.$key);
  $before['pages'][$id]=get_post_field('post_content',$id);
 }
 update_option('hh_commerce_before',$before,false);
 foreach(array('cart'=>'[woocommerce_cart]','checkout'=>'[woocommerce_checkout]') as $key=>$content)wp_update_post(array('ID'=>wc_get_page_id($key),'post_content'=>$content));
 update_option('woocommerce_enable_guest_checkout','yes');update_option('woocommerce_enable_coupons','yes');update_option('hh_shipping_config',$config,false);
 $zone_id=(int)get_option('hh_shipping_zone_id',0);$zone=new WC_Shipping_Zone($zone_id);
 if(!$zone_id){$zone=new WC_Shipping_Zone();$zone->set_zone_name('H&H — pays desservis');$zone->set_zone_order(0);}
 $countries=array_unique(array_merge(array_keys($config['home_delivery']['rates']),array_keys($config['mondial_relay']['rates'])));
 $zone->set_zone_locations(array_map(function($code){return (object)array('code'=>$code,'type'=>'country');},$countries));$zone->save();
 update_option('hh_shipping_zone_id',$zone->get_id(),false);$exists=false;foreach($zone->get_shipping_methods() as $method)if($method->id==='hh_delivery')$exists=true;
 if(!$exists)$zone->add_shipping_method('hh_delivery');
 // Read only the two required source credentials. No Stripe live key is migrated.
 $env_path=dirname(rtrim(ABSPATH,'/\\')).'/reactwebsite/api/.env';$env=array();
 if(is_readable($env_path))foreach(file($env_path,FILE_IGNORE_NEW_LINES) as $line){
  if(preg_match('/^\s*(MR_ENSEIGNE|MR_PRIVATE_KEY)\s*=\s*(.*)$/',$line,$m)){
   $value=trim($m[2]);if(strlen($value)>1&&(($value[0]==='"'&&substr($value,-1)==='"')||($value[0]==="'"&&substr($value,-1)==="'")))$value=substr($value,1,-1);
   $env[$m[1]]=$value;
  }
 }
 if(!empty($env['MR_ENSEIGNE'])&&!empty($env['MR_PRIVATE_KEY']))update_option('hh_relay_credentials',array('merchant'=>$env['MR_ENSEIGNE'],'key'=>$env['MR_PRIVATE_KEY']),false);
 $history_path='C:/Users/Katana/AppData/Local/Temp/HormoneEtHarmony-backups/block6-loyalty-private.json';
 if(is_readable($history_path)){$history=json_decode(file_get_contents($history_path),true);if(!empty($history['secret'])&&isset($history['index']))update_option('hh_loyalty_history',$history,false);}
 WC_Cache_Helper::get_transient_version('shipping',true);update_option('hh_commerce_configured',gmdate('c'),false);
}
add_action('admin_post_hh_commerce_setup',function(){
 if(!current_user_can('manage_woocommerce'))wp_die('Accès refusé');check_admin_referer('hh_commerce_setup');
 try{hh_commerce_setup();}catch(Throwable $e){wp_die(esc_html($e->getMessage()));}
 wp_safe_redirect(admin_url('admin.php?page=hh-commerce'));exit;
});
