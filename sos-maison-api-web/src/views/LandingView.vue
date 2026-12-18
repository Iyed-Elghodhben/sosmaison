<template>
  <ion-page>
    <PublicNavBar />
    <ion-content class="landing-content" :fullscreen="true">
      <section class="band band--hero">
        <div class="landing-wrap hero">
          <div class="hero-glow" />
          <div class="brand-mark"><ion-icon :icon="hammerOutline" /></div>
          <h1>{{ t('landing.heroHeadline') }}</h1>
          <p class="hero-sub">{{ t('landing.heroSubheadline') }}</p>

          <form class="search-bar" @submit.prevent="submitSearch">
            <ion-icon :icon="searchOutline" />
            <input v-model="searchText" type="text" :placeholder="t('landing.searchPlaceholder')" />
            <button type="submit">{{ t('landing.searchButton') }}</button>
          </form>

          <p class="hero-artisan-line">
            {{ t('landing.heroArtisanLine') }}<router-link to="/register?role=artisan">{{ t('landing.heroArtisanLink') }}</router-link>
          </p>
        </div>
      </section>

      <section class="band">
        <div class="landing-wrap section">
          <h2 class="section-title">{{ t('landing.howItWorksTitle') }}</h2>
          <div class="steps-grid">
            <div v-for="(step, i) in steps" :key="step.title" class="step-card">
              <div class="step-number">{{ i + 1 }}</div>
              <ion-icon :icon="step.icon" />
              <h3>{{ step.title }}</h3>
              <p>{{ step.text }}</p>
            </div>
          </div>
        </div>
      </section>

      <section class="band band--tint">
        <div class="landing-wrap section">
          <h2 class="section-title">{{ t('landing.categoriesTitle') }}</h2>
          <p class="section-subtitle">{{ t('landing.categoriesSubtitle') }}</p>
          <div class="categories-grid">
            <router-link
              v-for="cat in categories"
              :key="cat.slug"
              to="/register?role=particulier"
              class="category-tile"
            >
              <CategoryIcon :slug="cat.slug" :icon="cat.icon" :label="t(`landing.categories.${cat.slug}`)" show-label />
            </router-link>
          </div>
        </div>
      </section>

      <section class="band">
        <div class="landing-wrap section">
          <h2 class="section-title">{{ t('landing.trustTitle') }}</h2>
          <div class="trust-grid">
            <div v-for="trust in trustItems" :key="trust.title" class="trust-card">
              <ion-icon :icon="trust.icon" />
              <h3>{{ trust.title }}</h3>
              <p>{{ trust.text }}</p>
            </div>
          </div>
        </div>
      </section>

      <section class="cta-band">
        <div class="cta-card">
          <h3>{{ t('landing.ctaParticulierTitle') }}</h3>
          <p>{{ t('landing.ctaParticulierText') }}</p>
          <router-link to="/register?role=particulier" class="cta-button">
            {{ t('landing.ctaParticulierButton') }}
          </router-link>
        </div>
        <div class="cta-card cta-card--artisan">
          <h3>{{ t('landing.ctaArtisanTitle') }}</h3>
          <p>{{ t('landing.ctaArtisanText') }}</p>
          <router-link to="/register?role=artisan" class="cta-button cta-button--artisan">
            {{ t('landing.ctaArtisanButton') }}
          </router-link>
        </div>
      </section>

      <footer class="band band--footer">
        <div class="landing-wrap landing-footer">
          <LanguageSwitcher />
          <p class="footer-copy">© {{ year }} SOSMaison — {{ t('landing.footerRights') }}</p>
        </div>
      </footer>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { IonPage, IonContent, IonIcon } from '@ionic/vue';
import {
  hammerOutline, searchOutline, documentTextOutline, mailUnreadOutline,
  shieldCheckmarkOutline, chatbubblesOutline, ribbonOutline, lockClosedOutline, locationOutline,
} from 'ionicons/icons';
import PublicNavBar from '@/components/PublicNavBar.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';

const { t } = useI18n();
const router = useRouter();
const searchText = ref('');
const year = new Date().getFullYear();

