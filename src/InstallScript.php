<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms;

use App\Model\Permission\Menu;
use Hyperf\Database\Schema\Schema;
use Hyperf\DbConnection\Db;
use Hyperf\DbConnection\Model\Model;
use Plugin\Xjlldw\SettingCenter\Repository\ConfigRepository;
use Plugin\Xjlldw\SettingCenter\Support\ConfigNamespaceCache;
use Plugin\Xjlldw\SettingCenter\Support\ConfigValueResolver;

class InstallScript
{
    public function __construct(
        protected readonly ConfigRepository $configRepository,
        protected readonly ConfigNamespaceCache $namespaceCache,
        protected readonly ConfigValueResolver $valueResolver,
    ) {
    }

    public function __invoke(): void
    {
        $this->syncMenus();
        echo 'minesms install finished';
    }

    private function syncMenus(): void
    {
        Db::transaction(function () {
            /** @var null|Menu $menu */
            $menu = Menu::query()->where('name', 'minesms')->first();
            $payload = $this->getMenuPayload();
            if ($menu instanceof Model) {
                $menu->fill($payload)->save();
            } else {
                $menu = Menu::query()->create($payload);
            }

            $buttons = [
                ['name' => 'minesms:index', 'title' => '页面访问', 'sort' => 10],
                ['name' => 'minesms:template:save', 'title' => '新增模板', 'sort' => 11],
                ['name' => 'minesms:template:update', 'title' => '编辑模板', 'sort' => 12],
                ['name' => 'minesms:template:delete', 'title' => '删除模板', 'sort' => 13],
                ['name' => 'minesms:template:send', 'title' => '测试发送', 'sort' => 14],
            ];

            foreach ($buttons as $button) {
                Menu::query()->updateOrCreate(
                    ['name' => $button['name']],
                    [
                        'parent_id' => $menu->id,
                        'name' => $button['name'],
                        'path' => '',
                        'component' => '',
                        'redirect' => '',
                        'status' => 1,
                        'sort' => $button['sort'],
                        'meta' => [
                            'title' => $button['title'],
                            'icon' => '',
                            'i18n' => '',
                            'componentPath' => 'plugins/',
                            'componentSuffix' => '.vue',
                            'type' => 'B',
                            'hidden' => true,
                            'hiddenBreadcrumb' => true,
                            'hiddenMenu' => true,
                            'hiddenTab' => true,
                            'breadcrumbEnable' => false,
                            'copyright' => false,
                            'cache' => false,
                            'useDefaultLayout' => true,
                            'affix' => false,
                            'auth' => [$button['name']],
                            'role' => [],
                            'user' => [],
                            'activeName' => 'minesms',
                        ],
                    ]
                );
            }
        });
    }

    public function syncSettingCenterConfigs(): void
    {
        if (! $this->settingCenterTablesReady()) {
            echo ' | setting-center tables missing, skip seeding config';
            return;
        }

        Db::transaction(function () {
            $namespaceId = $this->syncNamespace();
            $categoryIds = $this->syncCategories($namespaceId);

            foreach ($this->getSettingCenterConfigs() as $config) {
                $payload = [
                    'namespace' => 'plugin.minesms',
                    'namespace_name' => '云短信',
                    'namespace_description' => '多厂商短信插件运行时配置',
                    'namespace_status' => 1,
                    'namespace_sort' => 0,
                    'category_id' => $categoryIds[$config['category_key']] ?? null,
                    'config_key' => $config['config_key'],
                    'name' => $config['name'],
                    'value_type' => $config['value_type'],
                    'value' => $this->normalizeStoredValue($config['value_type'], $config['value']),
                    'default_value' => $this->normalizeStoredValue($config['value_type'], $config['default_value']),
                    'description' => $config['description'],
                    'remark' => $config['remark'],
                    'status' => 1,
                    'sort' => $config['sort'],
                    'created_by' => 0,
                    'updated_by' => 0,
                ];

                $existing = $this->configRepository->findByNamespaceAndKey('plugin.minesms', $config['config_key'], null, null);
                if ($existing !== null) {
                    $this->configRepository->saveById((int) $existing->id, $payload);
                    continue;
                }

                $this->configRepository->create($payload);
            }
        });

        $this->namespaceCache->forgetNamespace('plugin.minesms');
    }

