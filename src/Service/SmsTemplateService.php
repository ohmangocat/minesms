<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use App\Service\IService;
use Plugin\Xjlldw\Minesms\Repository\SmsTemplateRepository;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class SmsTemplateService extends IService
{
    public function __construct(
        protected SmsTemplateRepository $repository,
        protected readonly SmsProviderManager $providerManager,
    ) {
    }

    public function create(array $data): mixed
    {
        $this->ensureUnique($data['template_code'], null, (string) ($data['provider'] ?? SmsProvider::ALIYUN));
        return $this->repository->create($this->normalizePayload($data));
    }

    public function updateById(mixed $id, array $data): mixed
    {
        $template = $this->repository->findById($id);
        if ($template === null) {
            throw new BusinessException(ResultCode::NOT_FOUND, '短信模板不存在');
        }

        $this->ensureUnique($data['template_code'], (int) $id, (string) ($data['provider'] ?? $template->provider ?? SmsProvider::ALIYUN));
        $saved = $this->repository->saveById($id, $this->normalizePayload($data));
        if ($saved === null) {
            throw new BusinessException(ResultCode::NOT_FOUND, '短信模板不存在');
        }

        return $saved;
    }

    public function sendTest(int $id, string $phoneNumber, array $templateParams, int $operatorId): array
    {
        $template = $this->repository->findById($id);
        if ($template === null) {
            throw new BusinessException(ResultCode::NOT_FOUND, '短信模板不存在');
        }

        $provider = $this->providerManager->get((string) ($template->provider ?? SmsProvider::ALIYUN));

        return $provider->send($template, $phoneNumber, $templateParams, $operatorId);
    }

    private function ensureUnique(string $templateCode, ?int $ignoreId = null, ?string $provider = null): void
    {
        if ($this->repository->findByTemplateCode($templateCode, $ignoreId, $provider) !== null) {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '同厂商下模板编码已存在');
        }
    }

    private function normalizePayload(array $data): array
    {
        $data['provider'] = trim((string) ($data['provider'] ?? SmsProvider::ALIYUN));
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['status'] = (int) ($data['status'] ?? 1);
        $data['sign_name'] = trim((string) ($data['sign_name'] ?? '')) ?: null;
        $data['remark'] = trim((string) ($data['remark'] ?? '')) ?: null;
        $data['template_param_example'] = $data['template_param_example'] ?? null;
        return $data;
    }
}
