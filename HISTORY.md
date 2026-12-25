# 開發歷程：wordpress-plugins-collection

> 從「為什麼 Forminator 寫不進 Google Sheet」debug 開始，演進成自寫一個 GSheet Connector 外掛

---

## 📌 一句話總結
公司用 Forminator + 第三方 GSheet Connector 把表單資料寫進 Google Sheet，但 token 過期 / 欄位 mapping 跑掉問題不斷，先寫 **表單診斷外掛** 找原因，最後乾脆自寫 **Custom GSheet Connector** 用 Service Account 解決。

---

## 🎯 最初需求

**情境**：
- WordPress 官網用 Forminator 表單收諮詢名單
- 用免費版 GSheetConnector 外掛把資料同步到 Google Sheet
- 偶發性「表單填寫成功、但 Sheet 沒收到資料」
- 第三方外掛 log 不夠詳細，看不出來哪邊壞

---

## 🛤️ 開發歷程

### 階段 1: 詳細分析第三方外掛
**做了什麼**：
- 抓取 11 月的所有 WP error log
- 寫成 `gsheetconnector_log_analysis_nov2025.md` 整理 fail pattern
- 寫 `gsheetconnector_security_analysis.md` 評估安全性

**發現**：
1. OAuth token 約 1 個月 refresh 失敗一次
2. 欄位 mapping UI 改過後容易錯位
3. 沒有重試機制

---

### 階段 2: 寫表單診斷外掛
`wordpress-form-diagnostic-plugin/form-diagnostic-plugin.php`

**功能**：
- Hook 進 Forminator 的 `forminator_custom_form_submit_field_data`
- 把每筆表單原始資料 + 提交時間 + IP 全部寫進自訂 log 表
- 後台有頁面看 log，方便對比 Sheet vs 真實提交

**兩種安裝方式**（給 IT 限制嚴的環境）：
- A: 當外掛裝（標準）
- B: 直接貼進 `functions.php`（不需要外掛權限）

---

### 階段 3: 自寫 GSheet Connector

**為什麼不繼續用第三方**：
1. token 失效需要客戶重新授權 → 業務中斷
2. 欄位 mapping 容易亂跑
3. 沒有 retry / queue 機制
4. 出問題 vendor 不理你

`custom-gsheet-connector/` 架構：
```
custom-gsheet-connector.php
  ├── includes/admin-settings.php       # 後台設定頁
  ├── includes/class-form-handler.php   # Hook Forminator submit
  └── includes/class-gsheet-api.php     # Google Sheets API client (Service Account)
```

**設計決策**：
- 用 **Service Account** 而非 OAuth（不會 expire）
- 欄位 mapping **寫進 code** 而非 UI（避免不小心改）
- 失敗 retry 3 次
- 全部寫進 WP error log

---

### 階段 4: 故障排除文件

製作了 4 份完整文件給未來維運：
- `gsheetconnector_field_mapping_guide.md` — 欄位對照表
- `gsheetconnector_log_analysis_nov2025.md` — 11 月 log 分析報告
- `gsheetconnector_security_analysis.md` — Service Account 權限風險
- `gsheetconnector_troubleshooting_guide.md` — 故障排除 step-by-step
- `wpforms_gsheetconnector_diagnosis.md` — 給未來換 WPForms 用

---

## 💡 關鍵決策回顧

| 時間 | 決策 | 為什麼 |
|---|---|---|
| 2025-12 | 不買付費版 GSheetConnector | 一年 $99，自寫一週搞定 |
| 2025-12 | 用 Service Account | OAuth 太麻煩 |
| 2025-12 | 欄位 mapping 寫死 | UI mapping 不可靠 |
| 2025-12 | 加 retry 機制 | 偶發網路問題 |
| 2025-12 | 詳細 log 進 WP error log | 用熟悉的工具排錯 |

---

## 🧯 踩坑 Top 5

1. **OAuth refresh token 會 expire** — 改用 Service Account
2. **UI 欄位 mapping 看似方便、實際易壞** — 寫進 code
3. **Forminator submit hook 順序很重要** — 在 `forminator_custom_form_submit_field_data` 之後 hook
4. **Service Account 要把 sheet share 給 SA email** — 不然 403
5. **多執行緒寫 Sheet 容易撞 quota** — 加 sleep / retry

---

## 📚 完整對話索引

- 主要在 IDE 內 Cursor 工作目錄 `OP_item_data/` 開發
- 部分討論在 [n8n IF + Forminator 對話](<id>) 後段

---

## 🚧 未完成 / 未來想做

- [ ] 改成 WordPress.org 標準目錄結構（給未來上 plugin marketplace）
- [ ] 加 webhook trigger（非 cron）
- [ ] 寫 phpunit 測試
- [ ] 多 sheet 並行寫入
- [ ] 後台 UI 即時 log viewer
- [ ] 支援 WPForms（非只有 Forminator）
- [ ] 整合 wp-anti-bot-toolkit 的黑名單擋假名單
