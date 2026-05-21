<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Support;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Contract\ConfigInterface;
use Plugin\Xjlldw\SettingCenter\Support\Setting;

class SmsConfig
{
    public function __construct(protected readonly ConfigInterface $config)
    {
    }

    public function getNamespace(): string
    {
        return (string) $this->config->get('minesms.namespace', 'plugin.minesms');
    }

    public function isEnabled(): bool
    {
        return Setting::getBool($this->getNamespace(), 'enabled', (bool) $this->config->get('minesms.enabled', true));
    }

    public function getDefaultProvider(): string
    {
        $value = trim(Setting::getString($this->getNamespace(), 'default_provider', (string) $this->config->get('minesms.default_provider', SmsProvider::ALIYUN)));

        return in_array($value, SmsProvider::values(), true) ? $value : SmsProvider::ALIYUN;
    }

    public function getProviderOptions(): array
    {
        return SmsProvider::options();
    }

    public function getProviderLabel(string $provider): string
    {
        return SmsProvider::label($provider);
    }

    public function isProviderEnabled(string $provider): bool
    {
        return Setting::getBool(
            $this->getNamespace(),
            sprintf('%s_enabled', $provider),
            (bool) $this->config->get(sprintf('minesms.providers.%s.enabled', $provider), $provider === SmsProvider::ALIYUN)
        );
    }

    public function getTimeout(string $provider): float
    {
        return (float) $this->config->get(sprintf('minesms.providers.%s.timeout', $provider), 10.0);
    }

    public function getDefaultSignName(string $provider): string
    {
        return trim(Setting::getString($this->getNamespace(), sprintf('%s_sign_name', $provider), ''));
    }

    public function getProviderConfig(string $provider): array
    {
        return match ($provider) {
            SmsProvider::ALIYUN => [
                'access_key_id' => trim(Setting::getString($this->getNamespace(), 'aliyun_access_key_id', '')),
                'access_key_secret' => trim(Setting::getString($this->getNamespace(), 'aliyun_access_key_secret', '')),
                'sign_name' => $this->getDefaultSignName(SmsProvider::ALIYUN),
                'endpoint' => trim(Setting::getString($this->getNamespace(), 'aliyun_endpoint', (string) $this->config->get('minesms.providers.aliyun.endpoint', 'dysmsapi.aliyuncs.com'))),
                'region_id' => trim(Setting::getString($this->getNamespace(), 'aliyun_region_id', (string) $this->config->get('minesms.providers.aliyun.region_id', 'cn-hangzhou'))),
                'timeout' => $this->getTimeout(SmsProvider::ALIYUN),
            ],
            SmsProvider::TENCENT => [
                'secret_id' => trim(Setting::getString($this->getNamespace(), 'tencent_secret_id', '')),
                'secret_key' => trim(Setting::getString($this->getNamespace(), 'tencent_secret_key', '')),
                'sdk_app_id' => trim(Setting::getString($this->getNamespace(), 'tencent_sdk_app_id', '')),
                'sign_name' => $this->getDefaultSignName(SmsProvider::TENCENT),
                'endpoint' => trim(Setting::getString($this->getNamespace(), 'tencent_endpoint', (string) $this->config->get('minesms.providers.tencent.endpoint', 'sms.tencentcloudapi.com'))),
                'region' => trim(Setting::getString($this->getNamespace(), 'tencent_region', (string) $this->config->get('minesms.providers.tencent.region', 'ap-guangzhou'))),
                'timeout' => $this->getTimeout(SmsProvider::TENCENT),
            ],
            SmsProvider::QINIU => [
                'access_key' => trim(Setting::getString($this->getNamespace(), 'qiniu_access_key', '')),
                'secret_key' => trim(Setting::getString($this->getNamespace(), 'qiniu_secret_key', '')),
                'endpoint' => rtrim(trim(Setting::getString($this->getNamespace(), 'qiniu_endpoint', (string) $this->config->get('minesms.providers.qiniu.endpoint', 'https://sms.qiniuapi.com'))), '/'),
                'timeout' => $this->getTimeout(SmsProvider::QINIU),
            ],
            SmsProvider::HUAWEI => [
                'app_key' => trim(Setting::getString($this->getNamespace(), 'huawei_app_key', '')),
                'app_secret' => trim(Setting::getString($this->getNamespace(), 'huawei_app_secret', '')),
                'sender' => trim(Setting::getString($this->getNamespace(), 'huawei_sender', '')),
                'signature' => $this->getDefaultSignName(SmsProvider::HUAWEI),
                'endpoint' => rtrim(trim(Setting::getString($this->getNamespace(), 'huawei_endpoint', (string) $this->config->get('minesms.providers.huawei.endpoint', 'https://api.rtc.huaweicloud.com:10443'))), '/'),
                'status_callback' => trim(Setting::getString($this->getNamespace(), 'huawei_status_callback', (string) $this->config->get('minesms.providers.huawei.status_callback', ''))),
                'timeout' => $this->getTimeout(SmsProvider::HUAWEI),
            ],
            default => [],
        };
    }

    public function getMissingItems(?string $provider = null): array
    {
        $missing = [];
        if (! $this->isEnabled()) {
            $missing[] = 'enabled';
        }

        if ($provider === null) {
            foreach (SmsProvider::values() as $currentProvider) {
                $missing = array_merge($missing, $this->getMissingItems($currentProvider));
            }

            return array_values(array_unique($missing));
        }

        if (! $this->isProviderEnabled($provider)) {
            $missing[] = sprintf('%s_enabled', $provider);
        }

        $config = $this->getProviderConfig($provider);
        foreach ($this->getRequiredKeys($provider) as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                $missing[] = sprintf('%s_%s', $provider, $key);
            }
        }

