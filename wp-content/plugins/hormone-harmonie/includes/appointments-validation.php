<?php
defined('ABSPATH')||exit;
function hh_ap_reasons(){return array('medical_followup'=>'Compléter mon suivi médical','natural_approach'=>'Approche naturelle complémentaire','lifestyle'=>'Hygiène de vie','baby_project'=>'Projet bébé','other'=>'Autre');}
function hh_ap_platforms(){return array('default'=>'Conserver le lien prévu','whatsapp'=>'WhatsApp','google_meet'=>'Google Meet','zoom'=>'Zoom');}
function hh_ap_price($value){
 if(!is_scalar($value)||!preg_match('/^\d+(\.\d{1,2})?$/',trim((string)$value)))throw new InvalidArgumentException('Prix invalide.');
 $cents=(int)round((float)$value*100);if($cents>99999999||($cents>0&&$cents<50))throw new InvalidArgumentException('Prix : 0 € ou au moins 0,50 €.');return $cents;
}
function hh_ap_time($date,$time){
 if(!is_string($date)||!is_string($time))throw new InvalidArgumentException('Date invalide.');
 $value=$date.' '.substr($time,0,5);$d=DateTimeImmutable::createFromFormat('!Y-m-d H:i',$value,new DateTimeZone('Europe/Brussels'));
 if(!$d||$d->format('Y-m-d H:i')!==$value)throw new InvalidArgumentException('Date ou heure invalide (heure de Bruxelles).');return $d->getTimestamp();
}
function hh_ap_url($url){
 if($url==='')return '';if(!is_string($url)||strlen($url)>1000)throw new InvalidArgumentException('Lien de réunion invalide.');
 $p=parse_url($url);if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass']))throw new InvalidArgumentException('Le lien de réunion doit être une URL HTTPS.');return $url;
}
function hh_ap_validate($input){
 $out=array();foreach(array('service_id'=>36,'slot_id'=>36,'first_name'=>100,'last_name'=>100,'email'=>190,'phone'=>30,'main_concern'=>10000,'exams_description'=>10000,'diagnosis_details'=>10000,'consultation_reason_other'=>2000) as $key=>$max){
  $value=$input[$key]??'';if(!is_string($value)||mb_strlen(trim($value))>$max)throw new InvalidArgumentException('Champ invalide ou trop long : '.$key);$out[$key]=trim($value);
 }
 foreach(array('service_id','slot_id','first_name','last_name','email','main_concern') as $key)if($out[$key]==='')throw new InvalidArgumentException('Champ obligatoire : '.$key);
 if(!filter_var($out['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('E-mail invalide.');
 foreach(array('baby_project','consulted_professional','has_diagnosis') as $key){if(!in_array($input[$key]??null,array('0','1'),true))throw new InvalidArgumentException('Répondez par oui ou non à toutes les questions.');$out[$key]=(int)$input[$key];}
 $age=filter_var($input['age']??null,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1,'max_range'=>120)));if($age===false)throw new InvalidArgumentException('Âge attendu : de 1 à 120 ans.');$out['age']=$age;
 if(!in_array($input['gender']??null,array('female','male'),true))throw new InvalidArgumentException('Sélectionnez Femme ou Homme.');$out['gender']=$input['gender'];
 $out['platform_preference']=$input['platform_preference']??'default';if(!is_string($out['platform_preference'])||!isset(hh_ap_platforms()[$out['platform_preference']]))throw new InvalidArgumentException('Plateforme invalide.');
 $reasons=$input['consultation_reasons']??array();if(!is_array($reasons)||!$reasons||count($reasons)>5)throw new InvalidArgumentException('Sélectionnez au moins un motif.');
 foreach($reasons as $reason)if(!is_string($reason)||!isset(hh_ap_reasons()[$reason]))throw new InvalidArgumentException('Motif invalide.');$out['consultation_reasons']=array_values(array_unique($reasons));
 if($out['has_diagnosis']&&!$out['diagnosis_details'])throw new InvalidArgumentException('Précisez le diagnostic.');if(!$out['has_diagnosis'])$out['diagnosis_details']='';
 if(in_array('other',$reasons,true)&&!$out['consultation_reason_other'])throw new InvalidArgumentException('Précisez votre autre motif.');if(!in_array('other',$reasons,true))$out['consultation_reason_other']='';
 return $out;
}
function hh_ap_file_type($bytes){
 $size=strlen($bytes);if(!$size||$size>5*1024*1024)throw new InvalidArgumentException('Chaque document doit faire de 1 octet à 5 Mo.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
 if($mime==='application/pdf'&&substr($bytes,0,5)==='%PDF-')return $mime;
 if(in_array($mime,array('image/jpeg','image/png'),true)&&@getimagesizefromstring($bytes)!==false)return $mime;
 throw new InvalidArgumentException('Document invalide : PDF, JPG ou PNG uniquement.');
}
