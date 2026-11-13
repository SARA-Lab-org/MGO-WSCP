# MGO-WSCP API 文档 · V2.9.0

**MGO Web Space Control Panel API Documentation**
**API 版本：1.1** · **面板版本：V2.9.0**
**适用版本**：V2.9.0（含向后兼容的 V2.8.x 端点）

本文档描述 MGO-WSCP 对外 HTTP API 的认证方式、请求格式、响应结构、错误码与全部端点。第三方管理面板（`panel.html`）、节点管理、脚本自动化均基于此协议。

---

## 目录

1. [认证机制](#1-认证机制)
2. [请求格式](#2-请求格式)
3. [响应格式](#3-响应格式)
4. [错误码](#4-错误码)
5. [路径安全规则](#5-路径安全规则)
6. [端点一览](#6-端点一览)
7. [端点详解](#7-端点详解)
8. [版本变更](#8-版本变更)

---

## 1. 认证机制

### 1.1 启用 API

登录面板 → `设置 → API` → 点击「生成 Token」→ 立即复制（**明文仅显示一次**）→ 确保状态为「已启用」。

服务端仅存储 `SHA-256(token)` 哈希，明文不落盘。

### 1.2 传递 Token（三种方式，任选其一）

| 方式 | 示例 |
|---|---|
| URL 参数 | `?api=1&action=info&token=YOUR_TOKEN` |
| POST 参数 | `token=YOUR_TOKEN`（`application/x-www-form-urlencoded`） |
| HTTP 头 | `X-MGO-Token: YOUR_TOKEN` |

### 1.3 安全提示

- **必须**部署在 HTTPS 环境；HTTP 明文传输的 Token 可被中间人截获。
- Token 泄露后立即在 `设置 → API → 重新生成 Token`，旧 Token 立即失效。
- API 拥有面板管理员级权限（可读写文件、执行终端命令等），**不应分发给不信任方**。

---

## 2. 请求格式

### 2.1 基础 URL

```
https://<你的域名>/<面板文件名>?api=1&action=<ACTION>&token=<TOKEN>
```

- `api=1`：必需，触发 API 路由（绕过登录）。
- `action`：操作名（见端点一览）。
- 其他参数见各端点说明。

### 2.2 方法约定

| 方法 | 用途 |
|---|---|
| `GET` | 只读操作（查询信息、读取文件等） |
| `POST` | 写操作（写入、删除、移动等）；请求体 `application/x-www-form-urlencoded` |
| `OPTIONS` | 预检（已启用 CORS） |

写操作接口传入 `GET` 时返回 **405**。

### 2.3 CORS

已启用跨域，允许头 `X-MGO-Token`、`Content-Type`，允许方法 `GET, POST, OPTIONS`。

---

## 3. 响应格式

所有响应统一为 JSON（`Content-Type: application/json; charset=utf-8`），UTF-8 与 `/` 不转义。

### 3.1 成功响应

```json
{
  "ok": true,
  "msg": "success",
  "data": { /* 各端点特有的数据 */ }
}
```

### 3.2 失败响应

```json
{
  "ok": false,
  "msg": "错误描述"
}
```

### 3.3 通用说明

- `ok` 一律为布尔。
- `msg` 为人类可读的中文描述。
- `data` 仅 `ok=true` 且端点有返回时出现。
- 时间格式：`YYYY-MM-DD HH:MM:SS`（面板时区，默认 `Asia/Shanghai`）。
- 大小单位：字节（部分端点额外提供 `*_human` 供人类可读）。

---

## 4. 错误码

| HTTP 状态 | 触发条件 | 说明 |
|---|---|---|
| **400** | 参数缺失 / 无效 / 非法操作 | 检查 path、name、newname、url 等 |
| **401** | 缺少 Token / Token 无效 | 检查 URL 参数或 `X-MGO-Token` |
| **403** | API 未启用 | 在 `设置 → API` 中启用 |
| **404** | 文件 / 目录不存在 | 检查 path 拼写 |
| **405** | 需要 POST，但使用 GET | 改用 POST |
| **409** | 目标已存在 | 重命名/创建时避免重名 |
| **500** | 服务器内部错误 | 查看详情 `msg` |

---

## 5. 路径安全规则

所有 `path` / `dest` / `target_path` 参数经过 `getSafePath()` 严格校验：

- **相对路径**（不以 `/` 开头），相对于面板项目根目录。
- 禁止 `..` 目录逃逸。
- 禁止访问 `Space_Admin/` 目录（数据目录）。
- 禁止访问面板主文件本身。
- 路径不存在时（新建操作除外）返回 404。

示例（合规）：

```
index.html
assets/css/main.css
data/2024/report.pdf
```

示例（非法，将被拒绝）：

```
../etc/passwd
Space_Admin/settings.json
ctrlmyweb_admin.php
```

---

## 6. 端点一览

| # | action | 方法 | 参数 | 说明 |
|---|---|---|---|---|
| 1 | `ping` | GET | — | 连通性测试 |
| 2 | `version` | GET | — | 版本信息 |
| 3 | `info` | GET | — | 面板综合信息 |
| 4 | `storage` | GET | — | 存储空间详情 |
| 5 | `stats` | GET | `days` | 空间/访问统计 |
| 6 | `logs` | GET | `limit` | 操作日志 |
| 7 | `note` | GET / POST | `note` | 读取/更新备忘 |
| 8 | `setting` | GET / POST | `key`, `value` | 读取/修改设置 |
| 9 | `files` | GET | `path` | 目录列表 |
| 10 | `file_get` | GET | `path` | 读取文件内容 |
| 11 | `file_raw` | GET | `path` | 下载原始文件 |
| 12 | `file_put` / `file_write` | POST | `path`, `content` | 写入文件 |
| 13 | `file_create` | POST | `path`, `name`, `type` | 新建文件/目录 |
| 14 | `file_rename` | POST | `path`, `newname` | 重命名 |
| 15 | `file_copy` | POST | `path`, `dest` | 复制到目录 |
| 16 | `file_move` | POST | `path`, `dest` | 移动到目录 |
| 17 | `file_delete` | POST | `path` | 移入回收站 |
| 18 | `file_zip` | POST | `path`, `password` | 压缩为 ZIP |
| 19 | `file_unzip` | POST | `path`, `target_name`, `password` | 解压 ZIP |
| 20 | `file_meta` | GET / POST | `path`, `note`, `color`, `star` | 文件元数据 |
| 21 | `starred` | GET | — | 全部星标文件 |
| 22 | `trash_list` | GET | — | 回收站列表 |
| 23 | `trash_restore` | POST | `item` | 恢复回收站项 |
| 24 | `trash_delete` | POST | `item` | 永久删除回收站项 |
| 25 | `trash_empty` | POST | — | 清空回收站 |
| 26 | `censor` | GET | — | 违禁词去除 |
| 27 | `terminal_servers` | GET | — | 终端服务器列表 |
| 28 | `terminal_exec` | POST | `server`, `command` | 执行终端命令 |

> **认证级别**：所有端点均为**管理员级**权限（使用全局 Token，不受协作账号影响）。协作账号仅在面板 Web UI 中生效，**不适用于 API**。

---

## 7. 端点详解

### 7.1 `ping` — 连通性测试

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "pong",
  "time": 1730000000,
  "version": "V2.9.0",
  "data": {
    "version": "V2.9.0",
    "time": 1730000000,
    "panel_name": "MGO Web Space Control Panel",
    "panel_abbr": "MGO-WSCP",
    "panel_name_cn": "MGO网站空间管理面板",
    "panel_name_cn_alt": "忙狗网站空间管理面板",
    "api_version": "1.1"
  }
}
```

> `data` 字段为 V2.8.x 起的兼容字段；顶层 `ok` / `msg` / `version` 保持稳定。

**curl 示例**：

```bash
curl "https://your-domain/ctrlmyweb_admin.php?api=1&action=ping&token=YOUR_TOKEN"
```

---

### 7.2 `version` — 版本信息

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "version": "V2.9.0",
    "name": "MGO Web Space Control Panel",
    "name_abbr": "MGO-WSCP",
    "name_cn": "MGO网站空间管理面板",
    "name_cn_alt": "忙狗网站空间管理面板",
    "api_version": "1.1"
  }
}
```

---

### 7.3 `info` — 面板综合信息

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "version": "V2.9.0",
    "panel_name": "MGO Web Space Control Panel",
    "panel_abbr": "MGO-WSCP",
    "panel_name_cn": "MGO网站空间管理面板",
    "api_version": "1.1",
    "timezone": "Asia/Shanghai",
    "server_time": "2026-11-13 12:34:56",
    "ip": "1.2.3.4",
    "note": "欢迎使用 MGO网站空间管理面板",
    "storage": {
      "total": 10737418240,
      "used": 256000000,
      "free": 10481418240,
      "percent": 2.38
    },
    "php_version": "8.4.0",
    "os": "Linux 5.15.0"
  }
}
```

| 字段 | 类型 | 说明 |
|---|---|---|
| `storage.total` | int | 总配额（字节），0 表示未设置 |
| `storage.used` | int | 已用（字节），不含 `Space_Admin/` |
| `storage.free` | int | 剩余（字节） |
| `storage.percent` | float | 使用百分比，2 位小数 |
| `ip` | string | 安装时设置的服务器 IP |
| `note` | string | 首页备忘录（≤100 字） |

---

### 7.4 `storage` — 存储空间详情

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "total": 10737418240,
    "used": 256000000,
    "free": 10481418240,
    "percent": 2.38,
    "total_human": "10 GB",
    "used_human": "244.14 MB",
    "free_human": "9.76 GB"
  }
}
```

---

### 7.5 `stats` — 统计

**方法**：GET
**参数**：

| 参数 | 必填 | 类型 | 范围 | 默认 | 说明 |
|---|---|---|---|---|---|
| `days` | 否 | int | 1–30 | 3 | 回溯天数 |

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "space": [
      {"date": "2026-11-11", "bytes": 250000000},
      {"date": "2026-11-12", "bytes": 255000000},
      {"date": "2026-11-13", "bytes": 256000000}
    ],
    "visits": [
      {"date": "2026-11-11", "count": 12},
      {"date": "2026-11-12", "count": 8},
      {"date": "2026-11-13", "count": 15}
    ],
    "file_count": 128
  }
}
```

- `space` / `visits` 按日期升序；无数据时为 0。
- `file_count` 为当前全站文件数（不含 `Space_Admin/` 与面板主文件）。

---

### 7.6 `logs` — 操作日志

**方法**：GET
**参数**：

| 参数 | 必填 | 类型 | 范围 | 默认 | 说明 |
|---|---|---|---|---|---|
| `limit` | 否 | int | 1–100 | 20 | 返回条数 |

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": [
    {
      "time": "2026-11-13 12:00:00",
      "ip": "1.2.3.4",
      "user_agent": "Mozilla/5.0 ...",
      "request_uri": "/ctrlmyweb_admin.php?tab=files",
      "action": "编辑文件",
      "details": "index.html"
    }
  ]
}
```

- 返回按时间倒序（最新在前）。

---

### 7.7 `note` — 备忘录

**方法**：GET / POST

**GET 响应**：

```json
{"ok": true, "msg": "success", "data": {"note": "欢迎使用 MGO网站空间管理面板"}}
```

**POST 参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `note` | 是 | string | 备忘内容，≤100 字，超出自动截断 |

**POST 响应**：

```json
{"ok": true, "msg": "已更新", "data": {"note": "新备忘内容"}}
```

---

### 7.8 `setting` — 面板设置

**方法**：GET / POST

**GET 响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "timezone": "Asia/Shanghai",
    "log_retention": 30,
    "theme": "light_yellow",
    "icon_library": "fa",
    "border_radius": 20,
    "storage_display": "ring",
    "version": "V2.9.0",
    "panel_name": "MGO Web Space Control Panel",
    "panel_abbr": "MGO-WSCP",
    "api_version": "1.1"
  }
}
```

**POST 参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `key` | 是 | string | 见下方允许键 |
| `value` | 是 | mixed | 依 `key` 类型 |

**允许的 key**：

| key | 类型 | 说明 |
|---|---|---|
| `timezone` | string | 时区标识，如 `Asia/Shanghai`，非法则 400 |
| `log_retention` | int | 日志保留条数 |
| `stats_enabled` | bool | 是否开启访问统计 |
| `theme` | string | 主题名，见 `主题列表` |
| `icon_library` | string | `fa` / `bi` / `ti` / `emoji` / `symbol` |
| `border_radius` | int | 0–50 |
| `storage_display` | string | `ring` / `bar` |
| `code_highlight` | bool | 是否开启代码高亮 |

**POST 响应**：

```json
{"ok": true, "msg": "已更新"}
```

**修改时区示例**：

```bash
curl -X POST "https://your-domain/ctrlmyweb_admin.php?api=1&action=setting&token=YOUR_TOKEN" \
  -d "key=timezone" -d "value=Asia/Tokyo"
```

---

### 7.9 `files` — 目录列表

**方法**：GET
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 否 | string | 相对路径；留空为根目录 |

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "path": "assets",
    "items": [
      {
        "name": "css",
        "path": "assets/css",
        "is_dir": true,
        "size": 0,
        "mtime": 1730000000,
        "star": false,
        "note": "",
        "color": ""
      },
      {
        "name": "logo.png",
        "path": "assets/logo.png",
        "is_dir": false,
        "size": 12800,
        "mtime": 1729000000,
        "star": true,
        "note": "站点 Logo",
        "color": "blue"
      }
    ]
  }
}
```

| 字段 | 类型 | 说明 |
|---|---|---|
| `is_dir` | bool | 是否目录 |
| `size` | int | 文件大小；目录固定为 0 |
| `mtime` | int | 最后修改时间（Unix 时间戳） |
| `star` | bool | 是否星标 |
| `note` | string | 备注 |
| `color` | string | 颜色标记：`red` / `orange` / `yellow` / `green` / `blue` / `purple` / `""` |

**排序规则**：目录优先 → `strnatcasecmp` 名称。

---

### 7.10 `file_get` — 读取文件内容

**方法**：GET
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 文件相对路径 |

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "path": "index.html",
    "content": "<!DOCTYPE html>...",
    "size": 3400,
    "mtime": 1730000000
  }
}
```

- 二进制文件会以字符串返回；建议大文件用 `file_raw` 下载。

---

### 7.11 `file_raw` — 下载原始文件

**方法**：GET
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 文件相对路径 |

**响应**：**二进制流**

```
Content-Type: application/octet-stream
Content-Disposition: attachment; filename="<urlencoded>"
Content-Length: <bytes>
```

**curl 下载示例**：

```bash
curl -OJ "https://your-domain/ctrlmyweb_admin.php?api=1&action=file_raw&path=backup.zip&token=YOUR_TOKEN"
```

---

### 7.12 `file_put` / `file_write` — 写入文件

两个 action 等价，`file_write` 为兼容别名。

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 目标文件路径；父目录必须存在，文件不存在则创建 |
| `content` | 是 | string | 文件内容，UTF-8 |

**响应**：

```json
{"ok": true, "msg": "保存成功"}
```

**curl 示例**：

```bash
curl -X POST "https://your-domain/ctrlmyweb_admin.php?api=1&action=file_put&token=YOUR_TOKEN" \
  --data-urlencode "path=hello.txt" \
  --data-urlencode "content=Hello MGO-WSCP"
