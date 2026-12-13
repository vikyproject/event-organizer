import { defineStore } from "pinia";
import { ref, computed } from "vue";
import api from "@/services/axios";
import router from "@/router";

export const useAuthStore = defineStore("auth", () => {
  const user = ref(null);
  const token = ref(localStorage.getItem("token"));

  const isLoggedIn = computed(() => !!token.value);
  const userRole = computed(() => user.value?.roles?.[0] ?? null);

  async function login(email, password) {
    const response = await api.post("/login", { email, password });
    token.value = response.data.token;
    user.value = response.data.user;
    localStorage.setItem("token", token.value);
    router.push("/dashboard");
  }

  async function fetchUser() {
    try {
      const response = await api.get("/me");
      user.value = response.data.user;
    } catch {
      logout();
    }
  }

  function logout() {
    api.post("/logout").catch(() => {});
    token.value = null;
    user.value = null;
    localStorage.removeItem("token");
    router.push("/login");
  }

  return { user, token, isLoggedIn, userRole, login, fetchUser, logout };
});
