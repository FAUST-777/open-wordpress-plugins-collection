<?php
/**
 * Plugin Name: Form Diagnostic Tool
 * Plugin URI: https://your-site.com
 * Description: 表單欄位消失診斷工具 - 檢查表單相關問題和變更記錄
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://your-site.com
 * License: GPL v2 or later
 * Text Domain: form-diagnostic-tool
 */

// 防止直接訪問
if (!defined('ABSPATH')) {
    exit;
}

class Form_Diagnostic_Tool {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    /**
     * 添加管理選單
     */
    public function add_admin_menu() {
        add_management_page(
            '表單診斷工具',
            '表單診斷',
            'manage_options',
            'form-diagnostic',
            array($this, 'render_diagnostic_page')
        );
    }
    
    /**
     * 載入樣式
     */
    public function enqueue_scripts($hook) {
        if ($hook !== 'tools_page_form-diagnostic') {
            return;
        }
        
        wp_enqueue_style('form-diagnostic-style', plugin_dir_url(__FILE__) . 'style.css');
    }
    
    /**
     * 渲染診斷頁面
     */
    public function render_diagnostic_page() {
        global $wpdb;
        
        ?>
        <div class="wrap form-diagnostic-wrap">
            <h1>🔍 表單欄位消失診斷工具</h1>
            <p class="timestamp">診斷時間：<?php echo current_time('Y-m-d H:i:s'); ?></p>

            <?php
            // ============================================
            // 1. 檢查 WordPress 錯誤日誌
            // ============================================
            $this->render_error_log_section();
            
            // ============================================
            // 2. 檢查頁面內容變更
            // ============================================
            $this->render_page_changes_section();
            
            // ============================================
            // 3. 檢查修訂記錄
            // ============================================
            $this->render_revisions_section();
            
            // ============================================
            // 4. 檢查外掛狀態
            // ============================================
            $this->render_plugins_section();
            
            // ============================================
            // 5. 檢查主題變更
            // ============================================
            $this->render_theme_section();
            
            // ============================================
            // 6. 使用者活動記錄
            // ============================================
            $this->render_user_activity_section();
            
            // ============================================
            // 7. 快取檢查
            // ============================================
            $this->render_cache_section();
            
            // ============================================
            // 8. 診斷建議
            // ============================================
            $this->render_recommendations_section();
            ?>
        </div>
        
        <style>
        .form-diagnostic-wrap { max-width: 1400px; }
        .diagnostic-section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa; }
        .diagnostic-section h2 { color: #0073aa; margin-top: 0; }
        .success { color: #00a32a; font-weight: bold; }
        .error { color: #d63638; font-weight: bold; }
        .warning { color: #f0b849; font-weight: bold; }
        .info { color: #0073aa; font-weight: bold; }
        .diagnostic-table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 12px; }
        .diagnostic-table th, .diagnostic-table td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        .diagnostic-table th { background: #0073aa; color: white; }
        .critical-row { background: #f8d7da; }
        .highlight-row { background: #fff3cd; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 4px; overflow-x: auto; font-size: 11px; max-height: 300px; overflow-y: auto; }
        </style>
        <?php
    }
    
    /**
     * 錯誤日誌區塊
     */
    private function render_error_log_section() {
        echo '<div class="diagnostic-section">';
        echo '<h2>1. WordPress 錯誤日誌檢查</h2>';
        
        $debug_log = WP_CONTENT_DIR . '/debug.log';
        if (file_exists($debug_log)) {
            $log_size = filesize($debug_log);
            echo '<p><strong>錯誤日誌檔案：</strong><span class="info">存在 (' . size_format($log_size) . ')</span></p>';
            
            $log_content = file_get_contents($debug_log);
            $log_lines = explode("\n", $log_content);
            $recent_errors = array_slice($log_lines, -100);
            
            $form_related_errors = array();
            foreach ($recent_errors as $line) {
                if (stripos($line, 'form') !== false || 
                    stripos($line, 'field') !== false || 
                    stripos($line, 'wpforms') !== false ||
                    stripos($line, 'fatal') !== false ||
                    stripos($line, 'error') !== false) {
                    $form_related_errors[] = $line;
                }
            }
            
            if (!empty($form_related_errors)) {
                echo '<p><strong>發現 ' . count($form_related_errors) . ' 個與表單相關的錯誤：</strong></p>';
                echo '<details><summary>點擊查看錯誤日誌</summary><pre>';
                echo esc_html(implode("\n", array_slice($form_related_errors, -30)));
                echo '</pre></details>';
            } else {
                echo '<p class="success">✅ 未發現明顯的表單相關錯誤</p>';
            }
        } else {
            echo '<p class="warning">⚠️ 錯誤日誌檔案不存在</p>';
            echo '<p>建議在 wp-config.php 中啟用除錯模式</p>';
        }
        echo '</div>';
    }
    
    /**
     * 頁面變更區塊
     */
    private function render_page_changes_section() {
        global $wpdb;
        
        echo '<div class="diagnostic-section">';
        echo '<h2>2. 頁面內容變更記錄</h2>';
        
        $pages = $wpdb->get_results("
            SELECT ID, post_title, post_content, post_modified, post_author
            FROM {$wpdb->prefix}posts
            WHERE post_type = 'page'
            AND post_status = 'publish'
            ORDER BY post_modified DESC
        ");
        
        if ($pages) {
            echo '<p><strong>找到 ' . count($pages) . ' 個已發布的頁面</strong></p>';
            echo '<table class="diagnostic-table">';
            echo '<tr><th>頁面 ID</th><th>頁面標題</th><th>最後修改時間</th><th>修改者</th><th>是否包含表單</th><th>內容長度</th></tr>';
            
            foreach ($pages as $page) {
                $has_form = (stripos($page->post_content, 'form') !== false || 
                            stripos($page->post_content, 'wpforms') !== false ||
                            stripos($page->post_content, '[contact') !== false);
                
                $content_length = strlen($page->post_content);
                $author = get_userdata($page->post_author);
                $author_name = $author ? $author->display_name . ' (' . $author->user_login . ')' : '未知';
                
                $row_class = '';
                if ($has_form && $content_length < 100) {
                    $row_class = 'critical-row';
                } elseif ($has_form) {
                    $row_class = 'highlight-row';
                }
                
                echo '<tr class="' . $row_class . '">';
                echo '<td>' . $page->ID . '</td>';
                echo '<td><a href="' . get_permalink($page->ID) . '" target="_blank">' . esc_html($page->post_title) . '</a></td>';
                echo '<td>' . $page->post_modified . '</td>';
                echo '<td>' . esc_html($author_name) . '</td>';
                echo '<td>' . ($has_form ? '✅ 是' : '❌ 否') . '</td>';
                echo '<td>' . $content_length . ' 字元</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</div>';
    }
    
    /**
     * 修訂記錄區塊
     */
    private function render_revisions_section() {
        global $wpdb;
        
        echo '<div class="diagnostic-section">';
        echo '<h2>3. 頁面修訂記錄（最近變更）</h2>';
        
        $revisions = $wpdb->get_results("
            SELECT p.ID, p.post_title, r.post_date, r.post_author, 
                   CHAR_LENGTH(r.post_content) as content_length
            FROM {$wpdb->prefix}posts p
            INNER JOIN {$wpdb->prefix}posts r ON r.post_parent = p.ID
            WHERE r.post_type = 'revision'
            AND p.post_type = 'page'
            AND (p.post_content LIKE '%form%' OR p.post_content LIKE '%wpforms%')
            ORDER BY r.post_date DESC
            LIMIT 50
        ");
        
        if ($revisions) {
            echo '<p><strong>找到 ' . count($revisions) . ' 筆修訂記錄</strong></p>';
            echo '<table class="diagnostic-table">';
            echo '<tr><th>頁面</th><th>修訂時間</th><th>修訂者</th><th>內容長度</th></tr>';
            
            $prev_length = null;
            foreach ($revisions as $revision) {
                $author = get_userdata($revision->post_author);
                $author_name = $author ? $author->display_name . ' (' . $author->user_login . ')' : '未知';
                
                $row_class = '';
                if ($prev_length !== null) {
                    $change = $prev_length - $revision->content_length;
                    if ($change > 100) {
                        $row_class = 'critical-row';
                    }
                }
                
                echo '<tr class="' . $row_class . '">';
                echo '<td>' . esc_html($revision->post_title) . ' (ID: ' . $revision->ID . ')</td>';
                echo '<td>' . $revision->post_date . '</td>';
                echo '<td>' . esc_html($author_name) . '</td>';
                echo '<td>' . $revision->content_length . ' 字元';
                if ($prev_length !== null) {
                    $change = $prev_length - $revision->content_length;
                    if ($change > 0) {
                        echo ' <span class="error">(-' . $change . ')</span>';
                    } elseif ($change < 0) {
                        echo ' <span class="success">(+' . abs($change) . ')</span>';
                    }
                }
                echo '</td>';
                echo '</tr>';
                
                $prev_length = $revision->content_length;
            }
            echo '</table>';
        } else {
            echo '<p class="warning">⚠️ 未找到修訂記錄（可能已停用修訂功能）</p>';
        }
        echo '</div>';
    }
    
    /**
     * 外掛狀態區塊
     */
    private function render_plugins_section() {
        echo '<div class="diagnostic-section">';
        echo '<h2>4. 外掛狀態檢查</h2>';
        
        $form_plugins = array(
            'wpforms-lite/wpforms.php' => 'WPForms',
            'wpforms/wpforms.php' => 'WPForms Pro',
            'contact-form-7/wp-contact-form-7.php' => 'Contact Form 7',
            'ninja-forms/ninja-forms.php' => 'Ninja Forms',
            'gravityforms/gravityforms.php' => 'Gravity Forms',
        );
        
        echo '<table class="diagnostic-table">';
        echo '<tr><th>外掛名稱</th><th>狀態</th><th>版本</th></tr>';
        
        foreach ($form_plugins as $plugin_path => $plugin_name) {
            if (file_exists(WP_PLUGIN_DIR . '/' . $plugin_path)) {
                $is_active = is_plugin_active($plugin_path);
                $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_path);
                
                $status_text = $is_active ? '<span class="success">✅ 已啟用</span>' : '<span class="error">❌ 未啟用</span>';
                
                echo '<tr>';
                echo '<td>' . $plugin_name . '</td>';
                echo '<td>' . $status_text . '</td>';
                echo '<td>' . ($plugin_data['Version'] ?? '未知') . '</td>';
                echo '</tr>';
            }
        }
        echo '</table>';
        echo '</div>';
    }
    
    /**
     * 主題區塊
     */
    private function render_theme_section() {
        echo '<div class="diagnostic-section">';
        echo '<h2>5. 主題變更檢查</h2>';
        
        $current_theme = wp_get_theme();
        echo '<p><strong>目前使用的主題：</strong>' . $current_theme->get('Name') . ' (版本: ' . $current_theme->get('Version') . ')</p>';
        echo '</div>';
    }
    
    /**
     * 使用者活動區塊
     */
    private function render_user_activity_section() {
        global $wpdb;
        
        echo '<div class="diagnostic-section">';
        echo '<h2>6. 使用者活動記錄</h2>';
        
        $recent_editors = $wpdb->get_results("
            SELECT post_author, COUNT(*) as edit_count, MAX(post_modified) as last_edit
            FROM {$wpdb->prefix}posts
            WHERE post_type = 'page'
            AND post_status = 'publish'
            GROUP BY post_author
            ORDER BY last_edit DESC
        ");
        
        if ($recent_editors) {
            echo '<table class="diagnostic-table">';
            echo '<tr><th>使用者</th><th>編輯次數</th><th>最後編輯時間</th></tr>';
            
            foreach ($recent_editors as $editor) {
                $user = get_userdata($editor->post_author);
                $user_name = $user ? $user->display_name . ' (' . $user->user_login . ')' : '未知';
                
                echo '<tr>';
                echo '<td>' . esc_html($user_name) . '</td>';
                echo '<td>' . $editor->edit_count . '</td>';
                echo '<td>' . $editor->last_edit . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</div>';
    }
    
    /**
     * 快取區塊
     */
    private function render_cache_section() {
        echo '<div class="diagnostic-section">';
        echo '<h2>7. 快取檢查</h2>';
        
        $cache_plugins = array(
            'wp-super-cache/wp-cache.php' => 'WP Super Cache',
            'w3-total-cache/w3-total-cache.php' => 'W3 Total Cache',
            'wp-rocket/wp-rocket.php' => 'WP Rocket',
            'litespeed-cache/litespeed-cache.php' => 'LiteSpeed Cache',
        );
        
        $has_cache = false;
        foreach ($cache_plugins as $plugin_path => $plugin_name) {
            if (is_plugin_active($plugin_path)) {
                echo '<p class="warning">⚠️ 發現快取外掛：' . $plugin_name . '</p>';
                echo '<p>快取可能導致頁面內容未更新，建議清除快取後再檢查</p>';
                $has_cache = true;
            }
        }
        
        if (!$has_cache) {
            echo '<p class="success">✅ 未發現常見的快取外掛</p>';
        }
        echo '</div>';
    }
    
    /**
     * 建議區塊
     */
    private function render_recommendations_section() {
        echo '<div class="diagnostic-section">';
        echo '<h2>8. 診斷建議</h2>';
        
        echo '<h3>建議的檢查步驟：</h3>';
        echo '<ol>';
        echo '<li><strong>清除快取</strong>：如果使用快取外掛，先清除所有快取</li>';
        echo '<li><strong>檢查頁面編輯器</strong>：前往 WordPress 後台，編輯包含表單的頁面，查看內容是否還在</li>';
        echo '<li><strong>檢查外掛</strong>：確認表單外掛是否正常啟用</li>';
        echo '<li><strong>檢查主題</strong>：切換到預設主題測試，看是否為主題問題</li>';
        echo '<li><strong>檢查瀏覽器</strong>：清除瀏覽器快取，或使用無痕模式查看</li>';
        echo '<li><strong>檢查修訂記錄</strong>：查看頁面的修訂記錄，找出何時被修改</li>';
        echo '</ol>';
        echo '</div>';
    }
}

// 初始化外掛
new Form_Diagnostic_Tool();

