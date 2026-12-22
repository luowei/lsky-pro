<img align="right" width="100" src="https://avatars.githubusercontent.com/u/100565733?s=200" alt="Lsky Pro Logo"/>

<h1 align="left"><a href="https://www.lsky.pro">Lsky Pro</a></h1>

☁ Your photo album on the cloud.

[![PHP](https://img.shields.io/badge/PHP->=8.0-orange.svg)](http://php.net)
[![Release](https://img.shields.io/github/v/release/lsky-org/lsky-pro)](https://github.com/lsky-org/lsky-pro/releases)
[![Issues](https://img.shields.io/github/issues/lsky-org/lsky-pro)](https://github.com/lsky-org/lsky-pro/issues)
[![Code size](https://img.shields.io/github/languages/code-size/lsky-org/lsky-pro?color=blueviolet)](https://github.com/lsky-org/lsky-pro)
[![Repo size](https://img.shields.io/github/repo-size/lsky-org/lsky-pro?color=eb56fd)](https://github.com/lsky-org/lsky-pro)
[![Last commit](https://img.shields.io/github/last-commit/lsky-org/lsky-pro/dev)](https://github.com/lsky-org/lsky-pro/commits/dev)
[![License](https://img.shields.io/badge/license-GPL_V3.0-yellowgreen.svg)](https://github.com/lsky-org/lsky-pro/blob/master/LICENSE)

[官网](https://www.lsky.pro) &middot;
[文档](https://docs.lsky.pro) &middot;
[社区](https://github.com/lsky-org/lsky-pro/discussions) &middot;
[演示](https://pic.vv1234.cn) &middot;
[Telegram 群组](https://t.me/lsky_pro)

> [!WARNING]
> 开源版本已停止维护，不再进行新特性更新和 bug 修复。(故本仓库fork后做了一些自定义的功能扩展)

> master 分支为未安装三方拓展的版本，通常包含了最新未发布版本的一些实验性新特性和修复补丁，正式版本请点击 [这里](https://github.com/lsky-org/lsky-pro/releases) 下载。  
> 发现 bug 请提交 [issues](https://github.com/lsky-org/lsky-pro/issues) (提问前建议阅读[提问的智慧](https://github.com/ryanhanwu/How-To-Ask-Questions-The-Smart-Way/blob/main/README-zh_CN.md))  
> 有任何想法、建议、或分享，请移步 [社区](https://github.com/lsky-org/lsky-pro/discussions)

---

![](https://assets.markdev.work/m/i/2026/06/01/c6c8ba9ced0cad8f73d80da621015be7d0179672937a7473f04e3483e9582291.png)
![](https://assets.markdev.work/m/i/2026/06/01/8c98b87d37b40442254b44eeeebcc8b4aef8cbe0d1b733bf5780a9603eedcab6.png)

### 🧩 本仓库扩展：Asset Router Control Plane

本仓库 fork 自 [lsky-org/lsky-pro](https://github.com/lsky-org/lsky-pro)，在保留 Lsky Pro 原有图床能力的基础上，增加了一套 **Asset Router sidecar 控制面**、Web Token 管理、PicGo/CLI 接入以及面向容器化和 GitHub Actions 的构建部署改进。本节集中说明本 fork 相对上游的自定义功能与维护约定，方便后续维护者快速了解差异。

#### 设计原则

- **默认使用 Asset Router，保留 Lsky Legacy**：不移除原有的上传、图片、相册、储存策略、画廊、后台管理和 `/api/v1` 接口；Asset Router 作为默认工作区，Lsky 原功能保留在侧边栏的 `Lsky Legacy` 分组中。
- **统一资源路由入口**：对外使用稳定的 public/members 资源地址，底层由 `r2`、`github-jsdelivr`、`lsky`、`local` 等 provider 承载，业务内容不直接绑定单个存储供应商。
- **不破坏旧数据**：Asset Router 使用独立的数据表和上传链路，不替换 Lsky legacy 的 `images`、`strategies`、`albums` 等原有表。
- **可重建的交付方式**：源码通过 GitHub Actions 构建 Docker 镜像；运行时的 `.env`、`storage`、数据库等状态与镜像代码分离。
- **敏感信息不入库**：R2、GitHub、Token、同步地址等真实配置只通过 `.env`、容器环境变量或 CI/CD secret 注入。

#### 功能概览

- Asset Router 模式 Web 管理页：
  - 仪表盘：查看 Asset Router 资源概览与趋势。
  - 上传图片：支持文件选择、拖拽、多文件队列、剪贴板图片粘贴上传，并可选择公开或非公开资源。
  - 我的图片：使用与 Lsky legacy 类似的 Justified Gallery 布局、图片预览、搜索/Provider 筛选和右键菜单。
  - 资源详情：支持重命名、修改 visibility、删除、复制链接、查看 provider 对象与任务状态。
  - 图片资源：管理员视角的全局资源管理。
  - Provider 状态：查看各存储 provider 的资源记录、导入入口、任务重试与执行。
  - 接口：展示 Asset Router API 与 CLI 接入方式。
- Legacy Lsky 模式：
  - 原有仪表盘、上传图片、我的图片、图片管理、接口、画廊、设置、储存策略等继续保留。
  - 本地储存策略的 `public/i` 链接在 Docker 镜像中保持兼容。
- 公共管理功能：
  - 控制台、角色组、用户管理、系统设置作为公共功能保留。
  - 控制台概览与趋势默认展示 Asset Router 统计，同时保留 Lsky legacy 数量。
- Web API Token 管理：
  - Asset Router `/ar/api` 与 Lsky legacy `/api` 页面共用 Token 管理组件。
  - 新创建的 Sanctum Token 额外保存加密明文，支持 Web 端脱敏展示、复制和显隐切换；旧 Token 不可回显，需要重新生成。
- 两步验证（TOTP）：
  - 用户可在设置页自愿启用 TOTP；密钥与恢复码加密存储，恢复码仅展示一次且使用后立即失效。
  - 启用后，Web 登录和 `POST /api/v1/tokens` 均要求提供 TOTP 或一次性恢复码；已签发的 Sanctum Token 不受影响，继续兼容 Asset Router、PicGo 和 CLI 调用。
- 资源链接复制：
  - Asset Router 图片页支持复制 URL、HTML、BBCode、Markdown、Markdown with link。
- Provider 导入：
  - 可从已存在的 provider 对象列表导入资源元数据到 Asset Router 控制面，不复制或删除原始对象。

#### 默认入口与导航变更

- `GET /` 在安装检查通过后重定向到 `/ar/upload`；未登录访问 Asset Router 页面时会跳转登录页。
- 登录成功后的默认 HOME 为 `/ar/dashboard`。
- 页面右上角用户菜单中的 `我的图片` 指向 `/ar/images`，不再指向 legacy `/images`。
- 侧边栏分成 `Asset Router`、`Lsky Legacy`、管理系统三个分组；legacy `/upload`、`/images`、`/gallery`、`/admin/images` 等路由继续保留。
- 原 legacy 上传/图片/接口/设置能力不做删除，便于逐步迁移和回滚。

#### Asset Router 上传页与剪贴板上传

`/ar/upload` 的上传队列支持以下入口，所有入口最终进入同一个队列：

- 点击 `选择文件` 或直接点击拖拽区选择文件。
- 将文件拖拽到上传区域。
- 点击 `从粘贴板上传` 按钮读取系统剪贴板中的图片。
- 在页面中直接按 `Cmd + V`（macOS）或 `Ctrl + V`（Windows/Linux）从剪贴板粘贴图片。

剪贴板入口会从 Clipboard API 或 `paste` 事件的 `clipboardData` 中提取 `image/*` 文件，并加入页面下方队列；用户确认后点击 `上传全部` 或队列项的单个上传按钮才开始上传，不会在读取剪贴板后静默自动上传。若剪贴板没有图片、浏览器不支持或未授权读取剪贴板，页面会在上传区显示提示，并建议使用 `Cmd/Ctrl + V`。

队列支持多文件、逐项移除、逐项上传、上传进度和结果 Markdown 复制。公开镜像复选框会应用到本次队列中的所有文件：勾选时写入公开资源并排队镜像到 GitHub + jsDelivr；取消勾选时按 members 资源处理。

#### 支持的资源后端

当前 Asset Router 控制面支持以下 provider 语义：

- `r2`：主对象存储。
- `github-jsdelivr`：公开资源镜像，用于低成本公共分发。
- `lsky`：legacy Lsky 兼容/备用入口。
- `local`：开发或未启用远端存储时的本地回退。

公开资源通常会写入主存储并排队镜像到公开 provider；非公开资源只使用主存储或本地回退。具体 provider 是否启用由环境变量决定。

#### Web 路由

Asset Router Web UI：

- `GET /` → `302 /ar/upload`（安装检查后）
- `GET /ar/dashboard`
- `GET /ar/upload`
- `POST /ar/upload`
- `GET /ar/images`
- `GET /ar/images/{asset}`
- `GET /ar/api`

管理员 UI：

- `GET /admin/asset-router/assets`
- `GET /admin/asset-router/assets/{asset}`
- `GET /admin/asset-router/providers`
- `POST /admin/asset-router/providers/import`

#### API

Asset Router API 位于 `/api/asset-router/v1`：

- `GET /status`
- `GET /providers`
- `GET /assets`
- `POST /assets`
- `GET /assets/{asset}`
- `PUT|PATCH /assets/{asset}`
- `DELETE /assets/{asset}`
- `GET /assets/{asset}/links`
- `POST /assets/{asset}/mirror`
- `POST /assets/{asset}/probe`
- `GET /jobs`
- `GET /jobs/{job}`
- `POST /picgo/upload`

API 使用 Laravel Sanctum token 进行认证，返回结构沿用 Lsky Pro 的 `{status, message, data}` 风格。`/picgo/upload` 提供 PicGo 兼容上传入口。

`/picgo/upload` 兼容 `file`、`image`、`source`、`smfile` 字段，响应同时提供 `data.url`、`data.links.url` 与 `result[0]` 等字段，方便直接接入 PicGo 或兼容客户端。Web 端可在 `/ar/api` 或 legacy `/api` 页面创建、查看和删除当前用户的 Sanctum Token；Token 明文只对创建者以脱敏形式展示，禁止写入 README、日志或提交记录。

#### CLI

仓库包含一个轻量 Asset Router CLI 原型：

```bash
tools/asset-router-cli status
tools/asset-router-cli list
tools/asset-router-cli upload ./image.png --visibility=public
tools/asset-router-cli get <asset-id>
tools/asset-router-cli links <asset-id>
tools/asset-router-cli mirror <asset-id>
tools/asset-router-cli probe <asset-id>
tools/asset-router-cli jobs
```

CLI 通过 HTTP API 工作，需要设置：

```bash
ASSET_ROUTER_BASE_URL=https://your-lsky-host.example
ASSET_ROUTER_TOKEN=your-sanctum-token
```

请勿将真实 token 写入仓库。

#### Artisan 命令

```bash
php artisan asset-router:import-providers --source=all --prefix= --limit=0
php artisan asset-router:run-jobs --limit=20
```

- `asset-router:import-providers`：从 provider 列表导入元数据。
- `asset-router:run-jobs`：处理镜像、同步等后台任务。

#### Docker 镜像

本仓库包含 Docker 构建文件：

- `Dockerfile`
- `.docker/apache-vhost.conf`
- `.github/workflows/docker-image.yml`

镜像采用多阶段构建：

- `node:18-bullseye` 阶段执行 `npm ci && npm run prod` 生成前端静态资源。
- `composer:2` 阶段安装 Composer 依赖并保留 legacy provider 所需的开发依赖。
- `php:8.0-apache` 阶段安装 PHP 扩展、Apache 模块和 Imagick，创建 legacy Lsky 本地储存所需的 `public/i -> ../storage/app/uploads` 符号链接。

由于 `php:8.0-apache` 使用已归档的 Debian 11（bullseye）软件源，`Dockerfile` 会在安装依赖前将 APT 源切换到 `archive.debian.org` 并关闭 valid-until 检查；如果未来升级到仍受支持的基础镜像，可移除这段兼容逻辑。

GitHub Actions 的 `Docker Image` workflow 会在 `master`、`feature/asset-router-control-plane`、版本标签和手动触发时构建并推送镜像。`master` 分支会发布 `asset-router`、`latest`、提交 SHA 等标签，标签格式遵循 `docker/metadata-action` 配置。真实镜像仓库凭据和部署密钥不得提交到仓库。

#### 自定义代码与数据位置

维护本 fork 时优先关注以下位置：

- 路由：`routes/asset-router.php`、`routes/asset-router-api.php`、`routes/web.php`
- 领域服务：`app/AssetRouter/Services/*`
- 模型与数据表：`app/Models/AssetRouter/*`、`database/migrations/*asset_router*`
- Web 控制器：`app/Http/Controllers/AssetRouter/*`
- API 控制器：`app/Http/Controllers/Api/AssetRouter/*`
- Web 视图：`resources/views/asset-router/*`、`resources/views/layouts/*`
- Token 组件：`resources/views/components/api-token-manager.blade.php`
- 测试：`tests/Feature/AssetRouter/*`、`tests/Feature/ApiTokenManagementTest.php`
- CLI：`tools/asset-router-cli`
- 构建与部署：`Dockerfile`、`.docker/*`、`.github/workflows/docker-image.yml`

#### 维护与合并上游注意事项

- 合并 `lsky-org/lsky-pro` 新版本时，先确认 legacy 路由、`/api/v1` 接口、`public/i` 符号链接和外部挂载约定没有被破坏。
- 修改上传链路时同时检查 legacy `ImageService` 与 `AssetRouterService`，避免两者共享的存储/扩展名语义出现偏差。
- 修改侧边栏、header 或 `resources/views/layouts/user-nav.blade.php` 时，确认 Asset Router 与 Lsky Legacy 的入口仍然一致。
- 修改 `Dockerfile` 后关注 GitHub Actions `Docker Image` workflow；镜像构建成功后再更新生产环境，避免只更新本地代码而容器仍运行旧镜像。
- Asset Router 相关变更至少运行：

```bash
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=':memory:' \
  php -d error_reporting='E_ALL & ~E_DEPRECATED' \
  vendor/bin/phpunit tests/Feature/AssetRouter/DefaultAssetRouterEntryTest.php
APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=':memory:' \
  php -d error_reporting='E_ALL & ~E_DEPRECATED' \
  vendor/bin/phpunit tests/Feature/AssetRouter/AssetRouterUploadTest.php
```

- 当前已知历史问题：完整 PHPUnit 可能因 `InstallSeeder` 与 sqlite 内存 fixture 的初始化顺序失败；优先验证与本次修改相关的 Feature 测试。

#### 常用环境变量

以下为公开可描述的配置项名称。真实值应通过 `.env`、容器环境变量或 CI/CD secret 注入，不能提交到仓库。

```dotenv
ASSET_ROUTER_ENABLED=true
ASSET_ROUTER_PUBLIC_BASE_URL=https://assets.example.com
ASSET_ROUTER_MEMBERS_BASE_URL=https://assets.example.com/m
ASSET_ROUTER_DEFAULT_VISIBILITY=public

ASSET_ROUTER_R2_ENABLED=false
ASSET_ROUTER_R2_BUCKET=
ASSET_ROUTER_R2_ENDPOINT=
ASSET_ROUTER_R2_REGION=auto
ASSET_ROUTER_R2_ACCESS_KEY_ID=
ASSET_ROUTER_R2_SECRET_ACCESS_KEY=
ASSET_ROUTER_R2_ACCOUNT_ID=
ASSET_ROUTER_R2_API_TOKEN=

ASSET_ROUTER_GITHUB_REPO=owner/repo
ASSET_ROUTER_GITHUB_BRANCH=main
ASSET_ROUTER_GITHUB_TOKEN=
ASSET_ROUTER_GITHUB_JSDELIVR_BASE_URL=https://cdn.jsdelivr.net/gh/owner/repo@main

ASSET_ROUTER_LSKY_FALLBACK_BASE_URL=
ASSET_ROUTER_MIRROR_AUTO_DISPATCH=false
ASSET_ROUTER_SECOND_BRAIN_SYNC_URL=
ASSET_ROUTER_SECOND_BRAIN_SYNC_TOKEN=
```

#### 数据表

Asset Router 扩展新增以下主要表：

- `asset_router_assets`
- `asset_router_provider_objects`
- `asset_router_jobs`

这些表用于保存资源元数据、provider 对象状态和异步任务状态，不替代 Lsky legacy 的 `images`、`strategies`、`albums` 等原有表。

### 📌 TODO
* [x] 支持`本地`等多种第三方云储存 `AWS S3`、`阿里云 OSS`、`腾讯云 COS`、`七牛云`、`又拍云`、`SFTP`、`FTP`、`WebDav`、`Minio`
* [x] 多种数据库驱动支持，`MySQL 5.7+`、`PostgreSQL 9.6+`、`SQLite 3.8.8+`、`SQL Server 2017+`
* [x] 支持配置使用多种缓存驱动，`Memcached`、`Redis`、`DynamoDB`、等其他关系型数据库，默认以文件的方式缓存
* [x] 多图上传、拖拽上传、粘贴上传、动态设置策略上传、复制、一键复制链接
* [x] 强大的图片管理功能，瀑布流展示，支持鼠标右键、单选多选、重命名等操作
* [x] 自由度极高的角色组配置，可以为每个组配置多个储存策略，同时储存策略可以配置多个角色组
* [x] 可针对角色组设置上传文件、文件夹路径命名规则、上传频率限制、图片审核等功能
* [x] 支持图片水印、文字水印、水印平铺、设置水印位置、X/y 轴偏移量设置、旋转角度等
* [x] 支持通过接口上传、管理图片、管理相册
* [x] 支持在线增量更新、跨版本更新
* [x] 图片广场
* [x] Asset Router sidecar 控制面、多 provider 元数据管理、PicGo 兼容接口与 CLI 接入
* [x] Asset Router 上传页支持通过按钮和 `Cmd/Ctrl + V` 从剪贴板读取图片加入上传队列

### 🛠 安装要求
- PHP >= 8.0.2
- BCMath PHP 扩展
- Ctype PHP 扩展
- DOM PHP 拓展
- Fileinfo PHP 扩展
- JSON PHP 扩展
- Mbstring PHP 扩展
- OpenSSL PHP 扩展
- PDO PHP 扩展
- Tokenizer PHP 扩展
- XML PHP 扩展
- Imagick 拓展
- exec、shell_exec 函数
- readlink、symlink 函数
- putenv、getenv 函数
- chmod、chown、fileperms 函数

### 😋 鸣谢
- [Laravel](https://laravel.com)
- [Tailwindcss](https://tailwindcss.com)
- [Fontawesome](https://fontawesome.com)
- [Echarts](https://echarts.apache.org)
- [Intervention/image](https://github.com/Intervention/image)
- [league/flysystem](https://flysystem.thephpleague.com)
- [overtrue](https://github.com/overtrue)
- [Jquery](https://jquery.com)
- [jQuery-File-Upload](https://github.com/blueimp/jQuery-File-Upload)
- [Alpinejs](https://alpinejs.dev/)
- [Viewer.js](https://github.com/fengyuanchen/viewerjs)
- [DragSelect](https://github.com/ThibaultJanBeyer/DragSelect)
- [Justified-Gallery](https://github.com/miromannino/Justified-Gallery)
- [Clipboard.js](https://github.com/zenorocha/clipboard.js)

### 💰 捐赠
Lsky Pro 的开发和更新等，都是作者在业余时间独立开发，并免费开源使用，如果您认可我的作品，并且觉得对你有所帮助我愿意接受来自各方面的捐赠😃。
<table width="100%">
    <tr>
        <th>支付宝</th>
        <th>微信</th>
    </tr>
    <tr>
        <td><img alt="看不见图片请使用科学上网" src="https://raw.githubusercontent.com/lsky-org/lsky-pro/82988ebe2edd32264d609b26bf9132b3dce7c39e/public/static/app/images/demo/alipay.png"></td>
        <td><img alt="看不见图片请使用科学上网" src="https://raw.githubusercontent.com/lsky-org/lsky-pro/82988ebe2edd32264d609b26bf9132b3dce7c39e/public/static/app/images/demo/wechat.jpeg"></td>
    </tr>
</table>

### 🤩 Stargazers over time
[![Stargazers over time](https://starchart.cc/lsky-org/lsky-pro.svg)](https://starchart.cc/lsky-org/lsky-pro)

### 📧 联系我
- Email: i@wispx.cn

### 📃 开源许可
[GPL 3.0](https://opensource.org/licenses/GPL-3.0)

Copyright (c) 2018-present Lsky Pro.