const categories = [
  { slug: 'plomberie', icon: 'water' },
  { slug: 'electricite', icon: 'flash' },
  { slug: 'jardinage', icon: 'leaf' },
  { slug: 'menage', icon: 'sparkles' },
  { slug: 'menuiserie', icon: 'hammer' },
  { slug: 'peinture', icon: 'color-palette' },
  { slug: 'climatisation', icon: 'snow' },
  { slug: 'demenagement', icon: 'cube' },
];

const steps = computed(() => [
  { icon: documentTextOutline, title: t('landing.step1Title'), text: t('landing.step1Text') },
  { icon: mailUnreadOutline, title: t('landing.step2Title'), text: t('landing.step2Text') },
  { icon: shieldCheckmarkOutline, title: t('landing.step3Title'), text: t('landing.step3Text') },
]);

const trustItems = computed(() => [
  { icon: chatbubblesOutline, title: t('landing.trust1Title'), text: t('landing.trust1Text') },
  { icon: ribbonOutline, title: t('landing.trust2Title'), text: t('landing.trust2Text') },
  { icon: lockClosedOutline, title: t('landing.trust3Title'), text: t('landing.trust3Text') },
  { icon: locationOutline, title: t('landing.trust4Title'), text: t('landing.trust4Text') },
]);

// No public search/matching endpoint exists yet — this is a teaser that
// captures intent and converts straight to signup, same as the category
// tiles and CTA buttons below, rather than pretending to search live.
function submitSearch() {
  router.push({ path: '/register', query: { role: 'particulier' } });
}
</script>

<style scoped>
/* This is a marketing page, not an app screen — every other page in this
   client caps at 1100px (web-overrides.css) because that's the right
   reading width for forms/lists, but a landing page needs section
   backgrounds that actually span a wide desktop viewport instead of
   floating in a sea of blank margin. Band = full-bleed background,
   landing-wrap = the same 1100px reading-width column everything else
   uses, nested inside each band. */
ion-content.landing-content::part(scroll) {
  max-width: none;
}

.landing-wrap {
  max-width: 1100px;
  margin: 0 auto;
  padding: 0 var(--app-space-md);
}

.band {
  padding: var(--app-space-xl) 0;
}

.band--tint {
  background: var(--app-surface);
  border-block: 1px solid var(--app-line);
}

.band--hero {
  background: linear-gradient(180deg, var(--app-brand-tint), var(--ion-background-color) 80%);
}

.band--footer {
  padding: var(--app-space-lg) 0;
}

.hero {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: var(--app-space-lg) 0;
}

.hero-glow {
  position: absolute;
  top: -40px;
  width: 280px;
  height: 280px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(var(--ion-color-primary-rgb), 0.16), transparent 70%);
  z-index: 0;
}

.brand-mark {
  position: relative;
  width: 68px;
  height: 68px;
  border-radius: var(--app-radius-lg);
  background: linear-gradient(155deg, var(--ion-color-primary), var(--ion-color-primary-shade));
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: var(--app-space-md);
  box-shadow: 0 10px 24px -8px rgba(var(--ion-color-primary-rgb), 0.45);
}

.brand-mark ion-icon {
  font-size: 32px;
  color: #ffffff;
}

.hero h1 {
  position: relative;
  font-family: var(--font-display);
  font-size: 32px;
  font-weight: 700;
  letter-spacing: -0.01em;
  margin: 0 0 var(--app-space-sm);
  color: var(--app-ink);
  max-width: 20ch;
}

.hero-sub {
  position: relative;
  font-size: 15px;
  color: var(--app-ink-soft);
  margin: 0 0 var(--app-space-lg);
  max-width: 52ch;
}

.search-bar {
  position: relative;
  display: flex;
  align-items: center;
  gap: var(--app-space-sm);
  width: 100%;
  max-width: 560px;
  background: var(--app-surface);
  border-radius: 999px;
  box-shadow: var(--app-shadow-card);
  padding: 8px 8px 8px 20px;
  margin-bottom: var(--app-space-md);
}

.search-bar ion-icon {
  font-size: 18px;
  color: var(--app-ink-soft);
  flex-shrink: 0;
}

