import i18n from '@/core/plugins/i18n';

export function errorMessage(error: any, fallback?: string): string {
  return error?.response?.data?.message || fallback || i18n.global.t('common.errorGeneric');
}
