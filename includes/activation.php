<?php
if (!defined('ABSPATH')) exit;

function huffer_activate(){
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $charset=$wpdb->get_charset_collate();
    $aff=$wpdb->prefix.'huffer_affiliates';
    $mat=$wpdb->prefix.'huffer_material_costs';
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
    if(!is_array(get_option(HUFFER_OPT_KEY))) add_option(HUFFER_OPT_KEY,['printing_cost'=>6.25],'', 'no');
}
