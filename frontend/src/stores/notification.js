import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useNotificationStore = defineStore("notification", () => {
  const logs = ref([]);
  const recipients = ref({ participants: [], committees: [] });
  const loading = ref(false);
  const sending = ref(false);

  async function fetchLogs(eventId) {
    loading.value = true;
    try {
      const res = await api.get("/notifications", {
        params: { event_id: eventId },
      });
      logs.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchRecipients(eventId) {
    const res = await api.get("/notifications/recipients", {
      params: { event_id: eventId },
    });
    recipients.value = res.data.data;
  }

  async function sendNotification(payload) {
    sending.value = true;
    try {
      const res = await api.post("/notifications/send", payload);
      return res.data;
    } finally {
      sending.value = false;
    }
  }

  async function resend(logId) {
    const res = await api.post(`/notifications/${logId}/resend`);
    return res.data;
  }

  return {
    logs,
    recipients,
    loading,
    sending,
    fetchLogs,
    fetchRecipients,
    sendNotification,
    resend,
  };
});
