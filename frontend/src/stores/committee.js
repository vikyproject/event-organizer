import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useCommitteeStore = defineStore("committee", () => {
  const committees = ref([]);
  const loading = ref(false);
  const aiResult = ref("");
  const loadingAi = ref(false);

  async function fetchCommittees(eventId) {
    loading.value = true;
    try {
      const res = await api.get("/committees", {
        params: { event_id: eventId },
      });
      committees.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function addCommittee(payload) {
    const res = await api.post("/committees", payload);
    committees.value.push(res.data.data);
    return res.data;
  }

  async function updateCommittee(id, payload) {
    const res = await api.put(`/committees/${id}`, payload);
    const index = committees.value.findIndex((c) => c.id === id);
    if (index !== -1) committees.value[index] = res.data.data;
    return res.data;
  }

  async function deleteCommittee(id) {
    await api.delete(`/committees/${id}`);
    committees.value = committees.value.filter((c) => c.id !== id);
  }

  async function getAiAssignment(eventId) {
    loadingAi.value = true;
    aiResult.value = "";
    try {
      const res = await api.put("/committees/ai-assignment", {
        event_id: eventId,
      });
      aiResult.value = res.data.data;
    } finally {
      loadingAi.value = false;
    }
  }

  async function getAiRecommendation(eventId) {
    loadingAi.value = true;
    aiResult.value = "";
    try {
      const res = await api.put("/committees/ai-recommendation", {
        event_id: eventId,
      });
      aiResult.value = res.data.data;
    } finally {
      loadingAi.value = false;
    }
  }

  // Group by division
  const committeesByDivision = (list) => {
    return list.reduce((acc, c) => {
      if (!acc[c.division]) acc[c.division] = [];
      acc[c.division].push(c);
      return acc;
    }, {});
  };

  return {
    committees,
    loading,
    aiResult,
    loadingAi,
    fetchCommittees,
    addCommittee,
    updateCommittee,
    deleteCommittee,
    getAiAssignment,
    getAiRecommendation,
    committeesByDivision,
  };
});
