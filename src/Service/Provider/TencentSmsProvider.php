<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service\Provider;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Guzzle\ClientFactory;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;
use Plugin\Xjlldw\Minesms\Support\SmsConfig;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;
use Plugin\Xjlldw\Minesms\Support\TencentCloudSignature;

class TencentSmsProvider extends BaseSmsProvider
{
    public function __construct(
        SmsConfig $config,
        \Plugin\Xjlldw\Minesms\Repository\SmsRecordRepository $recordRepository,
        protected readonly ClientFactory $clientFactory,
        protected readonly TencentCloudSignature $signature,
    ) {
        parent::__construct($config, $recordRepository);
    }

    public function getProvider(): string
    {
        return SmsProvider::TENCENT;
    }

    public function send(SmsTemplate $template, string $phoneNumber, array $templateParams = [], int $operatorId = 0): array
    {
        $this->ensureTemplateEnabled($template);
        $providerConfig = $this->config->getProviderConfig($this->getProvider());
        $signName = $this->resolveSignName($template);
        if ($signName === null) {
            throw new BusinessException(ResultCode::FAIL, '腾讯云模板签名为空，请在模板或配置中心中补齐');
        }

        $payload = [
            'PhoneNumberSet' => [$this->normalizePhoneNumber($phoneNumber)],
            'TemplateId' => (string) $template->template_code,
            'SmsSdkAppId' => $providerConfig['sdk_app_id'],
            'TemplateParamSet' => array_values(array_map(static fn (mixed $value) => (string) $value, $templateParams)),
            'SignName' => $signName,
        ];

        try {
            $timestamp = time();
            [$headers, $body] = $this->signature->sign(
                $providerConfig['endpoint'],
                'SendSms',
                '2021-01-11',
                $payload,
                $providerConfig['secret_id'],
                $providerConfig['secret_key'],
                $timestamp
            );

            $client = $this->clientFactory->create([
                'base_uri' => 'https://' . $providerConfig['endpoint'],
                'timeout' => $providerConfig['timeout'],
                'http_errors' => false,
            ]);
            $response = $client->post('/', ['headers' => $headers, 'body' => $body]);
            $responseData = json_decode((string) $response->getBody(), true) ?: [];
            $status = $responseData['Response']['SendStatusSet'][0] ?? [];
            $providerCode = (string) ($status['Code'] ?? 'UNKNOWN');
            $message = (string) ($status['Message'] ?? ($responseData['Response']['Error']['Message'] ?? '未知错误'));
            $success = $providerCode === 'Ok';

            $record = $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'sign_name' => $signName,
                'status' => $success ? 1 : 2,
                'delivery_status' => $success ? 0 : null,
                'provider_code' => $this->limit($providerCode, 64),
                'message' => $this->limit($message, 255),
                'biz_id' => $this->nullableLimited($status['SerialNo'] ?? null, 64),
                'request_id' => $this->nullableLimited($responseData['Response']['RequestId'] ?? null, 64),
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
                    'sign_name' => $signName,
                    'status' => 2,
                    'provider_code' => 'EXCEPTION',
                    'message' => $this->limit($exception->getMessage(), 255),
                    'response_data' => ['exception' => $exception->getMessage()],
                ]);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'sign_name' => $signName,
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
