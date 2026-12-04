<?php
defined('ABSPATH') || exit;
function hh_practice_notification_email() {
    if (!class_exists(\WPMailSMTP\Options::class)) {
        return '';
    }
    $address = \WPMailSMTP\Options::init()->get('mail', 'from_email');
    return is_email($address) ? $address : '';
}

add_filter('woocommerce_email_recipient_new_order', function ($recipients) {
    $address = hh_practice_notification_email();
    $existing = array_map('trim', explode(',', $recipients));
    if (!$address || in_array(strtolower($address), array_map('strtolower', $existing), true)) {
        return $recipients;
    }
    $existing[] = $address;
    return implode(', ', array_filter($existing));
});

require_once __DIR__.'/commerce-rules.php';
// Require the full address/relay selection step before payment.
add_filter('wc_stripe_show_payment_request_on_cart','__return_false',999);
add_filter('wc_stripe_show_payment_request_on_checkout','__return_false',999);
add_filter('wc_stripe_hide_payment_request_on_product_page','__return_true',999);
function hh_shipping_config(){return get_option('hh_shipping_config',array());}
add_action('woocommerce_cart_emptied',function(){if(WC()->session)foreach(array('hh_identity','hh_relay_results','hh_relay_last') as $key)WC()->session->__unset($key);});
add_action('woocommerce_shipping_init',function(){
 class HH_Shipping extends WC_Shipping_Method {
  public function __construct($instance_id=0){
   $this->id='hh_delivery';$this->instance_id=absint($instance_id);
   $this->method_title='Livraison H&H';$this->title='Livraison H&H';$this->enabled='yes';
   $this->supports=array('shipping-zones');
  }
  public function calculate_shipping($package=array()){
   $country=$package['destination']['country']??'';$subtotal=0;
   foreach($package['contents']??array() as $item)$subtotal+=(float)$item['line_subtotal'];
   foreach(array('home_delivery'=>'Livraison à domicile','mondial_relay'=>'Mondial Relay — Point relais') as $method=>$label){
    $cost=hh_shipping_cost(hh_shipping_config(),$method,$country,(int)round($subtotal*100));
    if($cost===null)continue;
    if($method==='mondial_relay'&&!hh_relay_ready())continue;
    $this->add_rate(array('id'=>$this->get_rate_id($method),'label'=>$label,'cost'=>$cost/100,'package'=>$package,'meta_data'=>array('hh_mode'=>$method)));
   }
  }
 }
});
add_filter('woocommerce_shipping_methods',function($methods){$methods['hh_delivery']='HH_Shipping';return $methods;});
function hh_paid_order_count($email,$phone){
 $ids=array();$base=array('status'=>array('processing','completed'),'limit'=>-1,'return'=>'ids');
 if(is_email($email))$ids=array_merge($ids,wc_get_orders($base+array('billing_email'=>strtolower(trim($email)))));
 if($phone!=='')$ids=array_merge($ids,wc_get_orders($base+array('billing_phone'=>trim($phone))));
 $history=get_option('hh_loyalty_history',array());$old=array();
 if(!empty($history['secret']))foreach(array('email'=>strtolower(trim($email)),'phone'=>trim($phone)) as $type=>$value){
  if($value==='')continue;$hash=hash_hmac('sha256',$type.':'.$value,$history['secret']);
  $old=array_merge($old,$history['index'][$hash]??array());
 }
 $imported=array();
 foreach(array_unique($ids) as $id){$order=wc_get_order($id);if($order && $order->get_meta('_hh_source_order_id')){$source=$order->get_meta('_hh_source_order_id');$imported[]=$source;if(!empty($history['secret']))$imported[]=hash_hmac('sha256','order:'.$source,$history['secret']);}}
 return count(array_unique($ids))+count(array_diff(array_unique($old),$imported));
}
function hh_checkout_identity(){
 return WC()->session ? WC()->session->get('hh_identity',array('email'=>'','phone'=>'')) : array('email'=>'','phone'=>'');
}
function hh_current_discount(){
 $identity=hh_checkout_identity();
 return is_email($identity['email'])?hh_loyalty_percent(hh_paid_order_count($identity['email'],$identity['phone'])):0;
}
add_action('woocommerce_checkout_update_order_review',function($posted){
 parse_str($posted,$data);
 WC()->session->set('hh_identity',array('email'=>sanitize_email($data['billing_email']??''),'phone'=>sanitize_text_field($data['billing_phone']??'')));
});
add_filter('woocommerce_get_shop_coupon_data',function($data,$code){
 if($code!=='hh-fidelite')return $data;
 return array('id'=>0,'discount_type'=>'percent','amount'=>hh_current_discount(),'individual_use'=>true,'free_shipping'=>false,'virtual'=>true);
},10,2);
add_action('woocommerce_before_calculate_totals',function($cart){
 if(is_admin()&&!wp_doing_ajax())return;
 $percent=hh_current_discount();
 if(!$percent){if($cart->has_discount('hh-fidelite'))$cart->remove_coupon('hh-fidelite');return;}
 // Exactly one automatic reduction on merchandise; shipping remains unaffected.
 foreach($cart->get_applied_coupons() as $code)if($code!=='hh-fidelite')$cart->remove_coupon($code);
 if(!$cart->has_discount('hh-fidelite'))$cart->apply_coupon('hh-fidelite');
},20);
add_filter('woocommerce_coupon_is_valid',function($valid,$coupon){
 if($coupon->get_code()==='hh-fidelite'&&!hh_current_discount())return false;
 return $valid;
},10,2);
add_filter('woocommerce_cart_totals_coupon_label',function($label,$coupon){return $coupon->get_code()==='hh-fidelite'?'Avantage fidélité H&H':$label;},10,2);
add_filter('woocommerce_checkout_fields',function($fields){$fields['billing']['billing_phone']['required']=true;return $fields;},999);
add_filter('option_woocommerce_checkout_phone_field',function(){return 'required';});
add_action('woocommerce_checkout_before_order_review',function(){echo '<p class="hh-note">Votre avantage fidélité est calculé après saisie de votre e-mail et de votre téléphone : −10 % sur la première commande, −15 % sur la sixième commande payée.</p>';});
add_action('woocommerce_after_checkout_validation',function($data,$errors){
 $old=hh_checkout_identity();$new=array('email'=>sanitize_email($data['billing_email']??''),'phone'=>sanitize_text_field($data['billing_phone']??''));
 if($old!==$new){WC()->session->set('hh_identity',$new);WC()->cart->calculate_totals();$errors->add('hh_refresh','Vos coordonnées ont changé. Vérifiez le total actualisé puis confirmez à nouveau.');}
 if(strlen(preg_replace('/\D/','',$new['phone']))<6)$errors->add('hh_phone','Veuillez renseigner un numéro de téléphone valide.');
},10,2);
require_once __DIR__.'/relay.php';
require_once __DIR__.'/commerce-admin.php';
require_once __DIR__.'/order-tracking.php';
