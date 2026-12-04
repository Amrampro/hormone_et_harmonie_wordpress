<?php
defined('ABSPATH') || exit;

add_filter('woocommerce_order_number', function ($number, $order) {
    return $order->get_meta('_hh_source_order_number') ?: $number;
}, 10, 2);
add_action('woocommerce_admin_order_data_after_shipping_address',function($order){
    $source=$order->get_meta('_hh_source_order_id');if(!$source)return;
    echo '<p><strong>Référence historique React :</strong><br>'.esc_html($source).'</p>';
    $shipping=$order->get_meta('_hh_source_shipping');
    if(!empty($shipping['relay_point_id']))echo '<p><strong>Point relais historique :</strong><br>'.esc_html($shipping['relay_point_id'].' — '.($shipping['relay_point_name']??'')).'<br>'.esc_html($shipping['relay_point_address']??'').'</p>';
    echo '<p>Paiement historique conservé. Aucun nouvel encaissement à effectuer.</p>';
});

/** Explicit local migration. Never calls payment_complete or a payment gateway. */
function hh_import_old_orders($data) {
    if (!class_exists('WC_Order')) throw new RuntimeException('WooCommerce indisponible.');
    if (!add_option('hh_order_import_lock', time(), '', false)) throw new RuntimeException('Import déjà en cours.');
    $block_mail = function () { return false; };
    add_filter('pre_wp_mail', $block_mail, PHP_INT_MAX);
    $created = 0; $skipped = 0;
    try {
        foreach ($data['orders'] as $row) {
            $existing = wc_get_orders(array('limit'=>1, 'return'=>'ids', 'meta_query'=>array(array('key'=>'_hh_source_order_id','value'=>$row['id']))));
            if ($existing) { $skipped++; continue; }
            $lines = array_values(array_filter($data['order_items'], fn($i)=>$i['order_id']===$row['id']));
            $addresses = array_values(array_filter($data['order_addresses'], fn($i)=>$i['order_id']===$row['id']));
            $payments = array_values(array_filter($data['order_payments'], fn($i)=>$i['order_id']===$row['id']));
            $ships = array_values(array_filter($data['order_shipping'], fn($i)=>$i['order_id']===$row['id']));
            $sub = (int)$row['subtotal_amount']; $discount = (int)$row['discount_amount'];
            if (!$lines || count($addresses)!==1 || count($payments)!==1 || array_sum(array_column($lines,'line_total'))!==$sub || $sub-$discount+(int)$row['shipping_amount']!==(int)$row['total_amount'] || (int)$payments[0]['amount']!==(int)$row['total_amount'] || $payments[0]['status']!=='succeeded' || !in_array($row['status'],array('delivered','processing'),true)) {
                throw new RuntimeException('Incohérence des données source : import arrêté.');
            }
            $order = new WC_Order();
            $order->set_created_via('hh_legacy_import');
            $order->set_currency(strtoupper($row['currency']));
            $order->set_status($row['status']==='delivered'?'completed':'processing');
            $order->set_date_created($row['created_at']);
            $order->set_date_paid($payments[0]['created_at']);
            if ($row['status']==='delivered') $order->set_date_completed($row['updated_at']);
            $a = $addresses[0]; $name = preg_split('/\s+/',trim($a['full_name']),2);
            $address = array('first_name'=>$name[0]??'', 'last_name'=>$name[1]??'', 'email'=>$a['email'], 'phone'=>$a['phone'], 'country'=>strtoupper($a['country']), 'city'=>$a['city'], 'postcode'=>$a['postal_code'], 'address_1'=>$a['address1'], 'address_2'=>$a['address2']??'');
            $order->set_address($address,'billing'); $order->set_address($address,'shipping');
            $customer = get_user_by('email',$a['email']);
            if ($customer && in_array('customer',$customer->roles,true)) $order->set_customer_id($customer->ID);
            $allocated = 0; $cumulative = 0;
            foreach ($lines as $line) {
                $item = new WC_Order_Item_Product();
                $products = get_posts(array('post_type'=>'product','post_status'=>'any','fields'=>'ids','posts_per_page'=>1,'meta_key'=>'_hh_source_id','meta_value'=>$line['product_id']));
                if ($products) $item->set_product_id($products[0]);
                $item->set_name($line['product_name']); $item->set_quantity((int)$line['quantity']);
                $cumulative += (int)$line['line_total']; $next = (int)round($discount*$cumulative/$sub); $part=$next-$allocated; $allocated=$next;
                $item->set_subtotal($line['line_total']/100); $item->set_total(($line['line_total']-$part)/100);
                $item->add_meta_data('_hh_source_item_id',$line['id']); $order->add_item($item);
            }
            $shipping = new WC_Order_Item_Shipping();
            $shipping->set_method_title($row['shipping_method']==='mondial_relay'?'Mondial Relay (historique)':'Livraison à domicile (historique)');
            $shipping->set_method_id('hh_legacy_shipping'); $shipping->set_total($row['shipping_amount']/100); $order->add_item($shipping);
            $order->set_shipping_total($row['shipping_amount']/100); $order->set_discount_total($discount/100); $order->set_total($row['total_amount']/100);
            $order->set_payment_method('hh_legacy'); $order->set_payment_method_title('Stripe — paiement historique');
            $order->update_meta_data('_hh_source_order_id',$row['id']);
            $order->update_meta_data('_hh_source_order_number',$row['order_number']);
            $order->update_meta_data('_hh_source_status',$row['status']);
            $order->update_meta_data('_hh_source_payment',$payments[0]);
            $order->update_meta_data('_hh_source_shipping',$ships[0]??array());
            $order->update_meta_data('_hh_source_shipping_status',$row['shipping_status']);
            $order->update_meta_data('_hh_source_coupon',$row['coupon_code']??'');
            $order->update_meta_data('_hh_tracking_number',$row['shipping_tracking_number'] ?: ($ships[0]['tracking_number']??''));
            $order->update_meta_data('_hh_tracking_url',$row['shipping_tracking_url'] ?: ($ships[0]['tracking_url']??''));
            $order->update_meta_data('_order_stock_reduced','yes');
            $order->update_meta_data('_recorded_sales','yes');
            $order->save();
            $order->add_order_note('Commande importée de React/Node. Paiement déjà encaissé historiquement. Aucun nouvel encaissement, e-mail ou mouvement de stock.');
            $created++;
        }
        $result=array('created'=>$created,'existing'=>$skipped,'date'=>current_time('mysql'));
        update_option('hh_order_import_result',$result,false); return $result;
    } finally { remove_filter('pre_wp_mail',$block_mail,PHP_INT_MAX); delete_option('hh_order_import_lock'); }
}

