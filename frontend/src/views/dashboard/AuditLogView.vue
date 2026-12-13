<script setup>
import { ref, onMounted, computed } from "vue";
import api from "@/services/axios";

const logs = ref([]);
const pagination = ref(null);
const stats = ref(null);
const loading = ref(false);
const selectedLog = ref(null);
const showDetail = ref(false);

const keyLabels = {
  event_id: "Event",
  user_id: "Assigned User",
  task_template_id: "Template Tugas",
  committee_id: "Panitia",
};

const filters = ref({
  search: "",
  action: "",
  model_type: "",
  date_from: "",
  date_to: "",
  page: 1,
});

const actionColors = {
  created: "bg-green-100 text-green-700",
  updated: "bg-blue-100 text-blue-700",
  deleted: "bg-red-100 text-red-600",
  login: "bg-indigo-100 text-indigo-700",
  logout: "bg-gray-100 text-gray-600",
  login_failed: "bg-orange-100 text-orange-700",
};

const actionLabels = {
  created: "➕ Created",
  updated: "✏️ Updated",
  deleted: "🗑️ Deleted",
  login: "🔓 Login",
  logout: "🔒 Logout",
  login_failed: "⚠️ Login Failed",
};

onMounted(async () => {
  await fetchStats();
  await fetchLogs();
});

async function fetchStats() {
  const res = await api.get("/audit-logs/stats");
  stats.value = res.data.data;
}

async function fetchLogs() {
  loading.value = true;
  try {
    const res = await api.get("/audit-logs", { params: filters.value });
    logs.value = res.data.data;
    pagination.value = {
      current_page: res.data.current_page,
      last_page: res.data.last_page,
      total: res.data.total,
    };
  } finally {
    loading.value = false;
  }
}

function applyFilters() {
  filters.value.page = 1;
  fetchLogs();
}

function resetFilters() {
  filters.value = {
    search: "",
    action: "",
    model_type: "",
    date_from: "",
    date_to: "",
    page: 1,
  };
  fetchLogs();
}

function changePage(page) {
  filters.value.page = page;
  fetchLogs();
}

async function openDetail(log) {
  const res = await api.get(`/audit-logs/${log.id}`);
  selectedLog.value = res.data.data;
  showDetail.value = true;
}

function formatDate(date) {
  return new Date(date).toLocaleString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
  });
}

// Field yang tidak perlu ditampilkan (terlalu teknis/tidak penting)
const hiddenFields = [
  "id",
  "created_at",
  "updated_at",
  "password",
  "remember_token",
];

function formattedValues(values) {
  if (!values) return {};
  const result = {};
  for (const [key, value] of Object.entries(values)) {
    if (hiddenFields.includes(key)) continue;
    if (value === null || value === "") continue;
    result[key] = value;
  }
  return result;
}

function formatKey(key) {
  return keyLabels[key] ?? key.replace(/_/g, " ");
}

