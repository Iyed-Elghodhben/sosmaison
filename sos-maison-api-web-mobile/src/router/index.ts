import { createRouter, createWebHistory } from '@ionic/vue-router';
import type { RouteRecordRaw } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useReviewGateStore } from '@/stores/reviewGateStore';

const routes: RouteRecordRaw[] = [
  {
    path: '/',
    redirect: () => {
      const auth = useAuthStore();
      if (!auth.isAuthenticated) return '/login';
      return auth.isArtisan ? '/missions/browse' : '/missions/post';
    },
  },
  { path: '/login', name: 'login', component: () => import('@/views/auth/LoginView.vue'), meta: { guest: true } },
  { path: '/register', name: 'register', component: () => import('@/views/auth/RegisterView.vue'), meta: { guest: true } },

  { path: '/profile/artisan', name: 'artisan-profile', component: () => import('@/views/profile/ArtisanProfileView.vue'), meta: { role: 'artisan' } },
  { path: '/profile/artisan/categories', name: 'artisan-categories', component: () => import('@/views/profile/ArtisanCategoriesView.vue'), meta: { role: 'artisan' } },
  { path: '/profile/particulier', name: 'particulier-profile', component: () => import('@/views/profile/ParticulierProfileView.vue'), meta: { role: 'particulier' } },

  { path: '/artisans/browse', name: 'browse-artisans', component: () => import('@/views/artisans/BrowseArtisansView.vue'), meta: { role: 'particulier' } },
  { path: '/artisans/favorites', name: 'favorite-artisans', component: () => import('@/views/artisans/FavoriteArtisansView.vue'), meta: { role: 'particulier' } },
  { path: '/artisans/browse/:categoryId', name: 'artisans-by-category', component: () => import('@/views/artisans/ArtisansByCategoryView.vue'), meta: { role: 'particulier' } },
  { path: '/artisans/:id', name: 'artisan-public-profile', component: () => import('@/views/artisans/ArtisanPublicProfileView.vue'), meta: { auth: true } },

  { path: '/missions/post', name: 'post-mission', component: () => import('@/views/missions/PostMissionView.vue'), meta: { role: 'particulier' } },
  { path: '/missions/mine', name: 'my-missions', component: () => import('@/views/missions/MyMissionsView.vue'), meta: { role: 'particulier' } },
  { path: '/missions/browse', name: 'browse-missions', component: () => import('@/views/missions/BrowseMissionsView.vue'), meta: { role: 'artisan' } },
  { path: '/missions/:id', name: 'mission-detail', component: () => import('@/views/missions/MissionDetailView.vue'), meta: { auth: true } },

  { path: '/slots/mine', name: 'my-slots', component: () => import('@/views/slots/MySlotsView.vue'), meta: { role: 'artisan' } },

  { path: '/quotes/mine', name: 'my-quotes', component: () => import('@/views/quotes/MyQuotesView.vue'), meta: { role: 'artisan' } },

  { path: '/reviews/pending', name: 'pending-reviews', component: () => import('@/views/reviews/PendingReviewsView.vue'), meta: { auth: true } },
  { path: '/missions/:id/review', name: 'submit-review', component: () => import('@/views/reviews/SubmitReviewView.vue'), meta: { auth: true } },

  { path: '/notifications', name: 'notifications', component: () => import('@/views/notifications/NotificationsView.vue'), meta: { auth: true } },
];

const GATE_EXEMPT_ROUTES = ['pending-reviews', 'submit-review'];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(async (to) => {
  const auth = useAuthStore();

  if (to.meta.guest) {
    return true;
  }

  if (!auth.isAuthenticated) {
    return { name: 'login' };
  }

  if (to.meta.role && to.meta.role !== auth.user?.role) {
    return to.meta.role === 'artisan' ? { name: 'post-mission' } : { name: 'browse-missions' };
  }

  if (!GATE_EXEMPT_ROUTES.includes(to.name as string)) {
    const reviewGate = useReviewGateStore();
    try {
      // Throttled: re-checking this on every single navigation (including
      // plain tab switches) added a full network round-trip to every page
      // change for a value that only changes after specific actions
      // (ending a mission, confirming an amount, etc.).
      await reviewGate.refresh({ throttleMs: 30_000 });
    } catch {
      await auth.purgeAuth();
      return { name: 'login' };
    }
    if (reviewGate.hasPending) {
      return { name: 'pending-reviews' };
    }
  }

  return true;
});

export default router;
