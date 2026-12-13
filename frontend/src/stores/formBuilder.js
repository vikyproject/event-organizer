import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useFormBuilderStore = defineStore("formBuilder", () => {
  const forms = ref([]);
  const loading = ref(false);
  const submissions = ref([]);

  async function fetchForms(eventId) {
    loading.value = true;
    try {
      const res = await api.get("/forms", { params: { event_id: eventId } });
      forms.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function createForm(payload) {
    const res = await api.post("/forms", payload);
    forms.value.unshift(res.data.data);
    return res.data.data;
  }

  async function updateForm(id, payload) {
    const res = await api.put(`/forms/${id}`, payload);
    const index = forms.value.findIndex((f) => f.id === id);
    if (index !== -1) forms.value[index] = res.data.data;
    return res.data.data;
  }

  async function deleteForm(id) {
    await api.delete(`/forms/${id}`);
    forms.value = forms.value.filter((f) => f.id !== id);
  }

  async function saveFields(formId, fields) {
    const res = await api.post(`/forms/${formId}/fields`, { fields });
    return res.data;
  }

  async function fetchSubmissions(formId) {
    const res = await api.get(`/forms/${formId}/submissions`);
    submissions.value = res.data.data;
    return res.data.data;
  }

  async function verify(payload) {
    const res = await api.post("/forms/verify", payload);
    return res.data;
  }

  return {
    forms,
    loading,
    submissions,
    fetchForms,
    createForm,
    updateForm,
    deleteForm,
    saveFields,
    fetchSubmissions,
    verify,
  };
});
