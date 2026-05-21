<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service\Provider;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Plugin\Xjlldw\Minesms\Contract\SmsProviderInterface;
use Plugin\Xjlldw\Minesms\Model\SmsRecord;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;
use Plugin\Xjlldw\Minesms\Repository\SmsRecordRepository;
use Plugin\Xjlldw\Minesms\Support\SmsConfig;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

abstract class BaseSmsProvider implements SmsProviderInterface
{
    public function __construct(
        protected readonly SmsConfig $config,
        protected readonly SmsRecordRepository $recordRepository,
    ) {
    }

    public function supportsRefresh(SmsRecord $record): bool
    {
        return false;
    }

    public function refreshDeliveryStatus(SmsRecord $record): array
    {
        throw new BusinessException(ResultCode::FAIL, SmsProvider::label($this->getProvider()) . '暂不支持主动刷新送达状态');
    }

    protected function ensureTemplateEnabled(SmsTemplate $template): void
    {
        if ((int) $template->status !== 1) {
            throw new BusinessException(ResultCode::FAIL, '短信模板已停用，无法发送');
        }

        $this->config->assertProviderReady($this->getProvider());
    }

    protected function resolveSignName(SmsTemplate $template): ?string
    {
        $signName = trim((string) ($template->sign_name ?? ''));
        if ($signName !== '') {
            return $signName;
        }

        $defaultSignName = trim($this->config->getDefaultSignName($this->getProvider()));

        return $defaultSignName !== '' ? $defaultSignName : null;
    }

    protected function createRecord(SmsTemplate $template, string $phoneNumber, array $templateParams, int $operatorId, array $payload): SmsRecord
    {
        $basePayload = [
            'provider' => $this->getProvider(),
            'phone_number' => $phoneNumber,
            'template_id' => (int) $template->id,
            'template_name' => (string) $template->template_name,
            'template_code' => (string) $template->template_code,
            'sign_name' => $payload['sign_name'] ?? null,
            'template_params' => $templateParams,
            'operator_id' => $operatorId,
            'sent_at' => date('Y-m-d H:i:s'),
        ];

        return $this->recordRepository->create(array_merge($basePayload, $payload));
    }

    protected function buildResponse(SmsRecord $record, array $raw): array
    {
        return [
            'record_id' => (int) $record->id,
            'provider' => $this->getProvider(),
            'provider_code' => $record->provider_code,
            'message' => $record->message,
            'biz_id' => $record->biz_id,
            'request_id' => $record->request_id,
            'raw' => $raw,
        ];
    }

    protected function limit(string $value, int $length): string
    {
        return mb_substr($value, 0, $length);
    }

    protected function nullableLimited(mixed $value, int $length): ?string
    {
        if ($value === null) {
            return null;
        }

        return $this->limit((string) $value, $length);
    }
}