```

---

### 7.13 `file_create` — 新建文件/目录

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 父目录路径 |
| `name` | 是 | string | 新名称（非空；不含 `/`） |
| `type` | 否 | string | `file`（默认）/ `dir` |

**响应**：

```json
{"ok": true, "msg": "创建成功"}
```

**错误**：目标已存在返回 409。

---

### 7.14 `file_rename` — 重命名

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 原路径 |
| `newname` | 是 | string | 新文件名（仅名字，不包含路径） |

**响应**：

```json
{"ok": true, "msg": "重命名成功"}
```

**错误**：目标已存在返回 409。

---

### 7.15 `file_copy` — 复制到目录

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 源路径（文件或目录） |
| `dest` | 是 | string | 目标**目录** |

**行为**：
- 目标目录内已存在同名时，自动追加 `_1`、`_2` 后缀，不覆盖。
- 目录递归复制。

**响应**：

```json
{"ok": true, "msg": "操作成功"}
```

---

### 7.16 `file_move` — 移动到目录

**方法**：POST
**参数**：同 `file_copy`。

**行为**：`rename()` 移动；跨文件系统失败返回 500。

**响应**：

```json
{"ok": true, "msg": "操作成功"}
```

---

### 7.17 `file_delete` — 移入回收站

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 文件/目录路径 |

**响应**：

```json
{"ok": true, "msg": "已移至回收站"}
```

- 不会真正删除，可后续 `trash_restore` 恢复或 `trash_delete` 永久删除。

---

### 7.18 `file_zip` — 压缩为 ZIP

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 要压缩的文件或目录 |
| `password` | 否 | string | 加密密码；留空不加密（需 Zip 扩展支持 AES） |

**响应**：

```json
{"ok": true, "msg": "压缩成功: archive_20261113_120000.zip"}
```

- 目标 ZIP 生成在源路径同目录下。
- 服务器未启用 Zip 扩展时返回 500。

---

### 7.19 `file_unzip` — 解压 ZIP

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | ZIP 文件路径（必须以 `.zip` 结尾） |
| `target_name` | 否 | string | 解压子目录名；留空解压到 ZIP 所在目录 |
| `password` | 否 | string | ZIP 密码 |

**响应**：

```json
{"ok": true, "msg": "解压成功"}
```

**安全检查**：ZIP 内含 `..` 路径或绝对路径会拒绝解压。

---

### 7.20 `file_meta` — 文件元数据

**方法**：GET / POST

**GET**（仅读）：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 文件路径 |

**GET 响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "note": "重要文件",
    "color": "red",
    "star": true
  }
}
```

