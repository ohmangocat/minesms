<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Plugin\Xjlldw\Minesms\Repository\SmsTemplateRepository;
use Plugin\Xjlldw\Minesms\Support\SmsConfig;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class SmsSenderService
{
    public function __construct(
        protected readonly SmsTemplateRepository $templateRepository,
        protected readonly SmsRecordService $smsRecordService,
        protected readonly SmsProviderManager $providerManager,
        protected readonly SmsConfig $config,
    ) {
    }

    public function sendByTemplateCode(
        string $templateCode,
        string $phoneNumber,
        array $templateParams = [],
        int $operatorId = 0,
        ?string $provider = null
    ): array
    {
        $provider ??= $this->config->getDefaultProvider();
        $template = $this->templateRepository->findByTemplateCode(trim($templateCode), null, $provider);
        if ($template === null) {
            throw new BusinessException(ResultCode::NOT_FOUND, '短信模板不存在');
        }

        return $this->providerManager->get((string) ($template->provider ?? SmsProvider::ALIYUN))
            ->send($template, $phoneNumber, $templateParams, $operatorId);
    }

    public function sendByTemplateId(int $templateId, string $phoneNumber, array $templateParams = [], int $operatorId = 0): array
    {
        $template = $this->templateRepository->findById($templateId);
        if ($template === null) {
            throw new BusinessException(ResultCode::NOT_FOUND, '短信模板不存在');
        }

        return $this->providerManager->get((string) ($template->provider ?? SmsProvider::ALIYUN))
            ->send($template, $phoneNumber, $templateParams, $operatorId);
    }

    public function refreshRecordStatus(int $recordId): array
    {
        return $this->smsRecordService->refreshById($recordId);
    }
}
