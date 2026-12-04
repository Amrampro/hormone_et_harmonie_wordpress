<?php
defined('ABSPATH') || exit;
function hh_shipping_cost($config,$method,$country,$subtotal_cents){
 if(!isset($config[$method]['rates'][$country]))return null;
 $m=$config[$method];
 return $m['threshold']!==null && $subtotal_cents >= $m['threshold'] ? 0 : $m['rates'][$country];
}
function hh_loyalty_percent($count){return $count===0?10:($count===5?15:0);}
function hh_valid_shipping_config($config){
 if(!is_array($config)||count($config)!==2)return false;
 foreach(array('home_delivery','mondial_relay') as $method){
  if(!isset($config[$method])||!array_key_exists('threshold',$config[$method]))return false;
  $m=$config[$method];
  if($m['threshold']!==null&&(!is_int($m['threshold'])||$m['threshold']<0||$m['threshold']>100000000))return false;
  if(!isset($m['rates'])||!is_array($m['rates'])||count($m['rates'])>250)return false;
  foreach($m['rates'] as $country=>$cents)if(!preg_match('/^[A-Z]{2}$/',$country)||!is_int($cents)||$cents<0||$cents>100000000)return false;
 }
 return true;
}