**POST**（更新，可传部分字段）：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `path` | 是 | string | 文件路径 |
| `note` | 否 | string | 备注，≤100 字，超出截断 |
| `color` | 否 | string | 颜色标记 |
| `star` | 否 | bool | 星标 |

**POST 响应**：

```json
{"ok": true, "msg": "已更新", "data": {"note": "…", "color": "red", "star": true}}
```

> **注意**：`file_meta` 只操作元数据，**不会**修改文件本身；用 `file_put` 写入内容。

---

### 7.21 `starred` — 全部星标文件

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": {
    "index.html": {"note": "首页", "color": "", "star": true},
    "assets/logo.png": {"note": "站点 Logo", "color": "blue", "star": true}
  }
}
```

- `data` 的键为相对路径，值为元数据对象。
- 只返回 `star=true` 的项。

---

### 7.22 `trash_list` — 回收站列表

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": [
    {
      "trash_name": "old.txt_1730000000_a1b2c3d4",
      "original_path": "/var/www/html/old.txt",
      "deleted_at": "2026-11-13 12:00:00"
    }
  ]
}
```

| 字段 | 说明 |
|---|---|
| `trash_name` | 回收站内部标识，用于 `trash_restore` / `trash_delete` |
| `original_path` | 原始绝对路径 |
| `deleted_at` | 删除时间 |

