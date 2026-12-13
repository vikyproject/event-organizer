@'
<script setup>
import { ref } from "vue";
import { useAuthStore } from "@/stores/auth";
import { useRouter } from "vue-router";

const auth = useAuthStore();
const router = useRouter();
const email = ref("");
const password = ref("");
const error = ref("");
const loading = ref(false);

async function handleLogin() {
  error.value = "";
  loading.value = true;
  try {
    await auth.login(email.value, password.value);
  } catch (e) {
    error.value =
      e.response?.data?.message ?? "Login gagal, cek email dan password.";
  } finally {
    loading.value = false;
  }
}
</script>

<
<template>
  <div class="min-h-screen bg-gray-100 flex items-center justify-center">
    <div class="bg-white rounded-2xl shadow-md p-8 w-full max-w-md">
      <!-- Logo & Title -->
      <div class="text-center mb-8">
        <div
          class="w-14 h-14 bg-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-4"
        >
          <span class="text-white text-2xl font-bold">AI</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-800">AI Event Organizer</h1>
        <p class="text-gray-500 text-sm mt-1">Masuk ke akun kamu</p>
      </div>

      <!-- Error -->
      <div
        v-if="error"
        class="bg-red-50 text-red-600 text-sm rounded-lg px-4 py-3 mb-4"
      >
        {{ error }}
      </div>

      <!-- Form -->
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Email</label
          >
          <input
            v-model="email"
            type="email"
            placeholder="admin@eventorganizer.com"
            class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @keyup.enter="handleLogin"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Password</label
          >
          <input
            v-model="password"
            type="password"
            placeholder="••••••••"
            class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @keyup.enter="handleLogin"
          />
        </div>
        <button
          @click="handleLogin"
          :disabled="loading"
          class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-medium rounded-lg py-2.5 text-sm transition-colors"
        >
          {{ loading ? "Memproses..." : "Masuk" }}
        </button>
      </div>

      <!-- Divider -->
      <div class="flex items-center gap-3 my-5">
        <div class="flex-1 h-px bg-gray-200"></div>
        <span class="text-xs text-gray-400">atau</span>
        <div class="flex-1 h-px bg-gray-200"></div>
      </div>

      <!-- Guest Button -->
      <button
        @click="router.push('/guest')"
        class="w-full bg-gray-50 hover:bg-gray-100 border border-gray-200 text-gray-700 font-medium rounded-lg py-2.5 text-sm transition-colors flex items-center justify-center gap-2"
      >
        <span>🎪</span> Lihat Event sebagai Tamu
      </button>

      <p class="text-center text-xs text-gray-400 mt-4">
        Tidak perlu akun untuk melihat dan mendaftar event
      </p>
    </div>
  </div>
</template>
'@ | Set-Content "frontend/src/views/LoginView.vue" -Encoding UTF8