    private function settingCenterTablesReady(): bool
    {
        foreach ([
            'setting_center_namespace',
            'setting_center_config_category',
            'setting_center_config_template',
            'setting_center_config_value',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function syncNamespace(): int
    {
        $payload = [
            'name' => '云短信',
            'description' => '多厂商短信插件运行时配置',
            'status' => 1,
            'sort' => 0,
            'updated_by' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing = Db::table('setting_center_namespace')
            ->where('namespace', 'plugin.minesms')
            ->first();

        if ($existing) {
            Db::table('setting_center_namespace')->where('id', $existing->id)->update($payload);

            return (int) $existing->id;
        }

        return (int) Db::table('setting_center_namespace')->insertGetId($payload + [
            'namespace' => 'plugin.minesms',
            'created_by' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function syncCategories(int $namespaceId): array
    {
        $runtimeId = $this->syncCategory($namespaceId, 0, 'runtime', '运行时配置', '按短信能力与厂商维度组织配置');
        $overviewId = $this->syncCategory($namespaceId, $runtimeId, 'overview', '基础配置', '短信插件总开关与默认厂商');
        $providersId = $this->syncCategory($namespaceId, $runtimeId, 'providers', '厂商配置', '按短信厂商拆分配置项');

        return [
            'overview' => $overviewId,
            'aliyun' => $this->syncCategory($namespaceId, $providersId, 'aliyun', '阿里云', '阿里云短信通道配置'),
            'tencent' => $this->syncCategory($namespaceId, $providersId, 'tencent', '腾讯云', '腾讯云短信通道配置'),
            'qiniu' => $this->syncCategory($namespaceId, $providersId, 'qiniu', '七牛云', '七牛云短信通道配置'),
            'huawei' => $this->syncCategory($namespaceId, $providersId, 'huawei', '华为云', '华为云短信通道配置'),
        ];
    }

    private function syncCategory(int $namespaceId, int $parentId, string $categoryKey, string $name, string $description): int
    {
        $payload = [
            'parent_id' => $parentId,
            'name' => $name,
            'description' => $description,
            'status' => 1,
            'sort' => 0,
            'updated_by' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing = Db::table('setting_center_config_category')
            ->where('namespace_id', $namespaceId)
            ->where('category_key', $categoryKey)
            ->first();

        if ($existing) {
            Db::table('setting_center_config_category')->where('id', $existing->id)->update($payload);

            return (int) $existing->id;
        }

        return (int) Db::table('setting_center_config_category')->insertGetId($payload + [
            'namespace_id' => $namespaceId,
            'category_key' => $categoryKey,
            'created_by' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function getSettingCenterConfigs(): array
    {
        return [
            ['category_key' => 'overview', 'config_key' => 'enabled', 'name' => '短信功能开关', 'value_type' => 'boolean', 'value' => true, 'default_value' => true, 'description' => '关闭后将禁止通过插件发送短信', 'remark' => '建议保留开启，按角色限制发送入口', 'sort' => 10],
            ['category_key' => 'overview', 'config_key' => 'default_provider', 'name' => '默认短信厂商', 'value_type' => 'string', 'value' => 'aliyun', 'default_value' => 'aliyun', 'description' => '业务侧未显式指定厂商时使用该通道', 'remark' => '可选 aliyun、tencent、qiniu、huawei', 'sort' => 20],

            ['category_key' => 'aliyun', 'config_key' => 'aliyun_enabled', 'name' => '阿里云通道开关', 'value_type' => 'boolean', 'value' => true, 'default_value' => true, 'description' => '控制阿里云短信通道是否可用', 'remark' => '关闭后阿里云模板无法发送', 'sort' => 100],
            ['category_key' => 'aliyun', 'config_key' => 'aliyun_access_key_id', 'name' => '阿里云 AccessKey ID', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '阿里云短信服务 AccessKey ID', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 110],
            ['category_key' => 'aliyun', 'config_key' => 'aliyun_access_key_secret', 'name' => '阿里云 AccessKey Secret', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '阿里云短信服务 AccessKey Secret', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 120],
            ['category_key' => 'aliyun', 'config_key' => 'aliyun_sign_name', 'name' => '阿里云默认签名', 'value_type' => 'string', 'value' => '', 'default_value' => '', 'description' => '模板未单独设置签名时使用该签名', 'remark' => '需与阿里云已审核签名一致', 'sort' => 130],
            ['category_key' => 'aliyun', 'config_key' => 'aliyun_endpoint', 'name' => '阿里云接口域名', 'value_type' => 'string', 'value' => 'dysmsapi.aliyuncs.com', 'default_value' => 'dysmsapi.aliyuncs.com', 'description' => '阿里云短信开放接口域名', 'remark' => '通常无需修改', 'sort' => 140],
            ['category_key' => 'aliyun', 'config_key' => 'aliyun_region_id', 'name' => '阿里云区域 ID', 'value_type' => 'string', 'value' => 'cn-hangzhou', 'default_value' => 'cn-hangzhou', 'description' => '阿里云短信接口默认区域', 'remark' => '通常无需修改', 'sort' => 150],

            ['category_key' => 'tencent', 'config_key' => 'tencent_enabled', 'name' => '腾讯云通道开关', 'value_type' => 'boolean', 'value' => false, 'default_value' => false, 'description' => '控制腾讯云短信通道是否可用', 'remark' => '启用前请先补齐腾讯云配置', 'sort' => 200],
            ['category_key' => 'tencent', 'config_key' => 'tencent_secret_id', 'name' => '腾讯云 SecretId', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '腾讯云 API 密钥 ID', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 210],
            ['category_key' => 'tencent', 'config_key' => 'tencent_secret_key', 'name' => '腾讯云 SecretKey', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '腾讯云 API 密钥 Key', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 220],
            ['category_key' => 'tencent', 'config_key' => 'tencent_sdk_app_id', 'name' => '腾讯云 SDK AppId', 'value_type' => 'string', 'value' => '', 'default_value' => '', 'description' => '腾讯云短信控制台分配的应用 ID', 'remark' => '发送时必填', 'sort' => 230],
            ['category_key' => 'tencent', 'config_key' => 'tencent_sign_name', 'name' => '腾讯云默认签名', 'value_type' => 'string', 'value' => '', 'default_value' => '', 'description' => '模板未单独设置签名时使用该签名', 'remark' => '需与腾讯云已审核签名一致', 'sort' => 240],
            ['category_key' => 'tencent', 'config_key' => 'tencent_endpoint', 'name' => '腾讯云接口域名', 'value_type' => 'string', 'value' => 'sms.tencentcloudapi.com', 'default_value' => 'sms.tencentcloudapi.com', 'description' => '腾讯云短信 API 域名', 'remark' => '通常无需修改', 'sort' => 250],
            ['category_key' => 'tencent', 'config_key' => 'tencent_region', 'name' => '腾讯云区域', 'value_type' => 'string', 'value' => 'ap-guangzhou', 'default_value' => 'ap-guangzhou', 'description' => '腾讯云短信接口区域', 'remark' => '通常无需修改', 'sort' => 260],

            ['category_key' => 'qiniu', 'config_key' => 'qiniu_enabled', 'name' => '七牛云通道开关', 'value_type' => 'boolean', 'value' => false, 'default_value' => false, 'description' => '控制七牛云短信通道是否可用', 'remark' => '启用前请先补齐七牛云配置', 'sort' => 300],
            ['category_key' => 'qiniu', 'config_key' => 'qiniu_access_key', 'name' => '七牛云 AccessKey', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '七牛云 AccessKey', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 310],
            ['category_key' => 'qiniu', 'config_key' => 'qiniu_secret_key', 'name' => '七牛云 SecretKey', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '七牛云 SecretKey', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 320],
            ['category_key' => 'qiniu', 'config_key' => 'qiniu_endpoint', 'name' => '七牛云接口域名', 'value_type' => 'string', 'value' => 'https://sms.qiniuapi.com', 'default_value' => 'https://sms.qiniuapi.com', 'description' => '七牛云短信 API 域名', 'remark' => '通常无需修改', 'sort' => 330],

            ['category_key' => 'huawei', 'config_key' => 'huawei_enabled', 'name' => '华为云通道开关', 'value_type' => 'boolean', 'value' => false, 'default_value' => false, 'description' => '控制华为云短信通道是否可用', 'remark' => '启用前请先补齐华为云配置', 'sort' => 400],
            ['category_key' => 'huawei', 'config_key' => 'huawei_app_key', 'name' => '华为云 AppKey', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '华为云短信应用 AppKey', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 410],
            ['category_key' => 'huawei', 'config_key' => 'huawei_app_secret', 'name' => '华为云 AppSecret', 'value_type' => 'sensitive', 'value' => null, 'default_value' => null, 'description' => '华为云短信应用 AppSecret', 'remark' => '敏感值，建议仅管理员维护', 'sort' => 420],
            ['category_key' => 'huawei', 'config_key' => 'huawei_sender', 'name' => '华为云发送通道号', 'value_type' => 'string', 'value' => '', 'default_value' => '', 'description' => '华为云短信签名通道号', 'remark' => '发送时必填', 'sort' => 430],
            ['category_key' => 'huawei', 'config_key' => 'huawei_sign_name', 'name' => '华为云默认签名', 'value_type' => 'string', 'value' => '', 'default_value' => '', 'description' => '模板未单独设置签名时使用该签名', 'remark' => '需与华为云已审核签名一致', 'sort' => 440],
            ['category_key' => 'huawei', 'config_key' => 'huawei_endpoint', 'name' => '华为云接口域名', 'value_type' => 'string', 'value' => 'https://api.rtc.huaweicloud.com:10443', 'default_value' => 'https://api.rtc.huaweicloud.com:10443', 'description' => '华为云短信 API 域名', 'remark' => '请按实际区域调整', 'sort' => 450],
            ['category_key' => 'huawei', 'config_key' => 'huawei_status_callback', 'name' => '华为云状态回调地址', 'value_type' => 'string', 'value' => '', 'default_value' => '', 'description' => '华为云状态报告回调地址', 'remark' => '按需配置', 'sort' => 460],
        ];
    }

    private function normalizeStoredValue(string $valueType, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return $this->valueResolver->castConfiguredValue($valueType, $value);
    }

    private function getMenuPayload(): array
    {
        return [
            'parent_id' => 0,
            'name' => 'minesms',
            'path' => '/minesms',
            'component' => 'xjlldw/minesms/views/index',
            'redirect' => '',
            'status' => 1,
            'sort' => 97,
            'meta' => [
                'title' => '云短信',
                'i18n' => '',
                'icon' => 'material-symbols:sms-outline-rounded',
                'type' => 'M',
                'componentPath' => 'plugins/',
                'componentSuffix' => '.vue',
                'hidden' => false,
                'hiddenBreadcrumb' => false,
                'hiddenMenu' => false,
                'hiddenTab' => false,
                'breadcrumbEnable' => true,
                'copyright' => true,
                'cache' => false,
                'useDefaultLayout' => true,
                'affix' => false,
                'auth' => ['minesms:index'],
                'role' => [],
                'user' => [],
                'activeName' => 'minesms',
            ],
        ];
    }
}
