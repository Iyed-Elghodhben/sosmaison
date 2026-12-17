import { useI18n } from 'vue-i18n';

// Category names are seeded in French on the backend; a slug-keyed
// translation takes priority so the label follows the app's language,
// falling back to whatever the API sent for any category we don't know.
export function useCategoryName() {
  const { t, te } = useI18n();

  function categoryName(slug?: string | null, fallback?: string | null) {
    const key = `categories.${slug}`;
    return slug && te(key) ? t(key) : fallback;
  }

  return { categoryName };
}
