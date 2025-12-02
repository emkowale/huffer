<?php
if (!defined('ABSPATH')) exit;

function huffer_default_dates(){
    return ['start'=>date('Y-m-01', strtotime('first day of last month')),'end'=>date('Y-m-15')];
}

function huffer_settings(){
    $s=get_option(HUFFER_OPT_KEY, []);
    if(!is_array($s)) $s=[];
    $d=huffer_default_dates();
    $defaults=['printing_cost'=>6.25,'start_date'=>$d['start'],'end_date'=>$d['end']];
    return wp_parse_args($s,$defaults);
}

function huffer_date_range(){
    $s=huffer_settings();
    $start=isset($_GET['start'])?sanitize_text_field($_GET['start']):$s['start_date'];
    $end=isset($_GET['end'])?sanitize_text_field($_GET['end']):$s['end_date'];
    if(!$start||!$end){$d=huffer_default_dates(); if(!$start)$start=$d['start']; if(!$end)$end=$d['end'];}
    return ['start'=>$start,'end'=>$end];
}

function huffer_parse_quality($q){
    if(!$q) return null;
    if(preg_match('/^\s*([A-Za-z0-9._ -]+)\s*\(\s*([A-Za-z0-9._-]+)\s*\)\s*$/',(string)$q,$m)) return ['vendor'=>trim($m[1]),'sku'=>trim($m[2])];
    return null;
}

function huffer_norm_vendor_sku($vendor,$sku){
    $v=trim((string)$vendor); $s=trim((string)$sku);
    return ['vendor'=>$v,'sku'=>$s,'key'=>strtolower($v).'|'.strtolower($s)];
}

function huffer_item_sku($item){
    $product=$item->get_product(); $sku='';
    if($product){ $sku=(string)$product->get_sku(); if(!$sku && $product->is_type('variation')){ $pid=$product->get_parent_id(); if($pid){ $p=wc_get_product($pid); if($p)$sku=(string)$p->get_sku(); } } }
    return trim($sku);
}

function huffer_norm_slug_value($val){
    $v=trim((string)$val); if($v==='') return '';
    $host='';
    if(preg_match('~^https?://~i',$v)){ $p=parse_url($v); if(is_array($p) && !empty($p['host'])) $host=$p['host']; }
    elseif(strpos($v,'.')!==false){ $host=preg_replace('~^https?://~i','',$v); $host=preg_replace('~/.*$~','',$host); }
    if($host!==''){
        if(preg_match('~^([^.]+)\\.thebeartraxs\\.com$~i',$host,$m)) $v=$m[1];
        else { $seg=explode('.',$host); if(count($seg)>=2) $v=$seg[0]; }
    }
    $slug=sanitize_title($v);
    $slug=str_replace('-','',$slug);
    return $slug;
}

function huffer_slug_from_note($note){
    $n=trim((string)$note); if($n==='') return '';
    if(preg_match('~([A-Za-z0-9]+)\\.thebeartraxs\\.com~i',$n,$m)) return huffer_norm_slug_value($m[1]);
    return huffer_norm_slug_value($n);
}

function huffer_orders_in_range($start,$end){
    $range=$start.' 00:00:00...'.$end.' 23:59:59';
    $statuses=['wc-completed','completed','wc-on-hold','on-hold','wc-processing','processing'];
    try{ $q=new WC_Order_Query(['status'=>$statuses,'date_created'=>$range,'limit'=>-1,'return'=>'objects']); return $q->get_orders(); }
    catch(\Throwable $e){ $q=new WC_Order_Query(['status'=>$statuses,'date_created'=>['after'=>$start.' 00:00:00','before'=>$end.' 23:59:59'],'limit'=>-1,'return'=>'objects']); return $q->get_orders(); }
}