        return $missing;
    }

    public function assertProviderReady(string $provider): void
    {
        if (! $this->isEnabled()) {
            throw new BusinessException(ResultCode::FAIL, '短信插件已关闭，请先在配置中心启用');
        }
        if (! in_array($provider, SmsProvider::values(), true)) {
            throw new BusinessException(ResultCode::FAIL, '不支持的短信厂商：' . $provider);
        }
        if (! $this->isProviderEnabled($provider)) {
            throw new BusinessException(ResultCode::FAIL, SmsProvider::label($provider) . '短信通道未启用');
        }

        $missing = $this->getMissingItems($provider);
        if ($missing !== []) {
            throw new BusinessException(
                ResultCode::FAIL,
                sprintf('%s 配置不完整，请补齐：%s', SmsProvider::label($provider), implode('、', $missing))
            );
        }
    }

    public function getMaskedSummary(): array
    {
        $defaultProvider = $this->getDefaultProvider();
        $defaultProviderConfig = $this->getProviderConfig($defaultProvider);
        $defaultMissingItems = $this->getMissingItems($defaultProvider);
        $providers = [];
        foreach (SmsProvider::values() as $provider) {
            $providerConfig = $this->getProviderConfig($provider);
            $providers[$provider] = [
                'label' => $this->getProviderLabel($provider),
                'enabled' => $this->isProviderEnabled($provider),
                'ready' => $this->getMissingItems($provider) === [],
                'missing_items' => $this->getMissingItems($provider),
                'sign_name' => $providerConfig['sign_name'] ?? $providerConfig['signature'] ?? '',
                'endpoint' => $providerConfig['endpoint'] ?? '',
                'region' => $providerConfig['region_id'] ?? $providerConfig['region'] ?? '',
                'masked_keys' => $this->getMaskedKeys($provider, $providerConfig),
            ];
        }

        $readyProviders = array_keys(array_filter($providers, static fn (array $item) => $item['ready']));

        return [
            'namespace' => $this->getNamespace(),
            'enabled' => $this->isEnabled(),
            'default_provider' => $defaultProvider,
            'provider_options' => $this->getProviderOptions(),
            'providers' => $providers,
            'ready_provider_count' => count($readyProviders),
            'ready_providers' => $readyProviders,
            // Keep old page fields available while the frontend transitions to multi-provider.
            'ready' => $defaultMissingItems === [],
            'missing_items' => $defaultMissingItems,
            'sign_name' => $defaultProviderConfig['sign_name'] ?? $defaultProviderConfig['signature'] ?? '',
            'default_sign_name_configured' => trim((string) ($defaultProviderConfig['sign_name'] ?? $defaultProviderConfig['signature'] ?? '')) !== '',
            'endpoint' => $defaultProviderConfig['endpoint'] ?? '',
            'region_id' => $defaultProviderConfig['region_id'] ?? $defaultProviderConfig['region'] ?? '',
            'access_key_id_masked' => $providers[$defaultProvider]['masked_keys']['access_key_id'] ?? '',
            'access_key_secret_configured' => (bool) ($providers[$defaultProvider]['masked_keys']['access_key_secret'] ?? false),
        ];
    }

    private function getRequiredKeys(string $provider): array
    {
        return match ($provider) {
            SmsProvider::ALIYUN => ['access_key_id', 'access_key_secret'],
            SmsProvider::TENCENT => ['secret_id', 'secret_key', 'sdk_app_id'],
            SmsProvider::QINIU => ['access_key', 'secret_key'],
            SmsProvider::HUAWEI => ['app_key', 'app_secret', 'sender'],
            default => [],
        };
    }

    private function getMaskedKeys(string $provider, array $config): array
    {
        return match ($provider) {
            SmsProvider::ALIYUN => [
                'access_key_id' => $this->mask((string) ($config['access_key_id'] ?? '')),
                'access_key_secret' => $this->isConfigured((string) ($config['access_key_secret'] ?? '')),
            ],
            SmsProvider::TENCENT => [
                'secret_id' => $this->mask((string) ($config['secret_id'] ?? '')),
                'secret_key' => $this->isConfigured((string) ($config['secret_key'] ?? '')),
                'sdk_app_id' => $this->mask((string) ($config['sdk_app_id'] ?? '')),
            ],
            SmsProvider::QINIU => [
                'access_key' => $this->mask((string) ($config['access_key'] ?? '')),
                'secret_key' => $this->isConfigured((string) ($config['secret_key'] ?? '')),
            ],
            SmsProvider::HUAWEI => [
                'app_key' => $this->mask((string) ($config['app_key'] ?? '')),
                'app_secret' => $this->isConfigured((string) ($config['app_secret'] ?? '')),
                'sender' => $this->mask((string) ($config['sender'] ?? '')),
            ],
            default => [],
        };
    }

    private function isConfigured(string $value): bool
    {
        return trim($value) !== '';
    }

    private function mask(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $length = mb_strlen($value);
        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return mb_substr($value, 0, 4) . str_repeat('*', max($length - 8, 4)) . mb_substr($value, -4);
    }
}
