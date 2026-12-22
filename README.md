# 宏河書房 · 株式会社ヒロガワ

日文出版与版权代理网站。读者可浏览出版物和版权案例、查看公告、跳转到外部购书页面，或提交咨询。管理员可以在后台管理内容，也可以在网站前台开启编辑模式。

## 项目结构

| 路径 | 用途 |
| --- | --- |
| [frontend](frontend/) | Vue 3、TypeScript、Pinia、Vue Router 和 Vite。页面位于 `src/views/`，公共布局位于 `src/layouts/` |
| [backend_php](backend_php/) | Laravel 12 API。路由见 [api.php](backend_php/routes/api.php)，数据库结构见 [migrations](backend_php/database/migrations/) |
| [scripts](scripts/) | 字号回归测试、后台编辑界面检查、原始书目导入 |
| [backend_python](backend_python/) | 历史 Flask 实现，保留用于核对迁移前的数据结构 |
| [html](html/) | 旧站离线样本，供书目导入和版式对照使用，不参与构建 |

浏览器通过 [API 客户端](frontend/src/api/index.ts) 访问同域的 `/api`，图片使用 `/uploads`。默认本地数据库为 SQLite。源代码与用户数据分开维护。

## 本地启动

建议使用 Node.js 22、npm、PHP 8.3 或更高的兼容版本、Composer 2，以及 PDO SQLite、SQLite3、mbstring、fileinfo 和 OpenSSL 扩展。以下 PowerShell 命令从仓库根目录开始。

### 1. 初始化新副本

仅在全新本地副本中创建配置和密钥。已有环境请保留原配置、密钥和数据库，并先确认 `DB_CONNECTION`、`DB_DATABASE` 与 `DB_URL` 实际指向的位置。

```powershell
Set-Location backend_php
Copy-Item .env.example .env
composer install
composer check-platform-reqs
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
php artisan migrate
```

若需测试后台，在本地 `.env` 中填写自行设置的 `ADMIN_USER` 和 `ADMIN_PASS`，再运行下方命令。两个值都填写时才会创建账号。已有同名账号的密码不会被覆盖。初始化后可以清空这两个设置。

```powershell
php artisan db:seed
php artisan route:list --path=api
php artisan serve --host=127.0.0.1 --port=8000
```

示例数据包括两本书、七个栏目和基本站点信息。种子数据仅供本地测试。原站数据库、上传文件和咨询内容均不随仓库分发。

### 2. 启动前端

在第二个终端运行以下命令。

```powershell
Set-Location frontend
npm ci
npm run dev
```

打开 [本地首页](http://localhost:5173/sy) 或 [管理登录](http://localhost:5173/admin/login)。[Vite 配置](frontend/vite.config.ts) 将 API 和上传资源请求转给本机 8000 端口。开发服务器不会执行 Apache 重写规则。验证上传图片时，需要让本地 Web 服务器将 `/uploads/` 映射到 `backend_php/storage/app/public/uploads/`。

## 功能入口

| 页面 | 路由 |
| --- | --- |
| 首页、业务介绍、公司概要 | `/sy`、`/shjs`、`/zpxx` |
| 图书列表与详情 | `/books`、`/book/:id` |
| 版权代理与案例 | `/rights`、`/rights/books` |
| 公告列表与正文 | `/shhy`、`/shhy/:id` |
| 咨询表单与后台收件箱 | `/contact`、`/admin` |

编辑长文本时，使用「文字サイズ」设置选中部分或全文，选「標準」恢复默认。格式随文字保存在已有字段中，由 [textSize.ts](frontend/src/textSize.ts) 编解码。新展示位置应通过 [SizedText](frontend/src/components/SizedText.vue) 渲染，纯文本用途请先解码。

## 测试与构建

从仓库根目录运行以下命令。字号测试需要支持 `--experimental-strip-types` 的 Node.js 22.6 或更新版本。

```powershell
node --experimental-strip-types --test scripts/test-text-size.mjs
npm --prefix frontend run build
```

构建包含 TypeScript 检查，输出到 `frontend/dist/`。可选的 `node scripts/verify-admin-editor.mjs` 使用本地 Edge 和模拟的版权案例检查编辑表单，可通过 `EDGE_PATH` 指定浏览器。书目导入工具需要 Python、requests 和 beautifulsoup4，默认请求本机 API，执行写入需要显式传入 `--apply`。运行工具前请确认 `SITE_BASE` 指向预期的测试服务。

## 维护

参阅[发布与回退说明](docs/deployment.md)。旧版迁移、脚手架和分域部署文档仅用于追溯历史。请保留两份依赖锁文件，提交前检查 `git status`、`git diff --cached --stat` 和 `git diff --cached --check`。

[Apache License 2.0](LICENSE)
