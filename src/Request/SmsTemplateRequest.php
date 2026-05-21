<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Request;

use App\Http\Common\Request\Traits\NoAuthorizeTrait;
use Hyperf\Validation\Request\FormRequest;
use Plugin\Xjlldw\Minesms\Support\SmsProvider;

class SmsTemplateRequest extends FormRequest
{
    use NoAuthorizeTrait;

    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', 'in:' . implode(',', SmsProvider::values())],
            'template_name' => ['required', 'string', 'max:100'],
            'template_code' => ['required', 'string', 'max:128'],
            'sign_name' => ['nullable', 'string', 'max:100'],
            'template_param_example' => ['nullable', 'array'],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'integer', 'in:1,2'],
            'sort' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'provider' => '短信厂商',
            'template_name' => '模板名称',
            'template_code' => '模板编码',
            'sign_name' => '签名',
            'template_param_example' => '参数示例',
            'remark' => '备注',
            'status' => '状态',
            'sort' => '排序',
        ];
    }
}