---

### 7.23 `trash_restore` — 恢复回收站项

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `item` | 是 | string | `trash_name` |

**响应**：

```json
{"ok": true, "msg": "已恢复"}
```

- 原目录不存在时自动重建。

---

### 7.24 `trash_delete` — 永久删除

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `item` | 是 | string | `trash_name` |

**响应**：

```json
{"ok": true, "msg": "已删除"}
```

- **不可恢复**。

---

### 7.25 `trash_empty` — 清空回收站

**方法**：POST
**参数**：无

**响应**：

```json
{"ok": true, "msg": "回收站已清空"}
```

- **不可恢复**。

---

### 7.26 `censor` — 违禁词去除

**方法**：GET
**参数**：无

**行为**：扫描项目根目录下所有 `.txt / .php / .html / .htm / .js / .css / .json` 文件，将内置违禁词替换为 `***`。

**响应**：

```json
{"ok": true, "msg": "处理完成 3 个文件"}
```

- 会修改磁盘文件，请先备份；`Space_Admin/` 与面板主文件不会被处理。

---

### 7.27 `terminal_servers` — 终端服务器列表

**方法**：GET
**参数**：无

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "data": [
    {
      "id": "a1b2c3d4e5f6",
      "name": "本机",
      "type": "local",
      "cwd": "/var/www/html",
      "created_at": "2026-11-13 10:00:00"
    },
    {
      "id": "f6e5d4c3b2a1",
      "name": "远程-1",
      "type": "ssh",
      "host": "1.2.3.4",
      "port": 22,
      "user": "root",
      "auth": "key",
      "key_path": "/root/.ssh/id_rsa",
      "created_at": "2026-11-13 11:00:00"
    }
  ]
}
```

> 出于安全，`password` 字段**不返回**。

---

### 7.28 `terminal_exec` — 执行终端命令

**方法**：POST
**参数**：

| 参数 | 必填 | 类型 | 说明 |
|---|---|---|---|
| `server` | 是 | string | 服务器 `id`（见 `terminal_servers`） |
| `command` | 是 | string | 命令；特殊值 `__CTRL_C__` 发送 Ctrl+C，`__CLEAR__` 清屏 |

**响应**：

```json
{
  "ok": true,
  "msg": "success",
  "output": "$ ls\napp\nindex.html\n..."
}
```

- 服务器未安装 tmux 返回 500。
- 服务端为每次 API 调用**新建会话 → 发送命令 → 捕获屏幕**；适合一次性命令，不适合长连接交互。长连接请用 Web UI 的「终端」页。
- **安全提示**：等同远程 shell，请仅在可信环境启用；终端服务器配置文件中保存的 SSH 凭据需严格保护。

---

## 8. 版本变更

### V2.9.0（API 1.1）

- **无破坏性变更**：全部 V2.8.x 端点保留，请求/响应字段兼容。
- **版本字段**：`ping` / `version` / `info` 的 `api_version` 由 `1.0` 升级为 `1.1`。
- **新增协作账号**：仅面板 Web UI 生效，**不影响 API**；API 仍为全局 Token 管理员权限。
- **密码存储**：改 bcrypt/argon2，对 API 无影响（API 不涉及账号密码）。
- **加载与样式**：新增主题、图标系统为面板 UI 特性，不影响 API。

### V2.8.2（API 1.0）

- `ping` / `version` / `info` 增加 `panel_name_cn_alt`、`api_version` 等字段。
- 节点交互迁移至浏览器端直连被控端 API，PHP 端不再代理。

### 兼容性说明

| 面板版本 | API 版本 | 兼容 V2.8.x 客户端 |
|---|---|---|
| V2.8.0 – V2.8.2 | 1.0 | ✅ |
| **V2.9.0** | **1.1** | ✅（新增字段均为附加） |

第三方客户端只需关注 `ok` / `msg` / `data` 三字段即可保持兼容。

---

## 附录 A · 快速上手片段

### A.1 最小连通性检查（bash）

```bash
BASE="https://your-domain/ctrlmyweb_admin.php?api=1"
TOKEN="YOUR_TOKEN"

