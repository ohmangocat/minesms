<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Request;

use App\Http\Common\Request\Traits\NoAuthorizeTrait;
use Hyperf\Validation\Request\FormRequest;

class SendTestSmsRequest extends FormRequest
{
    use NoAuthorizeTrait;

    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'max:32', 'regex:/^\+?\d{6,20}$/'],
            'template_params' => ['nullable', 'array'],
        ];
    }

    public function attributes(): array
    {
        return [
            'phone_number' => '手机号',
            'template_params' => '模板参数',
        ];
    }
}
