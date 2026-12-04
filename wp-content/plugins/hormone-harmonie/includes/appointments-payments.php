<?php
defined('ABSPATH')||exit;
function hh_ap_mode(){return (get_option('woocommerce_stripe_settings',array())['testmode']??'yes')==='yes'?'test':'live';}
function hh_ap_stripe_key($mode){$s=get_option('woocommerce_stripe_settings',array());return $s[$mode==='test'?'test_secret_key':'secret_key']??'';}
function hh_ap_stripe($path,$mode,$body=null,$idempotency=''){
 $key=hh_ap_stripe_key($mode);if(!$key)throw new RuntimeException('Paiement non configuré.');
 $args=array('method'=>$body===null?'GET':'POST','timeout'=>20,'headers'=>array('Authorization'=>'Bearer '.$key,'Stripe-Version'=>'2024-06-20'));
 if($body!==null){$args['headers']['Content-Type']='application/x-www-form-urlencoded';$args['body']=http_build_query($body);}
 if($idempotency)$args['headers']['Idempotency-Key']=$idempotency;
 $r=wp_remote_request('https://api.stripe.com/v1/'.$path,$args);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)>=300)throw new RuntimeException('Le service de paiement est momentanément indisponible. Votre créneau reste protégé ; réessayez depuis votre réservation.');
 $data=json_decode(wp_remote_retrieve_body($r),true);if(!is_array($data)||isset($data['error']))throw new RuntimeException('Réponse de paiement invalide.');return $data;
}
function hh_ap_checkout($booking){
 global $wpdb;if($booking['state']!=='pending')return;
 if($booking['session_id'])return;
 $url=hh_ap_link($booking['token']);
 $session=hh_ap_stripe('checkout/sessions',$booking['stripe_mode'],array('mode'=>'payment','payment_method_types'=>array('card'),'customer_email'=>$booking['email'],'locale'=>'fr','metadata'=>array('kind'=>'hh_wp_appointment','reference'=>$booking['reference']),'line_items'=>array(array('quantity'=>1,'price_data'=>array('currency'=>'eur','unit_amount'=>(int)$booking['cents'],'product_data'=>array('name'=>'Réservation de consultation')))),'expires_at'=>(int)$booking['expires'],'success_url'=>$url,'cancel_url'=>$url),$booking['reference']);
 if(empty($session['id'])||empty($session['url'])||parse_url($session['url'],PHP_URL_HOST)!=='checkout.stripe.com'||parse_url($session['url'],PHP_URL_SCHEME)!=='https')throw new RuntimeException('Lien de paiement indisponible.');
 if($wpdb->update(hh_ap_table('bookings'),array('session_id'=>$session['id'],'checkout_url'=>$session['url']),array('id'=>$booking['id'],'state'=>'pending'))===false)throw new RuntimeException('Enregistrement du paiement indisponible.');
}
function hh_ap_reconcile($booking){
 global $wpdb;if($booking['state']!=='pending')return $booking;
 if(!$booking['session_id']){hh_ap_checkout($booking);$booking=hh_ap_booking($booking['token']);}
 $session=hh_ap_stripe('checkout/sessions/'.rawurlencode($booking['session_id']),$booking['stripe_mode']);
 return hh_ap_apply_payment($booking,$session);
}
function hh_ap_apply_payment($booking,$session){
 global $wpdb;
 if(($session['id']??'')!==$booking['session_id']||($session['metadata']['kind']??'')!=='hh_wp_appointment'||($session['metadata']['reference']??'')!==$booking['reference']||(int)($session['amount_total']??-1)!==(int)$booking['cents']||($session['currency']??'')!=='eur'||(bool)($session['livemode']??true)!==($booking['stripe_mode']==='live'))throw new RuntimeException('Paiement incohérent : réservation conservée en attente.');
 $paid=($session['payment_status']??'')==='paid';$expired=($session['status']??'')==='expired'&&!$paid;
 if(!$paid&&!$expired)return $booking;
 $b=hh_ap_table('bookings');$s=hh_ap_table('slots');hh_ap_query('START TRANSACTION');
 try{
  $current=$wpdb->get_row($wpdb->prepare("SELECT * FROM $b WHERE id=%d FOR UPDATE",$booking['id']),ARRAY_A);
  $slot=$wpdb->get_row($wpdb->prepare("SELECT * FROM $s WHERE id=%s FOR UPDATE",$booking['slot_id']),ARRAY_A);
  if($current['state']==='pending'){
   if((int)$slot['booking_id']!==(int)$current['id'])throw new RuntimeException('Créneau incohérent : vérification administrateur requise.');
   hh_ap_query($wpdb->prepare("UPDATE $b SET state=%s WHERE id=%d",$paid?'confirmed':'expired',$current['id']));
   if($paid)hh_ap_query($wpdb->prepare("UPDATE $s SET status='booked' WHERE id=%s",$slot['id']));
   else hh_ap_query($wpdb->prepare("UPDATE $s SET status='available',booking_id=NULL WHERE id=%s",$slot['id']));
  }
  hh_ap_query('COMMIT');
 }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
 $result=hh_ap_booking($booking['token']);if($result['state']==='confirmed')hh_ap_email($result);return $result;
}
add_filter('cron_schedules',function($s){$s['hh_five_minutes']=array('interval'=>300,'display'=>'Toutes les cinq minutes');return $s;});
add_action('hh_ap_refresh',function(){
 if(!get_option('hh_ap_ready'))return;global $wpdb;
 $rows=$wpdb->get_results('SELECT * FROM '.hh_ap_table('bookings')." WHERE state='pending' ORDER BY created LIMIT 20",ARRAY_A);
 foreach($rows as $row)try{hh_ap_reconcile($row);}catch(Throwable $e){/* Fail closed; never release on the local clock alone. */}
 $emails=$wpdb->get_results('SELECT * FROM '.hh_ap_table('bookings')." WHERE state='confirmed' AND email_sent IS NULL ORDER BY created LIMIT 10",ARRAY_A);foreach($emails as $row)hh_ap_email($row);
});
// Consultation sessions are not WooCommerce orders. Handle them before the
// gateway defers order-less sessions, while retaining strict signature checks.
add_action('woocommerce_api_wc_stripe',function(){
 if(!get_option('hh_ap_ready'))return;
 $body=file_get_contents('php://input');$event=json_decode($body,true);
 $session=$event['data']['object']??array();
 if(($session['metadata']['kind']??'')!=='hh_wp_appointment'||!in_array($event['type']??'',array('checkout.session.completed','checkout.session.expired','checkout.session.async_payment_succeeded'),true))return;
 global $wpdb;$booking=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.hh_ap_table('bookings').' WHERE session_id=%s',$session['id']??''),ARRAY_A);
 if(!$booking)return;
 $settings=get_option('woocommerce_stripe_settings',array());
 $secret=$settings[$booking['stripe_mode']==='test'?'test_webhook_secret':'webhook_secret']??'';
 $header=$_SERVER['HTTP_STRIPE_SIGNATURE']??'';$timestamp=0;$signatures=array();
 foreach(explode(',',$header) as $part){$pair=explode('=',trim($part),2);if(count($pair)!==2)continue;if($pair[0]==='t'&&ctype_digit($pair[1]))$timestamp=(int)$pair[1];if($pair[0]==='v1')$signatures[]=$pair[1];}
 $valid=false;
 if($secret&&$timestamp&&abs(time()-$timestamp)<=300){$expected=hash_hmac('sha256',$timestamp.'.'.$body,$secret);foreach($signatures as $signature)if(hash_equals($expected,$signature))$valid=true;}
 if(!$valid){status_header(400);exit;}
 if((bool)($event['livemode']??true)!==($booking['stripe_mode']==='live')){status_header(400);exit;}
 try{hh_ap_reconcile($booking);status_header(200);}catch(Throwable $e){status_header(503);}
 exit;
},5);
add_action('wc_stripe_webhook_received',function($type,$notification){
 if(!get_option('hh_ap_ready')||!in_array($type,array('checkout.session.completed','checkout.session.expired','checkout.session.async_payment_succeeded'),true))return;
 $session=$notification->data->object??null;if(!$session||($session->metadata->kind??'')!=='hh_wp_appointment')return;
 global $wpdb;$booking=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.hh_ap_table('bookings').' WHERE session_id=%s',$session->id),ARRAY_A);
 if($booking)hh_ap_reconcile($booking);
},10,2);
