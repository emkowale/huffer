<?php
if (!defined('ABSPATH')) exit;

function huffer_install_schema(){
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $charset=$wpdb->get_charset_collate();
    $aff=$wpdb->prefix.'huffer_affiliates';
    $mat=$wpdb->prefix.'huffer_material_costs';
    $emp=$wpdb->prefix.'huffer_employee_commissions';
    dbDelta("CREATE TABLE IF NOT EXISTS $aff (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(64) NOT NULL,
        name VARCHAR(191) NOT NULL,
        sku_prefix VARCHAR(191) NOT NULL,
        commission_pct DECIMAL(6,4) NOT NULL DEFAULT 0.3000,
        active TINYINT(1) NOT NULL DEFAULT 1,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug),
        UNIQUE KEY sku_prefix (sku_prefix),
        KEY active (active)
    ) $charset;");
    dbDelta("CREATE TABLE IF NOT EXISTS $mat (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        vendor VARCHAR(64) NOT NULL,
        vendor_sku VARCHAR(64) NOT NULL,
        cost DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
        currency CHAR(3) NOT NULL DEFAULT 'USD',
        effective_date DATE NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY vendor_sku_unique (vendor, vendor_sku)
    ) $charset;");
    dbDelta("CREATE TABLE IF NOT EXISTS $emp (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        site_slug VARCHAR(64) NOT NULL,
        site_name VARCHAR(191) NOT NULL,
        employee_user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        commission_pct DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY site_slug (site_slug),
        KEY employee_user_id (employee_user_id)
    ) $charset;");
}

function huffer_ensure_employee_role(){
    if(!get_role('employee')) add_role('employee','Employee',['read'=>true]);
}

function huffer_activate(){
    huffer_install_schema();
    huffer_ensure_employee_role();
    if(!is_array(get_option(HUFFER_OPT_KEY))) add_option(HUFFER_OPT_KEY,['printing_cost'=>6.25],'', 'no');
    update_option('huffer_schema_version', HUFFER_VERSION, false);
}

function huffer_maybe_upgrade(){
    if(get_option('huffer_schema_version')!==HUFFER_VERSION){
        huffer_install_schema();
        update_option('huffer_schema_version', HUFFER_VERSION, false);
    }
    huffer_ensure_employee_role();
}
