const http = useHttp()

export interface ProviderOption {
  value: string
  label: string
}

export interface ProviderSummary {
  label: string
  enabled: boolean
  ready: boolean
  missing_items: string[]
  sign_name: string
  endpoint: string
  region: string
  masked_keys: Record<string, string | boolean>
}

export interface SmsConfigSummary {
  namespace: string
  enabled: boolean
  default_provider: string
  ready: boolean
  endpoint: string
  region_id: string
  sign_name: string
  access_key_id_masked: string
  access_key_secret_configured: boolean
  default_sign_name_configured: boolean
  missing_items: string[]
  provider_options: ProviderOption[]
  providers: Record<string, ProviderSummary>
  ready_provider_count: number
  ready_providers: string[]
}

export interface SmsTemplateRow {
  id?: number
  provider: string
  template_name: string
  template_code: string
  sign_name?: string | null
  template_param_example?: Record<string, any> | null
  remark?: string | null
  status: number
  sort: number
  updated_at?: string
}

export interface SmsRecordRow {
  id: number
  provider: string
  phone_number: string
  template_name?: string | null
  template_code: string
  sign_name: string
  template_params?: Record<string, any> | null
  status: number
  delivery_status?: number | null
  provider_code?: string | null
  message?: string | null
  biz_id?: string | null
  request_id?: string | null
  delivery_code?: string | null
  delivery_message?: string | null
  delivery_send_date?: string | null
  delivery_receive_date?: string | null
  delivery_checked_at?: string | null
  created_at?: string
}

export function getSmsConfigSummary() {
  return http.get('/admin/minesms/config/summary')
}

export function getSmsTemplateList(params: Record<string, any>) {
  return http.get('/admin/minesms/template/list', { params })
}

export function createSmsTemplate(data: Partial<SmsTemplateRow>) {
  return http.post('/admin/minesms/template', data)
}

export function updateSmsTemplate(id: number, data: Partial<SmsTemplateRow>) {
  return http.put(`/admin/minesms/template/${id}`, data)
}

export function deleteSmsTemplate(ids: number[]) {
  return http.delete('/admin/minesms/template', { data: { ids } })
}

export function sendTestSms(id: number, data: { phone_number: string, template_params?: Record<string, any> }) {
  return http.post(`/admin/minesms/template/${id}/send-test`, data)
}

export function getSmsRecordList(params: Record<string, any>) {
  return http.get('/admin/minesms/record/list', { params })
}

export function refreshSmsRecordDelivery(id: number) {
  return http.post(`/admin/minesms/record/${id}/refresh`)
}
