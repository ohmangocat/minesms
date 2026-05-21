<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service\Provider;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Guzzle\ClientFactory;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;
use Plugin\Xjlldw\Minesms\Support\QiniuRequestSignature;
use Plugin\Xjlldw\Minesms\Support\SmsConfig;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class QiniuSmsProvider extends BaseSmsProvider
{
    public function __construct(
        SmsConfig $config,
        \Plugin\Xjlldw\Minesms\Repository\SmsRecordRepository $recordRepository,
        protected readonly ClientFactory $clientFactory,
        protected readonly QiniuRequestSignature $signature,
    ) {
        parent::__construct($config, $recordRepository);
    }

    public function getProvider(): string
    {
        return SmsProvider::QINIU;
    }

    public function send(SmsTemplate $template, string $phoneNumber, array $templateParams = [], int $operatorId = 0): array
    {
        $this->ensureTemplateEnabled($template);
        $providerConfig = $this->config->getProviderConfig($this->getProvider());

        $endpoint = $providerConfig['endpoint'] . '/v1/message/single';
        $payload = [
            'template_id' => (string) $template->template_code,
            'mobile' => $phoneNumber,
        ];
        if ($templateParams !== []) {
            $payload['parameters'] = $templateParams;
        }

        try {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => $this->signature->sign(
                    $endpoint,
                    'POST',
                    $body,
                    'application/json',
                    $providerConfig['access_key'],
                    $providerConfig['secret_key']
                ),
            ];

            $client = $this->clientFactory->create([
                'timeout' => $providerConfig['timeout'],
                'http_errors' => false,
            ]);
            $response = $client->post($endpoint, ['headers' => $headers, 'body' => $body]);
            $responseData = json_decode((string) $response->getBody(), true) ?: [];
            $providerCode = isset($responseData['error']) ? (string) $responseData['error'] : 'OK';
            $message = (string) ($responseData['message'] ?? ($providerCode === 'OK' ? 'OK' : '发送失败'));
            $success = $providerCode === 'OK';

            $record = $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'sign_name' => $this->resolveSignName($template),
                'status' => $success ? 1 : 2,
                'delivery_status' => $success ? 0 : null,
                'provider_code' => $this->limit($providerCode, 64),
                'message' => $this->limit($message, 255),
                'biz_id' => $this->nullableLimited($responseData['message_id'] ?? $responseData['job_id'] ?? null, 64),
                'request_id' => $this->nullableLimited($response->getHeaderLine('X-Reqid') ?: null, 64),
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
                    'status' => 2,
                    'provider_code' => 'EXCEPTION',
                    'message' => $this->limit($exception->getMessage(), 255),
                    'response_data' => ['exception' => $exception->getMessage()],
                ]);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'status' => 2,
                'provider_code' => 'EXCEPTION',
                'message' => $this->limit($exception->getMessage(), 255),
                'response_data' => ['exception' => $exception->getMessage()],
            ]);
            throw new BusinessException(ResultCode::FAIL, '短信发送失败：' . $exception->getMessage());
        }
    }
}
