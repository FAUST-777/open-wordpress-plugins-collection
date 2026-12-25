# GSheetConnector 安全分析 - 可能的攻擊或異常行為

## 問題分析

### 正常情況計算
- **每個表單提交**：約 3-4 次 API 呼叫
  - 讀取工作表資訊：1-2 次
  - 讀取欄位標題：1 次
  - 寫入新資料列：1 次

- **2-3 個表單提交**：
  - 正常情況：6-12 次 API 呼叫
  - **遠低於 300 次/分鐘的限制**

### 異常情況
如果只有 2-3 個表單提交卻超過配額，可能原因：

## 可能的原因

### 1. 🔴 惡意攻擊（最可能）

#### 表單提交攻擊
- **重複提交攻擊**：惡意使用者重複提交表單
- **自動化腳本**：使用工具自動提交表單
- **分散式攻擊**：多個 IP 同時攻擊

#### 檢測方法
```sql
-- 檢查 WordPress 資料庫中的表單提交記錄
SELECT 
    entry_id,
    form_id,
    date_created,
    user_ip,
    COUNT(*) as submit_count
FROM wp_wpforms_entries
WHERE date_created >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
GROUP BY user_ip, form_id
HAVING submit_count > 10
ORDER BY submit_count DESC;
```

#### 特徵
- 同一 IP 短時間內大量提交
- 提交時間間隔非常短（< 1 秒）
- 提交內容相同或類似

### 2. 🟡 外掛 Bug 導致重複請求

#### 可能的情況
- **無限迴圈**：外掛在錯誤處理時進入無限迴圈
- **重試機制過度**：失敗後不斷重試，沒有正確的退避機制
- **快取失效**：每次請求都重新讀取，沒有使用快取

#### 檢測方法
檢查外掛日誌中的請求模式：
- 是否有重複的相同請求
- 請求間隔是否異常短
- 是否有錯誤導致重試

### 3. 🟡 其他應用程式使用同一個 API 專案

#### 可能的情況
- 同一個 Google Cloud 專案被多個應用使用
- 其他 WordPress 網站使用相同的 API 憑證
- 其他整合服務使用相同的 API 專案

#### 檢測方法
1. 檢查 Google Cloud Console → API 和服務 → 儀表板
2. 查看所有使用此 API 的應用程式
3. 檢查是否有其他服務在使用專案 343006833383

### 4. 🟡 外掛在每次提交時做過多讀取操作

#### 可能的情況
- 外掛在寫入前讀取整個工作表
- 沒有快取機制，每次都重新讀取
- 驗證邏輯過於複雜，需要多次讀取

#### 檢測方法
檢查外掛程式碼或設定：
- 是否有「讀取整個工作表」的選項
- 是否有快取設定
- 是否有「批次處理」選項

## 檢測工具和方法

### 1. 檢查表單提交記錄

#### WordPress 資料庫查詢
```sql
-- 檢查最近1小時的表單提交
SELECT 
    DATE_FORMAT(date_created, '%Y-%m-%d %H:%i:%s') as submit_time,
    form_id,
    user_ip,
    COUNT(*) as count
FROM wp_wpforms_entries
WHERE date_created >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
GROUP BY DATE_FORMAT(date_created, '%Y-%m-%d %H:%i'), user_ip, form_id
ORDER BY count DESC, submit_time DESC;
```

#### 檢查異常 IP
```sql
-- 找出提交次數異常的 IP
SELECT 
    user_ip,
    COUNT(*) as total_submits,
    COUNT(DISTINCT form_id) as forms_used,
    MIN(date_created) as first_submit,
    MAX(date_created) as last_submit,
    TIMESTAMPDIFF(SECOND, MIN(date_created), MAX(date_created)) as duration_seconds
FROM wp_wpforms_entries
WHERE date_created >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
GROUP BY user_ip
HAVING total_submits > 20
ORDER BY total_submits DESC;
```

### 2. 檢查 Google Cloud Console API 使用量

#### 步驟
1. 前往：https://console.cloud.google.com/apis/api/sheets.googleapis.com/quotas?project=YOUR_PROJECT
2. 查看「API 使用量」圖表
3. 檢查是否有異常的請求模式
4. 查看「錯誤率」圖表

#### 檢查項目
- **請求時間分布**：是否有特定時間段異常高
- **請求來源**：是否有異常的來源 IP
- **錯誤類型**：是否都是 429 錯誤

### 3. 檢查外掛日誌

