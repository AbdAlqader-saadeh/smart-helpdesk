import { t } from './i18n';

export const CATEGORIES = ['billing', 'account', 'technical', 'security', 'feature_request', 'general'];

/** Old free-text values that the migration could not map are shown as they are. */
export function translateCategory(value) {
    return CATEGORIES.includes(value) ? t(`category_${value}`) : value;
}
