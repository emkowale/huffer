<?php
if (!defined('ABSPATH')) exit;

function huffer_calc($start,$end){
    $s=huffer_settings(); $print=(float)$s['printing_cost'];
    global $wpdb; $tbl=$wpdb->prefix.'huffer_affiliates';
    $affs=$wpdb->get_results("SELECT name, slug, sku_prefix, commission_pct FROM $tbl", ARRAY_A);
    if(!$affs) return ['rows'=>[]];
    $by_slug=[]; $prefix_map=[];
    foreach($affs as $a){
        $slug=huffer_norm_slug_value($a['slug']);
        $name=trim((string)$a['name']);
        $rate=(float)$a['commission_pct'];
        if($rate<=0) continue; // commission <=0 treated as inactive
        $pref=strtolower($a['sku_prefix'] ?: ($slug!==''?$slug.'-':''));
        $by_slug[$slug]=['name'=>$name,'slug'=>$slug,'prefix'=>$pref,'rate'=>$rate,'qty'=>0,'gross'=>0,'net'=>0,'commission'=>0];
        if($pref!=='') $prefix_map[$pref]=$slug;
    }
    $orders=huffer_orders_in_range($start,$end);
    foreach($orders as $order){
        foreach($order->get_items('line_item') as $item){
            $tot=(float)$item->get_total(); if($tot<0)$tot=0;
            $qty=(float)$item->get_quantity();
            $slug_line='';
            foreach(['site_slug','Site Slug','site','Site','affiliate_slug','Affiliate Slug','_aff_site','_aff_site_slug','_aff_slug','_aff_vsku'] as $mk){
                $val=trim((string)$item->get_meta($mk,true));
                if($val==='') continue;
                if($mk==='_aff_vsku' && strpos($val,'-')!==false) $val=substr($val,0,strpos($val,'-'));
                $slug_line=huffer_norm_slug_value($val);
                if($slug_line!=='') break;
            }
            $product=$item->get_product(); $sku='';
            if($product){ $sku=(string)$product->get_sku(); if(!$sku && $product->is_type('variation')){ $pid=$product->get_parent_id(); if($pid){ $p=wc_get_product($pid); if($p)$sku=(string)$p->get_sku(); } } }
            $slug='';
            if($slug_line!=='') $slug=$slug_line;
            elseif($sku!==''){
                $sku_l=strtolower($sku);
                foreach($prefix_map as $pref=>$s_slug){ if($pref!=='' && strpos($sku_l,$pref)===0){ $slug=$s_slug; break; } }
            }
            if($slug==='' || !isset($by_slug[$slug])) continue;
            $tax=(float)$item->get_total_tax();
            $quality=$item->get_meta('vendor_code',true);
            if(!$quality)$quality=$item->get_meta('Vendor Code',true);
            if(!$quality)$quality=$item->get_meta('vendor code',true);
            if(!$quality)$quality=$item->get_meta('pa_quality',true);
            if(!$quality)$quality=$item->get_meta('Quality',true);
            $printing=$print*$qty; $material=huffer_material_cost($quality)*$qty;
            $net=$tot-$tax-$printing-$material; if($net<0)$net=0.0;
            $rate=$by_slug[$slug]['rate'];
            $comm=$net*$rate;
            $by_slug[$slug]['qty']+=$qty; $by_slug[$slug]['gross']+=$tot; $by_slug[$slug]['net']+=$net; $by_slug[$slug]['commission']+=$comm;
        }
    }
    $rows=[]; foreach($by_slug as $m){ if($m['qty']<=0) continue; $rows[]=[
        'name'=>$m['name'],
        'qty'=>(int)$m['qty'],
        'gross'=>round($m['gross'],2),
        'net'=>round($m['net'],2),
        'rate_pct'=>round($m['rate']*100,2),
        'commission'=>round($m['commission'],2)
    ]; }
    return ['rows'=>$rows];
}

function huffer_report_tab($range){
    $start=$range['start']; $end=$range['end'];
    echo '<div class="huffer-run" style="margin-bottom:20px;"></div>';
    if(!$start || !$end){ echo '<div class="notice notice-info"><p>Select dates.</p></div>'; return; }
    $data=huffer_calc($start,$end);
    $title=sprintf('Affiliate Payouts for %s - %s', date_i18n(get_option('date_format'), strtotime($start)), date_i18n(get_option('date_format'), strtotime($end)));
    echo '<div class="huffer-report"><h1>'.esc_html($title).'</h1>';
    echo '<table><thead><tr><th>Company Name</th><th>Items Sold</th><th>Gross Income</th><th>Net Income</th><th>Commission %</th><th>Commission</th></tr></thead><tbody>';
    foreach($data['rows'] as $r){
        echo '<tr><td>'.esc_html($r['name']).'</td><td>'.(int)$r['qty'].'</td><td>$'.number_format($r['gross'],2).'</td><td>$'.number_format($r['net'],2).'</td><td>'.number_format($r['rate_pct'],2).'%</td><td><strong>$'.number_format($r['commission'],2).'</strong></td></tr>';
    }
    if(empty($data['rows'])) echo '<tr><td colspan="6">No data.</td></tr>';
    echo '</tbody></table></div>';
}
