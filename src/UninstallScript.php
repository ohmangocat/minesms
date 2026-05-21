<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minesms;

use App\Model\Permission\Menu;
use Hyperf\DbConnection\Db;

class UninstallScript
{
    public function __invoke(): void
    {
        Db::transaction(function () {
            Menu::query()->whereIn('name', [
                'minesms',
                'minesms:index',
                'minesms:template:save',
                'minesms:template:update',
                'minesms:template:delete',
                'minesms:template:send',
            ])->delete();
        });

        echo 'minesms uninstall finished, templates and records kept';
    }
}
