<script setup>
import { ref, onMounted, computed } from "vue";
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  PointElement,
  ArcElement,
  Title,
  Tooltip,
  Legend,
} from "chart.js";
import { Bar, Line, Doughnut } from "vue-chartjs";
import { useAnalyticsStore } from "@/stores/analytics";
import { useEventStore } from "@/stores/event";

ChartJS.register(
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  PointElement,
  ArcElement,
  Title,
  Tooltip,
  Legend,
);

const analyticsStore = useAnalyticsStore();
const eventStore = useEventStore();
const selectedEventId = ref("");

onMounted(async () => {
  await analyticsStore.fetchOverview();
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await analyticsStore.fetchEventDetail(eventId);
}

function formatRupiah(amount) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(amount);
}

const monthNames = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "Mei",
  "Jun",
  "Jul",
  "Agu",
  "Sep",
  "Okt",
  "Nov",
  "Des",
];

// Chart: Events by Category
const eventsByCategoryChart = computed(() => {
  if (!analyticsStore.overview) return null;
  const data = analyticsStore.overview.events_by_category;
  return {
    labels: Object.keys(data),
    datasets: [
      {
        data: Object.values(data),
        backgroundColor: [
          "#6366f1",
          "#8b5cf6",
          "#ec4899",
          "#f59e0b",
          "#10b981",
          "#3b82f6",
        ],
      },
    ],
  };
});

// Chart: Events by Status
const eventsByStatusChart = computed(() => {
  if (!analyticsStore.overview) return null;
  const data = analyticsStore.overview.events_by_status;
  return {
    labels: Object.keys(data),
    datasets: [
      {
        data: Object.values(data),
        backgroundColor: [
          "#e5e7eb",
          "#3b82f6",
          "#10b981",
          "#8b5cf6",
          "#ef4444",
        ],
      },
    ],
  };
});

// Chart: Participants per Event
const participantsChart = computed(() => {
  if (!analyticsStore.overview) return null;
  const data = analyticsStore.overview.participants_per_event;
  return {
    labels: data.map((d) => d.event?.name ?? "Unknown"),
    datasets: [
      {
        label: "Peserta",
        data: data.map((d) => d.total),
        backgroundColor: "#6366f1",
        borderRadius: 8,
      },
    ],
  };
});

// Chart: Financial per bulan
const financialChart = computed(() => {
  if (!analyticsStore.overview) return null;
  const data = analyticsStore.overview.financial_per_month;
  const incomes = data.filter((d) => d.type === "income");
  const expenses = data.filter((d) => d.type === "expense");
  const labels = [
    ...new Set(data.map((d) => `${monthNames[d.month - 1]} ${d.year}`)),
  ];

  return {
    labels,
    datasets: [
      {
        label: "Pemasukan",
        data: labels.map((l) => {
          const [m, y] = l.split(" ");
          const found = incomes.find(
            (d) => monthNames[d.month - 1] === m && String(d.year) === y,
          );
          return found ? found.total : 0;
        }),
        borderColor: "#10b981",
        backgroundColor: "#10b98120",
        tension: 0.4,
        fill: true,
      },
      {
        label: "Pengeluaran",
        data: labels.map((l) => {
          const [m, y] = l.split(" ");
          const found = expenses.find(
            (d) => monthNames[d.month - 1] === m && String(d.year) === y,
          );
          return found ? found.total : 0;
        }),
        borderColor: "#ef4444",
        backgroundColor: "#ef444420",
        tension: 0.4,
        fill: true,
      },
    ],
  };
});

// Chart: Participant trend per event
const participantTrendChart = computed(() => {
  if (!analyticsStore.eventDetail) return null;
  const data = analyticsStore.eventDetail.participant_trend;
  return {
    labels: data.map((d) => d.date),
    datasets: [
      {
        label: "Pendaftaran",
        data: data.map((d) => d.total),
        borderColor: "#6366f1",
        backgroundColor: "#6366f120",
        tension: 0.4,
        fill: true,
      },
    ],
  };
});

