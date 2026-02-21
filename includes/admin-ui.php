<?php
if (!defined('ABSPATH')) exit;

function huffer_menu(){
    add_menu_page('Huffer','Huffer',HUFFER_CAP,'huffer','huffer_render','dashicons-chart-area',56);
}

function huffer_enqueue($hook){
    if(strpos($hook,'page_huffer')===false) return;
    wp_enqueue_style('huffer-admin', HUFFER_URL.'assets/admin.css', [], HUFFER_VERSION);
    wp_enqueue_script('huffer-admin', HUFFER_URL.'assets/admin.js', ['jquery'], HUFFER_VERSION, true);
}

function huffer_render(){
    if(!current_user_can(HUFFER_CAP)) wp_die('No access');
    $tab=isset($_GET['tab'])?sanitize_key($_GET['tab']):'settings';
    $range=huffer_date_range();
    echo '<div class="wrap"><h1>Huffer <span class="huffer-version">v'.esc_html(HUFFER_VERSION).'</span></h1>';
    echo '<form class="huffer-range" method="get"><input type="hidden" name="page" value="huffer"><input type="hidden" name="tab" value="'.esc_attr($tab).'">';
    echo '<label>Start <input type="date" name="start" value="'.esc_attr($range['start']).'"></label>';
    echo '<label>End <input type="date" name="end" value="'.esc_attr($range['end']).'"></label></form>';
    echo '<h2 class="nav-tab-wrapper">';
    huffer_tab_link('settings','Settings',$tab,$range);
    huffer_tab_link('affiliates','Affiliates',$tab,$range);
    huffer_tab_link('commissions','Commisions',$tab,$range);
    huffer_tab_link('materials','Material Costs',$tab,$range);
    huffer_tab_link('report','Run Report',$tab,$range);
    echo '</h2>';
    switch($tab){
        case 'affiliates': huffer_affiliates_tab($range); break;
        case 'commissions': huffer_commissions_tab($range); break;
        case 'materials': huffer_materials_tab($range); break;
        case 'report': huffer_report_tab($range); break;
        default: huffer_settings_tab(); break;
    }
    echo '</div>';
}

function huffer_tab_link($id,$label,$active,$range){
    $c=$active===$id?' nav-tab nav-tab-active':' nav-tab';
    $url=add_query_arg(['page'=>'huffer','tab'=>$id,'start'=>$range['start'],'end'=>$range['end']], admin_url('admin.php'));
    echo '<a class="'.$c.'" href="'.esc_url($url).'">'.esc_html($label).'</a>';
}

function huffer_settings_tab(){
    if($_SERVER['REQUEST_METHOD']==='POST' && check_admin_referer('huffer_save_settings')){
        $start=isset($_POST['start_date'])?sanitize_text_field($_POST['start_date']):'';
        $end=isset($_POST['end_date'])?sanitize_text_field($_POST['end_date']):'';
        $d=huffer_default_dates(); if(!$start)$start=$d['start']; if(!$end)$end=$d['end'];
        update_option(HUFFER_OPT_KEY,[
            'printing_cost'=>isset($_POST['printing_cost'])?floatval($_POST['printing_cost']):6.25,
            'start_date'=>$start,'end_date'=>$end
        ],'no');
        echo '<div class="updated"><p>Settings saved.</p></div>';
    }
    $s=huffer_settings();
    echo '<form method="post"><table class="form-table">';
    wp_nonce_field('huffer_save_settings');
    echo '<tr><th>Printing cost per item</th><td><input name="printing_cost" type="number" step="0.01" min="0" value="'.esc_attr($s['printing_cost']).'"></td></tr>';
    echo '<tr><th>Default report start</th><td><input name="start_date" type="date" value="'.esc_attr($s['start_date']).'"></td></tr>';
    echo '<tr><th>Default report end</th><td><input name="end_date" type="date" value="'.esc_attr($s['end_date']).'"></td></tr>';
    echo '</table>';
    submit_button('Save Settings');
    echo '</form>';
}
