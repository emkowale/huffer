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
            $slug_line=huffer_item_site_slug($item);
            $sku=huffer_item_sku($item);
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

function huffer_employee_commission_calc($start,$end){
    $s=huffer_settings(); $print=(float)$s['printing_cost'];
    global $wpdb; $tbl=$wpdb->prefix.'huffer_employee_commissions';
    $rows=$wpdb->get_results("SELECT site_slug,site_name,employee_user_id,commission_pct FROM $tbl", ARRAY_A);
    if(!$rows) return ['employees'=>[]];
    $by_slug=[];
    $employee_ids=[];
    foreach($rows as $row){
        $slug=huffer_norm_slug_value($row['site_slug']);
        $name=trim((string)$row['site_name']);
        $employee_user_id=(int)$row['employee_user_id'];
        $rate=(float)$row['commission_pct'];
        if($slug==='' || $employee_user_id<=0 || $rate<=0) continue;
        if($name==='') $name=$slug;
        $by_slug[$slug]=[
            'name'=>$name,
            'slug'=>$slug,
            'employee_user_id'=>$employee_user_id,
            'rate'=>$rate,
            'qty'=>0,
            'gross'=>0,
            'net'=>0,
            'commission'=>0
        ];
        $employee_ids[$employee_user_id]=true;
    }
    if(!$by_slug) return ['employees'=>[]];

    $employee_names=[];
    if($employee_ids){
        $users=get_users(['include'=>array_keys($employee_ids)]);
        foreach($users as $user){
            $employee_names[(int)$user->ID]=$user->display_name;
        }
    }

    $orders=huffer_orders_in_range($start,$end);
    foreach($orders as $order){
        foreach($order->get_items('line_item') as $item){
            $tot=(float)$item->get_total(); if($tot<0)$tot=0;
            $qty=(float)$item->get_quantity();
            $slug=huffer_item_site_slug($item);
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
    $employees=[];
    foreach($by_slug as $m){
        if($m['qty']<=0) continue;
        $employee_user_id=(int)$m['employee_user_id'];
        if(!isset($employees[$employee_user_id])){
            $employees[$employee_user_id]=[
                'employee_user_id'=>$employee_user_id,
                'employee_name'=>$employee_names[$employee_user_id] ?? ('User #'.$employee_user_id.' (inactive)'),
                'rows'=>[],
                'total_commission'=>0.0
            ];
        }
        $row_commission=round($m['commission'],2);
        $employees[$employee_user_id]['rows'][]=[
            'name'=>$m['name'],
            'qty'=>(int)$m['qty'],
            'gross'=>round($m['gross'],2),
            'net'=>round($m['net'],2),
            'rate_pct'=>round($m['rate']*100,2),
            'commission'=>$row_commission
        ];
        $employees[$employee_user_id]['total_commission']+=$row_commission;
    }
    if(!$employees) return ['employees'=>[]];

    foreach($employees as &$employee){
        usort($employee['rows'], function($a,$b){ return strcasecmp($a['name'],$b['name']); });
        $employee['total_commission']=round($employee['total_commission'],2);
    }
    unset($employee);

    uasort($employees, function($a,$b){ return strcasecmp($a['employee_name'],$b['employee_name']); });
    return ['employees'=>array_values($employees)];
}

function huffer_report_tab($range){
    $start=$range['start']; $end=$range['end'];
    echo '<div class="huffer-run" style="margin-bottom:20px;"></div>';
    if(!$start || !$end){ echo '<div class="notice notice-info"><p>Select dates.</p></div>'; return; }
    $data=huffer_calc($start,$end);
    $emp_data=huffer_employee_commission_calc($start,$end);
    $title=sprintf('Affiliate Payouts for %s - %s', date_i18n(get_option('date_format'), strtotime($start)), date_i18n(get_option('date_format'), strtotime($end)));
    echo '<div class="huffer-report"><h1>'.esc_html($title).'</h1>';
    echo '<table><thead><tr><th>Company Name</th><th>Items Sold</th><th>Gross Income</th><th>Net Income</th><th>Commission %</th><th>Commission</th></tr></thead><tbody>';
    foreach($data['rows'] as $r){
        echo '<tr><td>'.esc_html($r['name']).'</td><td>'.(int)$r['qty'].'</td><td>$'.number_format($r['gross'],2).'</td><td>$'.number_format($r['net'],2).'</td><td>'.number_format($r['rate_pct'],2).'%</td><td><strong>$'.number_format($r['commission'],2).'</strong></td></tr>';
    }
    if(empty($data['rows'])) echo '<tr><td colspan="6">No data.</td></tr>';
    echo '</tbody></table></div>';

    $emp_title=sprintf('Employee Comission Payouts for %s - %s', date_i18n(get_option('date_format'), strtotime($start)), date_i18n(get_option('date_format'), strtotime($end)));
    echo '<div class="huffer-report"><h1>'.esc_html($emp_title).'</h1>';
    if(empty($emp_data['employees'])){
        echo '<p>No data.</p>';
    } else {
        foreach($emp_data['employees'] as $employee){
            echo '<h2>'.esc_html($employee['employee_name']).'</h2>';
            echo '<table><thead><tr><th>Company Name</th><th>Items Sold</th><th>Gross Income</th><th>Net Income</th><th>Commission %</th><th>Commission</th></tr></thead><tbody>';
            foreach($employee['rows'] as $r){
                echo '<tr><td>'.esc_html($r['name']).'</td><td>'.(int)$r['qty'].'</td><td>$'.number_format($r['gross'],2).'</td><td>$'.number_format($r['net'],2).'</td><td>'.number_format($r['rate_pct'],2).'%</td><td><strong>$'.number_format($r['commission'],2).'</strong></td></tr>';
            }
            echo '</tbody><tfoot><tr><th colspan="5" style="text-align:right;">Total Commission</th><th><strong>$'.number_format($employee['total_commission'],2).'</strong></th></tr></tfoot></table>';
        }
    }
    echo '</div>';
}
