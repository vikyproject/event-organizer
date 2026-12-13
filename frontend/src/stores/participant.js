import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useParticipantStore = defineStore("participant", () => {
  const participants = ref([]);
  const stats = ref(null);
  const loading = ref(false);

  async function fetchParticipants(eventId) {
    loading.value = true;
    try {
      const res = await api.get("/participants", {
        params: { event_id: eventId },
      });
      participants.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchStats(eventId) {
    const res = await api.get("/attendance/stats", {
      params: { event_id: eventId },
    });
    stats.value = res.data.data;
  }

  async function registerParticipant(payload) {
    const res = await api.post("/participants", payload);
    participants.value.unshift(res.data.data);
    return res.data;
  }

  async function checkIn(qrCode) {
    const res = await api.post("/attendance/checkin", { qr_code: qrCode });
    return res.data;
  }

  async function deleteParticipant(id) {
    await api.delete(`/participants/${id}`);
    participants.value = participants.value.filter((p) => p.id !== id);
  }

  return {
    participants,
    stats,
    loading,
    fetchParticipants,
    fetchStats,
    registerParticipant,
    checkIn,
    deleteParticipant,
  };
});
