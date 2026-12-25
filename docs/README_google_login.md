# Figma Google 帳號登入設定說明

## 📋 設定方式

如果您使用 Google 帳號登入 Figma，設定檔已經預設為使用 Google 登入：

```json
{
  "use_google_login": true,
  "browser_context_dir": "./figma_browser_context"
}
```

## 🚀 使用方式

### 第一次執行（需要手動登入）

1. **執行下載程式**
   ```bash
   python download_november_invoice.py
   ```

2. **程式會自動：**
   - 開啟瀏覽器
   - 前往 Figma 登入頁面
   - 點擊「Continue with Google」按鈕
   - 跳轉到 Google 登入頁面

3. **您需要手動：**
   - 在瀏覽器中選擇 Google 帳號
   - 完成 Google 登入驗證（如果需要）
   - 授權 Figma 存取您的 Google 帳號

4. **登入完成後：**
   - 程式會自動偵測登入狀態
   - 繼續執行下載流程
   - **登入狀態會自動保存**，下次執行不需要再登入

### 後續執行（自動使用已保存的登入狀態）

- 程式會自動使用已保存的登入狀態
- 不需要再次手動登入
- 直接開始下載流程

## 🔧 設定說明

### `use_google_login`
- `true`: 使用 Google 帳號登入（預設）
- `false`: 使用 Email/Password 登入

### `browser_context_dir`
- 儲存瀏覽器登入狀態的目錄
- 預設：`./figma_browser_context`
- **不要刪除此目錄**，否則需要重新登入

## ⚠️ 注意事項

1. **第一次登入需要手動操作**
   - 程式會自動點擊 Google 登入按鈕
   - 但您需要在瀏覽器中完成 Google 登入流程

2. **登入狀態保存**
   - 登入狀態會保存在 `figma_browser_context` 目錄
   - 此目錄包含 cookies 和 session 資訊
   - **請不要將此目錄提交到版本控制系統**

3. **如果登入失敗**
   - 檢查瀏覽器是否正確開啟
   - 確認 Google 登入按鈕是否存在
   - 查看日誌檔案了解詳細錯誤

4. **清除登入狀態**
   - 如果遇到登入問題，可以刪除 `figma_browser_context` 目錄
   - 下次執行時會重新要求登入

## 🔒 安全性

- `figma_browser_context` 目錄包含敏感的登入資訊
- 已自動加入 `.gitignore`，不會被提交到版本控制
- 請妥善保管此目錄，不要分享給他人

## 📝 故障排除

### 問題：找不到 Google 登入按鈕

**解決方法：**
1. 檢查 Figma 登入頁面是否提供 Google 登入選項
2. 如果頁面結構改變，可能需要更新程式碼中的選擇器

### 問題：登入後仍然要求登入

**解決方法：**
1. 刪除 `figma_browser_context` 目錄
2. 重新執行程式，重新登入

### 問題：Google 登入需要 2FA

**解決方法：**
1. 在瀏覽器中手動完成 2FA 驗證
2. 登入狀態會自動保存
3. 下次執行時不需要再次驗證

