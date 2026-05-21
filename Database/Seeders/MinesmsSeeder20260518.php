<?php

declare(strict_types=1);

use Hyperf\Context\ApplicationContext;
use Hyperf\Database\Seeders\Seeder;
use Plugin\Xjlldw\Minesms\InstallScript;

class MinesmsSeeder20260518 extends Seeder
{
    public function run(): void
    {
        ApplicationContext::getContainer()->get(InstallScript::class)->syncSettingCenterConfigs();
    }
}
