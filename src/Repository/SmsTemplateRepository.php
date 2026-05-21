<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Repository;

use App\Repository\IRepository;
use Hyperf\Database\Model\Builder;
use Plugin\Xjlldw\Minesms\Model\SmsTemplate;

/**
 * @extends IRepository<SmsTemplate>
 */
class SmsTemplateRepository extends IRepository
{
    public function __construct(protected SmsTemplate $model)
    {
    }

    public function handleSearch(Builder $query, array $params): Builder
    {
        return $query
            ->when(! empty($params['provider']), static fn (Builder $builder) => $builder->where('provider', $params['provider']))
            ->when(! empty($params['template_name']), static fn (Builder $builder) => $builder->where('template_name', 'like', '%' . $params['template_name'] . '%'))
            ->when(! empty($params['template_code']), static fn (Builder $builder) => $builder->where('template_code', 'like', '%' . $params['template_code'] . '%'))
            ->when(isset($params['status']) && $params['status'] !== '' && $params['status'] !== null, static fn (Builder $builder) => $builder->where('status', (int) $params['status']))
            ->orderBy('sort')
            ->orderByDesc('id');
    }

    public function findByTemplateCode(string $templateCode, ?int $ignoreId = null, ?string $provider = null): ?SmsTemplate
    {
        return $this->getQuery()
            ->when($provider !== null && $provider !== '', static fn (Builder $builder) => $builder->where('provider', $provider))
            ->where('template_code', $templateCode)
            ->when($ignoreId !== null, static fn (Builder $builder) => $builder->where('id', '<>', $ignoreId))
            ->first();
    }
}
