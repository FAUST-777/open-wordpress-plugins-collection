# WordPress 表單欄位消失診斷工具

## 檔案說明

1. **`wordpress_form_diagnostic.php`** - 完整診斷工具
   - 檢查錯誤日誌
   - 檢查頁面內容變更
   - 檢查外掛狀態
   - 檢查主題變更
   - 檢查快取問題

2. **`wordpress_form_audit_log.php`** - 審計日誌工具
   - 詳細的變更記錄
   - 誰在什麼時候修改了什麼
   - 內容長度變化追蹤

## 使用方法

### 診斷工具

1. 將 `wordpress_form_diagnostic.php` 上傳到 WordPress 根目錄
2. 透過瀏覽器訪問：
   ```
   https://your-site.com/wordpress_form_diagnostic.php?key=CHANGE_ME_DIAG_KEY
   ```
3. 查看診斷結果

### 審計日誌工具

1. 將 `wordpress_form_audit_log.php` 上傳到 WordPress 根目錄
2. 透過瀏覽器訪問：
   ```
   https://your-site.com/wordpress_form_audit_log.php?key=CHANGE_ME_AUDIT_KEY
   ```
3. 查看詳細的變更記錄

## 安全注意事項

⚠️ **重要：使用完畢後請立即刪除這些檔案！**

這些檔案包含敏感資訊，建議：
1. 使用完畢後立即刪除
2. 修改預設密碼（在檔案中修改 `$password` 變數）
3. 不要將這些檔案提交到版本控制系統

## 診斷項目

### 1. 錯誤日誌檢查
- 檢查 WordPress 錯誤日誌
- 過濾與表單相關的錯誤
- 顯示最近的錯誤訊息

### 2. 頁面內容變更
- 列出所有包含表單的頁面
- 顯示最後修改時間和修改者
- 標記內容過短的頁面（可能被刪除）

### 3. 修訂記錄
- 顯示頁面的所有修訂版本
- 追蹤內容變更歷史
- 識別大量刪除的修訂

### 4. 外掛狀態
- 檢查表單相關外掛是否啟用
- 顯示外掛版本和最後更新時間

### 5. 主題變更
- 檢查主題檔案的最後修改時間
- 識別可能的主題相關問題

### 6. 使用者活動
- 顯示最近編輯頁面的使用者
- 追蹤使用者編輯記錄

### 7. 快取檢查
- 檢查是否有快取外掛
- 提醒清除快取

## 常見問題

### Q: 為什麼看不到修訂記錄？
A: 可能的原因：
- WordPress 修訂功能被停用
- 修訂記錄被清理
- 使用某些外掛停用了修訂功能

### Q: 如何啟用修訂功能？
A: 在 `wp-config.php` 中確保沒有以下設定：
```php
define('WP_POST_REVISIONS', false);
```

### Q: 如何查看更詳細的日誌？
A: 啟用 WordPress 除錯模式：
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

## 建議的檢查順序

1. **先執行診斷工具** - 取得整體狀況
2. **檢查錯誤日誌** - 找出可能的錯誤
3. **查看審計日誌** - 找出誰在什麼時候修改了內容
4. **檢查外掛和主題** - 確認是否有更新或變更
5. **清除快取** - 如果是快取問題
6. **檢查資料庫** - 確認頁面內容是否還在資料庫中

