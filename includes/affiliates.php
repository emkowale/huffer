<?php
if (!defined('ABSPATH')) exit;

function huffer_affiliates_tab($range){
    global $wpdb; $tbl=$wpdb->prefix.'huffer_affiliates';
    $existing_rows=$wpdb->get_results("SELECT slug,name,commission_pct,active FROM $tbl ORDER BY name ASC", ARRAY_A);
    $existing_map=[];
    foreach($existing_rows as $row){
        $slug=huffer_norm_slug_value(wp_unslash($row['slug']));
        $name=trim((string)wp_unslash($row['name']));
        $existing_map[$slug]=['name'=>$name,'slug'=>$slug,'commission'=>round((float)$row['commission_pct']*100,2),'seen'=>0];
    }

    if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['huffer_aff_action']) && $_POST['huffer_aff_action']==='save' && check_admin_referer('huffer_aff_save')){
        $names=$_POST['name'] ?? []; $slugs=$_POST['slug'] ?? []; $pcts=$_POST['commission_pct'] ?? []; $actives=$_POST['active'] ?? []; $saved=0;
        foreach($names as $i=>$nm){
            $name=trim(sanitize_text_field(wp_unslash($nm))); if($name==='') continue;
            $slug=huffer_norm_slug_value(wp_unslash($slugs[$i] ?? $name)); if($slug==='') $slug=huffer_norm_slug_value($name);
            $pct=isset($pcts[$i])?max(0.0,min(100.0,(float)$pcts[$i])):0.0;
            $active=isset($actives[$slug])?1:0;
            $prefix=$slug? $slug.'-' : '';
            $row=['slug'=>$slug,'name'=>$name,'sku_prefix'=>$prefix,'commission_pct'=>$pct/100.0,'active'=>$active];
            $exists=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $tbl WHERE slug=%s",$slug));
            if($exists) $wpdb->update($tbl,$row,['id'=>$exists]); else $wpdb->insert($tbl,$row);
            $saved++;
        }
        if($saved>0) echo '<div class="updated"><p>Saved '.intval($saved).' affiliate(s).</p></div>'; else echo '<div class="notice notice-info"><p>No rows saved. Fill Name to save.</p></div>';
        $existing_rows=$wpdb->get_results("SELECT slug,name,commission_pct,active FROM $tbl ORDER BY name ASC", ARRAY_A);
        $existing_map=[]; $existing_by_name=[];
        foreach($existing_rows as $row){
            $slug=huffer_norm_slug_value(wp_unslash($row['slug'])); $name=trim((string)wp_unslash($row['name']));
            $existing_map[$slug]=['name'=>$name,'slug'=>$slug,'commission'=>round((float)$row['commission_pct']*100,2),'active'=>(int)$row['active'],'seen'=>0];
            $lower=mb_strtolower($name); if($lower!=='') $existing_by_name[$lower]=$slug;
        }
    }

    $candidates=[]; $orders=huffer_orders_in_range($range['start'],$range['end']);
    foreach($orders as $order){
        foreach($order->get_items('line_item') as $item){
            $company=trim((string)wp_unslash($item->get_meta('Company Name', true))); // trusted affiliate company meta
            $slug_line='';
            foreach(['site_slug','Site Slug','site','Site','affiliate_slug','Affiliate Slug','_aff_site','_aff_site_slug','_aff_slug','_aff_vsku'] as $mk){
                $val=trim((string)wp_unslash($item->get_meta($mk,true)));
                if($val==='') continue;
                if($mk==='_aff_vsku' && strpos($val,'-')!==false) $val=substr($val,0,strpos($val,'-'));
                $slug_line=huffer_norm_slug_value($val);
                if($slug_line!=='') break;
            }
            if($slug_line==='') continue; // require explicit site slug meta
            $slug=$slug_line;
            if(!isset($candidates[$slug])) $candidates[$slug]=['name'=>$company!==''?$company:$slug,'slug'=>$slug,'seen'=>0];
            $candidates[$slug]['seen']++;
        }
    }

    $rows=[];
    foreach($candidates as $k=>$c){
        $rows[$k]=[
            'name'=>$existing_map[$k]['name'] ?? $c['name'],
            'slug'=>$k,
            'commission'=>$existing_map[$k]['commission'] ?? 0.0,
            'seen'=>$c['seen']
        ];
    }
    ksort($rows);

    echo '<form method="post">'; wp_nonce_field('huffer_aff_save'); echo '<input type="hidden" name="huffer_aff_action" value="save">';
    echo '<p>Affiliates seen in orders from <strong>'.esc_html($range['start']).'</strong> to <strong>'.esc_html($range['end']).'</strong>. Update names and commission rates; slug is generated from the name or site slug.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Site Slug</th><th>Name</th><th>Commission %</th><th>Seen</th></tr></thead><tbody>';
    if($rows){ foreach($rows as $r){ echo '<tr>';
        echo '<td>'.esc_html($r['slug']).'<input type="hidden" name="slug[]" value="'.esc_attr($r['slug']).'"></td>';
        echo '<td>'.esc_html($r['name']).'<input type="hidden" name="name[]" value="'.esc_attr($r['name']).'"></td>';
        echo '<td><input type="number" step="0.01" min="0" max="100" name="commission_pct[]" value="'.esc_attr(number_format((float)$r['commission'],2,'.','')).'" style="width:120px;"></td>';
        echo '<td>'.($r['seen']>0?intval($r['seen']).'x':'—').'</td>';
        echo '</tr>'; } } else { echo '<tr><td colspan="4">No affiliates found in this date range.</td></tr>'; }
    echo '</tbody></table>'; submit_button('Save Affiliates'); echo '</form>';
}
