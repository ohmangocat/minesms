<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Controller;

use App\Http\Admin\Middleware\PermissionMiddleware;
use App\Http\Common\Middleware\AccessTokenMiddleware;
use App\Http\Common\Middleware\OperationMiddleware;
use App\Http\Common\Result;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\Middleware;
use Hyperf\HttpServer\Annotation\PostMapping;
use Mine\Access\Attribute\Permission;
use Plugin\Xjlldw\Minesms\Service\SmsRecordService;

#[Controller(prefix: 'admin/minesms/record')]
#[Middleware(middleware: AccessTokenMiddleware::class, priority: 100)]
#[Middleware(middleware: PermissionMiddleware::class, priority: 99)]
#[Middleware(middleware: OperationMiddleware::class, priority: 98)]
class RecordController extends AbstractController
{
    public function __construct(protected readonly SmsRecordService $service)
    {
    }

    #[GetMapping('list')]
    #[Permission(code: 'minesms:index')]
    public function list(): Result
    {
        return $this->success($this->service->page($this->getRequest()->all(), $this->getCurrentPage(), $this->getPageSize()));
    }

    #[PostMapping('{id}/refresh')]
    #[Permission(code: 'minesms:index')]
    public function refresh(int $id): Result
    {
        return $this->success($this->service->refreshById($id));
    }
}
