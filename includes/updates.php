<?php
if (!defined('ABSPATH')) exit;

function huffer_plugin_file(){ return plugin_basename(HUFFER_PATH.'huffer.php'); }

function huffer_check_for_updates($transient){
    if(!is_object($transient)||empty($transient->checked)) return $transient;
    $r=huffer_get_release_data(); if(!$r||empty($r['version'])) return $transient;
    if(version_compare(HUFFER_VERSION,$r['version'],'>=')) return $transient;
    $item=(object)['slug'=>'huffer','plugin'=>huffer_plugin_file(),'new_version'=>$r['version'],'url'=>'https://github.com/'.HUFFER_REPO,'package'=>$r['package']];
    $transient->response[huffer_plugin_file()]=$item; return $transient;
}

function huffer_plugin_info($result,$action,$args){
    if($action!=='plugin_information'||empty($args->slug)||$args->slug!=='huffer') return $result;
    $r=huffer_get_release_data(); if(!$r) return $result;
    return (object)[
        'name'=>'Huffer','slug'=>'huffer','version'=>$r['version']?:HUFFER_VERSION,'author'=>'Eric Kowalewski',
        'homepage'=>'https://github.com/'.HUFFER_REPO,'download_link'=>$r['package'],
        'sections'=>['description'=>'Updates delivered directly from the GitHub repository.']
    ];
}

function huffer_get_release_data(){
    $c=get_transient(HUFFER_UPDATE_TRANSIENT); if(is_array($c)) return $c;
    $url='https://api.github.com/repos/'.HUFFER_REPO.'/releases/latest';
    $args=['headers'=>['Accept'=>'application/vnd.github+json','User-Agent'=>'huffer-plugin'],'timeout'=>10];
    $res=wp_remote_get($url,$args); $ver=null; $pkg='https://github.com/'.HUFFER_REPO.'/archive/refs/heads/main.zip';
    if(!is_wp_error($res) && wp_remote_retrieve_response_code($res)===200){
        $body=json_decode(wp_remote_retrieve_body($res),true);
        if(is_array($body)){ if(!empty($body['tag_name'])) $ver=ltrim((string)$body['tag_name'],'v'); if(!empty($body['zipball_url'])) $pkg=$body['zipball_url']; }
    }
    if(!$ver){
        $commit=wp_remote_get('https://api.github.com/repos/'.HUFFER_REPO.'/commits/main',$args);
        if(!is_wp_error($commit) && wp_remote_retrieve_response_code($commit)===200){
            $body=json_decode(wp_remote_retrieve_body($commit),true);
            if(is_array($body) && !empty($body['sha'])) $ver=substr((string)$body['sha'],0,7);
        }
    }
    $data=['version'=>$ver,'package'=>$pkg]; set_transient(HUFFER_UPDATE_TRANSIENT,$data,HOUR_IN_SECONDS*6); return $data;
}
