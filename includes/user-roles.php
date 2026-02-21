<?php
if (!defined('ABSPATH')) exit;

add_action('admin_enqueue_scripts','huffer_user_roles_enqueue');
add_action('personal_options_update','huffer_save_multi_roles');
add_action('edit_user_profile_update','huffer_save_multi_roles');
add_action('user_register','huffer_save_multi_roles');

function huffer_get_editable_roles_map(){
    if(!function_exists('get_editable_roles')){
        require_once ABSPATH.'wp-admin/includes/user.php';
    }
    $roles=get_editable_roles();
    return is_array($roles)?$roles:[];
}

function huffer_role_true_capabilities($role_data){
    $out=[];
    $caps=is_array($role_data) && isset($role_data['capabilities']) && is_array($role_data['capabilities']) ? $role_data['capabilities'] : [];
    foreach($caps as $cap=>$enabled){
        if($enabled) $out[$cap]=true;
    }
    return $out;
}

function huffer_role_implications($roles_map){
    $caps_by_role=[];
    foreach($roles_map as $role_key=>$role_data){
        $caps_by_role[$role_key]=huffer_role_true_capabilities($role_data);
    }

    $implies=[];
    foreach($caps_by_role as $role_a=>$caps_a){
        $implies[$role_a]=[];
        foreach($caps_by_role as $role_b=>$caps_b){
            if($role_a===$role_b) continue;
            $contains=true;
            foreach($caps_b as $cap=>$_v){
                if(empty($caps_a[$cap])){ $contains=false; break; }
            }
            if($contains) $implies[$role_a][]=$role_b;
        }
    }
    return $implies;
}

function huffer_expand_roles($requested,$editable_roles,$implies_map){
    $set=[];
    foreach($requested as $role){
        if($role!=='' && in_array($role,$editable_roles,true)) $set[$role]=true;
    }
    if(isset($set['administrator'])){
        foreach($editable_roles as $role) $set[$role]=true;
    }

    $changed=true;
    while($changed){
        $changed=false;
        foreach(array_keys($set) as $role){
            $implied=$implies_map[$role] ?? [];
            foreach($implied as $dep){
                if(!in_array($dep,$editable_roles,true)) continue;
                if(!isset($set[$dep])){ $set[$dep]=true; $changed=true; }
            }
        }
    }

    return array_keys($set);
}

function huffer_user_screen_selected_roles($hook){
    if($hook==='user-edit.php' && !empty($_GET['user_id'])){
        $user=get_user_by('id', absint($_GET['user_id']));
        return ($user instanceof WP_User) ? array_values($user->roles) : [];
    }
    if($hook==='profile.php'){
        $user=wp_get_current_user();
        return ($user instanceof WP_User) ? array_values($user->roles) : [];
    }
    if($hook==='user-new.php'){
        $def=get_option('default_role','subscriber');
        return $def!=='' ? [$def] : [];
    }
    return [];
}

function huffer_user_roles_enqueue($hook){
    if(!in_array($hook,['user-edit.php','profile.php','user-new.php'],true)) return;
    if(!current_user_can('promote_users')) return;

    $roles_map=huffer_get_editable_roles_map();
    if(!$roles_map) return;
    $editable_roles=array_keys($roles_map);
    $implies=huffer_role_implications($roles_map);
    $selected=huffer_user_screen_selected_roles($hook);
    $selected=huffer_expand_roles($selected,$editable_roles,$implies);

    wp_enqueue_style('huffer-user-roles', HUFFER_URL.'assets/user-roles.css', [], HUFFER_VERSION);
    wp_enqueue_script('huffer-user-roles', HUFFER_URL.'assets/user-roles.js', ['jquery'], HUFFER_VERSION, true);
    wp_localize_script('huffer-user-roles','hufferUserRoles',[
        'selectedRoles'=>$selected,
        'implications'=>$implies,
        'selectAllRole'=>'administrator',
        'label'=>'Roles',
        'description'=>'Select one or more roles. Higher roles may automatically include lower roles.'
    ]);
}

function huffer_save_multi_roles($user_id){
    if(!is_admin()) return;
    if(!isset($_POST['huffer_roles']) || !is_array($_POST['huffer_roles'])) return;
    if(!current_user_can('promote_users')) return;
    $hook=current_filter();
    if($hook!=='user_register' && (int)$user_id>0 && !current_user_can('promote_user', (int)$user_id)) return;

    $roles_map=huffer_get_editable_roles_map();
    if(!$roles_map) return;
    $editable_roles=array_keys($roles_map);
    $implies=huffer_role_implications($roles_map);

    $requested=array_map('sanitize_key', wp_unslash($_POST['huffer_roles']));
    $requested=array_values(array_unique(array_filter($requested, static function($v){ return $v!==''; })));
    $expanded=huffer_expand_roles($requested,$editable_roles,$implies);

    if(!$expanded){
        $fallback=isset($_POST['role']) ? sanitize_key(wp_unslash($_POST['role'])) : '';
        if($fallback!=='' && in_array($fallback,$editable_roles,true)) $expanded=[$fallback];
    }
    if(!$expanded && !empty($editable_roles)) $expanded=[reset($editable_roles)];
    if(!$expanded) return;

    $ordered=[];
    foreach($editable_roles as $role){
        if(in_array($role,$expanded,true)) $ordered[]=$role;
    }
    if(!$ordered) return;

    $user=get_user_by('id',(int)$user_id);
    if(!($user instanceof WP_User)) return;

    $primary=array_shift($ordered);
    $user->set_role($primary);
    foreach($ordered as $role){
        $user->add_role($role);
    }
}
