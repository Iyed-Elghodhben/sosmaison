<template>
  <ion-page>
    <ion-header>
      <ion-toolbar><ion-title>Mes domaines d'activité</ion-title></ion-toolbar>
    </ion-header>
    <ion-content class="ion-padding">
      <ion-list>
        <ion-item v-for="cat in categories" :key="cat.id">
          <ion-checkbox :checked="selected.includes(cat.id)" @ionChange="toggle(cat.id)">
            {{ cat.name }}
          </ion-checkbox>
        </ion-item>
      </ion-list>
      <ion-button expand="block" class="ion-margin-top" @click="save" :disabled="loading">
        Enregistrer
      </ion-button>
    </ion-content>
  </ion-page>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonList, IonItem, IonCheckbox, IonButton } from '@ionic/vue';
import * as profileApi from '@/core/apis/profile.apis';
import * as categoryApi from '@/core/apis/serviceCategory.apis';
import type { ServiceCategory } from '@/core/apis/serviceCategory.apis';
import { useToastStore } from '@/stores/toastStore';
import { errorMessage } from '@/core/helpers/errorMessage';

const categories = ref<ServiceCategory[]>([]);
const selected = ref<number[]>([]);
const loading = ref(false);
const toast = useToastStore();

onMounted(async () => {
  const [{ data: catData }, { data: myCats }] = await Promise.all([
    categoryApi.listServiceCategories(),
    profileApi.getArtisanCategories(),
  ]);
  categories.value = catData.data ?? [];
  selected.value = (myCats.data ?? []).map((c: any) => c.id);
});

function toggle(id: number) {
  const idx = selected.value.indexOf(id);
  if (idx >= 0) selected.value.splice(idx, 1);
  else selected.value.push(id);
}

async function save() {
  loading.value = true;
  try {
    await profileApi.setArtisanCategories(selected.value);
    toast.show('Catégories mises à jour.');
  } catch (e) {
    toast.show(errorMessage(e), 'danger');
  } finally {
    loading.value = false;
  }
}
</script>