add_action('admin_menu',function(){add_submenu_page('hh-foundations','Commandes historiques','Commandes historiques','manage_woocommerce','hh-old-orders',function(){
    if (!current_user_can('manage_woocommerce')) return;
    echo '<div class="wrap"><h1>Commandes historiques</h1><p>Migration des commandes React/Node vers WooCommerce, sans nouvel encaissement ni envoi d’e-mail.</p>';
    $r=get_option('hh_order_import_result'); if($r) echo '<div class="notice notice-success"><p>'.(int)$r['created'].' commande(s) importée(s), '.(int)$r['existing'].' déjà présentes. '.esc_html($r['date']).'</p></div>';
    echo '<p><a class="button" href="'.esc_url(admin_url('admin.php?page=wc-orders')).'">Voir les commandes WooCommerce</a></p>';
    if (is_readable('C:/Users/Katana/AppData/Local/Temp/HormoneEtHarmony-backups/orders-private.json')) {
        echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="hh_old_orders">';wp_nonce_field('hh_old_orders');submit_button('Importer les commandes historiques');echo '</form>';
    } else echo '<p>Source locale indisponible. Les commandes déjà importées restent accessibles dans WooCommerce.</p>';
    echo '</div>';
});});
add_action('admin_post_hh_old_orders',function(){
    if(!current_user_can('manage_woocommerce'))wp_die('Accès refusé.',403);check_admin_referer('hh_old_orders');
    try { $data=json_decode(file_get_contents('C:/Users/Katana/AppData/Local/Temp/HormoneEtHarmony-backups/orders-private.json'),true,512,JSON_THROW_ON_ERROR);hh_import_old_orders($data); }
    catch(Throwable $e){wp_die(esc_html($e->getMessage()));}
    wp_safe_redirect(admin_url('admin.php?page=hh-old-orders'));exit;
});
