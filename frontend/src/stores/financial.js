import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useFinancialStore = defineStore("financial", () => {
  const transactions = ref([]);
  const summary = ref(null);
  const aiAnalysis = ref("");
  const loading = ref(false);
  const loadingAi = ref(false);

  async function fetchTransactions(eventId) {
    if (!eventId) return;
    loading.value = true;
    try {
      const res = await api.get("/transactions", {
        params: { event_id: eventId },
      });
      transactions.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchSummary(eventId) {
    const res = await api.get("/financial/summary", {
      params: { event_id: eventId },
    });
    summary.value = res.data.data;
  }

  async function addTransaction(payload) {
    const res = await api.post("/transactions", payload);
    transactions.value.unshift(res.data.data);
    return res.data;
  }

  async function updateTransaction(id, payload) {
    const res = await api.put(`/transactions/${id}`, payload);
    const index = transactions.value.findIndex((t) => t.id === id);
    if (index !== -1) transactions.value[index] = res.data.data;
    return res.data;
  }

  async function deleteTransaction(id) {
    await api.delete(`/transactions/${id}`);
    transactions.value = transactions.value.filter((t) => t.id !== id);
  }

  async function getAiAnalysis(eventId) {
    loadingAi.value = true;
    aiAnalysis.value = "";
    try {
      const res = await api.post("/financial/ai-analysis", {
        event_id: eventId,
      });
      aiAnalysis.value = res.data.data;
    } finally {
      loadingAi.value = false;
    }
  }

  return {
    transactions,
    summary,
    aiAnalysis,
    loading,
    loadingAi,
    fetchTransactions,
    fetchSummary,
    addTransaction,
    updateTransaction,
    deleteTransaction,
    getAiAnalysis,
  };
});
