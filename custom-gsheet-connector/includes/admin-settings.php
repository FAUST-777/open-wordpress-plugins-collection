<?php
/**
 * 管理介面設定
 */

if (!defined('ABSPATH')) {
    exit;
}

class Custom_GSheet_Admin_Settings {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }
    
    /**
     * 添加管理選單
     */
    public function add_admin_menu() {
        add_options_page(
            'Google Sheets 設定',
            'Google Sheets',
            'manage_options',
            'custom-gsheet-settings',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * 註冊設定
     */
    public function register_settings() {
        register_setting('custom_gsheet_settings', 'custom_gsheet_client_id');
        register_setting('custom_gsheet_settings', 'custom_gsheet_client_secret');
        register_setting('custom_gsheet_settings', 'custom_gsheet_access_token');
        register_setting('custom_gsheet_settings', 'custom_gsheet_refresh_token');
        register_setting('custom_gsheet_settings', 'custom_gsheet_spreadsheet_id');
        register_setting('custom_gsheet_settings', 'custom_gsheet_sheet_name');
    }
    
    /**
     * 渲染設定頁面
     */
    public function render_settings_page() {
        // 處理 OAuth 回調
        if (isset($_GET['code']) && isset($_GET['state']) && $_GET['state'] === 'custom_gsheet_oauth') {
            $this->handle_oauth_callback($_GET['code']);
        }
        
        // 處理測試連線
        if (isset($_POST['test_connection'])) {
            $this->test_connection();
        }
        
        ?>
        <div class="wrap">
            <h1>Google Sheets 設定</h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('custom_gsheet_settings'); ?>
                
                <h2>Google API 認證</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Client ID</th>
                        <td>
                            <input type="text" name="custom_gsheet_client_id" 
                                   value="<?php echo esc_attr(get_option('custom_gsheet_client_id')); ?>" 
                                   class="regular-text" />
                            <p class="description">從 Google Cloud Console 取得</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Client Secret</th>
                        <td>
                            <input type="password" name="custom_gsheet_client_secret" 
                                   value="<?php echo esc_attr(get_option('custom_gsheet_client_secret')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">授權狀態</th>
                        <td>
                            <?php if (get_option('custom_gsheet_access_token')): ?>
                                <span style="color: green;">✅ 已授權</span>
                                <a href="<?php echo $this->get_oauth_url(); ?>" class="button">重新授權</a>
                            <?php else: ?>
                                <span style="color: red;">❌ 未授權</span>
                                <a href="<?php echo $this->get_oauth_url(); ?>" class="button button-primary">開始授權</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
                
                <h2>Google Sheets 設定</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Spreadsheet ID</th>
                        <td>
                            <input type="text" name="custom_gsheet_spreadsheet_id" 
                                   value="<?php echo esc_attr(get_option('custom_gsheet_spreadsheet_id')); ?>" 
                                   class="regular-text" />
                            <p class="description">從 Google Sheets URL 中取得，例如：https://docs.google.com/spreadsheets/d/<strong>SPREADSHEET_ID</strong>/edit</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">工作表名稱</th>
                        <td>
                            <input type="text" name="custom_gsheet_sheet_name" 
                                   value="<?php echo esc_attr(get_option('custom_gsheet_sheet_name', 'Sheet1')); ?>" 
                                   class="regular-text" />
                            <p class="description">預設為 "Sheet1"</p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
            
            <hr>
            
            <h2>測試連線</h2>
            <form method="post">
                <?php wp_nonce_field('custom_gsheet_test'); ?>
                <p>
                    <input type="submit" name="test_connection" class="button" value="測試連線" />
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * 取得 OAuth URL
     */
    private function get_oauth_url() {
        $client_id = get_option('custom_gsheet_client_id');
        $redirect_uri = admin_url('options-general.php?page=custom-gsheet-settings');
        
        $params = array(
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => 'custom_gsheet_oauth',
        );
        
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }
    
    /**
     * 處理 OAuth 回調
     */
    private function handle_oauth_callback($code) {
        $client_id = get_option('custom_gsheet_client_id');
        $client_secret = get_option('custom_gsheet_client_secret');
        $redirect_uri = admin_url('options-general.php?page=custom-gsheet-settings');
        
        $url = 'https://oauth2.googleapis.com/token';
        
        $body = array(
            'code' => $code,
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'redirect_uri' => $redirect_uri,
            'grant_type' => 'authorization_code',
        );
        
        $response = wp_remote_post($url, array('body' => $body));
        
        if (!is_wp_error($response)) {
            $response_body = json_decode(wp_remote_retrieve_body($response), true);
            
            if (isset($response_body['access_token'])) {
                update_option('custom_gsheet_access_token', $response_body['access_token']);
                
                if (isset($response_body['refresh_token'])) {
                    update_option('custom_gsheet_refresh_token', $response_body['refresh_token']);
                }
                
                echo '<div class="notice notice-success"><p>授權成功！</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>授權失敗：' . (isset($response_body['error']) ? $response_body['error'] : '未知錯誤') . '</p></div>';
            }
        }
    }
    
    /**
     * 測試連線
     */
    private function test_connection() {
        if (!isset($_POST['test_connection']) || !check_admin_referer('custom_gsheet_test')) {
            return;
        }
        
        $api = new Custom_GSheet_API();
        $result = $api->test_connection();
        
        if (is_wp_error($result)) {
            echo '<div class="notice notice-error"><p>連線測試失敗：' . $result->get_error_message() . '</p></div>';
        } else {
            echo '<div class="notice notice-success"><p>✅ 連線測試成功！</p></div>';
        }
    }
}

