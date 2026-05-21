<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service\Provider;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Guzzle\ClientFactory;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;
use Plugin\Xjlldw\Minesms\Support\HuaweiWsseSignature;
use Plugin\Xjlldw\Minesms\Support\SmsConfig;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class HuaweiSmsProvider extends BaseSmsProvider
{
    public function __construct(
        SmsConfig $config,
        \Plugin\Xjlldw\Minesms\Repository\SmsRecordRepository $recordRepository,
        protected readonly ClientFactory $clientFactory,
        protected readonly HuaweiWsseSignature $signature,
    ) {
        parent::__construct($config, $recordRepository);
    }

    public function getProvider(): string
    {
        return SmsProvider::HUAWEI;
    }

    public function send(SmsTemplate $template, string $phoneNumber, array $templateParams = [], int $operatorId = 0): array
    {
        $this->ensureTemplateEnabled($template);
        $providerConfig = $this->config->getProviderConfig($this->getProvider());
        $signature = $this->resolveSignName($template) ?: ($providerConfig['signature'] ?? null);
        $endpoint = $providerConfig['endpoint'] . '/sms/batchSendSms/v1';

        $payload = [
            'from' => $providerConfig['sender'],
            'to' => $this->normalizePhoneNumber($phoneNumber),
            'templateId' => (string) $template->template_code,
            'templateParas' => json_encode(array_values(array_map(static fn (mixed $value) => (string) $value, $templateParams)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ];
        if ($signature !== null && $signature !== '') {
            $payload['signature'] = $signature;
        }
        if (($providerConfig['status_callback'] ?? '') !== '') {
            $payload['statusCallback'] = $providerConfig['status_callback'];
        }

        try {
            $client = $this->clientFactory->create([
                'timeout' => $providerConfig['timeout'],
                'http_errors' => false,
                'verify' => false,
            ]);
            $response = $client->post($endpoint, [
                'headers' => $this->signature->headers($providerConfig['app_key'], $providerConfig['app_secret']),
                'form_params' => $payload,
            ]);
            $responseData = json_decode((string) $response->getBody(), true) ?: [];
            $providerCode = (string) ($responseData['code'] ?? 'UNKNOWN');
            $message = (string) ($responseData['description'] ?? $responseData['message'] ?? '未知错误');
            $success = $providerCode === '000000';
            $resultRow = $responseData['result'][0] ?? [];

            $record = $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'sign_name' => $signature,
                'status' => $success ? 1 : 2,
                'delivery_status' => $success ? 0 : null,
                'provider_code' => $this->limit($providerCode, 64),
                'message' => $this->limit($message, 255),
                'biz_id' => $this->nullableLimited($resultRow['smsMsgId'] ?? null, 64),
                'request_id' => $this->nullableLimited($responseData['requestId'] ?? null, 64),
                'delivery_message' => $success ? '待回执' : null,
                'response_data' => $responseData,
            ]);

            if (! $success) {
                throw new BusinessException(ResultCode::FAIL, '短信发送失败：' . $message);
            }

            return $this->buildResponse($record, $responseData);
        } catch (BusinessException $exception) {
            if (! isset($record)) {
                $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                    'sign_name' => $signature,
                    'status' => 2,
                    'provider_code' => 'EXCEPTION',
                    'message' => $this->limit($exception->getMessage(), 255),
                    'response_data' => ['exception' => $exception->getMessage()],
                ]);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'sign_name' => $signature,
                'status' => 2,
                'provider_code' => 'EXCEPTION',
                'message' => $this->limit($exception->getMessage(), 255),
                'response_data' => ['exception' => $exception->getMessage()],
            ]);
            throw new BusinessException(ResultCode::FAIL, '短信发送失败：' . $exception->getMessage());
        }
    }

    private function normalizePhoneNumber(string $phoneNumber): string
    {
        $phoneNumber = trim($phoneNumber);
        if (str_starts_with($phoneNumber, '+')) {
            return $phoneNumber;
        }
        if (str_starts_with($phoneNumber, '00')) {
            return '+' . substr($phoneNumber, 2);
        }
        if (str_starts_with($phoneNumber, '86')) {
            return '+' . $phoneNumber;
        }

        return '+86' . $phoneNumber;
    }
}
