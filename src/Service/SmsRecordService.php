<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use App\Service\IService;
use Plugin\Xjlldw\Minesms\Repository\SmsRecordRepository;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class SmsRecordService extends IService
{
    public function __construct(
        protected SmsRecordRepository $repository,
        protected readonly SmsProviderManager $providerManager,
    ) {
    }

    public function refreshById(int $id): array
    {
        $record = $this->repository->findById($id);
        if ($record === null) {
            throw new BusinessException(ResultCode::NOT_FOUND, '发送记录不存在');
        }

        $provider = $this->providerManager->get((string) ($record->provider ?? SmsProvider::ALIYUN));
        if (! $provider->supportsRefresh($record)) {
            throw new BusinessException(ResultCode::FAIL, '当前短信厂商暂不支持主动刷新送达状态');
        }

        return $provider->refreshDeliveryStatus($record);
    }
}
