<?php
defined('ABSPATH') || exit;
function hh_relay_ready(){ $c=get_option('hh_relay_credentials',array());return !empty($c['merchant'])&&!empty($c['key']); }
function hh_relay_search($country,$postcode){
 if(!hh_relay_ready())return new WP_Error('configuration','La recherche de points relais n’est pas encore configurée.');
 if(!preg_match('/^[A-Z]{2}$/',$country)||!preg_match('/^[A-Za-z0-9 -]{3,12}$/',$postcode))return new WP_Error('address','Pays ou code postal invalide.');
 if(!isset(hh_shipping_config()['mondial_relay']['rates'][$country]))return new WP_Error('country','Point relais indisponible dans ce pays.');
 $cache='hh_relay_'.md5($country.'|'.$postcode);$cached=get_transient($cache);if(is_array($cached))return $cached;
 $credentials=get_option('hh_relay_credentials');
 // Same WSI3 method and signature order as the source application's active route.
 $p=array('Enseigne'=>$credentials['merchant'],'Pays'=>$country,'NumPointRelais'=>'','Ville'=>'','CP'=>$postcode,'Latitude'=>'','Longitude'=>'','Taille'=>'','Poids'=>'','Action'=>'','DelaiEnvoi'=>'','RayonRecherche'=>'20','TypeActivite'=>'','NACE'=>'');
 $p['Security']=strtoupper(md5(implode('',$p).$credentials['key']));$fields='';
 foreach($p as $key=>$value)$fields.='<'.$key.'>'.htmlspecialchars($value,ENT_XML1|ENT_QUOTES,'UTF-8').'</'.$key.'>';
 $body='<?xml version="1.0" encoding="utf-8"?><soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><WSI3_PointRelais_Recherche xmlns="http://www.mondialrelay.fr/webservice/">'.$fields.'</WSI3_PointRelais_Recherche></soap:Body></soap:Envelope>';
 $response=wp_remote_post('https://api.mondialrelay.com/WebService.asmx',array('timeout'=>20,'headers'=>array('Content-Type'=>'text/xml; charset=utf-8','SOAPAction'=>'http://www.mondialrelay.fr/webservice/WSI3_PointRelais_Recherche'),'body'=>$body));
 if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return new WP_Error('relay','Le service Mondial Relay est indisponible. Réessayez plus tard ou choisissez la livraison à domicile.');
 $xml=wp_remote_retrieve_body($response);
 if(!class_exists('DOMDocument')||stripos($xml,'<!DOCTYPE')!==false)return new WP_Error('xml','Réponse transporteur invalide.');
 $dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$ok=$dom->loadXML($xml,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($previous);
 if(!$ok)return new WP_Error('xml','Réponse transporteur invalide.');
 $xp=new DOMXPath($dom);$points=array();
 foreach($xp->query('//*[local-name()="PointRelais_Details"]') as $node){
  $get=function($key)use($xp,$node){return trim($xp->evaluate('string(./*[local-name()="'.$key.'"])',$node));};
  $id=$get('Num');if(!$id||strtoupper($get('Pays'))!==$country||!in_array($get('STAT'),array('','0'),true))continue;
  $points[$id]=array('id'=>$id,'name'=>$get('LgAdr1'),'address'=>trim($get('LgAdr3').' '.$get('LgAdr4')),'postcode'=>$get('CP'),'city'=>$get('Ville'),'country'=>$country);
  if(count($points)>=20)break;
 }
 if(!$points)return new WP_Error('empty','Aucun point relais disponible pour ce code postal. Vérifiez votre adresse ou choisissez la livraison à domicile.');
 set_transient($cache,$points,10*MINUTE_IN_SECONDS);return $points;
}
add_action('wp_ajax_hh_relay_points','hh_relay_ajax');add_action('wp_ajax_nopriv_hh_relay_points','hh_relay_ajax');
function hh_relay_ajax(){
 check_ajax_referer('hh_relay','nonce');
 if(!WC()->session||!WC()->cart||WC()->cart->is_empty())wp_send_json_error(array('message'=>'Ajoutez un produit au panier.'),400);
 $country=strtoupper(sanitize_text_field(wp_unslash($_POST['country']??'')));$postcode=trim(sanitize_text_field(wp_unslash($_POST['postcode']??'')));
 $last=(int)WC()->session->get('hh_relay_last',0);if(time()-$last<2)wp_send_json_error(array('message'=>'Veuillez patienter avant une nouvelle recherche.'),429);
 WC()->session->set('hh_relay_last',time());WC()->session->__unset('hh_relay_results');
 $points=hh_relay_search($country,$postcode);
 if(is_wp_error($points))wp_send_json_error(array('message'=>$points->get_error_message()),400);
 WC()->session->set('hh_relay_results',array('country'=>$country,'postcode'=>$postcode,'points'=>$points,'expires'=>time()+1800));
 wp_send_json_success(array('points'=>array_values($points)));
}
add_action('woocommerce_review_order_after_shipping',function(){
 $selected=WC()->session->get('chosen_shipping_methods',array());$relay=false;foreach($selected as $m)if(strpos($m,':mondial_relay')!==false)$relay=true;
 if(!$relay)return;
 echo '<tr><td colspan="2"><section class="hh-relay"><h3>Choisissez votre point relais</h3><p>La recherche utilise le pays et le code postal de livraison saisis ci-dessus.</p><button type="button" class="button" id="hh-find-relay">Rechercher les points relais</button><p id="hh-relay-message" role="status"></p><label for="hh-relay-point">Point relais <abbr title="obligatoire">*</abbr></label><select id="hh-relay-point" name="hh_relay_point" required><option value="">Sélectionnez un point relais</option></select></section></td></tr>';
});
add_action('wp_enqueue_scripts',function(){if(!function_exists('is_checkout')||!is_checkout()||is_order_received_page())return;
 wp_enqueue_script('hh-checkout',plugins_url('../assets/checkout.js',__FILE__),array('jquery','wc-checkout'),'0.6.0',true);
 wp_localize_script('hh-checkout','hhCheckout',array('ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('hh_relay')));
});
function hh_selected_relay($data){
 $selected=WC()->session->get('chosen_shipping_methods',array());$relay=false;foreach($selected as $m)if(strpos($m,':mondial_relay')!==false)$relay=true;
 if(!$relay)return null;
 $prefix=!empty($data['ship_to_different_address'])?'shipping_':'billing_';
 $country=$data[$prefix.'country']??'';$postcode=trim($data[$prefix.'postcode']??'');
 $stored=WC()->session->get('hh_relay_results',array());$id=sanitize_text_field(wp_unslash($_POST['hh_relay_point']??''));
 if(($stored['country']??'')!==$country||strcasecmp($stored['postcode']??'',$postcode)!==0||($stored['expires']??0)<time()||!isset($stored['points'][$id]))return new WP_Error('relay','Recherchez et sélectionnez un point relais correspondant à votre adresse de livraison.');
 return $stored['points'][$id];
}
add_action('woocommerce_after_checkout_validation',function($data,$errors){$point=hh_selected_relay($data);if(is_wp_error($point))$errors->add('hh_relay',$point->get_error_message());},20,2);
add_action('woocommerce_checkout_create_order',function($order,$data){
 $point=hh_selected_relay($data);if(is_wp_error($point))throw new Exception($point->get_error_message());
 if($point)$order->update_meta_data('_hh_relay_point',$point);
},10,2);
function hh_order_relay_details($order){
 $p=$order->get_meta('_hh_relay_point');if(!is_array($p))return;
 echo '<p><strong>Point relais :</strong> '.esc_html(implode(' — ',array($p['id'],$p['name'],$p['address'],$p['postcode'].' '.$p['city'],$p['country']))).'</p>';
}
add_action('woocommerce_admin_order_data_after_shipping_address','hh_order_relay_details');
add_action('woocommerce_order_details_after_customer_details','hh_order_relay_details');
add_filter('woocommerce_email_order_meta_fields',function($fields,$admin,$order){$p=$order->get_meta('_hh_relay_point');if(is_array($p))$fields['hh_relay']=array('label'=>'Point relais','value'=>implode(' — ',$p));return $fields;},10,3);
