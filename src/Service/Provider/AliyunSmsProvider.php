<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Service\Provider;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Guzzle\ClientFactory;
use Plugin\Xjlldw\Minesms\Model\SmsRecord;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;
use Plugin\Xjlldw\Minesms\Support\AliyunRpcSignature;
use Plugin\Xjlldw\Minesms\Support\SmsConfig;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class AliyunSmsProvider extends BaseSmsProvider
{
    public function __construct(
        SmsConfig $config,
        \Plugin\Xjlldw\Minesms\Repository\SmsRecordRepository $recordRepository,
        protected readonly ClientFactory $clientFactory,
        protected readonly AliyunRpcSignature $signature,
    ) {
        parent::__construct($config, $recordRepository);
    }

    public function getProvider(): string
    {
        return SmsProvider::ALIYUN;
    }

    public function send(SmsTemplate $template, string $phoneNumber, array $templateParams = [], int $operatorId = 0): array
    {
        $this->ensureTemplateEnabled($template);
        $providerConfig = $this->config->getProviderConfig($this->getProvider());
        $signName = $this->resolveSignName($template);
        if ($signName === null) {
            throw new BusinessException(ResultCode::FAIL, '阿里云模板签名为空，请在模板或配置中心中补齐');
        }

        $params = [
            'Action' => 'SendSms',
            'Version' => '2017-05-25',
            'RegionId' => $providerConfig['region_id'],
            'PhoneNumbers' => $phoneNumber,
            'SignName' => $signName,
            'TemplateCode' => (string) $template->template_code,
        ];
        if ($templateParams !== []) {
            $params['TemplateParam'] = json_encode($templateParams, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }

        try {
            $responseData = $this->request($params, $providerConfig);
            $providerCode = (string) ($responseData['Code'] ?? 'UNKNOWN');
            $message = (string) ($responseData['Message'] ?? '未知错误');
            $success = $providerCode === 'OK';

            $record = $this->createRecord($template, $phoneNumber, $templateParams, $operatorId, [
                'sign_name' => $signName,
                'status' => $success ? 1 : 2,
                'delivery_status' => $success ? 0 : null,
                'provider_code' => $this->limit($providerCode, 64),
                'message' => $this->limit($message, 255),
                'biz_id' => $this->nullableLimited($responseData['BizId'] ?? null, 64),
                'request_id' => $this->nullableLimited($responseData['RequestId'] ?? null, 64),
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

    public function supportsRefresh(SmsRecord $record): bool
    {
        return ! empty($record->biz_id);
    }

    public function refreshDeliveryStatus(SmsRecord $record): array
    {
        if ((int) $record->status !== 1) {
            throw new BusinessException(ResultCode::FAIL, '只有受理成功的记录才支持查询送达状态');
        }
        if (! $this->supportsRefresh($record)) {
            throw new BusinessException(ResultCode::FAIL, '当前记录缺少 BizId，无法查询发送详情');
        }

        $providerConfig = $this->config->getProviderConfig($this->getProvider());
        $responseData = $this->request([
            'Action' => 'QuerySendDetails',
            'Version' => '2017-05-25',
            'RegionId' => $providerConfig['region_id'],
            'PhoneNumber' => (string) $record->phone_number,
            'SendDate' => $this->formatSendDate($record),
            'CurrentPage' => 1,
            'PageSize' => 10,
            'BizId' => (string) $record->biz_id,
        ], $providerConfig);

        $providerCode = (string) ($responseData['Code'] ?? 'UNKNOWN');
        $providerMessage = (string) ($responseData['Message'] ?? '未知错误');
        if ($providerCode !== 'OK') {
            $this->recordRepository->updateById((int) $record->id, [
                'delivery_code' => $this->limit($providerCode, 64),
                'delivery_message' => $this->limit($providerMessage, 255),
                'delivery_checked_at' => date('Y-m-d H:i:s'),
                'delivery_data' => ['query_response' => $responseData],
            ]);

            throw new BusinessException(ResultCode::FAIL, '查询发送详情失败：' . $providerMessage);
        }

        $detail = $this->resolveDetail($responseData, $record);
        $payload = $this->buildDeliveryPayload($responseData, $detail);
        $this->recordRepository->updateById((int) $record->id, $payload);

        return [
            'record_id' => (int) $record->id,
            'delivery_status' => $payload['delivery_status'],
            'delivery_code' => $payload['delivery_code'],
            'delivery_message' => $payload['delivery_message'],
            'delivery_checked_at' => $payload['delivery_checked_at'],
        ];
    }

    private function request(array $params, array $providerConfig): array
    {
        $params += [
            'Format' => 'JSON',
            'AccessKeyId' => $providerConfig['access_key_id'],
            'SignatureMethod' => 'HMAC-SHA1',
            'SignatureVersion' => '1.0',
            'SignatureNonce' => bin2hex(random_bytes(16)),
            'Timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        ];

        unset($params['Signature']);
        $params['Signature'] = $this->signature->sign('POST', $params, $providerConfig['access_key_secret']);

        $client = $this->clientFactory->create([
            'base_uri' => 'https://' . $providerConfig['endpoint'],
            'timeout' => $providerConfig['timeout'],
            'http_errors' => false,
        ]);
        $response = $client->post('/', ['form_params' => $params]);
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : ['raw' => $body];
    }

    private function formatSendDate(SmsRecord $record): string
    {
        $source = (string) ($record->sent_at ?: $record->created_at ?: date('Y-m-d H:i:s'));
        $timestamp = strtotime($source) ?: time();

        return date('Ymd', $timestamp);
    }

    private function resolveDetail(array $responseData, SmsRecord $record): ?array
    {
        $detailList = $responseData['SmsSendDetailDTOs']['SmsSendDetailDTO'] ?? $responseData['SmsSendDetailDTOs'] ?? [];
        if (! is_array($detailList) || $detailList === []) {
            return null;
        }

        if (array_key_exists('PhoneNum', $detailList)) {
            return $detailList;
        }

        foreach ($detailList as $detail) {
            if (! is_array($detail)) {
                continue;
            }
            if (($detail['PhoneNum'] ?? null) !== $record->phone_number) {
                continue;
            }
            if (! empty($detail['TemplateCode']) && $detail['TemplateCode'] !== $record->template_code) {
                continue;
            }

            return $detail;
        }

        return is_array($detailList[0] ?? null) ? $detailList[0] : null;
    }

    private function buildDeliveryPayload(array $responseData, ?array $detail): array
    {
        $deliveryStatus = $this->mapDeliveryStatus($detail);
        $deliveryCode = $this->resolveDeliveryCode($detail, $deliveryStatus);
        $deliveryMessage = $this->resolveDeliveryMessage($detail, $deliveryStatus);

        return [
            'delivery_status' => $deliveryStatus,
            'delivery_code' => $this->limit($deliveryCode, 64),
            'delivery_message' => $this->limit($deliveryMessage, 255),
            'delivery_send_date' => $detail['SendDate'] ?? null,
            'delivery_receive_date' => $detail['ReceiveDate'] ?? null,
            'delivery_data' => [
                'query_response' => $responseData,
                'detail' => $detail,
            ],
            'delivery_checked_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function mapDeliveryStatus(?array $detail): int
    {
        if ($detail === null) {
            return 0;
        }

        $errCode = strtoupper(trim((string) ($detail['ErrCode'] ?? '')));
        if (in_array($errCode, ['DELIVRD', 'DELIVERED', 'SUCCESS', 'OK'], true)) {
            return 1;
        }
        if ($errCode !== '') {
            return 2;
        }

        return match ((int) ($detail['SendStatus'] ?? 0)) {
            2 => 1,
            3 => 2,
            default => 0,
        };
    }

    private function resolveDeliveryCode(?array $detail, int $deliveryStatus): string
    {
        if ($detail === null) {
            return 'PENDING';
        }

        $errCode = trim((string) ($detail['ErrCode'] ?? ''));
        if ($errCode !== '') {
            return $errCode;
        }

        return match ($deliveryStatus) {
            1 => 'DELIVRD',
            2 => 'FAILED',
            default => 'PENDING',
        };
    }

    private function resolveDeliveryMessage(?array $detail, int $deliveryStatus): string
    {
        if ($detail === null) {
            return '暂未返回送达明细';
        }

        $errCode = trim((string) ($detail['ErrCode'] ?? ''));
        if ($errCode !== '') {
            if (in_array(strtoupper($errCode), ['DELIVRD', 'DELIVERED', 'SUCCESS', 'OK'], true)) {
                return '已送达';
            }

            return '回执错误码：' . $errCode;
        }

        return match ($deliveryStatus) {
            1 => '已送达',
            2 => '送达失败',
            default => '待回执',
        };
    }
}
