<?php
/**
 * 表單處理類別
 * 支援 WPForms 和其他表單外掛
 */

if (!defined('ABSPATH')) {
    exit;
}

class Custom_GSheet_Form_Handler {
    
    public function __construct() {
        // 監聽 WPForms 表單提交
        add_action('wpforms_process_complete', array($this, 'handle_wpforms_submission'), 10, 4);
        
        // 監聽 Contact Form 7 表單提交
        add_action('wpcf7_mail_sent', array($this, 'handle_cf7_submission'));
        
        // 監聽一般表單提交（透過 AJAX）
        add_action('wp_ajax_custom_gsheet_submit', array($this, 'handle_ajax_submission'));
        add_action('wp_ajax_nopriv_custom_gsheet_submit', array($this, 'handle_ajax_submission'));
    }
    
    /**
     * 處理 WPForms 表單提交
     */
    public function handle_wpforms_submission($fields, $entry, $form_data, $entry_id) {
        // 檢查是否啟用此表單的 Google Sheets 整合
        $form_id = $form_data['id'];
        $enabled = get_post_meta($form_id, 'custom_gsheet_enabled', true);
        
        if (!$enabled) {
            return;
        }
        
        // 準備資料
        $data = $this->prepare_wpforms_data($fields, $form_data);
        
        // 寫入 Google Sheets
        $this->send_to_gsheet($data, $form_id);
    }
    
    /**
     * 處理 Contact Form 7 表單提交
     */
    public function handle_cf7_submission($contact_form) {
        $form_id = $contact_form->id();
        $enabled = get_post_meta($form_id, 'custom_gsheet_enabled', true);
        
        if (!$enabled) {
            return;
        }
        
        $submission = WPCF7_Submission::get_instance();
        if ($submission) {
            $posted_data = $submission->get_posted_data();
            $data = $this->prepare_cf7_data($posted_data);
            $this->send_to_gsheet($data, $form_id);
        }
    }
    
    /**
     * 處理 AJAX 表單提交
     */
    public function handle_ajax_submission() {
        check_ajax_referer('custom_gsheet_nonce', 'nonce');
        
        $form_data = $_POST['form_data'] ?? array();
        $form_id = $_POST['form_id'] ?? 'custom';
        
        $data = $this->prepare_ajax_data($form_data);
        $result = $this->send_to_gsheet($data, $form_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        } else {
            wp_send_json_success(array('message' => '資料已成功寫入 Google Sheets'));
        }
    }
    
    /**
     * 準備 WPForms 資料
     */
    private function prepare_wpforms_data($fields, $form_data) {
        $data = array();
        
        // 取得欄位對應設定
        $field_mapping = get_post_meta($form_data['id'], 'custom_gsheet_field_mapping', true);
        
        if (empty($field_mapping)) {
            // 如果沒有設定對應，使用預設順序
            foreach ($fields as $field_id => $field) {
                $data[] = $field['value'] ?? '';
            }
        } else {
            // 使用設定的對應
            foreach ($field_mapping as $gsheet_column => $wpform_field_id) {
                $value = isset($fields[$wpform_field_id]['value']) 
                    ? $fields[$wpform_field_id]['value'] 
                    : '';
                $data[] = $value;
            }
        }
        
        // 添加時間戳記
        $data[] = current_time('Y-m-d H:i:s');
        
        return $data;
    }
    
    /**
     * 準備 Contact Form 7 資料
     */
    private function prepare_cf7_data($posted_data) {
        $data = array();
        
        // 移除系統欄位
        unset($posted_data['_wpcf7']);
        unset($posted_data['_wpcf7_version']);
        unset($posted_data['_wpcf7_locale']);
        unset($posted_data['_wpcf7_unit_tag']);
        unset($posted_data['_wpcf7_container_post']);
        
        foreach ($posted_data as $key => $value) {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $data[] = $value;
        }
        
        // 添加時間戳記
        $data[] = current_time('Y-m-d H:i:s');
        
        return $data;
    }
    
    /**
     * 準備 AJAX 資料
     */
    private function prepare_ajax_data($form_data) {
        $data = array();
        
        foreach ($form_data as $key => $value) {
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $data[] = $value;
        }
        
        // 添加時間戳記
        $data[] = current_time('Y-m-d H:i:s');
        
        return $data;
    }
    
    /**
     * 發送資料到 Google Sheets
     */
    private function send_to_gsheet($data, $form_id) {
        $api = new Custom_GSheet_API();
        
        // 記錄日誌
        $this->log_submission($form_id, $data);
        
        // 寫入 Google Sheets
        $result = $api->append_data($data);
        
        if (is_wp_error($result)) {
            // 記錄錯誤
            error_log('Custom GSheet Connector Error: ' . $result->get_error_message());
            $this->log_error($form_id, $result);
        }
        
        return $result;
    }
    
    /**
     * 記錄表單提交
     */
    private function log_submission($form_id, $data) {
        $log = array(
            'time' => current_time('mysql'),
            'form_id' => $form_id,
            'data' => $data,
        );
        
        $logs = get_option('custom_gsheet_logs', array());
        $logs[] = $log;
        
        // 只保留最近 100 筆記錄
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('custom_gsheet_logs', $logs);
    }
    
    /**
     * 記錄錯誤
     */
    private function log_error($form_id, $error) {
        $error_log = array(
            'time' => current_time('mysql'),
            'form_id' => $form_id,
            'error' => $error->get_error_message(),
            'code' => $error->get_error_code(),
        );
        
        $errors = get_option('custom_gsheet_errors', array());
        $errors[] = $error_log;
        
        // 只保留最近 50 筆錯誤記錄
        if (count($errors) > 50) {
            $errors = array_slice($errors, -50);
        }
        
        update_option('custom_gsheet_errors', $errors);
    }
}

