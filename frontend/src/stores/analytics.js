import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useAnalyticsStore = defineStore("analytics", () => {
  const overview = ref(null);
  const eventDetail = ref(null);
  const loading = ref(false);

  async function fetchOverview(organizationId = null) {
    loading.value = true;
    try {
      const params = organizationId ? { organization_id: organizationId } : {};
      const res = await api.get("/analytics/overview", { params });
      overview.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchEventDetail(eventId) {
    loading.value = true;
    try {
      const res = await api.get("/analytics/event-detail", {
        params: { event_id: eventId },
      });
      eventDetail.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  return { overview, eventDetail, loading, fetchOverview, fetchEventDetail };
});
