<template>
  <ion-page>
    <ion-header>
      <ion-toolbar><ion-title>Mes devis</ion-title></ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <div class="quote-list">
        <router-link v-for="q in quotes.myQuotes" :key="q.id" :to="`/missions/${q.mission_id}`" class="quote-card">
          <CategoryIcon :slug="q.mission?.service_category?.slug" :icon="q.mission?.service_category?.icon" />
          <div class="quote-card-body">
            <h2>{{ q.mission?.description }}</h2>
            <p class="quote-amount">
              <template v-if="q.amount">{{ q.amount }} DT</template>
              <template v-else-if="q.proposed_hourly_rate">{{ q.proposed_hourly_rate }} DT/h</template>
            </p>
            <span class="quote-status" :class="`quote-status--${q.status}`">{{ QUOTE_LABELS[q.status] }}</span>
          </div>
          <ion-button v-if="q.status === 'pending'" fill="outline" color="danger" size="small" @click.stop="withdraw(q.id)">
            Retirer
          </ion-button>
        </router-link>
      </div>
      <EmptyState
        v-if="!quotes.myQuotes.length"
        :icon="documentTextOutline"
        title="Aucun devis envoyé"
        subtitle="Parcourez les missions disponibles pour proposer votre premier devis."
      >
        <ion-button router-link="/missions/browse">Voir les missions</ion-button>
      </EmptyState>
    </ion-content>
    <BottomTabBar />
  </ion-page>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonButton } from '@ionic/vue';
import { documentTextOutline } from 'ionicons/icons';
import { useQuotesStore } from '@/stores/quotesStore';
import CategoryIcon from '@/components/CategoryIcon.vue';
import EmptyState from '@/components/EmptyState.vue';
import BottomTabBar from '@/components/BottomTabBar.vue';

const quotes = useQuotesStore();

const QUOTE_LABELS: Record<string, string> = {
  pending: 'En attente',
  accepted: 'Accepté',
  rejected: 'Refusé',
  withdrawn: 'Retiré',
};

onMounted(() => quotes.fetchMine());

function withdraw(id: number) {
  quotes.withdraw(id);
}
</script>

<style scoped>
.quote-list {
  display: flex;
  flex-direction: column;
  gap: var(--app-space-sm);
}

.quote-card {
  display: flex;
  align-items: center;
  gap: var(--app-space-md);
  background: var(--app-surface);
  border-radius: var(--app-radius-md);
  box-shadow: var(--app-shadow-card);
  padding: var(--app-space-md);
  text-decoration: none;
  color: inherit;
}

.quote-card-body {
  flex: 1;
  min-width: 0;
}

.quote-card-body h2 {
  font-size: 14.5px;
  font-weight: 600;
  color: var(--app-ink);
  margin: 0 0 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.quote-amount {
  font-size: 14px;
  font-weight: 700;
  color: var(--ion-color-primary);
  margin: 0 0 4px;
}

.quote-status {
  display: inline-block;
  font-size: 11.5px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
}

.quote-status--pending { background: var(--status-assigned-bg); color: var(--status-assigned-fg); }
.quote-status--accepted { background: var(--status-completed-bg); color: var(--status-completed-fg); }
.quote-status--rejected, .quote-status--withdrawn { background: var(--status-reviewed-bg); color: var(--status-reviewed-fg); }
</style>