#### 檢查重複請求
```bash
# 檢查外掛日誌中的重複請求
grep -E "gmv_2024|gmv_2025" /path/to/plugin/logs/*.log | \
    awk '{print $1, $2}' | \
    sort | \
    uniq -c | \
    sort -rn | \
    head -20
```

#### 檢查請求頻率
```bash
# 統計每分鐘的請求數
grep "sheets.googleapis.com" /path/to/plugin/logs/*.log | \
    awk '{print $1, $2}' | \
    cut -d: -f1-2 | \
    sort | \
    uniq -c | \
    sort -rn
```

### 4. 檢查伺服器日誌

#### Apache 日誌
```bash
# 檢查訪問日誌中的表單提交
tail -1000 /var/log/apache2/access.log | \
    grep "wp-admin/admin-ajax.php" | \
    grep -E "wpforms|gsheet" | \
    awk '{print $1, $4, $7}' | \
    sort | \
    uniq -c | \
    sort -rn
```

#### Nginx 日誌
```bash
# 檢查訪問日誌中的表單提交
tail -1000 /var/log/nginx/access.log | \
    grep "wp-admin/admin-ajax.php" | \
    grep -E "wpforms|gsheet" | \
    awk '{print $1, $4, $7}' | \
    sort | \
    uniq -c | \
    sort -rn
```

## 防護措施

### 1. 立即措施

#### 啟用表單驗證
- **reCAPTCHA**：防止機器人提交
- **Honeypot**：隱藏欄位陷阱
- **速率限制**：限制同一 IP 的提交頻率

#### 檢查外掛設定
- 是否有「防止重複提交」選項
- 是否有「速率限制」選項
- 是否有「驗證碼」選項

### 2. 監控措施

#### 設定警報
- 當表單提交頻率異常時發送通知
- 當 API 使用量超過 80% 時發送通知
- 當同一 IP 短時間內大量提交時發送通知

#### 日誌監控
- 定期檢查表單提交記錄
- 監控異常 IP 地址
- 追蹤 API 使用模式

### 3. 長期措施

#### 安全強化
- 實作 IP 白名單（如果可能）
- 實作更嚴格的驗證機制
- 考慮使用 WAF（Web Application Firewall）

#### 架構優化
- 實作請求佇列
- 實作快取機制
- 批次處理表單提交

## 診斷腳本

### PHP 診斷腳本
```php
<?php
// 檢查表單提交異常
require_once('wp-load.php');

global $wpdb;

// 檢查最近1小時的提交
$results = $wpdb->get_results("
    SELECT 
        user_ip,
        COUNT(*) as submit_count,
        MIN(date_created) as first_submit,
        MAX(date_created) as last_submit
    FROM {$wpdb->prefix}wpforms_entries
    WHERE date_created >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    GROUP BY user_ip
    HAVING submit_count > 5
    ORDER BY submit_count DESC
");

echo "異常 IP 列表：\n";
foreach ($results as $row) {
    echo "IP: {$row->user_ip}, 提交次數: {$row->submit_count}\n";
    echo "  首次提交: {$row->first_submit}\n";
    echo "  最後提交: {$row->last_submit}\n";
    echo "\n";
}
?>
```

## 建議的檢查順序

### 1. 立即檢查（5分鐘）
- [ ] 檢查 Google Cloud Console 的 API 使用量圖表
- [ ] 檢查 WordPress 資料庫中的表單提交記錄
- [ ] 檢查是否有異常的 IP 地址

### 2. 詳細檢查（15分鐘）
- [ ] 執行 SQL 查詢找出異常 IP
- [ ] 檢查外掛日誌中的請求模式
- [ ] 檢查伺服器訪問日誌

### 3. 深入分析（30分鐘）
- [ ] 分析 API 請求的時間分布
- [ ] 檢查是否有其他應用使用同一個 API 專案
- [ ] 檢查外掛是否有 Bug 導致重複請求

## 結論

### 如果確認是攻擊
1. **立即啟用 reCAPTCHA**
2. **封鎖異常 IP 地址**
3. **啟用表單提交速率限制**
4. **考慮使用 WAF**

### 如果確認是外掛 Bug
1. **檢查外掛是否有更新版本**
2. **聯繫外掛開發者**
3. **暫時停用外掛，使用替代方案**

### 如果確認是其他應用使用
1. **檢查 Google Cloud Console**
2. **確認是否有其他服務在使用**
3. **考慮建立獨立的 API 專案**




