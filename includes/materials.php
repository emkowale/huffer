<?php
if (!defined('ABSPATH')) exit;

function huffer_material_cost($quality){
    $parts=huffer_parse_quality($quality); if(!$parts) return 0.0;
    global $wpdb; $tbl=$wpdb->prefix.'huffer_material_costs';
    $row=$wpdb->get_row($wpdb->prepare("SELECT cost FROM $tbl WHERE vendor=%s AND vendor_sku=%s",$parts['vendor'],$parts['sku']));
    return ($row && isset($row->cost)) ? (float)$row->cost : 0.0;
}

function huffer_material_candidates($start,$end){
    $orders=huffer_orders_in_range($start,$end); $found=[];
    foreach($orders as $order){
        foreach($order->get_items('line_item') as $item){
            $quality=$item->get_meta('vendor_code',true);
            if(!$quality) $quality=$item->get_meta('Vendor Code',true);
            if(!$quality) $quality=$item->get_meta('vendor code',true);
            if(!$quality) $quality=$item->get_meta('pa_quality',true);
            if(!$quality) $quality=$item->get_meta('Quality',true);
            $parts=huffer_parse_quality($quality); if(!$parts) continue;
            $norm=huffer_norm_vendor_sku($parts['vendor'],$parts['sku']); $k=$norm['key'];
            if(!isset($found[$k])) $found[$k]=['vendor'=>$norm['vendor'],'sku'=>$norm['sku'],'count'=>0];
            $found[$k]['count']++;
        }
    }
    return array_values($found);
}

function huffer_materials_tab($range){
    global $wpdb; $tbl=$wpdb->prefix.'huffer_material_costs';
    if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['huffer_material_action']) && $_POST['huffer_material_action']==='save' && check_admin_referer('huffer_materials')){
        $vendors=$_POST['vendor'] ?? []; $skus=$_POST['vendor_sku'] ?? []; $costs=$_POST['cost'] ?? []; $saved=0;
        foreach($vendors as $i=>$v){
            $vendor=trim(sanitize_text_field($v)); $sku=trim(sanitize_text_field($skus[$i] ?? '')); $c_raw=$costs[$i] ?? '';
            if($vendor==='' || $sku==='' || $c_raw==='') continue;
            $cost=round((float)$c_raw,2);
            $wpdb->replace($tbl,['vendor'=>$vendor,'vendor_sku'=>$sku,'cost'=>$cost,'currency'=>'USD','effective_date'=>null]); $saved++;
        }
        if($saved>0) echo '<div class="updated"><p>Saved '.intval($saved).' material cost(s).</p></div>'; else echo '<div class="notice notice-info"><p>No rows saved. Fill Vendor, Item, and Cost.</p></div>';
    }

    $existing=$wpdb->get_results("SELECT vendor, vendor_sku, cost FROM $tbl ORDER BY vendor ASC, vendor_sku ASC", ARRAY_A);
    $emap=[]; foreach($existing as $row){ $norm=huffer_norm_vendor_sku($row['vendor'],$row['vendor_sku']); $emap[$norm['key']]=['vendor'=>$norm['vendor'],'sku'=>$norm['sku'],'cost'=>$row['cost'],'count'=>0]; }
    $candidates=huffer_material_candidates($range['start'],$range['end']);
    foreach($candidates as $c){ $norm=huffer_norm_vendor_sku($c['vendor'],$c['sku']); $k=$norm['key']; $emap[$k]=['vendor'=>$norm['vendor'],'sku'=>$norm['sku'],'cost'=>$emap[$k]['cost']??'','count'=>$c['count']]; }
    ksort($emap);

    echo '<form method="post">'; wp_nonce_field('huffer_materials'); echo '<input type="hidden" name="huffer_material_action" value="save">';
    echo '<p>Items seen in orders from <strong>'.esc_html($range['start']).'</strong> to <strong>'.esc_html($range['end']).'</strong>. Update pricing for the vendor items below.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Vendor</th><th>Vendor Item #</th><th>Cost (USD)</th><th>Seen</th></tr></thead><tbody>';
    if($emap){ foreach($emap as $r){ echo '<tr>';
        echo '<td>'.esc_html($r['vendor']).'<input type="hidden" name="vendor[]" value="'.esc_attr($r['vendor']).'"></td>';
        echo '<td>'.esc_html($r['sku']).'<input type="hidden" name="vendor_sku[]" value="'.esc_attr($r['sku']).'"></td>';
        $val=$r['cost']===''?'':esc_attr(number_format((float)$r['cost'],2,'.',''));
        echo '<td><input type="number" step="0.01" min="0" name="cost[]" value="'.$val.'" style="width:120px;"></td>';
        echo '<td>'.($r['count']>0?intval($r['count']).'x':'—').'</td>';
        echo '</tr>'; } } else { echo '<tr><td colspan="4">No items found in this range.</td></tr>'; }
    echo '</tbody></table>'; submit_button('Save Material Costs'); echo '</form>';
}
