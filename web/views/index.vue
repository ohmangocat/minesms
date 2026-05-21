<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import { ElMessageBox } from 'element-plus'
import { useMessage } from '@/hooks/useMessage.ts'
import type { SmsConfigSummary, SmsRecordRow, SmsTemplateRow } from '../api/minesms'
import {
  createSmsTemplate,
  deleteSmsTemplate,
  getSmsConfigSummary,
  getSmsRecordList,
  getSmsTemplateList,
  refreshSmsRecordDelivery,
  sendTestSms,
  updateSmsTemplate,
} from '../api/minesms'

defineOptions({ name: 'minesms:index' })

const message = useMessage()
const activeTab = ref('templates')
const configLoading = ref(false)
const templateLoading = ref(false)
const recordLoading = ref(false)
const templateDialogVisible = ref(false)
const sendDialogVisible = ref(false)
const templateSubmitting = ref(false)
const sendSubmitting = ref(false)
const recordRefreshingId = ref<number | null>(null)
const templateFormRef = ref<FormInstance>()
const sendFormRef = ref<FormInstance>()
const editingTemplateId = ref<number | null>(null)
const configSummary = ref<SmsConfigSummary | null>(null)
const templateRows = ref<SmsTemplateRow[]>([])
const recordRows = ref<SmsRecordRow[]>([])

const templateQuery = reactive({
  provider: '',
  template_name: '',
  template_code: '',
  status: '',
  page: 1,
  page_size: 10,
})
const templatePagination = reactive({ total: 0 })
const recordQuery = reactive({
  provider: '',
  phone_number: '',
  template_code: '',
  status: '',
  page: 1,
  page_size: 10,
})
const recordPagination = reactive({ total: 0 })

const templateForm = reactive({
  provider: 'aliyun',
  template_name: '',
  template_code: '',
  sign_name: '',
  status: 1,
  sort: 0,
  remark: '',
  template_param_example_text: '{\n  "code": "123456"\n}',
})
const sendForm = reactive({
  id: 0,
  template_name: '',
  phone_number: '',
  template_params_text: '{\n  "code": "123456"\n}',
})

const templateRules: FormRules = {
  provider: [{ required: true, message: '请选择短信厂商', trigger: 'change' }],
  template_name: [{ required: true, message: '请输入模板名称', trigger: 'blur' }],
  template_code: [{ required: true, message: '请输入模板编码', trigger: 'blur' }],
}
const sendRules: FormRules = {
  phone_number: [{ required: true, message: '请输入手机号', trigger: 'blur' }],
}

function parseJsonText(text: string, fieldName: string) {
  const source = text.trim()
  if (!source) {
    return null
  }

  try {
    return JSON.parse(source)
  }
  catch {
    throw new Error(`${fieldName}不是合法 JSON`)
  }
}

function prettyJson(value: Record<string, any> | null | undefined) {
  return value ? JSON.stringify(value, null, 2) : '{\n  "code": "123456"\n}'
}

function resetTemplateForm() {
  editingTemplateId.value = null
  Object.assign(templateForm, {
    provider: configSummary.value?.default_provider || 'aliyun',
    template_name: '',
    template_code: '',
    sign_name: '',
    status: 1,
    sort: 0,
    remark: '',
    template_param_example_text: '{\n  "code": "123456"\n}',
  })
}

function openCreateTemplate() {
  resetTemplateForm()
  templateDialogVisible.value = true
  nextTick(() => templateFormRef.value?.clearValidate())
}

function openEditTemplate(row: SmsTemplateRow) {
  editingTemplateId.value = row.id ?? null
  Object.assign(templateForm, {
    provider: row.provider || configSummary.value?.default_provider || 'aliyun',
    template_name: row.template_name,
    template_code: row.template_code,
    sign_name: row.sign_name ?? '',
    status: row.status,
    sort: row.sort,
    remark: row.remark ?? '',
    template_param_example_text: prettyJson(row.template_param_example),
  })
  templateDialogVisible.value = true
  nextTick(() => templateFormRef.value?.clearValidate())
}

function openSendDialog(row: SmsTemplateRow) {
  sendForm.id = row.id ?? 0
  sendForm.template_name = row.template_name
  sendForm.phone_number = ''
  sendForm.template_params_text = prettyJson(row.template_param_example)
  sendDialogVisible.value = true
  nextTick(() => sendFormRef.value?.clearValidate())
}