.search-bar input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  font-size: 14.5px;
  font-family: var(--font-sans);
  color: var(--app-ink);
  background: transparent;
}

.search-bar button {
  flex-shrink: 0;
  border: none;
  background: var(--ion-color-primary);
  color: #ffffff;
  font-weight: 700;
  font-size: 13.5px;
  padding: 12px 20px;
  border-radius: 999px;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.search-bar button:hover {
  background: var(--ion-color-primary-shade);
}

.hero-artisan-line {
  position: relative;
  font-size: 13.5px;
  color: var(--app-ink-soft);
  margin: 0;
}

.hero-artisan-line a {
  color: var(--ion-color-primary);
  font-weight: 600;
  text-decoration: none;
}

.section-title {
  font-family: var(--font-display);
  font-size: 22px;
  font-weight: 700;
  color: var(--app-ink);
  text-align: center;
  margin: 0 0 var(--app-space-xs);
}

.section-subtitle {
  font-size: 13.5px;
  color: var(--app-ink-soft);
  text-align: center;
  margin: 0 0 var(--app-space-lg);
}

.steps-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: var(--app-space-md);
}

.step-card {
  position: relative;
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-lg) var(--app-space-md) var(--app-space-md);
  text-align: center;
}

.step-number {
  position: absolute;
  top: var(--app-space-sm);
  inset-inline-end: var(--app-space-sm);
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: var(--app-brand-tint);
  color: var(--ion-color-primary);
  font-family: var(--font-mono);
  font-size: 12px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.step-card ion-icon {
  font-size: 28px;
  color: var(--ion-color-primary);
  margin-bottom: var(--app-space-sm);
}

.step-card h3 {
  font-size: 15.5px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 4px;
}

.step-card p {
  font-size: 13px;
  color: var(--app-ink-soft);
  margin: 0;
  line-height: 1.5;
}

.categories-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: var(--app-space-sm);
}

.category-tile {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-decoration: none;
  transition: transform 0.15s ease;
}

.category-tile:hover {
  transform: translateY(-2px);
}

.trust-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: var(--app-space-md);
}

.trust-card {
  background: var(--app-surface);
  border-radius: var(--app-radius-lg);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
}

.trust-card ion-icon {
  font-size: 24px;
  color: var(--ion-color-secondary);
  margin-bottom: var(--app-space-sm);
}

.trust-card h3 {
  font-size: 14.5px;
  font-weight: 700;
  color: var(--app-ink);
  margin: 0 0 4px;
}

.trust-card p {
  font-size: 12.5px;
  color: var(--app-ink-soft);
  margin: 0;
  line-height: 1.5;
}

.cta-band {
  display: grid;
  grid-template-columns: 1fr 1fr;
}

.cta-card {
  background: var(--app-brand-tint);
  padding: var(--app-space-xl) var(--app-space-lg);
  text-align: center;
}


.cta-card--artisan {
  background: var(--app-brass-soft);
}

.cta-card h3 {
  font-family: var(--font-display);
  font-size: 17px;
  font-weight: 700;
  color: var(--app-ink);
  max-width: 36ch;
  margin: 0 auto 4px;
}

.cta-card p {
  font-size: 13px;
  color: var(--app-ink-soft);
  max-width: 36ch;
  margin: 0 auto var(--app-space-md);
}

.cta-button {
  display: inline-block;
  background: var(--ion-color-primary);
  color: #ffffff;
  text-decoration: none;
  font-weight: 700;
  font-size: 13.5px;
  padding: 12px 24px;
  border-radius: var(--app-radius-md);
}

.cta-button--artisan {
  background: var(--ion-color-secondary);
}

.landing-footer {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--app-space-md);
  padding: var(--app-space-lg) 0;
}

.footer-copy {
  font-size: 12px;
  color: var(--app-ink-soft);
  margin: 0;
}

@media (max-width: 760px) {
  .hero h1 {
    font-size: 24px;
  }

  .steps-grid {
    grid-template-columns: 1fr;
  }

  .categories-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .trust-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .cta-band {
    grid-template-columns: 1fr;
  }
}
</style>
