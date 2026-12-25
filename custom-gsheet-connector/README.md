# Custom Google Sheets Connector

自訂的 WordPress 外掛，將表單資料自動寫入 Google Sheets。

## 功能特點

- ✅ 不需要額外雲端資源（直接在 WordPress 伺服器執行）
- ✅ 支援 WPForms
- ✅ 支援 Contact Form 7
- ✅ 支援自訂 AJAX 表單
- ✅ 自動 Token 刷新
- ✅ 錯誤日誌記錄
- ✅ 簡單易用的管理介面

## 安裝步驟

### 1. 上傳外掛

將整個 `custom-gsheet-connector` 資料夾上傳到 WordPress 的 `wp-content/plugins/` 目錄。

### 2. 啟用外掛

在 WordPress 管理後台 → 外掛 → 已安裝的外掛，找到 "Custom Google Sheets Connector" 並啟用。

### 3. 設定 Google API

#### 3.1 建立 Google Cloud 專案

1. 前往 [Google Cloud Console](https://console.cloud.google.com/)
2. 建立新專案或選擇現有專案
3. 啟用 **Google Sheets API**

#### 3.2 建立 OAuth 2.0 憑證

1. 前往「API 和服務」→「憑證」
2. 點擊「建立憑證」→「OAuth 用戶端 ID」
3. 應用程式類型選擇「網頁應用程式」
4. 授權的重新導向 URI 設定為：
   ```
   https://your-site.com/wp-admin/options-general.php?page=custom-gsheet-settings
   ```
5. 複製 **Client ID** 和 **Client Secret**

### 4. 設定外掛

1. 前往 WordPress 管理後台 → 設定 → Google Sheets
2. 輸入 Client ID 和 Client Secret
3. 點擊「開始授權」
4. 完成 Google 授權流程
5. 輸入 Google Sheets ID 和工作表名稱
6. 點擊「測試連線」確認設定正確

## 使用方式

### WPForms 整合

1. 編輯您的 WPForms 表單
2. 在表單設定中啟用「Google Sheets 整合」
3. 設定欄位對應（可選）

### Contact Form 7 整合

1. 編輯您的 Contact Form 7 表單
2. 在表單設定中啟用「Google Sheets 整合」

### 自訂表單整合

使用 AJAX 提交：

```javascript
jQuery.ajax({
    url: ajaxurl,
    type: 'POST',
    data: {
        action: 'custom_gsheet_submit',
        nonce: '<?php echo wp_create_nonce("custom_gsheet_nonce"); ?>',
        form_id: 'my_form',
        form_data: {
            name: 'John Doe',
            email: 'john@example.com',
            message: 'Hello World'
        }
    },
    success: function(response) {
        console.log(response);
    }
});
```

## 檔案結構

```
custom-gsheet-connector/
├── custom-gsheet-connector.php  # 主外掛檔案
├── includes/
│   ├── class-gsheet-api.php     # Google Sheets API 處理
│   ├── class-form-handler.php   # 表單處理
│   └── admin-settings.php       # 管理介面
└── README.md                    # 說明文件
```

## 注意事項

- 確保 WordPress 伺服器可以連線到 `sheets.googleapis.com`
- Token 會自動刷新，但如果長時間未使用可能需要重新授權
- 建議定期檢查錯誤日誌

## 故障排除

### 連線失敗

1. 檢查 Google Sheets API 是否已啟用
2. 確認 Client ID 和 Client Secret 是否正確
3. 確認重新導向 URI 是否正確設定
4. 檢查伺服器是否可以連線到 Google API

### 資料未寫入

1. 檢查 Google Sheets ID 是否正確
2. 確認工作表名稱是否正確
3. 檢查錯誤日誌（WordPress 除錯日誌）

## 授權

GPL v2 or later