async function fetchConfigSummary() {
  configLoading.value = true
  try {
    const { data } = await getSmsConfigSummary()
    configSummary.value = data as SmsConfigSummary
  }
  finally {
    configLoading.value = false
  }
}

async function fetchTemplateList() {
  templateLoading.value = true
  try {
    const { data } = await getSmsTemplateList(templateQuery)
    templateRows.value = data.list ?? []
    templatePagination.total = data.total ?? 0
  }
  finally {
    templateLoading.value = false
  }
}

async function fetchRecordList() {
  recordLoading.value = true
  try {
    const { data } = await getSmsRecordList(recordQuery)
    recordRows.value = data.list ?? []
    recordPagination.total = data.total ?? 0
  }
  finally {
    recordLoading.value = false
  }
}

async function submitTemplate() {
  await templateFormRef.value?.validate()
  templateSubmitting.value = true
  try {
    const payload = {
      template_name: templateForm.template_name,
      template_code: templateForm.template_code,
      provider: templateForm.provider,
      sign_name: templateForm.sign_name || null,
      status: templateForm.status,
      sort: templateForm.sort,
      remark: templateForm.remark || null,
      template_param_example: parseJsonText(templateForm.template_param_example_text, '参数示例'),
    }

    if (editingTemplateId.value) {
      await updateSmsTemplate(editingTemplateId.value, payload)
      message.success('模板已更新')
    }
    else {
      await createSmsTemplate(payload)
      message.success('模板已创建')
    }

    templateDialogVisible.value = false
    await fetchTemplateList()
  }
  catch (error: any) {
    message.error(error?.message ?? '保存失败')
  }
  finally {
    templateSubmitting.value = false
  }
}

async function handleDeleteTemplate(row: SmsTemplateRow) {
  if (!row.id) {
    return
  }

  await ElMessageBox.confirm(`确认删除模板“${row.template_name}”吗？`, '删除确认', { type: 'warning' })
  await deleteSmsTemplate([row.id])
  message.success('模板已删除')
  await fetchTemplateList()
}

async function submitSendTest() {
  await sendFormRef.value?.validate()
  if (!sendForm.id) {
    return
  }

  sendSubmitting.value = true
  try {
    await sendTestSms(sendForm.id, {
      phone_number: sendForm.phone_number,
      template_params: parseJsonText(sendForm.template_params_text, '测试参数') || {},
    })
    message.success('测试短信已发起')
    sendDialogVisible.value = false
    await fetchRecordList()
  }
  catch (error: any) {
    message.error(error?.message ?? '发送失败')
  }
  finally {
    sendSubmitting.value = false
  }
}

function getAcceptStatusTagType(status: number) {
  return status === 1 ? 'success' : 'danger'
}

function getProviderLabel(provider?: string | null) {
  if (!provider) {
    return '-'
  }

  return configSummary.value?.providers?.[provider]?.label
    || configSummary.value?.provider_options?.find(item => item.value === provider)?.label
    || provider
}

function getDeliveryStatusTagType(status?: number | null) {
  switch (status) {
    case 1:
      return 'success'
    case 2:
      return 'danger'
    default:
      return 'warning'
  }
}

function getDeliveryStatusText(status?: number | null) {
  switch (status) {
    case 1:
      return '已送达'
    case 2:
      return '送达失败'
    default:
      return '待回执'
  }
}

function canRefreshRecord(row: SmsRecordRow) {
  return row.status === 1 && row.provider === 'aliyun' && !!row.biz_id
}

function formatMissingItem(item: string) {
  switch (item) {
    case 'enabled':
      return '短信功能开关未启用'
    case 'aliyun_enabled':
      return '阿里云通道未启用'
    case 'aliyun_access_key_id':
      return '未配置阿里云 AccessKey ID'
    case 'aliyun_access_key_secret':
      return '未配置阿里云 AccessKey Secret'
    case 'tencent_enabled':
      return '腾讯云通道未启用'
    case 'tencent_secret_id':
      return '未配置腾讯云 SecretId'
    case 'tencent_secret_key':
      return '未配置腾讯云 SecretKey'
    case 'tencent_sdk_app_id':
      return '未配置腾讯云 SDK AppId'
    case 'qiniu_enabled':
      return '七牛云通道未启用'
    case 'qiniu_access_key':
      return '未配置七牛云 AccessKey'
    case 'qiniu_secret_key':
      return '未配置七牛云 SecretKey'
    case 'huawei_enabled':
      return '华为云通道未启用'
    case 'huawei_app_key':
      return '未配置华为云 AppKey'
    case 'huawei_app_secret':
      return '未配置华为云 AppSecret'
    case 'huawei_sender':
      return '未配置华为云发送通道号'
    default:
      return item
  }
}

