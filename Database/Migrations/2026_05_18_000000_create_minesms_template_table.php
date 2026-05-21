<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('minesms_template', static function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('provider', 32)->default('aliyun')->comment('短信厂商');
            $table->string('template_name', 100)->comment('模板名称');
            $table->string('template_code', 128)->comment('厂商模板编码');
            $table->string('sign_name', 100)->nullable()->comment('模板专属签名，为空则使用厂商默认签名');
            $table->json('template_param_example')->nullable()->comment('模板参数示例');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 2停用');
            $table->integer('sort')->default(0)->comment('排序');
            $table->unsignedBigInteger('created_by')->default(0)->comment('创建人');
            $table->unsignedBigInteger('updated_by')->default(0)->comment('更新人');
            $table->datetimes();

            $table->unique(['provider', 'template_code'], 'uniq_minesms_template_provider_code');
            $table->index(['provider', 'status', 'sort'], 'idx_minesms_template_provider_status_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minesms_template');
    }
};
