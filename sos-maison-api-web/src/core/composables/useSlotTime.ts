import { useI18n } from 'vue-i18n';

/** "Aujourd'hui 14:00 – 17:00", "Demain ...", or the weekday and date. */
export function useSlotTime() {
  const { t, locale } = useI18n();

  function dayLabel(date: Date): string {
    const midnight = (d: Date) => new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    const days = Math.round((midnight(date) - midnight(new Date())) / 86_400_000);
    if (days === 0) return t('slots.today');
    if (days === 1) return t('slots.tomorrow');
    return date.toLocaleDateString(locale.value, { weekday: 'short', day: 'numeric', month: 'short' });
  }

  function slotTime(slot: { starts_at: string; ends_at: string }): string {
    const time = (iso: string) => new Date(iso).toLocaleTimeString(locale.value, { hour: '2-digit', minute: '2-digit' });
    return `${dayLabel(new Date(slot.starts_at))} ${time(slot.starts_at)} – ${time(slot.ends_at)}`;
  }

  return { slotTime };
}
