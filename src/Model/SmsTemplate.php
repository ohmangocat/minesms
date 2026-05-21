<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id
 * @property string $provider
 * @property string $template_name
 * @property string $template_code
 * @property string|null $sign_name
 * @property array|null $template_param_example
 * @property string|null $remark
 * @property int $status
 * @property int $sort
 */
class SmsTemplate extends Model
{
    protected ?string $table = 'minesms_template';

    protected array $fillable = [
        'provider',
        'template_name',
        'template_code',
        'sign_name',
        'template_param_example',
        'remark',
        'status',
        'sort',
        'created_by',
        'updated_by',
    ];

    protected array $casts = [
        'id' => 'integer',
        'status' => 'integer',
        'sort' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'template_param_example' => 'json',
    ];
}
