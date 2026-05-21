<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Support;

final class SmsProvider
{
    public const ALIYUN = 'aliyun';

    public const TENCENT = 'tencent';

    public const QINIU = 'qiniu';

    public const HUAWEI = 'huawei';

    public static function values(): array
    {
        return [
            self::ALIYUN,
            self::TENCENT,
            self::QINIU,
            self::HUAWEI,
        ];
    }

    public static function options(): array
    {
        return [
            ['value' => self::ALIYUN, 'label' => '阿里云'],
            ['value' => self::TENCENT, 'label' => '腾讯云'],
            ['value' => self::QINIU, 'label' => '七牛云'],
            ['value' => self::HUAWEI, 'label' => '华为云'],
        ];
    }

    public static function labels(): array
    {
        return array_column(self::options(), 'label', 'value');
    }

    public static function label(string $provider): string
    {
        return self::labels()[$provider] ?? $provider;
    }
}
