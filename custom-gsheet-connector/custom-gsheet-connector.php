<?php
/**
 * Plugin Name: Custom Google Sheets Connector
 * Plugin URI: https://your-site.com
 * Description: 自訂的 Google Sheets 連接器，將表單資料自動寫入 Google Sheets
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://your-site.com
 * License: GPL v2 or later
 * Text Domain: custom-gsheet-connector
 */

// 防止直接訪問
if (!defined('ABSPATH')) {
    exit;
}

// 定義外掛常數
define('CUSTOM_GSHEET_VERSION', '1.0.0');
define('CUSTOM_GSHEET_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CUSTOM_GSHEET_PLUGIN_URL', plugin_dir_url(__FILE__));

// 載入必要的檔案
require_once CUSTOM_GSHEET_PLUGIN_DIR . 'includes/class-gsheet-api.php';
require_once CUSTOM_GSHEET_PLUGIN_DIR . 'includes/class-form-handler.php';
require_once CUSTOM_GSHEET_PLUGIN_DIR . 'includes/admin-settings.php';

/**
 * 外掛啟動時執行
 */
register_activation_hook(__FILE__, 'custom_gsheet_activate');
function custom_gsheet_activate() {
    // 建立必要的資料表或選項
    add_option('custom_gsheet_version', CUSTOM_GSHEET_VERSION);
}

/**
 * 外掛停用時執行
 */
register_deactivation_hook(__FILE__, 'custom_gsheet_deactivate');
function custom_gsheet_deactivate() {
    // 清理工作
}

/**
 * 初始化外掛
 */
add_action('plugins_loaded', 'custom_gsheet_init');
function custom_gsheet_init() {
    // 載入文字域
    load_plugin_textdomain('custom-gsheet-connector', false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // 初始化管理介面
    if (is_admin()) {
        new Custom_GSheet_Admin_Settings();
    }
    
    // 初始化表單處理器
    new Custom_GSheet_Form_Handler();
}

