<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms;

class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'annotations' => [
                'scan' => [
                    'paths' => [
                        __DIR__,
                    ],
                ],
            ],
            'minesms' => [
                'namespace' => 'plugin.minesms',
                'default_provider' => 'aliyun',
                'enabled' => true,
                'providers' => [
                    'aliyun' => [
                        'enabled' => true,
                        'endpoint' => 'dysmsapi.aliyuncs.com',
                        'region_id' => 'cn-hangzhou',
                        'timeout' => 10.0,
                    ],
                    'tencent' => [
                        'enabled' => false,
                        'endpoint' => 'sms.tencentcloudapi.com',
                        'region' => 'ap-guangzhou',
                        'timeout' => 10.0,
                    ],
                    'qiniu' => [
                        'enabled' => false,
                        'endpoint' => 'https://sms.qiniuapi.com',
                        'timeout' => 10.0,
                    ],
                    'huawei' => [
                        'enabled' => false,
                        'endpoint' => 'https://api.rtc.huaweicloud.com:10443',
                        'status_callback' => '',
                        'timeout' => 10.0,
                    ],
                ],
            ],
        ];
    }
}
