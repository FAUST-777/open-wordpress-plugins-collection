<?php
/**
 * Google Sheets API 處理類別
 */

if (!defined('ABSPATH')) {
    exit;
}

class Custom_GSheet_API {
    
    private $access_token;
    private $spreadsheet_id;
    private $sheet_name;
    
    public function __construct() {
        $this->access_token = get_option('custom_gsheet_access_token', '');
        $this->spreadsheet_id = get_option('custom_gsheet_spreadsheet_id', '');
        $this->sheet_name = get_option('custom_gsheet_sheet_name', 'Sheet1');
    }
    
    /**
     * 寫入資料到 Google Sheets
     * 
     * @param array $data 要寫入的資料陣列
     * @return bool|WP_Error 成功返回 true，失敗返回 WP_Error
     */
    public function append_data($data) {
        if (empty($this->access_token)) {
            return new WP_Error('no_token', 'Google Sheets access token 未設定');
        }
        
        if (empty($this->spreadsheet_id)) {
            return new WP_Error('no_spreadsheet', 'Google Sheets ID 未設定');
        }
        
        // 準備 API 請求
        $url = sprintf(
            'https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s:append?valueInputOption=RAW',
            $this->spreadsheet_id,
            urlencode($this->sheet_name)
        );
        
        $body = array(
            'values' => array($data)
        );
        
        $response = wp_remote_post($url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type' => 'application/json',
            ),
            'body' => json_encode($body),
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($response_code === 200) {
            return true;
        } else {
            $error_message = isset($response_body['error']['message']) 
                ? $response_body['error']['message'] 
                : '未知錯誤';
            return new WP_Error('api_error', $error_message, $response_body);
        }
    }
    
    /**
     * 刷新 Access Token（如果需要）
     */
    public function refresh_token() {
        $refresh_token = get_option('custom_gsheet_refresh_token', '');
        $client_id = get_option('custom_gsheet_client_id', '');
        $client_secret = get_option('custom_gsheet_client_secret', '');
        
        if (empty($refresh_token) || empty($client_id) || empty($client_secret)) {
            return new WP_Error('no_credentials', '缺少必要的認證資訊');
        }
        
        $url = 'https://oauth2.googleapis.com/token';
        
        $body = array(
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refresh_token,
            'grant_type' => 'refresh_token',
        );
        
        $response = wp_remote_post($url, array(
            'body' => $body,
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = json_decode(wp_remote_retrieve_body($response), true);
        
        if ($response_code === 200 && isset($response_body['access_token'])) {
            update_option('custom_gsheet_access_token', $response_body['access_token']);
            return true;
        } else {
            return new WP_Error('refresh_failed', 'Token 刷新失敗');
        }
    }
    
    /**
     * 測試連線
     */
    public function test_connection() {
        // 嘗試讀取第一行來測試連線
        $url = sprintf(
            'https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s!A1:Z1',
            $this->spreadsheet_id,
            urlencode($this->sheet_name)
        );
        
        $response = wp_remote_get($url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
            ),
            'timeout' => 30,
        ));
        
        if (is_wp_error($response)) {
            // 如果是認證錯誤，嘗試刷新 token
            if ($response->get_error_code() === 'http_request_failed') {
                $refresh_result = $this->refresh_token();
                if (!is_wp_error($refresh_result)) {
                    // 重新嘗試
                    return $this->test_connection();
                }
            }
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        
        if ($response_code === 200) {
            return true;
        } elseif ($response_code === 401) {
            // 認證失敗，嘗試刷新 token
            $refresh_result = $this->refresh_token();
            if (!is_wp_error($refresh_result)) {
                return $this->test_connection();
            }
            return new WP_Error('auth_failed', '認證失敗，請重新授權');
        } else {
            $response_body = json_decode(wp_remote_retrieve_body($response), true);
            $error_message = isset($response_body['error']['message']) 
                ? $response_body['error']['message'] 
                : '連線測試失敗';
            return new WP_Error('test_failed', $error_message);
        }
    }
}

