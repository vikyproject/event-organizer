<script setup>
import { onMounted } from "vue";
import { useAuthStore } from "@/stores/auth";
import { useAnalyticsStore } from "@/stores/analytics";

const auth = useAuthStore();
const analytics = useAnalyticsStore();

onMounted(async () => {
  await analytics.fetchOverview();
});

function formatRupiah(amount) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(amount ?? 0);
}
</script>

<template>
  <div class="p-8">
    <h1 class="text-2xl font-bold text-gray-800">
      Selamat datang, {{ auth.user?.name }}! 👋
    </h1>
    <p class="text-gray-500 mt-1 text-sm">
      {{
        new Date().toLocaleDateString("id-ID", {
          weekday: "long",
          year: "numeric",
          month: "long",
          day: "numeric",
        })
      }}
    </p>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-8">
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Total Events</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">
          {{ analytics.overview?.summary.total_events ?? 0 }}
        </p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Total Peserta</p>
        <p class="text-3xl font-bold text-indigo-600 mt-1">
          {{ analytics.overview?.summary.total_participants ?? 0 }}
        </p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Total Pemasukan</p>
        <p class="text-xl font-bold text-green-600 mt-1">
          {{ formatRupiah(analytics.overview?.summary.total_income) }}
        </p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Tournament Aktif</p>
        <p class="text-3xl font-bold text-purple-600 mt-1">
          {{ analytics.overview?.summary.total_tournaments ?? 0 }}
        </p>
      </div>
    </div>

    <!-- Quick Links -->
    <div class="mt-8">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">Menu Cepat</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <RouterLink
          to="/dashboard/events"
          class="bg-indigo-50 hover:bg-indigo-100 rounded-2xl p-5 text-center transition-colors"
        >
          <span class="text-3xl">🎪</span>
          <p class="text-sm font-medium text-indigo-700 mt-2">Events</p>
        </RouterLink>
        <RouterLink
          to="/dashboard/attendance"
          class="bg-green-50 hover:bg-green-100 rounded-2xl p-5 text-center transition-colors"
        >
          <span class="text-3xl">🎟️</span>
          <p class="text-sm font-medium text-green-700 mt-2">Attendance</p>
        </RouterLink>
        <RouterLink
          to="/dashboard/financial"
          class="bg-yellow-50 hover:bg-yellow-100 rounded-2xl p-5 text-center transition-colors"
        >
          <span class="text-3xl">💰</span>
          <p class="text-sm font-medium text-yellow-700 mt-2">Financial</p>
        </RouterLink>
        <RouterLink
          to="/dashboard/ai-tools"
          class="bg-purple-50 hover:bg-purple-100 rounded-2xl p-5 text-center transition-colors"
        >
          <span class="text-3xl">✨</span>
          <p class="text-sm font-medium text-purple-700 mt-2">AI Tools</p>
        </RouterLink>
      </div>
    </div>
  </div>
</template>
