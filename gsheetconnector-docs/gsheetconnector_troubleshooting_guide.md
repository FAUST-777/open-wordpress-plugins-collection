# GSheetConnector 問題診斷指南

## 診斷流程圖

```
問題發生
    ↓
第1層：WordPress 層檢查
    ↓
第2層：外掛層檢查
    ↓
第3層：OAuth 認證層檢查
    ↓
第4層：Google API 層檢查
    ↓
第5層：網路層檢查
```

## 第1層：WordPress 層檢查

### 1.1 檢查 WordPress 錯誤日誌
```bash
# 位置：wp-content/debug.log
# 或查看：WordPress 管理後台 → 工具 → 網站健康狀態 → 資訊 → 錯誤日誌
```

**檢查項目：**
- PHP 錯誤
- 記憶體不足
- 外掛衝突

### 1.2 檢查 WordPress 資料庫
```sql
-- 檢查外掛設定
SELECT * FROM wp_options WHERE option_name LIKE '%gsheet%';

-- 檢查表單提交記錄
SELECT * FROM wp_wpforms_entries ORDER BY entry_id DESC LIMIT 10;
```

### 1.3 檢查 WordPress 快取
- 清除所有快取
- 檢查是否有快取外掛影響

## 第2層：外掛層檢查

### 2.1 檢查外掛設定
**位置：** WordPress 管理後台 → WPForms → 設定 → GSheetConnector

**檢查項目：**
- ✅ 外掛是否啟用
- ✅ Google 帳號是否已連接
- ✅ 工作表 ID 是否正確
- ✅ 工作表名稱是否正確

### 2.2 檢查外掛日誌
**位置：** WordPress 管理後台 → WPForms → 設定 → GSheetConnector → Logs

**檢查項目：**
- 錯誤訊息內容
- 錯誤發生時間
- 錯誤頻率

### 2.3 檢查 PHP 錯誤
```php
// 在 wp-config.php 中啟用除錯模式
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

### 2.4 檢查外掛版本
- 確認使用最新版本
- 檢查是否有已知問題

## 第3層：OAuth 認證層檢查

### 3.1 檢查 OAuth Token 狀態
**方法 1：透過外掛介面**
- WordPress 管理後台 → WPForms → 設定 → GSheetConnector
- 檢查「連接狀態」或「授權狀態」
- 如果顯示「已斷線」，需要重新授權

**方法 2：檢查資料庫**
```sql
-- 檢查 OAuth token 儲存位置
SELECT * FROM wp_options WHERE option_name LIKE '%oauth%' OR option_name LIKE '%google%' OR option_name LIKE '%gsheet%';
```

### 3.2 測試 OAuth 連線
**手動測試步驟：**
1. 前往外掛設定頁面
2. 點擊「重新連接」或「重新授權」
3. 觀察是否出現錯誤訊息

### 3.3 檢查 Google Cloud Console
1. 前往：https://console.cloud.google.com/
2. 選擇專案（專案 ID：343006833383）
3. API 和服務 → 已啟用的 API
4. 確認以下 API 已啟用：
   - ✅ Google Sheets API
   - ✅ Google Drive API

### 3.4 檢查 OAuth 憑證
**位置：** Google Cloud Console → API 和服務 → 憑證

**檢查項目：**
- OAuth 2.0 用戶端 ID 是否存在
- 授權的重新導向 URI 是否正確
- 憑證是否過期

## 第4層：Google API 層檢查

### 4.1 檢查 API 使用量
**位置：** Google Cloud Console → API 和服務 → 儀表板

**檢查項目：**
- Google Sheets API 請求數量
- 錯誤率
- 配額使用百分比

### 4.2 檢查 API 配額限制
**位置：** Google Cloud Console → API 和服務 → 配額

**檢查項目：**
- Read requests per minute per project：300
- Write requests per minute per project：300
- 當前使用量

### 4.3 檢查 API 錯誤
**位置：** Google Cloud Console → API 和服務 → 儀表板 → 錯誤率

**常見錯誤碼：**
- `401`：認證失敗
- `403`：權限不足
- `429`：速率限制超限
- `500`：Google 伺服器錯誤

### 4.4 測試 API 直接呼叫
使用 Google API Explorer 測試：
1. 前往：https://developers.google.com/sheets/api/reference/rest
2. 選擇 API 端點
3. 使用 OAuth 2.0 認證
4. 測試讀取/寫入操作

## 第5層：網路層檢查

### 5.1 檢查伺服器連線
```bash
# 測試 Google API 連線
curl -I https://sheets.googleapis.com/

# 測試 DNS 解析
nslookup sheets.googleapis.com

# 測試防火牆規則
telnet sheets.googleapis.com 443
```

### 5.2 檢查伺服器時間
```bash
# 檢查伺服器時間是否正確（OAuth 需要正確的時間）
date
```

### 5.3 檢查 SSL 憑證
```bash
# 檢查 SSL 憑證是否有效
openssl s_client -connect sheets.googleapis.com:443
```

## 診斷工具和腳本

### 診斷腳本 1：檢查外掛狀態
```php
<?php
// 儲存為：check_gsheetconnector.php
// 放置於 WordPress 根目錄

