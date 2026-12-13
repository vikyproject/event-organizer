import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useAiStore = defineStore("ai", () => {
  const result = ref("");
  const loading = ref(false);
  const error = ref(null);

  async function generateConcept(payload) {
    loading.value = true;
    error.value = null;
    result.value = "";
    try {
      const res = await api.post("/ai/concept", payload);
      result.value = res.data.data;
    } catch (e) {
      error.value = e.response?.data?.message ?? "Gagal generate";
    } finally {
      loading.value = false;
    }
  }

  async function generateProposal(payload) {
    loading.value = true;
    error.value = null;
    result.value = "";
    try {
      const res = await api.post("/ai/proposal", payload);
      result.value = res.data.data;
    } catch (e) {
      error.value = e.response?.data?.message ?? "Gagal generate";
    } finally {
      loading.value = false;
    }
  }

  async function generateRundown(payload) {
    loading.value = true;
    error.value = null;
    result.value = "";
    try {
      const res = await api.post("/ai/rundown", payload);
      result.value = res.data.data;
    } catch (e) {
      error.value = e.response?.data?.message ?? "Gagal generate";
    } finally {
      loading.value = false;
    }
  }

  async function generateLetter(payload) {
    loading.value = true;
    error.value = null;
    result.value = "";
    try {
      const res = await api.post("/ai/letter", payload);
      result.value = res.data.data;
    } catch (e) {
      error.value = e.response?.data?.message ?? "Gagal generate";
    } finally {
      loading.value = false;
    }
  }

  return {
    result,
    loading,
    error,
    generateConcept,
    generateProposal,
    generateRundown,
    generateLetter,
  };
});
