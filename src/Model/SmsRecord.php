<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Model;

use Hyperf\DbConnection\Model\Model;

class SmsRecord extends Model
{
    protected ?string $table = 'minesms_record';

    protected array $fillable = [
        'provider',
        'phone_number',
        'template_id',
        'template_name',
        'template_code',
        'sign_name',
        'template_params',
        'status',
        'delivery_status',
        'provider_code',
        'message',
        'biz_id',
        'request_id',
        'delivery_code',
        'delivery_message',
        'delivery_send_date',
        'delivery_receive_date',
        'response_data',
        'delivery_data',
        'operator_id',
        'sent_at',
        'delivery_checked_at',
    ];

    protected array $casts = [
        'id' => 'integer',
        'template_id' => 'integer',
        'status' => 'integer',
        'delivery_status' => 'integer',
        'operator_id' => 'integer',
        'template_params' => 'json',
        'response_data' => 'json',
        'delivery_data' => 'json',
    ];
}
