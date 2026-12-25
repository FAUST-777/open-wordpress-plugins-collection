# wordpress-plugins-collection

> 自寫 / 改寫的 WordPress 外掛集合：Google Sheet 連接器、表單診斷工具、Google 登入

## 🎯 用途

公司 WordPress 官網有幾個第三方外掛不穩定 / 收費太貴，自己寫 / fork 修補：
- **GSheet Connector** — 把表單資料寫進 Google Sheet（替代付費外掛）
- **Form Diagnostic Plugin** — 診斷 Forminator / WPForms 為什麼資料沒進 Sheet
- **Google Login** — 客戶用 Google 登入

## 🗂️ 結構

```
wordpress-plugins-collection/
├── custom-gsheet-connector/             # 自寫的 Google Sheet 連接器外掛
│   ├── custom-gsheet-connector.php     # 主檔
│   ├── README.md
│   └── includes/
│       ├── admin-settings.php
│       ├── class-form-handler.php
│       └── class-gsheet-api.php
├── wordpress-form-diagnostic-plugin/    # 表單診斷工具
│   ├── form-diagnostic-plugin.php
│   ├── INSTALL_VIA_FUNCTIONS.php        # 不裝外掛、直接放 functions.php
│   └── README_INSTALL.md
├── gsheetconnector-docs/                # 第三方 GSheet Connector 外掛故障排除文件
│   ├── gsheetconnector_field_mapping_guide.md
│   ├── gsheetconnector_log_analysis_nov2025.md      ⭐ 詳細 log 分析
│   ├── gsheetconnector_security_analysis.md
│   ├── gsheetconnector_troubleshooting_guide.md
│   └── wpforms_gsheetconnector_diagnosis.md
└── docs/
    ├── README_wordpress_form_diagnostic.md
    └── README_google_login.md
```

## 🚀 安裝方式

### Custom GSheet Connector
```bash
# 1. 把整個 custom-gsheet-connector/ 資料夾上傳到 wp-content/plugins/
# 2. WP 後台 → 外掛 → 啟用 "Custom GSheet Connector"
# 3. 後台 → 設定 → GSheet Connector → 填 Service Account JSON + Sheet ID
```

### Form Diagnostic
**兩種安裝方式**：
- 方式 A（推薦）：當外掛裝，`form-diagnostic-plugin.php` → `wp-content/plugins/`
- 方式 B（不裝外掛）：把 `INSTALL_VIA_FUNCTIONS.php` 內容貼到子主題 `functions.php`

## 📋 已知問題 & 修補

### 第三方 GSheet Connector（付費版）的痛點
我們**沒用付費版**，是用免費 OAuth 版的 GSheetConnector 外掛，但有問題：
1. **欄位 mapping 容易跑掉** — 看 `gsheetconnector_field_mapping_guide.md`
2. **Token expire 不自動 refresh** — 看 `gsheetconnector_troubleshooting_guide.md`
3. **Log 不夠詳細** — 自己寫 `gsheetconnector_log_analysis_nov2025.md`
4. **安全性** — 看 `gsheetconnector_security_analysis.md`

### 為什麼自己寫一個（`custom-gsheet-connector`）
解決上面的痛點，特別是：
- 用 Service Account 而非 OAuth（不會 expire）
- Log 完整寫進 WP error log
- 欄位 mapping 寫死在程式碼（不會跑掉）

## 📜 開發歷程

完整的開發決策 → 看 [HISTORY.md](./HISTORY.md)

## 🔗 相關專案

- [`wp-anti-bot-toolkit`](https://github.com/FAUST-777/wp-anti-bot-toolkit) — 表單防爬
- [`marketing-insights-pipeline`](https://github.com/FAUST-777/marketing-insights-pipeline) — Google Sheet 後續處理