const modelTypes = computed(() => stats.value?.model_types ?? []);
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Audit Log</h1>
      <p class="text-gray-500 text-sm mt-1">
        Riwayat aktivitas seluruh pengguna sistem
      </p>
    </div>

    <!-- Stats -->
    <div v-if="stats" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Total Aktivitas</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">
          {{ stats.total_logs }}
        </p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Hari Ini</p>
        <p class="text-3xl font-bold text-indigo-600 mt-1">
          {{ stats.today_logs }}
        </p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200 p-5 col-span-2">
        <p class="text-sm text-gray-500 mb-2">User Paling Aktif</p>
        <div class="flex gap-2 flex-wrap">
          <span
            v-for="u in stats.most_active_users"
            :key="u.user_name"
            class="text-xs bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full"
          >
            {{ u.user_name }} ({{ u.total }})
          </span>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 mb-6">
      <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
        <input
          v-model="filters.search"
          type="text"
          placeholder="Cari deskripsi..."
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        />
        <select
          v-model="filters.action"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
          <option value="">Semua Aksi</option>
          <option
            v-for="(label, action) in actionLabels"
            :key="action"
            :value="action"
          >
            {{ label }}
          </option>
        </select>
        <select
          v-model="filters.model_type"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
          <option value="">Semua Model</option>
          <option v-for="m in modelTypes" :key="m" :value="m">{{ m }}</option>
        </select>
        <input
          v-model="filters.date_from"
          type="date"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        />
        <input
          v-model="filters.date_to"
          type="date"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        />
      </div>
      <div class="flex gap-2 mt-3">
        <button
          @click="applyFilters"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
        >
          Terapkan Filter
        </button>
        <button
          @click="resetFilters"
          class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium px-4 py-2 rounded-lg"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
      <div v-if="loading" class="text-center py-12 text-gray-400">
        Memuat log...
      </div>
      <div
        v-else-if="logs.length === 0"
        class="text-center py-12 text-gray-400"
      >
        Tidak ada log ditemukan
      </div>

      <table v-else class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">Waktu</th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">User</th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Deskripsi
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              IP Address
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="log in logs" :key="log.id" class="hover:bg-gray-50">
            <td class="px-6 py-3 text-gray-500 text-xs">
              {{ formatDate(log.created_at) }}
            </td>
            <td class="px-6 py-3 font-medium text-gray-800">
              {{ log.user_name ?? "System" }}
            </td>
            <td class="px-6 py-3">
              <span
                :class="actionColors[log.action]"
                class="text-xs px-2.5 py-1 rounded-full font-medium"
              >
                {{ actionLabels[log.action] ?? log.action }}
              </span>
            </td>
            <td class="px-6 py-3 text-gray-600">{{ log.description }}</td>
            <td class="px-6 py-3 text-gray-400 text-xs">
              {{ log.ip_address }}
            </td>
            <td class="px-6 py-3">
              <button
                @click="openDetail(log)"
                class="text-indigo-600 hover:text-indigo-800 text-xs font-medium"
              >
                Detail
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div
        v-if="pagination && pagination.last_page > 1"
        class="px-6 py-4 border-t border-gray-200 flex items-center justify-between"
      >
        <p class="text-xs text-gray-400">Total {{ pagination.total }} log</p>
        <div class="flex gap-1">
          <button
            v-for="p in pagination.last_page"
            :key="p"
            @click="changePage(p)"
            :class="
              p === pagination.current_page
                ? 'bg-indigo-600 text-white'
                : 'bg-gray-50 text-gray-600'
            "
            class="w-8 h-8 rounded-lg text-xs font-medium"
          >
            {{ p }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Detail -->
    <div
      v-if="showDetail && selectedLog"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">Detail Log</h2>
          <button
            @click="showDetail = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-3 text-sm">
          <div class="flex justify-between">
            <span class="text-gray-400">User</span
            ><span class="font-medium">{{ selectedLog.user_name }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-gray-400">Aksi</span
            ><span class="font-medium">{{
              actionLabels[selectedLog.action]
            }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-gray-400">Model</span
            ><span class="font-medium">{{
              selectedLog.model_type ?? "-"
            }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-gray-400">Waktu</span
            ><span class="font-medium">{{
              formatDate(selectedLog.created_at)
            }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-gray-400">IP</span
            ><span class="font-medium">{{ selectedLog.ip_address }}</span>
          </div>

          <div
            v-if="selectedLog.new_values"
            class="pt-3 border-t border-gray-100"
          >
            <p class="text-gray-400 mb-2 text-sm">📝 Perubahan Data</p>
            <div class="bg-gray-50 rounded-lg overflow-hidden">
              <div
                v-for="(value, key) in formattedValues(selectedLog.new_values)"
                :key="key"
                class="flex items-start justify-between px-3 py-2 border-b border-gray-100 last:border-0 text-sm"
              >
                <span class="text-gray-500 capitalize shrink-0 w-1/3">{{
                  formatKey(key)
                }}</span>
                <span class="text-gray-800 font-medium text-right break-all">{{
                  value
                }}</span>
              </div>
            </div>
          </div>

          <!-- Old Values jika ada (untuk update) -->
          <div
            v-if="selectedLog.old_values && selectedLog.action === 'updated'"
            class="pt-3"
          >
            <p class="text-gray-400 mb-2 text-sm">📋 Data Sebelumnya</p>
            <div class="bg-red-50 rounded-lg overflow-hidden">
              <div
                v-for="(value, key) in formattedValues(selectedLog.old_values)"
                :key="key"
                class="flex items-start justify-between px-3 py-2 border-b border-red-100 last:border-0 text-sm"
              >
                <span class="text-gray-500 capitalize shrink-0 w-1/3">{{
                  formatKey(key)
                }}</span>
                <span class="text-red-700 text-right break-all">{{
                  value
                }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