// Chart: Check-in per jam
const checkinChart = computed(() => {
  if (!analyticsStore.eventDetail) return null;
  const data = analyticsStore.eventDetail.checkin_per_hour;
  return {
    labels: data.map((d) => `${d.hour}:00`),
    datasets: [
      {
        label: "Check-in",
        data: data.map((d) => d.total),
        backgroundColor: "#f59e0b",
        borderRadius: 6,
      },
    ],
  };
});

// Chart: Income by Category
const incomeCategoryChart = computed(() => {
  if (!analyticsStore.eventDetail) return null;
  const data = analyticsStore.eventDetail.income_by_category;
  return {
    labels: data.map((d) => d.category),
    datasets: [
      {
        data: data.map((d) => d.total),
        backgroundColor: [
          "#10b981",
          "#3b82f6",
          "#8b5cf6",
          "#f59e0b",
          "#ec4899",
        ],
      },
    ],
  };
});

// Chart: Expense by Category
const expenseCategoryChart = computed(() => {
  if (!analyticsStore.eventDetail) return null;
  const data = analyticsStore.eventDetail.expense_by_category;
  return {
    labels: data.map((d) => d.category),
    datasets: [
      {
        data: data.map((d) => d.total),
        backgroundColor: [
          "#ef4444",
          "#f97316",
          "#eab308",
          "#6b7280",
          "#8b5cf6",
          "#ec4899",
        ],
      },
    ],
  };
});

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { position: "bottom" } },
};

