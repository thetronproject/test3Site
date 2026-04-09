// test3 site — Vue 3 app (CDN, no build step)

const { createApp, ref, onMounted } = Vue;

// Resolve the API base path whether running locally or under Apache
const API_BASE = '../backend/api.php';

createApp({
  setup() {
    const title     = ref('test3 site');
    const subtitle  = ref('Vue 3 + PHP + SQLite + Apache');
    const apiMessage = ref('');
    const items     = ref([]);
    const loading   = ref(true);
    const error     = ref('');

    async function fetchStatus() {
      try {
        const res = await fetch(`${API_BASE}?action=status`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        apiMessage.value = data.message ?? 'OK';
      } catch (e) {
        error.value = `Could not reach API: ${e.message}`;
      }
    }

    async function fetchItems() {
      try {
        const res = await fetch(`${API_BASE}?action=items`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();
        items.value = data.items ?? [];
      } catch (e) {
        // non-fatal — items list simply stays empty
        console.warn('fetchItems error:', e.message);
      }
    }

    onMounted(async () => {
      await fetchStatus();
      await fetchItems();
      loading.value = false;
    });

    return { title, subtitle, apiMessage, items, loading, error };
  }
}).mount('#app');
