# backend_php 最小可运行骨架清单（Laravel）

> 历史文档。当前安装方法见 [README](README.md)，同域发布方式见[发布与回退](docs/deployment.md)。

本文是可直接执行的落地清单，目标：先跑通与当前前端兼容的最小 API，再逐步补全功能。

## 0. 目标范围

- 保持 API 前缀：`/api`
- 先完成：登录、书籍、分类、上传、站点信息、导航、类别数量统计
- 先保证“可用”，再做优化（缓存、队列、细粒度权限）

## 1. 初始化与基础命令

在仓库根目录执行：

```bash
composer create-project laravel/laravel backend_php
cd backend_php
php artisan key:generate
```

创建必要目录（若不存在）：

```bash
mkdir -p storage/app/public/uploads
```

建立符号链接：

```bash
php artisan storage:link
```

## 2. 建议目录结构

- app/Models
- app/Http/Controllers/Api
- app/Http/Middleware
- app/Http/Requests
- database/migrations
- database/seeders
- routes/api.php

## 3. 模型文件清单（先建空壳）

在 app/Models 下创建：

- AdminUser.php
- AdminToken.php
- Category.php
- Book.php
- Article.php
- Banner.php
- Download.php
- NavItem.php
- SiteSetting.php

建议最小关系：

- AdminToken belongsTo AdminUser
- 其他表按当前 Python 版字段做平铺即可

## 4. 迁移文件清单（按顺序）

在 database/migrations 下创建（命名示例）：

1. 2026_08_18_000001_create_admin_users_table.php
2. 2026_08_18_000002_create_admin_tokens_table.php
3. 2026_08_18_000003_create_categories_table.php
4. 2026_08_18_000004_create_books_table.php
5. 2026_08_18_000005_create_articles_table.php
6. 2026_08_18_000006_create_banners_table.php
7. 2026_08_18_000007_create_downloads_table.php
8. 2026_08_18_000008_create_nav_items_table.php
9. 2026_08_18_000009_create_site_settings_table.php

字段要点（最小必需）：

- admin_users: id, username(unique), password_hash, timestamps
- admin_tokens: id, token(unique), admin_user_id(nullable), created_at
- categories: id(string pk), name
- books: id(string pk), title, author, cover, price, isbn, publishDate, category, description, onSale, amazonUrl, relatedIds(json/text), sampleImages(json/text), sortWeight, featured
- articles: id(string pk), title, excerpt, cover, body, category, publishedAt, sortWeight, featured
- banners: id(string pk), image, title, link, order, sortWeight
- downloads: id(string pk), name, url, size, description, publishedAt
- nav_items: id(string pk), label, to, order, visible
- site_settings: id, name, intro, twitterUrl, twitterText, email, address, phone, company(json/text), services(json/text), clients(json/text), homeSections(json/text), logoUrl, businessLead, businessIntro, businessNote

迁移执行：

```bash
php artisan migrate
```

## 5. 控制器文件清单

在 app/Http/Controllers/Api 下创建：

- AuthController.php
- PublicController.php
- BookController.php
- CategoryController.php
- ArticleController.php
- BannerController.php
- DownloadController.php
- SiteController.php
- NavController.php
- UploadController.php

最小职责：

- AuthController: login/logout
- PublicController: site/banners/categories/categories/usage/books/articles/downloads/nav/contact
- 其余 Controller: 对应实体管理接口（CRUD）

## 6. 中间件文件清单

在 app/Http/Middleware 下创建：

- AdminTokenAuth.php

职责：

- 读取 Authorization: Bearer xxx
- 校验 admin_tokens 表是否存在
- 无效返回 401 + {"error":"unauthorized"}

注册到 bootstrap/app.php（Laravel 11）或 Kernel（Laravel 10 及以下）后，命名为例如 `admin.token`。

## 7. 路由清单（routes/api.php）

公开路由（不鉴权）：

- GET /site
- GET /banners
- GET /categories
- GET /categories/usage
- GET /books
- GET /books/{id}
- GET /articles
- GET /articles/{id}
- GET /downloads
- GET /nav
- POST /contact

管理路由（admin.token）：

- POST /admin/login
- POST /admin/logout
- POST /admin/upload
- POST /books
- PUT /books/{id}
- DELETE /books/{id}
- POST /categories
- PUT /categories/{id}
- DELETE /categories/{id}
- POST /articles
- PUT /articles/{id}
- DELETE /articles/{id}
- POST /banners
- PUT /banners/{id}
- DELETE /banners/{id}
- POST /downloads
- PUT /downloads/{id}
- DELETE /downloads/{id}
- PUT /site
- GET /admin/nav
- POST /admin/nav
- PUT /admin/nav/{id}
- DELETE /admin/nav/{id}
- PUT /admin/nav/reorder

## 8. Request 校验类清单（建议）

在 app/Http/Requests 下创建：

- LoginRequest.php
- StoreBookRequest.php / UpdateBookRequest.php
- StoreCategoryRequest.php / UpdateCategoryRequest.php
- StoreArticleRequest.php / UpdateArticleRequest.php
- StoreBannerRequest.php / UpdateBannerRequest.php
- StoreDownloadRequest.php / UpdateDownloadRequest.php
- UpdateSiteRequest.php
- UploadImageRequest.php

先从书籍和分类开始即可，其他可渐进补齐。

## 9. 种子与初始账号

在 database/seeders 创建：

- AdminUserSeeder.php
- CategorySeeder.php
- SiteSettingSeeder.php

DatabaseSeeder.php 调用以上 seeder。

执行：

```bash
php artisan db:seed
```

## 10. 与现有前端兼容检查

必须满足：

- 错误格式：`{"error":"..."}`
- 分页格式：`items,total,page,pageSize`
- 上传返回：`{"url":"/uploads/xxx"}` 或完整 URL
- 类别删除规则：有书时返回 409

## 11. 本地联调命令

后端：

```bash
cd backend_php
php artisan serve --host=127.0.0.1 --port=8000
```

前端 `.env.local` 可先指向：

```env
VITE_API_BASE=http://127.0.0.1:8000/api
```

## 12. 最小验收（按顺序）

1. 后台可登录并拿到 token
2. 书籍列表可读
3. 书籍单条字段可编辑并持久化
4. 书籍封面可上传并显示
5. 类别可新增
6. 类别数量统计可显示
7. 仅空类别可删除

## 13. 上线前建议

- 开启 APP_DEBUG=false
- 配置 CORS 白名单
- 配置日志轮转
- 为 admin_tokens 加过期策略（例如 7 天）
- 路由/配置缓存：

```bash
php artisan config:cache
php artisan route:cache
```