const barOptions = {
  ...chartOptions,
  plugins: { legend: { display: false } },
  scales: { y: { beginAtZero: true } },
};
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Analytics Dashboard</h1>
      <p class="text-gray-500 text-sm mt-1">Statistik lengkap semua fitur</p>
    </div>

    <!-- Loading -->
    <div
      v-if="analyticsStore.loading"
      class="flex items-center gap-3 text-gray-400 py-12 justify-center"
    >
      <div
        class="w-6 h-6 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
      ></div>
      Memuat data analytics...
    </div>

    <template v-else-if="analyticsStore.overview">
      <!-- Summary Cards -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Events</p>
          <p class="text-3xl font-bold text-gray-800 mt-1">
            {{ analyticsStore.overview.summary.total_events }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Peserta</p>
          <p class="text-3xl font-bold text-indigo-600 mt-1">
            {{ analyticsStore.overview.summary.total_participants }}
          </p>
          <p class="text-xs text-gray-400 mt-1">
            {{ analyticsStore.overview.summary.attendance_rate }}% hadir
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Pemasukan</p>
          <p class="text-xl font-bold text-green-600 mt-1">
            {{ formatRupiah(analyticsStore.overview.summary.total_income) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Saldo Keseluruhan</p>
          <p
            class="text-xl font-bold mt-1"
            :class="
              analyticsStore.overview.summary.balance >= 0
                ? 'text-indigo-600'
                : 'text-red-500'
            "
          >
            {{ formatRupiah(analyticsStore.overview.summary.balance) }}
          </p>
        </div>
      </div>

      <!-- Row 1: Charts -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Events by Category -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6">
          <h3 class="font-medium text-gray-800 mb-4">Event per Kategori</h3>
          <div class="h-48" v-if="eventsByCategoryChart">
            <Doughnut :data="eventsByCategoryChart" :options="chartOptions" />
          </div>
          <p v-else class="text-gray-400 text-sm text-center py-12">
            Belum ada data
          </p>
        </div>

        <!-- Events by Status -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6">
          <h3 class="font-medium text-gray-800 mb-4">Event per Status</h3>
          <div class="h-48" v-if="eventsByStatusChart">
            <Doughnut :data="eventsByStatusChart" :options="chartOptions" />
          </div>
          <p v-else class="text-gray-400 text-sm text-center py-12">
            Belum ada data
          </p>
        </div>

        <!-- Tournament Stats -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6">
          <h3 class="font-medium text-gray-800 mb-4">Tournament Stats</h3>
          <div class="space-y-4 mt-6">
            <div
              class="flex items-center justify-between p-4 bg-indigo-50 rounded-xl"
            >
              <div>
                <p class="text-sm text-gray-500">Total Tournament</p>
                <p class="text-2xl font-bold text-indigo-700">
                  {{ analyticsStore.overview.summary.total_tournaments }}
                </p>
              </div>
              <span class="text-3xl">🏆</span>
            </div>
            <div
              class="flex items-center justify-between p-4 bg-green-50 rounded-xl"
            >
              <div>
                <p class="text-sm text-gray-500">Total Tim</p>
                <p class="text-2xl font-bold text-green-700">
                  {{ analyticsStore.overview.summary.total_teams }}
                </p>
              </div>
              <span class="text-3xl">🎮</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Row 2: Wider Charts -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Participants per Event -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6">
          <h3 class="font-medium text-gray-800 mb-4">Top 5 Event by Peserta</h3>
          <div class="h-56" v-if="participantsChart">
            <Bar :data="participantsChart" :options="barOptions" />
          </div>
          <p v-else class="text-gray-400 text-sm text-center py-12">
            Belum ada data
          </p>
        </div>

        <!-- Financial per Month -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6">
          <h3 class="font-medium text-gray-800 mb-4">Cash Flow per Bulan</h3>
          <div
            class="h-56"
            v-if="financialChart && financialChart.labels.length > 0"
          >
            <Line :data="financialChart" :options="chartOptions" />
          </div>
          <p v-else class="text-gray-400 text-sm text-center py-12">
            Belum ada data transaksi
          </p>
        </div>
      </div>

      <!-- Event Detail Analytics -->
      <div class="bg-white rounded-2xl border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-medium text-gray-800">Analytics per Event</h3>
          <select
            @change="selectEvent($event.target.value)"
            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option value="">-- Pilih Event --</option>
            <option
              v-for="event in eventStore.events"
              :key="event.id"
              :value="event.id"
            >
              {{ event.name }}
            </option>
          </select>
        </div>

        <div v-if="analyticsStore.eventDetail && selectedEventId">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
            <!-- Participant Trend -->
            <div>
              <h4 class="text-sm font-medium text-gray-600 mb-3">
                Tren Pendaftaran Peserta
              </h4>
              <div
                class="h-48"
                v-if="
                  participantTrendChart &&
                  participantTrendChart.labels.length > 0
                "
              >
                <Line
                  :data="participantTrendChart"
                  :options="{
                    ...chartOptions,
                    plugins: { legend: { display: false } },
                  }"
                />
              </div>
              <p v-else class="text-gray-400 text-sm text-center py-8">
                Belum ada data
              </p>
            </div>

            <!-- Check-in per Jam -->
            <div>
              <h4 class="text-sm font-medium text-gray-600 mb-3">
                Check-in per Jam
              </h4>
              <div
                class="h-48"
                v-if="checkinChart && checkinChart.labels.length > 0"
              >
                <Bar :data="checkinChart" :options="{ ...barOptions }" />
              </div>
              <p v-else class="text-gray-400 text-sm text-center py-8">
                Belum ada check-in
              </p>
            </div>

            <!-- Income by Category -->
            <div>
              <h4 class="text-sm font-medium text-gray-600 mb-3">
                Pemasukan per Kategori
              </h4>
              <div
                class="h-48"
                v-if="
                  incomeCategoryChart && incomeCategoryChart.labels.length > 0
                "
              >
                <Doughnut :data="incomeCategoryChart" :options="chartOptions" />
              </div>
              <p v-else class="text-gray-400 text-sm text-center py-8">
                Belum ada pemasukan
              </p>
            </div>

            <!-- Expense by Category -->
            <div>
              <h4 class="text-sm font-medium text-gray-600 mb-3">
                Pengeluaran per Kategori
              </h4>
              <div
                class="h-48"
                v-if="
                  expenseCategoryChart && expenseCategoryChart.labels.length > 0
                "
              >
                <Doughnut
                  :data="expenseCategoryChart"
                  :options="chartOptions"
                />
              </div>
              <p v-else class="text-gray-400 text-sm text-center py-8">
                Belum ada pengeluaran
              </p>
            </div>
          </div>
        </div>

        <div v-else class="text-center py-8 text-gray-400">
          Pilih event untuk melihat analytics detail
        </div>
      </div>
    </template>
  </div>
</template>
