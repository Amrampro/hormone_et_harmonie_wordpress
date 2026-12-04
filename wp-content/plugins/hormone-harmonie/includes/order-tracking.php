<?php
defined('ABSPATH')||exit;
add_action('woocommerce_admin_order_data_after_shipping_address',function($order){
 if(!current_user_can('manage_woocommerce'))return;
 wp_nonce_field('hh_tracking_'.$order->get_id(),'hh_tracking_nonce');
 echo '<div class="hh-tracking"><h4>Suivi de livraison H&H</h4><p><label>Numéro de suivi<br><input style="width:100%" name="hh_tracking_number" value="'.esc_attr($order->get_meta('_hh_tracking_number')).'"></label></p><p><label>Lien de suivi HTTPS<br><input type="url" style="width:100%" name="hh_tracking_url" value="'.esc_attr($order->get_meta('_hh_tracking_url')).'"></label></p></div>';
});
add_action('woocommerce_process_shop_order_meta',function($id){
 if(!current_user_can('manage_woocommerce')||!isset($_POST['hh_tracking_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hh_tracking_nonce'])),'hh_tracking_'.$id))return;
 $order=wc_get_order($id);if(!$order)return;
 $number=sanitize_text_field(wp_unslash($_POST['hh_tracking_number']??''));$url=esc_url_raw(wp_unslash($_POST['hh_tracking_url']??''),array('https'));
 $order->update_meta_data('_hh_tracking_number',substr($number,0,190));$order->update_meta_data('_hh_tracking_url',$url);$order->save();
},30);
function hh_tracking_display($order){
 $number=$order->get_meta('_hh_tracking_number');$url=$order->get_meta('_hh_tracking_url');if(!$number&&!$url)return;
 echo '<p><strong>Suivi de livraison :</strong> '.esc_html($number);if($url)echo ' — <a href="'.esc_url($url,array('https')).'" target="_blank" rel="noopener noreferrer">Suivre mon colis</a>';echo '</p>';
}
add_action('woocommerce_order_details_after_order_table','hh_tracking_display');
add_filter('woocommerce_email_order_meta_fields',function($fields,$admin,$order){
 foreach(array('_hh_tracking_number'=>'Numéro de suivi','_hh_tracking_url'=>'Lien de suivi') as $key=>$label)if($order->get_meta($key))$fields[$key]=array('label'=>$label,'value'=>$order->get_meta($key));return $fields;
},10,3);
