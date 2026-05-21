<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms\Controller;

use App\Http\Admin\Middleware\PermissionMiddleware;
use App\Http\Common\Middleware\AccessTokenMiddleware;
use App\Http\Common\Middleware\OperationMiddleware;
use App\Http\Common\Result;
use App\Http\CurrentUser;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\Middleware;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Mine\Access\Attribute\Permission;
use Plugin\Xjlldw\Minesms\Request\SendTestSmsRequest;
use Plugin\Xjlldw\Minesms\Request\SmsTemplateRequest;
use Plugin\Xjlldw\Minesms\Service\SmsTemplateService;

#[Controller(prefix: 'admin/minesms/template')]
#[Middleware(middleware: AccessTokenMiddleware::class, priority: 100)]
#[Middleware(middleware: PermissionMiddleware::class, priority: 99)]
#[Middleware(middleware: OperationMiddleware::class, priority: 98)]
class TemplateController extends AbstractController
{
    public function __construct(
        protected readonly SmsTemplateService $service,
        protected readonly CurrentUser $currentUser,
    ) {
    }

    #[GetMapping('list')]
    #[Permission(code: 'minesms:index')]
    public function list(): Result
    {
        return $this->success($this->service->page($this->getRequest()->all(), $this->getCurrentPage(), $this->getPageSize()));
    }

    #[PostMapping('')]
    #[Permission(code: 'minesms:template:save')]
    public function store(SmsTemplateRequest $request): Result
    {
        $payload = $request->validated();
        $payload['created_by'] = $this->currentUser->id();
        $payload['updated_by'] = $this->currentUser->id();
        return $this->success($this->service->create($payload));
    }

    #[PutMapping('{id}')]
    #[Permission(code: 'minesms:template:update')]
    public function update(int $id, SmsTemplateRequest $request): Result
    {
        $payload = $request->validated();
        $payload['updated_by'] = $this->currentUser->id();
        return $this->success($this->service->updateById($id, $payload));
    }

    #[DeleteMapping('')]
    #[Permission(code: 'minesms:template:delete')]
    public function delete(): Result
    {
        $payload = $this->getRequestData();
        $this->service->deleteById($payload['ids'] ?? $payload);
        return $this->success();
    }

    #[PostMapping('{id}/send-test')]
    #[Permission(code: 'minesms:template:send')]
    public function sendTest(int $id, SendTestSmsRequest $request): Result
    {
        $payload = $request->validated();
        return $this->success(
            $this->service->sendTest(
                $id,
                (string) $payload['phone_number'],
                $payload['template_params'] ?? [],
                $this->currentUser->id()
            )
        );
    }
}
