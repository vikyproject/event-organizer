import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useEventStore = defineStore("event", () => {
  const events = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchEvents() {
    loading.value = true;
    try {
      const res = await api.get("/events");
      events.value = res.data.data;
    } catch (e) {
      error.value = "Gagal memuat events";
    } finally {
      loading.value = false;
    }
  }

  async function createEvent(payload) {
    const res = await api.post("/events", payload);
    events.value.unshift(res.data.data);
    return res.data;
  }

  async function updateEvent(id, payload) {
    const res = await api.put(`/events/${id}`, payload);
    const index = events.value.findIndex((e) => e.id === id);
    if (index !== -1) events.value[index] = res.data.data;
    return res.data;
  }

  async function deleteEvent(id) {
    await api.delete(`/events/${id}`);
    events.value = events.value.filter((e) => e.id !== id);
  }

  return {
    events,
    loading,
    error,
    fetchEvents,
    createEvent,
    updateEvent,
    deleteEvent,
  };
});
