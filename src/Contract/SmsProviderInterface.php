<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Contract;

use Plugin\Xjlldw\Minesms\Model\SmsRecord;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;

interface SmsProviderInterface
{
    public function getProvider(): string;

    public function send(SmsTemplate $template, string $phoneNumber, array $templateParams = [], int $operatorId = 0): array;

    public function supportsRefresh(SmsRecord $record): bool;

    public function refreshDeliveryStatus(SmsRecord $record): array;
}
