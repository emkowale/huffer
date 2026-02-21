<?php
if (!defined('ABSPATH')) exit;

function huffer_commissions_tab($range){
    global $wpdb; $tbl=$wpdb->prefix.'huffer_employee_commissions';
    $existing_rows=$wpdb->get_results("SELECT site_slug,site_name,employee_user_id,commission_pct FROM $tbl ORDER BY site_name ASC", ARRAY_A);
    $existing_map=[];
    foreach($existing_rows as $row){
        $slug=huffer_norm_slug_value(wp_unslash($row['site_slug']));
        if($slug==='') continue;
        $site_name=trim((string)wp_unslash($row['site_name']));
        if($site_name==='') $site_name=$slug;
        $existing_map[$slug]=[
            'site_name'=>$site_name,
            'employee_user_id'=>(int)$row['employee_user_id'],
            'commission'=>round((float)$row['commission_pct']*100,2),
            'seen'=>0
        ];
    }

    if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['huffer_emp_action']) && $_POST['huffer_emp_action']==='save' && check_admin_referer('huffer_emp_save')){
        $site_names=$_POST['site_name'] ?? [];
        $site_slugs=$_POST['site_slug'] ?? [];
        $emp_ids=$_POST['employee_user_id'] ?? [];
        $pcts=$_POST['commission_pct'] ?? [];
        $saved=0;
        foreach($site_slugs as $i=>$sl){
            $slug=huffer_norm_slug_value(wp_unslash($sl));
            if($slug==='') continue;
            $site_name=trim(sanitize_text_field(wp_unslash($site_names[$i] ?? $slug)));
            if($site_name==='') $site_name=$slug;
            $employee_user_id=isset($emp_ids[$i])?absint($emp_ids[$i]):0;
            $pct=isset($pcts[$i])?max(0.0,min(100.0,(float)$pcts[$i])):0.0;
            $row=['site_slug'=>$slug,'site_name'=>$site_name,'employee_user_id'=>$employee_user_id,'commission_pct'=>$pct/100.0];
            $exists=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $tbl WHERE site_slug=%s",$slug));
            if($exists) $wpdb->update($tbl,$row,['id'=>$exists]); else $wpdb->insert($tbl,$row);
            $saved++;
        }
        if($saved>0) echo '<div class="updated"><p>Saved '.intval($saved).' commision row(s).</p></div>'; else echo '<div class="notice notice-info"><p>No rows saved.</p></div>';
        $existing_rows=$wpdb->get_results("SELECT site_slug,site_name,employee_user_id,commission_pct FROM $tbl ORDER BY site_name ASC", ARRAY_A);
        $existing_map=[];
        foreach($existing_rows as $row){
            $slug=huffer_norm_slug_value(wp_unslash($row['site_slug']));
            if($slug==='') continue;
            $site_name=trim((string)wp_unslash($row['site_name']));
            if($site_name==='') $site_name=$slug;
            $existing_map[$slug]=[
                'site_name'=>$site_name,
                'employee_user_id'=>(int)$row['employee_user_id'],
                'commission'=>round((float)$row['commission_pct']*100,2),
                'seen'=>0
            ];
        }
    }

    $candidates=[]; $orders=huffer_orders_in_range($range['start'],$range['end']);
    foreach($orders as $order){
        foreach($order->get_items('line_item') as $item){
            $slug=huffer_item_site_slug($item);
            if($slug==='') continue;
            $site_name=huffer_item_site_name($item,$slug);
            if(!isset($candidates[$slug])) $candidates[$slug]=['site_name'=>$site_name!==''?$site_name:$slug,'site_slug'=>$slug,'seen'=>0];
            if($site_name!=='' && $candidates[$slug]['site_name']===$slug) $candidates[$slug]['site_name']=$site_name;
            $candidates[$slug]['seen']++;
        }
    }

    $rows=[];
    foreach($candidates as $slug=>$c){
        $rows[$slug]=[
            'site_name'=>$existing_map[$slug]['site_name'] ?? $c['site_name'],
            'site_slug'=>$slug,
            'employee_user_id'=>$existing_map[$slug]['employee_user_id'] ?? 0,
            'commission'=>$existing_map[$slug]['commission'] ?? 0.0,
            'seen'=>$c['seen']
        ];
    }
    ksort($rows);

    $employees=get_users(['role'=>'employee','orderby'=>'display_name','order'=>'ASC']);
    $employee_map=[];
    foreach($employees as $emp){ $employee_map[(int)$emp->ID]=$emp; }

    echo '<form method="post">'; wp_nonce_field('huffer_emp_save'); echo '<input type="hidden" name="huffer_emp_action" value="save">';
    echo '<p>Commisions seen in orders from <strong>'.esc_html($range['start']).'</strong> to <strong>'.esc_html($range['end']).'</strong>. Set an Employee (WordPress role: employee) and Commision % by site.</p>';
    if(!$employees) echo '<div class="notice notice-warning inline"><p>No users currently have the <strong>employee</strong> role. Assign that role under Users to populate the Employee dropdown.</p></div>';
    echo '<table class="widefat striped"><thead><tr><th>Site Name</th><th>Employee</th><th>Commision %</th><th>Seen</th></tr></thead><tbody>';
    if($rows){ foreach($rows as $r){ echo '<tr>';
        echo '<td>'.esc_html($r['site_name']).'<input type="hidden" name="site_name[]" value="'.esc_attr($r['site_name']).'"><input type="hidden" name="site_slug[]" value="'.esc_attr($r['site_slug']).'"></td>';
        echo '<td><select name="employee_user_id[]" style="min-width:220px;"><option value="0">-- Select Employee --</option>';
        foreach($employees as $emp){
            $selected=((int)$r['employee_user_id']===(int)$emp->ID)?' selected':'';
            echo '<option value="'.intval($emp->ID).'"'.$selected.'>'.esc_html($emp->display_name).'</option>';
        }
        if((int)$r['employee_user_id']>0 && !isset($employee_map[(int)$r['employee_user_id']])){
            echo '<option value="'.intval($r['employee_user_id']).'" selected>User #'.intval($r['employee_user_id']).' (inactive)</option>';
        }
        echo '</select></td>';
        echo '<td><input type="number" step="0.01" min="0" max="100" name="commission_pct[]" value="'.esc_attr(number_format((float)$r['commission'],2,'.','')).'" style="width:120px;"></td>';
        echo '<td>'.($r['seen']>0?intval($r['seen']).'x':'-').'</td>';
        echo '</tr>'; } } else { echo '<tr><td colspan="4">No commisions found in this date range.</td></tr>'; }
    echo '</tbody></table>'; submit_button('Save Commisions'); echo '</form>';
}