async function handleRefreshRecord(row: SmsRecordRow) {
  if (!row.id) {
    return
  }

  recordRefreshingId.value = row.id
  try {
    await refreshSmsRecordDelivery(row.id)
    message.success('送达状态已刷新')
    await fetchRecordList()
  }
  catch (error: any) {
    message.error(error?.message ?? '刷新送达状态失败')
  }
  finally {
    recordRefreshingId.value = null
  }
}

onMounted(async () => {
  await Promise.all([fetchConfigSummary(), fetchTemplateList(), fetchRecordList()])
})
</script>

<template>
  <div class="mine-card h-full">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
      <div>
        <div class="text-lg font-medium">云短信</div>
        <div class="mt-1 text-sm text-[var(--el-text-color-secondary)]">
          当前页面统一管理多厂商短信模板、测试发送和发送记录；发送凭据统一从配置中心命名空间 `plugin.minesms` 读取。
        </div>
      </div>
      <div class="flex flex-wrap gap-2">
        <el-button :loading="configLoading" @click="fetchConfigSummary">
          刷新配置摘要
        </el-button>
        <el-button v-auth="['minesms:template:save']" type="primary" @click="openCreateTemplate">
          新增模板
        </el-button>
      </div>
    </div>

    <el-row :gutter="16" class="mb-4">
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">功能状态</div>
          <div class="mt-2 text-base font-medium">{{ configSummary?.enabled ? '已启用' : '已关闭' }}</div>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">默认厂商</div>
          <div class="mt-2 text-base font-medium">{{ getProviderLabel(configSummary?.default_provider) }}</div>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">就绪通道</div>
          <div class="mt-2 text-base font-medium">{{ configSummary?.ready_provider_count ?? 0 }} / {{ configSummary?.provider_options?.length ?? 0 }}</div>
        </div>
      </el-col>
      <el-col :span="6">
        <div class="rounded bg-[var(--el-fill-color-light)] p-4">
          <div class="text-xs text-[var(--el-text-color-secondary)]">默认通道配置</div>
          <div class="mt-2 text-sm font-medium">{{ configSummary?.region_id || '-' }} / {{ configSummary?.endpoint || '-' }}</div>
        </div>
      </el-col>
    </el-row>

    <el-alert
      title="首次使用前，请先在配置中心为目标厂商补齐密钥和默认签名；模板自定义签名为空时，会自动回退到对应厂商的默认签名。"
      type="info"
      :closable="false"
      class="mb-4"
    />
    <el-alert
      v-if="configSummary && !configSummary.ready"
      :title="`当前仍缺少：${configSummary.missing_items.map(formatMissingItem).join('、')}`"
      type="warning"
      :closable="false"
      class="mb-4"
    />
    <el-alert
      v-else-if="configSummary && !configSummary.default_sign_name_configured"
      title="当前默认厂商未配置默认签名；只有模板自己填写了签名时，测试发送才会成功。"
      type="warning"
      :closable="false"
      class="mb-4"
    />

    <el-tabs v-model="activeTab">
      <el-tab-pane label="短信模板" name="templates">
        <div class="mb-4 flex flex-wrap gap-2">
          <el-select v-model="templateQuery.provider" clearable placeholder="厂商" style="width: 160px">
            <el-option v-for="item in configSummary?.provider_options || []" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
          <el-input v-model="templateQuery.template_name" clearable placeholder="模板名称" style="width: 220px" />
          <el-input v-model="templateQuery.template_code" clearable placeholder="模板编码" style="width: 220px" />
          <el-select v-model="templateQuery.status" clearable placeholder="状态" style="width: 140px">
            <el-option label="启用" :value="1" />
            <el-option label="停用" :value="2" />
          </el-select>
          <el-button type="primary" @click="templateQuery.page = 1; fetchTemplateList()">查询</el-button>
          <el-button
            @click="templateQuery.provider = ''; templateQuery.template_name = ''; templateQuery.template_code = ''; templateQuery.status = ''; templateQuery.page = 1; fetchTemplateList()"
          >
            重置
          </el-button>
        </div>

        <el-table v-loading="templateLoading" :data="templateRows" border>
          <el-table-column label="厂商" width="120">
            <template #default="scope">
              {{ getProviderLabel(scope.row.provider) }}
            </template>
          </el-table-column>
          <el-table-column prop="template_name" label="模板名称" min-width="160" />
          <el-table-column prop="template_code" label="模板编码" min-width="180" />
          <el-table-column prop="sign_name" label="模板签名" min-width="140">
            <template #default="scope">
              {{ scope.row.sign_name || '使用配置中心默认签名' }}
            </template>
          </el-table-column>
          <el-table-column label="参数示例" min-width="220" show-overflow-tooltip>
            <template #default="scope">
              {{ scope.row.template_param_example ? JSON.stringify(scope.row.template_param_example) : '-' }}
            </template>
          </el-table-column>
          <el-table-column label="状态" width="110">
            <template #default="scope">
              <el-tag :type="getAcceptStatusTagType(scope.row.status)">
                {{ scope.row.status === 1 ? '启用' : '停用' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="updated_at" label="最近更新" width="180" />
          <el-table-column label="操作" fixed="right" width="220">
            <template #default="scope">
              <div class="flex items-center gap-2">
                <el-button v-auth="['minesms:template:update']" type="primary" link @click="openEditTemplate(scope.row)">编辑</el-button>
                <el-button v-auth="['minesms:template:send']" type="success" link @click="openSendDialog(scope.row)">测试发送</el-button>
                <el-button v-auth="['minesms:template:delete']" type="danger" link @click="handleDeleteTemplate(scope.row)">删除</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>

        <div class="mt-4 flex justify-end">
          <el-pagination
            v-model:current-page="templateQuery.page"
            v-model:page-size="templateQuery.page_size"
            background
            layout="total, sizes, prev, pager, next, jumper"
            :page-sizes="[10, 20, 50]"
            :total="templatePagination.total"
            @current-change="fetchTemplateList"
            @size-change="() => { templateQuery.page = 1; fetchTemplateList() }"
          />
        </div>
      </el-tab-pane>

      <el-tab-pane label="发送记录" name="records">
        <el-alert
          title="受理成功仅代表短信厂商已接受发送请求；短信是否真正到达手机，请以“送达状态”和回执明细为准。"
          type="info"
          :closable="false"
          class="mb-4"
        />
        <div class="mb-4 flex flex-wrap gap-2">
          <el-select v-model="recordQuery.provider" clearable placeholder="厂商" style="width: 160px">
            <el-option v-for="item in configSummary?.provider_options || []" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
          <el-input v-model="recordQuery.phone_number" clearable placeholder="手机号" style="width: 220px" />
          <el-input v-model="recordQuery.template_code" clearable placeholder="模板编码" style="width: 220px" />
          <el-select v-model="recordQuery.status" clearable placeholder="状态" style="width: 140px">
            <el-option label="成功" :value="1" />
            <el-option label="失败" :value="2" />
          </el-select>
          <el-button type="primary" @click="recordQuery.page = 1; fetchRecordList()">查询</el-button>
          <el-button
            @click="recordQuery.provider = ''; recordQuery.phone_number = ''; recordQuery.template_code = ''; recordQuery.status = ''; recordQuery.page = 1; fetchRecordList()"
          >
            重置
          </el-button>
          <el-button :loading="recordLoading" @click="fetchRecordList()">
            刷新记录
          </el-button>
        </div>

        <el-table v-loading="recordLoading" :data="recordRows" border>
          <el-table-column label="厂商" width="120">
            <template #default="scope">
              {{ getProviderLabel(scope.row.provider) }}
            </template>
          </el-table-column>
          <el-table-column prop="phone_number" label="手机号" width="140" />
          <el-table-column prop="template_name" label="模板名称" min-width="160" />
          <el-table-column prop="template_code" label="模板编码" min-width="160" />
          <el-table-column prop="sign_name" label="签名" min-width="140" />
          <el-table-column label="参数" min-width="220" show-overflow-tooltip>
            <template #default="scope">
              {{ scope.row.template_params ? JSON.stringify(scope.row.template_params) : '-' }}
            </template>
          </el-table-column>
          <el-table-column label="受理状态" width="120">
            <template #default="scope">
              <el-tag :type="getAcceptStatusTagType(scope.row.status)">
                {{ scope.row.status === 1 ? '受理成功' : '受理失败' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="送达状态" width="120">
            <template #default="scope">
              <el-tag :type="getDeliveryStatusTagType(scope.row.delivery_status)">
                {{ getDeliveryStatusText(scope.row.delivery_status) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="provider_code" label="受理码" width="120" />
          <el-table-column prop="message" label="受理消息" min-width="160" show-overflow-tooltip />
          <el-table-column prop="delivery_code" label="回执码" width="120" />
          <el-table-column prop="delivery_message" label="回执说明" min-width="180" show-overflow-tooltip />
          <el-table-column label="回执时间" min-width="180">
            <template #default="scope">
              {{ scope.row.delivery_receive_date || scope.row.delivery_checked_at || '-' }}
            </template>
          </el-table-column>
          <el-table-column prop="created_at" label="发送时间" width="180" />
          <el-table-column label="操作" fixed="right" width="120">
            <template #default="scope">
              <el-button
                type="primary"
                link
                :disabled="!canRefreshRecord(scope.row)"
                :loading="recordRefreshingId === scope.row.id"
                @click="handleRefreshRecord(scope.row)"
              >
                刷新状态
              </el-button>
            </template>
          </el-table-column>
        </el-table>

        <div class="mt-4 flex justify-end">
          <el-pagination
            v-model:current-page="recordQuery.page"
            v-model:page-size="recordQuery.page_size"
            background
            layout="total, sizes, prev, pager, next, jumper"
            :page-sizes="[10, 20, 50]"
            :total="recordPagination.total"
            @current-change="fetchRecordList"
            @size-change="() => { recordQuery.page = 1; fetchRecordList() }"
          />
        </div>
      </el-tab-pane>
    </el-tabs>

    <el-dialog v-model="templateDialogVisible" :title="editingTemplateId ? '编辑模板' : '新增模板'" width="760px" destroy-on-close>
      <el-form ref="templateFormRef" :model="templateForm" :rules="templateRules" label-width="110px">
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="短信厂商" prop="provider">
              <el-select v-model="templateForm.provider" placeholder="请选择短信厂商">
                <el-option v-for="item in configSummary?.provider_options || []" :key="item.value" :label="item.label" :value="item.value" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="模板名称" prop="template_name">
              <el-input v-model="templateForm.template_name" placeholder="用于后台展示" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="模板编码" prop="template_code">
              <el-input v-model="templateForm.template_code" placeholder="请输入对应厂商的模板编码" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="模板签名">
              <el-input v-model="templateForm.sign_name" placeholder="留空则使用配置中心默认签名" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="状态">
              <el-radio-group v-model="templateForm.status">
                <el-radio :value="1">启用</el-radio>
                <el-radio :value="2">停用</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number v-model="templateForm.sort" :min="0" :max="9999" />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="参数示例">
              <el-input
                v-model="templateForm.template_param_example_text"
                type="textarea"
                :rows="6"
                placeholder="请输入 JSON，例如 { &quot;code&quot;: &quot;123456&quot; }"
              />
            </el-form-item>
          </el-col>
          <el-col :span="24">
            <el-form-item label="备注">
              <el-input v-model="templateForm.remark" type="textarea" :rows="3" placeholder="可填写模板用途、变量说明等" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="templateDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="templateSubmitting" @click="submitTemplate">保存</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="sendDialogVisible" title="测试发送" width="680px" destroy-on-close>
      <el-form ref="sendFormRef" :model="sendForm" :rules="sendRules" label-width="100px">
        <el-form-item label="模板名称">
          <span>{{ sendForm.template_name }}</span>
        </el-form-item>
        <el-form-item label="手机号" prop="phone_number">
          <el-input v-model="sendForm.phone_number" placeholder="请输入手机号，国际号码可带 + 前缀" />
        </el-form-item>
        <el-form-item label="测试参数">
          <el-input v-model="sendForm.template_params_text" type="textarea" :rows="6" placeholder="请输入 JSON 参数" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="sendDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="sendSubmitting" @click="submitSendTest">发送</el-button>
      </template>
    </el-dialog>
  </div>
</template>