require_once('wp-load.php');

echo "=== GSheetConnector 診斷 ===\n\n";

// 1. 檢查外掛是否啟用
if (is_plugin_active('gsheetconnector-wpforms/gsheetconnector-wpforms.php')) {
    echo "✅ 外掛已啟用\n";
} else {
    echo "❌ 外掛未啟用\n";
}

// 2. 檢查 OAuth token
$oauth_token = get_option('wpfgsc_google_access_token');
if ($oauth_token) {
    echo "✅ OAuth token 存在\n";
} else {
    echo "❌ OAuth token 不存在\n";
}

// 3. 檢查工作表 ID
$sheet_id = get_option('wpfgsc_google_sheet_id');
if ($sheet_id) {
    echo "✅ 工作表 ID: $sheet_id\n";
} else {
    echo "❌ 工作表 ID 未設定\n";
}

// 4. 檢查最近的錯誤日誌
$log_file = WP_CONTENT_DIR . '/uploads/wpfgsc-logs/error.log';
if (file_exists($log_file)) {
    $log_content = file_get_contents($log_file);
    $lines = explode("\n", $log_content);
    $recent_errors = array_slice($lines, -10);
    echo "\n最近的錯誤：\n";
    foreach ($recent_errors as $line) {
        echo $line . "\n";
    }
} else {
    echo "⚠️  日誌檔案不存在\n";
}
?>
```

### 診斷腳本 2：測試 Google API 連線
```php
<?php
// 儲存為：test_google_api.php
// 需要安裝 Google API Client Library

require_once __DIR__ . '/vendor/autoload.php';

use Google\Client;
use Google\Service\Sheets;

$client = new Client();
$client->setAuthConfig('path/to/credentials.json');
$client->addScope(Sheets::SPREADSHEETS);

$service = new Sheets($client);

try {
    // 測試讀取操作
    $spreadsheetId = 'YOUR_SHEET_ID';
    $range = 'Sheet1!A1:B10';
    $response = $service->spreadsheets_values->get($spreadsheetId, $range);
    
    echo "✅ API 連線成功\n";
    echo "讀取到的資料：\n";
    print_r($response->getValues());
} catch (Exception $e) {
    echo "❌ API 連線失敗\n";
    echo "錯誤訊息：" . $e->getMessage() . "\n";
}
?>
```

## 系統化診斷檢查清單

### 快速檢查（5 分鐘）
- [ ] WordPress 錯誤日誌是否有新錯誤
- [ ] 外掛設定頁面是否正常顯示
- [ ] OAuth 連線狀態是否為「已連接」
- [ ] Google Cloud Console API 使用量是否異常

### 詳細檢查（15 分鐘）
- [ ] 檢查外掛日誌檔案
- [ ] 檢查 Google Cloud Console 配額使用情況
- [ ] 測試手動重新授權
- [ ] 檢查伺服器時間是否正確

### 深入檢查（30 分鐘）
- [ ] 執行診斷腳本
- [ ] 檢查 PHP 錯誤日誌
- [ ] 測試 API 直接呼叫
- [ ] 檢查網路連線和防火牆

## 常見問題對照表

| 錯誤訊息 | 可能層級 | 檢查方法 |
|---------|---------|---------|
| `401 UNAUTHENTICATED` | OAuth 層 | 檢查 OAuth token，重新授權 |
| `403 PERMISSION_DENIED` | OAuth 層 / API 層 | 檢查 API 權限，檢查工作表權限 |
| `429 RATE_LIMIT_EXCEEDED` | API 層 | 檢查 API 使用量，實作請求佇列 |
| `Invalid OAuth2 access token` | OAuth 層 | 重新授權，檢查 token 是否過期 |
| `WordPress 資料庫錯誤` | WordPress 層 | 檢查資料庫連線，檢查資料表 |
| `無法連線到 Google API` | 網路層 | 檢查伺服器連線，檢查防火牆 |

## 建議的診斷順序

1. **先檢查外掛日誌**（最快）
   - 查看錯誤訊息
   - 確認錯誤類型

2. **檢查 OAuth 認證**
   - 重新授權
   - 檢查 token 狀態

3. **檢查 API 使用量**
   - Google Cloud Console
   - 確認是否超過配額

4. **檢查 WordPress 層**
   - 錯誤日誌
   - 外掛衝突

5. **檢查網路層**
   - 伺服器連線
   - DNS 解析

## 監控建議

### 設定監控告警
1. **Google Cloud Console 監控**
   - 當 API 使用量超過 80% 時發送通知
   - 當錯誤率超過 5% 時發送通知

2. **WordPress 監控**
   - 監控外掛日誌檔案大小
   - 設定錯誤通知

3. **伺服器監控**
   - 監控 API 請求頻率
   - 監控回應時間




