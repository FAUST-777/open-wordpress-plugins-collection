<?php
/**
 * 如果無法上傳外掛，可以將此程式碼貼到主題的 functions.php
 * 
 * 使用方法：
 * 1. 前往：外觀 → 主題編輯器 → functions.php
 * 2. 將此檔案的所有內容（除了第一行的 <?php）貼到 functions.php 最下方
 * 3. 儲存檔案
 * 4. 前往：工具 → 表單診斷
 */

// 只在管理後台載入
if (!is_admin()) {
    return;
}

// 添加管理選單
add_action('admin_menu', 'form_diagnostic_add_menu');
function form_diagnostic_add_menu() {
    add_management_page(
        '表單診斷工具',
        '表單診斷',
        'manage_options',
        'form-diagnostic',
        'form_diagnostic_render_page'
    );
}

// 渲染診斷頁面
function form_diagnostic_render_page() {
    global $wpdb;
    
    ?>
    <div class="wrap" style="max-width: 1400px;">
        <h1>🔍 表單欄位消失診斷工具</h1>
        <p>診斷時間：<?php echo current_time('Y-m-d H:i:s'); ?></p>

        <style>
        .diag-section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa; }
        .diag-section h2 { color: #0073aa; margin-top: 0; }
        .diag-table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 12px; }
        .diag-table th, .diag-table td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        .diag-table th { background: #0073aa; color: white; }
        .critical { background: #f8d7da; }
        .highlight { background: #fff3cd; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 4px; overflow-x: auto; font-size: 11px; max-height: 300px; overflow-y: auto; }
        </style>

        <?php
        // 1. 錯誤日誌
        echo '<div class="diag-section"><h2>1. WordPress 錯誤日誌</h2>';
        $debug_log = WP_CONTENT_DIR . '/debug.log';
        if (file_exists($debug_log)) {
            $log_content = file_get_contents($debug_log);
            $log_lines = explode("\n", $log_content);
            $form_errors = array();
            foreach (array_slice($log_lines, -100) as $line) {
                if (stripos($line, 'form') !== false || stripos($line, 'field') !== false || stripos($line, 'error') !== false) {
                    $form_errors[] = $line;
                }
            }
            if ($form_errors) {
                echo '<p><strong>發現 ' . count($form_errors) . ' 個相關錯誤</strong></p>';
                echo '<pre>' . esc_html(implode("\n", array_slice($form_errors, -20))) . '</pre>';
            } else {
                echo '<p>✅ 未發現明顯錯誤</p>';
            }
        } else {
            echo '<p>⚠️ 錯誤日誌不存在</p>';
        }
        echo '</div>';

        // 2. 頁面變更
        echo '<div class="diag-section"><h2>2. 頁面內容變更</h2>';
        $pages = $wpdb->get_results("
            SELECT ID, post_title, post_content, post_modified, post_author
            FROM {$wpdb->prefix}posts
            WHERE post_type = 'page' AND post_status = 'publish'
            ORDER BY post_modified DESC
        ");
        if ($pages) {
            echo '<table class="diag-table"><tr><th>頁面</th><th>最後修改</th><th>修改者</th><th>包含表單</th><th>內容長度</th></tr>';
            foreach ($pages as $page) {
                $has_form = (stripos($page->post_content, 'form') !== false);
                $author = get_userdata($page->post_author);
                $row_class = ($has_form && strlen($page->post_content) < 100) ? 'critical' : (($has_form) ? 'highlight' : '');
                echo '<tr class="' . $row_class . '">';
                echo '<td>' . esc_html($page->post_title) . ' (ID: ' . $page->ID . ')</td>';
                echo '<td>' . $page->post_modified . '</td>';
                echo '<td>' . ($author ? $author->display_name : '未知') . '</td>';
                echo '<td>' . ($has_form ? '✅' : '❌') . '</td>';
                echo '<td>' . strlen($page->post_content) . ' 字元</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        echo '</div>';

        // 3. 修訂記錄
        echo '<div class="diag-section"><h2>3. 修訂記錄</h2>';
        $revisions = $wpdb->get_results("
            SELECT p.post_title, r.post_date, r.post_author, CHAR_LENGTH(r.post_content) as len
            FROM {$wpdb->prefix}posts p
            INNER JOIN {$wpdb->prefix}posts r ON r.post_parent = p.ID
            WHERE r.post_type = 'revision' AND p.post_type = 'page'
            AND (p.post_content LIKE '%form%' OR p.post_content LIKE '%wpforms%')
            ORDER BY r.post_date DESC LIMIT 30
        ");
        if ($revisions) {
            echo '<table class="diag-table"><tr><th>頁面</th><th>修訂時間</th><th>修訂者</th><th>內容長度</th></tr>';
            foreach ($revisions as $rev) {
                $author = get_userdata($rev->post_author);
                echo '<tr>';
                echo '<td>' . esc_html($rev->post_title) . '</td>';
                echo '<td>' . $rev->post_date . '</td>';
                echo '<td>' . ($author ? $author->display_name : '未知') . '</td>';
                echo '<td>' . $rev->len . ' 字元</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p>⚠️ 無修訂記錄</p>';
        }
        echo '</div>';

        // 4. 外掛狀態
        echo '<div class="diag-section"><h2>4. 外掛狀態</h2>';
        $plugins = array('wpforms-lite/wpforms.php', 'contact-form-7/wp-contact-form-7.php');
        echo '<table class="diag-table"><tr><th>外掛</th><th>狀態</th></tr>';
        foreach ($plugins as $plugin) {
            $active = is_plugin_active($plugin);
            echo '<tr><td>' . basename($plugin) . '</td><td>' . ($active ? '✅ 啟用' : '❌ 停用') . '</td></tr>';
        }
        echo '</table></div>';

        // 5. 建議
        echo '<div class="diag-section"><h2>5. 建議</h2>';
        echo '<ol>';
        echo '<li>清除快取（如果有快取外掛）</li>';
        echo '<li>檢查頁面編輯器中的內容</li>';
        echo '<li>檢查外掛是否正常啟用</li>';
        echo '<li>查看修訂記錄找出修改時間</li>';
        echo '</ol></div>';
        ?>
    </div>
    <?php
}

