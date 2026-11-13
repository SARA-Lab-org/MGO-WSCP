# MGO Web Space Control Panel（MGO-WSCP）V2.9.0

**MGO Web Space Control Panel**（英文缩写 **MGO-WSCP**），中文全名 **MGO网站空间管理面板**（亦称 **忙狗网站空间管理面板**）——为新手设计的轻量级文件与空间管理面板。单文件部署，支持第三方 API 管理、多节点互通、内置终端、协作账号、Markdown 实时预览、多主题切换与弱网运行。

![Version](https://img.shields.io/badge/version-V2.9.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.4-brightgreen.svg)
![License](https://img.shields.io/badge/license-BSD%203--Clause-orange.svg)
![Single File](https://img.shields.io/badge/deploy-single--file-purple.svg)
![Mobile Ready](https://img.shields.io/badge/mobile-landscape--ready-ff69b4.svg)
![Weak Network](https://img.shields.io/badge/network-weak--network%20friendly-informational.svg)

> **推荐运行环境：PHP 8.4**。V2.9.0 已在 PHP 8.4 环境完成完整功能验证；同时兼容 PHP 7.4 – 8.4。低版本 PHP 亦可用，但推荐升级到 PHP 8.4 以获得最佳性能与安全性。

本文档介绍面板安装、功能与 V2.9.0 变更；API 认证、端点、参数与响应示例请以 **APIDOC.MD** 为准。

---

## 官方名称

| 项目 | 名称 |
|---|---|
| 英文全名 | MGO Web Space Control Panel |
| 英文缩写 | MGO-WSCP |
| 中文全名 | MGO网站空间管理面板 或 忙狗网站空间管理面板 |
| 当前版本 | **V2.9.0** |
| 本版本源码 | [V2.9.0 分支](https://gitcode.com/Mango_Club/MGO-WSCP/tree/V2.9.0) |
| 主仓库 | [https://gitcode.com/Mango_Club/MGO-WSCP/](https://gitcode.com/Mango_Club/MGO-WSCP/) |

在文档、代码注释、仓库描述与第三方集成中，推荐使用 **MGO-WSCP** 作为简称。

---

## ✨ V2.9.0 更新与特性

V2.9.0 是继 V2.8.2 之后的一次**大版本升级**，聚焦于**加载性能、弱网可用性、账号体系强化、编辑器体验与外观系统扩展**。API 协议在保持兼容的基础上小幅扩展（新增 `api_version 1.1` 字段说明）。

### 🚀 加载速度与弱网支持

- **资源懒加载**：CodeMirror 与 Chart.js 不再全局加载，仅在编辑器打开 / 统计页渲染时按需注入；弱网下首屏加载速度显著提升。
- **图标库按需加载**：只加载当前选中的那一套图标字体（Font Awesome / Bootstrap Icons / Tabler Icons），emoji / symbol 两套系统**零外部请求**。
- **gzip 自动压缩**：检测到 `zlib` 扩展后自动启用 `ob_gzhandler` 输出压缩，节省带宽。
- **CDN 失败降级**：CodeMirror CDN 加载失败自动回退到原生 `<textarea>`，功能不丢；emoji/symbol 图标完全脱离 CDN。
- **轻量 HTTP 头**：加入 `X-Content-Type-Options: nosniff` 与合理的 Cache-Control，避免代理误缓存。
- **文件上传**使用 `XMLHttpRequest` 异步上传并显示进度；大文件与弱网更友好。

### 🔐 密码存储升级（废除 MD5）

- 管理员与协作账号密码统一改用 **`password_hash(PASSWORD_DEFAULT)`**（bcrypt / argon2，随 PHP 版本自动选最优算法）。
- **旧 MD5 凭证自动升级**：管理员使用旧凭证成功登录后，服务器立即将 `username.txt` / `password.txt` 重写为强哈希，无需手动迁移。
- `verifyPassword()` 兼容过渡期 MD5 验证，但**不再写入新 MD5**。
- 安装流程直接使用强哈希写入初始凭证。

### 👥 协作账号模式（新增）

- 设置 → 协作账号中可新增协作成员，**设定显示名、登录用户名、密码、等级**。
- **浏览账号（viewer）**：仅可查看文件列表、日志、数据库、统计；其余导航（首页、设置、终端、节点、部署、安全）全部隐藏；文件操作除读取外全部禁止。
- **成员账号（member）**：可使用文件管理器、备忘录，但终端、节点、部署、安全、设置、API、数据库配置等**高级功能受限**。
- 协作账号的增删改与等级切换均在管理员界面完成；`canViewTab()` / `canWriteFiles()` / `canExecDb()` / `canUseAdvanced()` 多层守卫，防止绕过导航直接访问。
- 侧边栏显示当前登录账号与等级徽章；页面标题注明"（浏览账号）/（成员账号）"。

### 📝 Markdown 实时预览（新增）

- 编辑 `.md` / `.markdown` 文件时，编辑器右上角出现 **👁 预览按钮**。
- 点击后切换到渲染视图，编辑时**实时更新预览**（仅预览打开时更新）。
- 内置轻量 Markdown 解析器，支持：标题、加粗、斜体、删除线、代码块、行内代码、链接、图片、引用、列表、分隔线、段落。
- 文件列表中 `.md` 文件额外出现 **Markdown 预览** 按钮，无需打开编辑器即可预览。

### 📱 横屏文件操作优化（新增）

- 屏幕横屏（`orientation:landscape`）且高度 ≤ 700px 或宽度 ≤ 1100px 时（典型手机横屏或小屏笔记本）：
  - 行内一排操作按钮**自动隐藏**；
  - 工具栏出现 **"操作"下拉按钮**，点击展开完整操作列表（编辑 / 下载 / 重命名 / 复制 / 剪切 / 压缩 / 删除）。
- 桌面端和平板竖屏时行为保持不变。

### 🎨 主题系统扩展（7 → 10 套）

- 原有 7 套：日间黄、夜间黄、青柠绿、白桃粉、黑金、碧天蓝、祖母绿。
- **新增 3 套**：
  - **暖阳橙**（`warm_sun`）：暖橙主调，适宜长时间使用；
  - **翠竹青**（`bamboo`）：青翠绿意，护眼；
  - **极简灰**（`monochrome`）：**黑白灰单色极简**，去除全站彩色，全站按钮 / 徽章 / 高亮统一黑白灰，适合极简风格爱好者。

### 🎭 系统套装（新增）

主题页顶部新增 **3 套系统预设一键切换**按钮，包含主题 + 圆角 + 图标等组合：

| 套装 | 主题 | 圆角 | 图标 |
|---|---|---|---|
| ☀️ **日间** | 日间黄 | 20px | 当前图标库 |
| 🌙 **夜间** | 夜间黄 | 20px | 当前图标库 |
| ⬜ **极简** | 极简灰 | **0px**（直角） | 当前图标库 |

一键点击即切换完成，适合快速在"日间/夜间/极简"三种工作环境之间切换。

### 🎯 图标系统扩展（3 → 5 套）

- 原有 3 套：Font Awesome、Bootstrap Icons、Tabler Icons。
- **新增 2 套系统自带图标**：
  - **😀 表情符号（emoji）**：使用系统自带 Emoji 字体（Apple Color Emoji / Segoe UI Emoji / Noto Color Emoji），跨平台一致，无需 CDN；
  - **⌂ 几何符号（symbol）**：使用常用符号字符（⌂ ▣ ★ ⊞ ⌨），单色轻量，适配所有设备，无外部依赖。
- emoji / symbol 图标系统**不依赖任何 CDN**，弱网、内网、离线环境完全可用。

### 🧩 其他改进

- **导航角色过滤**：`getVisibleNav()` 结合 `canViewTab()`，非管理员自动隐藏无权访问的导航项。
- **`PANEL_API_VERSION` 升级至 1.1**：`ping` / `version` / `info` 响应包含最新版本字段。
- **安装页直接使用强哈希**；初次安装即可享受 bcrypt 密码存储。
- **文件编辑器代码模式识别**：`.md` 文件自动使用 CodeMirror `markdown` 模式高亮。
- **兜底降级**：CodeMirror 加载失败 → 原生 textarea；Chart.js 加载失败 → 表格视图。任何 CDN 不可用都不影响核心功能。

---

## 🛠️ 环境要求

| 项目 | 要求 |
|---|---|
| PHP | **推荐 8.4**（已在 PHP 8.4 验证），最低支持 7.4 |
| Web 服务器 | Apache / Nginx / LiteSpeed 等均可 |
| 必需扩展 | `curl`（URL 下载 / 节点 API 调用） |
| 推荐扩展 | `zlib`（gzip 压缩）、`ZipArchive`（压缩/解压）、`mbstring`（未安装时自动加载纯 PHP polyfill）、`PDO` 及对应驱动（数据库模块）、`opcache`（性能） |
| 可选组件 | Git（一键部署）、tmux（终端模块）、sshpass（SSH 密码登录）、MySQL / PostgreSQL / SQLite（内置 SQL 查询器） |
| 传输安全 | **强烈建议部署在 HTTPS 环境** |

> 无 `mbstring` 时面板自动加载纯 PHP 兼容实现；压缩/解压需要 Zip 扩展；终端模块依赖 tmux；SSH 密码认证依赖 sshpass，也可使用密钥认证；数据库模块依赖 PDO 及驱动。**PHP 8.4 下所有上述扩展均有成熟预编译包，推荐直接使用 PHP 8.4 运行。**

---

## 🚀 快速开始

### 1. 部署面板文件

将 `ctrlmyweb_admin.php`（或你重命名后的文件）上传到网站任意可访问目录。

### 2. 首次安装

浏览器访问该文件，填写管理员用户名 / 密码、服务器 IP（自动填充）、总空间配额（MB）、时区（默认 `Asia/Shanghai`）。安装完成后自动生成 `Space_Admin/` 数据目录，凭证以 **bcrypt** 强哈希存储。

**升级时**：替换主文件，保留 `Space_Admin/` 目录即可。首次登录会自动将旧 MD5 凭证升级为强哈希。

### 3. 启用 API（可选）

进入 `设置 → API`：

1. 点击 **「生成 Token」**
2. **立即复制保存**（明文仅显示一次，服务端只存储 SHA-256 哈希）
3. 确保 API 状态为 **「已启用」**

请求示例：

```
https://你的域名/ctrlmyweb_admin.php?api=1&action=info&token=你的TOKEN
```

完整端点、参数与响应示例见 [APIDOC.MD](https://gitcode.com/Mango_Club/MGO-WSCP/blob/main/APIDOC.MD)。

### 4. 添加协作账号（可选）

进入 `设置 → 协作账号`：

- 点击 **「新增协作账号」**，填写显示名、登录用户名、密码，选择等级：
  - **浏览（viewer）**：只能查看文件/日志/数据库/统计，只读权限；
  - **成员（member）**：可管理文件、备忘录，但终端/节点/部署/安全/设置受限。
- 可随时修改等级或删除账号。

### 5. 使用第三方管理面板（可选）

将 `panel.html` 保存到任意位置，双击打开，填写 API 地址与 Token，点击「保存」→「测试连接」即可浏览文件、编辑内容、查看日志、修改备忘和时区。第三方面板是纯静态 HTML，Token 直接在你的浏览器与被控端通信，不经过中间服务器。

### 6. 使用终端模块（可选）

进入 `终端` 页面，点击「添加终端」：

- **本地终端**：在当前面板服务器执行命令，可设置工作目录。
- **SSH 远程终端**：填写主机、端口、用户名，选择密钥认证或密码认证（密码认证需服务器安装 sshpass）。

终端会话基于 tmux 持久化。若服务器未安装 tmux，终端功能不可用，请先安装：`apt install tmux` 或 `yum install tmux`。

---

## 🧩 功能模块一览

| 模块 | 功能 |
|---|---|
| **首页** | 存储空间圈状/条状可视化、配额进度、备忘录、推荐服务商 |
| **文件管理** | 目录浏览、目录标签页、新建文件/文件夹、在线编辑（CodeMirror 按需加载）、**Markdown 实时预览**、重命名、复制/剪切/粘贴、批量删除/压缩/星标、ZIP 压缩与解压（支持密码）、URL 下载、多文件上传、媒体预览、颜色标记、备注、星标、星标文件列表、回收站、右键上下文菜单、**横屏操作收纳** |
| **站点/节点** | 添加远端 MGO-WSCP 节点，统一查看总览、浏览/编辑/下载/新建/删除文件、修改备忘与时区、回收站操作、日志查看 |
| **终端** | 本地终端、SSH 远程终端；tmux 持久会话；密钥/密码认证；清屏、Ctrl+C、重连、断开 |
| **安全** | 环境检测、文件完整性校验（MD5 基线）、PHP 配置查看、防火墙端口检测、违禁词去除 |
| **统计** | 空间使用趋势与访问次数（Chart.js 按需加载 / 表格视图）、文件/文件夹总数、已用空间 |
| **数据库** | 配置 MySQL / PostgreSQL / SQLite，内置 SQL 查询执行器与连接测试（执行权限仅管理员） |
| **部署** | 通过 Git 仓库 URL 一键克隆部署到当前项目子目录（需服务器安装 Git） |
| **日志** | 操作日志（时间 / IP / User-Agent / 请求 URI / 动作 / 详情），保留条数可调 |
| **设置** | 时区、日志保留、统计开关、存储展示样式、代码高亮开关、**系统套装一键切换（日间/夜间/极简）**、主题（**10 套预设** + 自定义）、圆角调节、**图标库切换（5 套：fa / bi / ti / emoji / symbol）**、侧边栏自定义、**协作账号管理**、API 管理、面板凭证修改、数据库配置、开发者工具（phpinfo / OpCache / 重启面板）、关于 |

---

## 🔒 安全说明

- **强哈希凭证**：管理员与协作账号密码使用 **`password_hash(PASSWORD_DEFAULT)`**（bcrypt / argon2）存储；旧 MD5 凭证在下次成功登录时**自动升级**，不再写入新 MD5。
- **Token 保护**：API Token 明文仅生成时显示一次，服务端只存储 SHA-256 哈希；泄露后请在 `设置 → API → 重新生成 Token`。
- **登录锁定**：同一 IP 连续失败 5 次后锁定 15 分钟；解锁需在服务器端删除 `Space_Admin/failed_attempts.json` 或等待自动过期。
- **路径安全**：所有文件操作均经过 `getSafePath()` 校验，拒绝 `..` 逃逸、拒绝访问 `Space_Admin/` 目录和面板文件本身。
- **角色隔离**：协作账号（viewer / member）在导航、文件操作、数据库执行、终端/节点/部署/安全/设置入口均有多层守卫，无法越权。
- **传输安全**：**强烈建议部署在 HTTPS 环境**，Token 走 HTTP 明文传输有泄露风险。
- **终端安全**：终端模块可执行服务器命令，请仅在可信环境中启用；SSH 密码/密钥路径保存在 `Space_Admin/terminal_servers.json`，请确保数据目录不可通过 URL 直接访问。
- **回收站**：删除文件默认移至回收站，可在回收站恢复或永久删除；清空回收站不可恢复。

---

## 📁 目录结构（运行时生成）

```
网站根目录/
├── ctrlmyweb_admin.php      # 面板主文件（可重命名）
├── Space_Admin/             # 数据目录（自动创建，不可通过 URL 直接访问）
│   ├── settings.json        # 面板设置（主题、时区、侧边栏、数据库等）
│   ├── log.json             # 操作日志
│   ├── api_settings.json    # API Token 哈希与启用状态
│   ├── nodes.json           # 节点列表
│   ├── terminal_servers.json # 终端服务器配置
│   ├── collaborators.json   # 协作账号列表（V2.9 新增）
│   ├── username.txt         # 管理员用户名（bcrypt/argon2 强哈希）
│   ├── password.txt         # 管理员密码（bcrypt/argon2 强哈希）
│   ├── ip.txt               # 服务器 IP
│   ├── space.txt            # 总空间配额（MB）
│   ├── note.txt             # 首页备忘录
│   ├── trash/               # 回收站文件
│   ├── trash_meta.json      # 回收站元数据
│   ├── file_meta.json       # 文件备注/颜色/星标元数据
│   ├── stats_space.json     # 空间使用统计
│   ├── stats_visit.json     # 访问次数统计
│   ├── integrity.json       # 文件完整性 MD5 基线
│   ├── failed_attempts.json # 登录失败记录
│   ├── deploy.log           # Git 部署日志
│   └── ...
└── ...                      # 你管理的站点文件
```

> V2.8.x 升级至 V2.9.0：仅新增 `collaborators.json`，其余目录结构完全兼容；旧 MD5 凭证在首次登录后自动升级。

---

## 🧪 兼容性

- **PHP 7.4 – 8.4**（**推荐 PHP 8.4**，已在 PHP 8.4 环境完整验证）
- **无 mbstring**：自动启用纯 PHP polyfill（`mb_strlen` / `mb_substr` / `mb_strwidth`）
- **无 Zip 扩展**：压缩/解压功能自动禁用，其余功能正常
- **无 zlib 扩展**：跳过 gzip 压缩，正常输出
- **无 Git**：一键部署功能不可用，其余功能正常
- **无 tmux**：终端模块不可用，其余功能正常
- **无 sshpass**：SSH 密码认证不可用，可使用密钥认证
- **无 PDO / 数据库驱动**：数据库模块不可用，其余功能正常
- **CDN 不可用**：CodeMirror 降级为原生 textarea；Chart.js 降级为表格视图；emoji/symbol 图标仍完全可用

---

## 🧭 从 V2.8.x 升级到 V2.9.0

1. **备份**：复制 `Space_Admin/` 目录到安全位置；
2. **替换主文件**：将 V2.9.0 的 `ctrlmyweb_admin.php` 覆盖到旧文件位置；
3. **访问面板**：使用旧凭证登录一次 → 服务器自动将 MD5 凭证升级为 bcrypt 强哈希（`username.txt` / `password.txt` 内容会变长，这是正常现象）；
4. **按需启用新功能**：在「设置 → 协作账号」中添加成员，在「设置 → 主题」中切换新配色或系统套装，在「设置 → 主题 → 图标库」中试玩 emoji / symbol；
5. **如遇问题**：将备份的 `Space_Admin/` 恢复到原位置，重新放回旧版本主文件即可回滚。

---

## 📄 开源协议

本项目基于 **BSD 3-Clause License** 开源。

```
BSD 3-Clause License

Copyright (c) 2022-2026, Mango团队
All rights reserved.
```

---

## 🔗 相关链接

- **主仓库**：[https://gitcode.com/Mango_Club/MGO-WSCP/](https://gitcode.com/Mango_Club/MGO-WSCP/)
- **V2.9.0 分支**：[https://gitcode.com/Mango_Club/MGO-WSCP/tree/V2.9.0](https://gitcode.com/Mango_Club/MGO-WSCP/tree/V2.9.0)
- **API 文档**：[APIDOC.MD](https://gitcode.com/Mango_Club/MGO-WSCP/blob/main/APIDOC.MD)

---

> **说明**：本 README 对应 **MGO Web Space Control Panel V2.9.0**。V2.9.0 在 V2.8.2 基础上强化加载性能、弱网可用性、账号体系、编辑器体验与外观系统；API 协议在保持向后兼容的基础上升级至 `api_version 1.1`。API 认证方式、端点列表、参数说明、响应示例与 curl 用法请以 APIDOC.MD 为准。面板主文件与本文档均由 AI 辅助生成。

© Mango团队 2022-2026 · MGO Web Space Control Panel (MGO-WSCP) · BSD 3-Clause License