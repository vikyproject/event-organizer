import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useUserStore = defineStore("user", () => {
  const users = ref([]);
  const roles = ref([]);
  const loading = ref(false);

  async function fetchUsers(search = "") {
    loading.value = true;
    try {
      const res = await api.get("/users", { params: { search } });
      users.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function fetchRoles() {
    const res = await api.get("/roles");
    roles.value = res.data.data;
  }

  async function createUser(payload) {
    const res = await api.post("/users", payload);
    users.value.unshift(res.data.data);
    return res.data;
  }

  async function updateUser(id, payload) {
    const res = await api.put(`/users/${id}`, payload);
    const index = users.value.findIndex((u) => u.id === id);
    if (index !== -1) users.value[index] = res.data.data;
    return res.data;
  }

  async function deleteUser(id) {
    await api.delete(`/users/${id}`);
    users.value = users.value.filter((u) => u.id !== id);
  }

  return {
    users,
    roles,
    loading,
    fetchUsers,
    fetchRoles,
    createUser,
    updateUser,
    deleteUser,
  };
});
