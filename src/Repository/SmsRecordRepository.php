<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Repository;

use App\Repository\IRepository;
use Hyperf\Database\Model\Builder;
use Plugin\Xjlldw\Minesms\Model\SmsRecord;

/**
 * @extends IRepository<SmsRecord>
 */
class SmsRecordRepository extends IRepository
{
    public function __construct(protected SmsRecord $model)
    {
    }

    public function handleSearch(Builder $query, array $params): Builder
    {
        return $query
            ->when(! empty($params['provider']), static fn (Builder $builder) => $builder->where('provider', $params['provider']))
            ->when(! empty($params['phone_number']), static fn (Builder $builder) => $builder->where('phone_number', 'like', '%' . $params['phone_number'] . '%'))
            ->when(! empty($params['template_code']), static fn (Builder $builder) => $builder->where('template_code', 'like', '%' . $params['template_code'] . '%'))
            ->when(isset($params['status']) && $params['status'] !== '' && $params['status'] !== null, static fn (Builder $builder) => $builder->where('status', (int) $params['status']))
            ->orderByDesc('id');
    }
}