curl -s "$BASE&action=ping&token=$TOKEN" | jq .
```

### A.2 上传文本文件（bash + curl）

```bash
curl -X POST "$BASE&action=file_put&token=$TOKEN" \
  --data-urlencode "path=sites/demo/index.html" \
  --data-urlencode "content@./index.html"
```

> `--data-urlencode "content@file"` 会从本地文件读取内容。

### A.3 列出根目录（JavaScript / fetch）

```js
const BASE = 'https://your-domain/ctrlmyweb_admin.php?api=1';
const TOKEN = 'YOUR_TOKEN';

async function listRoot() {
  const url = `${BASE}&action=files&path=&token=${encodeURIComponent(TOKEN)}`;
  const res = await fetch(url);
  const json = await res.json();
  if (!json.ok) throw new Error(json.msg);
  return json.data.items;
}

listRoot().then(items => console.log(items));
```

### A.4 递归遍历目录（Node.js）

```js
async function walk(path = '') {
  const url = `${BASE}&action=files&path=${encodeURIComponent(path)}&token=${TOKEN}`;
  const { ok, data, msg } = await (await fetch(url)).json();
  if (!ok) throw new Error(msg);
  for (const it of data.items) {
    if (it.is_dir) await walk(it.path);
    else console.log(it.path, it.size);
  }
}
walk();
```

### A.5 Python 示例：下载文件

```python
import requests, os

