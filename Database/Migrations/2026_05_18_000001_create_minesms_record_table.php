<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('minesms_record', static function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('provider', 32)->default('aliyun')->comment('短信厂商');
            $table->string('phone_number', 32)->comment('手机号');
            $table->unsignedBigInteger('template_id')->nullable()->comment('模板 ID');
            $table->string('template_name', 100)->nullable()->comment('模板名称快照');
            $table->string('template_code', 128)->comment('模板编码快照');
            $table->string('sign_name', 100)->nullable()->comment('签名快照');
            $table->json('template_params')->nullable()->comment('模板参数');
            $table->unsignedTinyInteger('status')->default(2)->comment('发送状态 1成功 2失败');
            $table->unsignedTinyInteger('delivery_status')->nullable()->comment('送达状态 0待回执 1送达成功 2送达失败');
            $table->string('provider_code', 64)->nullable()->comment('服务商响应码');
            $table->string('message', 255)->nullable()->comment('响应消息');
            $table->string('biz_id', 64)->nullable()->comment('厂商业务流水号');
            $table->string('request_id', 64)->nullable()->comment('请求 ID');
            $table->string('delivery_code', 64)->nullable()->comment('回执状态码');
            $table->string('delivery_message', 255)->nullable()->comment('回执说明');
            $table->string('delivery_send_date', 32)->nullable()->comment('服务商记录的发送时间');
            $table->string('delivery_receive_date', 32)->nullable()->comment('服务商记录的回执时间');
            $table->json('response_data')->nullable()->comment('原始响应');
            $table->json('delivery_data')->nullable()->comment('送达详情原始响应');
            $table->unsignedBigInteger('operator_id')->default(0)->comment('操作人');
            $table->dateTime('sent_at')->nullable()->comment('发送时间');
            $table->dateTime('delivery_checked_at')->nullable()->comment('最近一次查询回执时间');
            $table->datetimes();

            $table->index(['template_id'], 'idx_minesms_record_template_id');
            $table->index(['status', 'created_at'], 'idx_minesms_record_status_created_at');
            $table->index(['delivery_status', 'created_at'], 'idx_minesms_record_delivery_created_at');
            $table->index(['phone_number', 'created_at'], 'idx_minesms_record_phone_created_at');
            $table->index(['provider', 'created_at'], 'idx_minesms_record_provider_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minesms_record');
    }
};
