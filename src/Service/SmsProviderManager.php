<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Plugin\Xjlldw\Minesms\Contract\SmsProviderInterface;
use Plugin\Xjlldw\Minesms\Service\Provider\AliyunSmsProvider;
use Plugin\Xjlldw\Minesms\Service\Provider\HuaweiSmsProvider;
use Plugin\Xjlldw\Minesms\Service\Provider\QiniuSmsProvider;
use Plugin\Xjlldw\Minesms\Service\Provider\TencentSmsProvider;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class SmsProviderManager
{
    /**
     * @var array<string, SmsProviderInterface>
     */
    protected array $providers;

    public function __construct(
        AliyunSmsProvider $aliyun,
        TencentSmsProvider $tencent,
        QiniuSmsProvider $qiniu,
        HuaweiSmsProvider $huawei,
    ) {
        $this->providers = [
            SmsProvider::ALIYUN => $aliyun,
            SmsProvider::TENCENT => $tencent,
            SmsProvider::QINIU => $qiniu,
            SmsProvider::HUAWEI => $huawei,
        ];
    }

    public function get(string $provider): SmsProviderInterface
    {
        if (! isset($this->providers[$provider])) {
            throw new BusinessException(ResultCode::FAIL, '不支持的短信厂商：' . $provider);
        }

        return $this->providers[$provider];
    }
}