BASE = "https://your-domain/ctrlmyweb_admin.php?api=1"
TOKEN = "YOUR_TOKEN"

def download(path, save_to):
    r = requests.get(BASE, params={"action": "file_raw", "path": path, "token": TOKEN}, stream=True)
    r.raise_for_status()
    with open(save_to, "wb") as f:
        for chunk in r.iter_content(8192):
            f.write(chunk)
    print(f"{path} -> {save_to}, {os.path.getsize(save_to)} bytes")

download("backup.zip", "./backup.zip")
```

---

## 附录 B · 主题 / 图标 / 颜色 枚举

### B.1 主题 `theme` 取值

| key | 名称 | 风格 |
|---|---|---|
| `light_yellow` | 日间黄 | 亮 |
| `dark_yellow` | 夜间黄 | 暗 |
| `lime` | 青柠绿 | 亮 |
| `white_peach` | 白桃粉 | 亮 |
| `black_gold` | 黑金 | 暗 |
| `sky_blue` | 碧天蓝 | 亮 |
| `emerald` | 祖母绿 | 亮 |
| `warm_sun` | 暖阳橙 | 亮 |
| `bamboo` | 翠竹青 | 亮 |
| `monochrome` | 极简灰 | 亮（黑白灰） |

### B.2 图标库 `icon_library` 取值

| key | 说明 |
|---|---|
| `fa` | Font Awesome |
| `bi` | Bootstrap Icons |
| `ti` | Tabler Icons |
| `emoji` | 表情符号（无 CDN 依赖） |
| `symbol` | 几何符号（无 CDN 依赖） |

### B.3 颜色标记 `color` 取值

`red` · `orange` · `yellow` · `green` · `blue` · `purple` · `""`（空字符串表示无标记）

---

> **文档说明**：本 APIDOC.MD 对应 **MGO Web Space Control Panel V2.9.0（API 1.1）**。文档与代码由 AI 辅助生成。如发现差异，以仓库源码 `handleApiRequest()` 分支为准。

© Mango团队 2022-2026 · MGO-WSCP · BSD 3-Clause License