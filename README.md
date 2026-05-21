# xjlldw/minesms

MineAdmin `mixed` 云短信插件，支持阿里云、腾讯云、七牛云、华为云的模板发送、发送记录和配置中心接入。

## 功能

- 多厂商短信模板管理
- 测试发送
- 发送记录查询
- 阿里云送达状态主动刷新
- 对接 `setting-center` 配置中心
- 提供业务侧公共发送服务

## 安装

前置要求：

- 已安装并可正常使用 `xjlldw/setting-center`
- MineAdmin 3.x
- 宿主项目可访问短信厂商 API
- 后端依赖使用 MineAdmin 基础依赖中的 `hyperf/guzzle`，无需额外短信 SDK
- 前端依赖使用宿主已有的 Vue 和 Element Plus，无额外 npm/pnpm 包

安装命令：

```bash
php bin/hyperf.php mine-extension:install xjlldw/minesms --yes
```

安装完成后可在后台菜单看到 `云短信` 页面。

## 配置

配置中心命名空间：`plugin.minesms`

基础配置：

- `enabled`：插件总开关
- `default_provider`：默认短信厂商，支持 `aliyun`、`tencent`、`qiniu`、`huawei`

阿里云必填：

- `aliyun_enabled`
- `aliyun_access_key_id`
- `aliyun_access_key_secret`
- `aliyun_sign_name`

腾讯云必填：

- `tencent_enabled`
- `tencent_secret_id`
- `tencent_secret_key`
- `tencent_sdk_app_id`
- `tencent_sign_name`

七牛云必填：

- `qiniu_enabled`
- `qiniu_access_key`
- `qiniu_secret_key`

华为云必填：

- `huawei_enabled`
- `huawei_app_key`
- `huawei_app_secret`
- `huawei_sender`
- `huawei_sign_name`

可选项：

- `aliyun_endpoint`
- `aliyun_region_id`
- `tencent_endpoint`
- `tencent_region`
- `qiniu_endpoint`
- `huawei_endpoint`
- `huawei_status_callback`

说明：

- 模板本身会绑定短信厂商，发送时按模板厂商路由
- `default_provider` 只影响未显式指定厂商的业务调用
- 模板签名留空时，会回退到对应厂商的默认签名

## 使用

1. 安装插件
2. 在配置中心补齐目标厂商配置
3. 在 `云短信` 页面新增模板，并选择对应厂商
4. 测试发送
5. 在发送记录中查看受理状态和送达状态

## 接口与权限

后台接口统一位于 `/admin/minesms/**` 前缀下。安装脚本会写入 `云短信` 菜单和模板、记录、配置相关按钮权限。

## 数据与迁移

- 迁移目录：`Database/Migrations`
- 填充目录：`Database/Seeders`
- 主要数据表：短信模板表、短信发送记录表
- 配置中心命名空间：`plugin.minesms`

## 业务调用

业务模块可直接注入：

`Plugin\Xjlldw\Minesms\Service\SmsSenderService`

常用方法：

- `sendByTemplateCode(string $templateCode, string $phoneNumber, array $templateParams = [], int $operatorId = 0, ?string $provider = null)`
- `sendByTemplateId(int $templateId, string $phoneNumber, array $templateParams = [], int $operatorId = 0)`
- `refreshRecordStatus(int $recordId)`

示例：

```php
use Plugin\Xjlldw\Minesms\Service\SmsSenderService;

$service->sendByTemplateCode('SMS_123456', '13800138000', ['code' => '123456']);

$service->sendByTemplateCode('SMS_123456', '13800138000', ['code' => '123456'], 0, 'tencent');

$service->sendByTemplateId(1, '13800138000', ['code' => '123456']);
```

补充说明：

- 如果不同厂商下存在相同模板编码，业务侧请优先使用 `sendByTemplateId()`，或在 `sendByTemplateCode()` 中显式传入 `$provider`
- `refreshRecordStatus()` 当前仅阿里云通道支持主动刷新送达状态

## 安装说明

- 安装阶段会自动同步后台菜单
- 安装阶段会自动创建或更新 `plugin.minesms` 下的默认配置模板和值
- 卸载时仅清理菜单，不删除短信模板、发送记录和配置中心中的业务配置

## 卸载

```bash
php bin/hyperf.php mine-extension:uninstall xjlldw/minesms --yes
```

卸载时会移除菜单和权限，并由 MineAdmin 插件迁移回滚短信模板表和发送记录表；配置中心业务配置按当前卸载脚本策略保留。

## 发布前检查

- `mine.json` 的 `require` 包含 `xjlldw/setting-center`
- `package.dependencies` 保持对象格式
- 发布仓库或压缩包中不要包含 `install.lock`
- 本地至少验证一次安装、厂商配置、模板维护、测试发送、记录查看、阿里云状态刷新和卸载流程
