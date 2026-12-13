<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const assessments = ref([]);
const loading = ref(false);
const generating = ref(false);
const showForm = ref(false);
const selectedAssessment = ref(null);

const form = ref({
  weather_concern: false,
  security_level: "sedang",
  parking_available: true,
  expected_crowd: "sedang",
  indoor_outdoor: "indoor",
  additional_notes: "",
});

const riskColors = {
  low: {
    bg: "bg-green-50",
    text: "text-green-700",
    badge: "bg-green-100 text-green-700",
  },
  medium: {
    bg: "bg-yellow-50",
    text: "text-yellow-700",
    badge: "bg-yellow-100 text-yellow-700",
  },
  high: {
    bg: "bg-orange-50",
    text: "text-orange-700",
    badge: "bg-orange-100 text-orange-700",
  },
  critical: {
    bg: "bg-red-50",
    text: "text-red-700",
    badge: "bg-red-100 text-red-700",
  },
};

const riskLabels = {
  low: "🟢 Rendah",
  medium: "🟡 Sedang",
  high: "🟠 Tinggi",
  critical: "🔴 Kritis",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await fetchAssessments(eventId);
}

async function fetchAssessments(eventId) {
  loading.value = true;
  try {
    const res = await api.get("/risk-assessments", {
      params: { event_id: eventId },
    });
    assessments.value = res.data.data;
  } finally {
    loading.value = false;
  }
}

async function handleGenerate() {
  generating.value = true;
  try {
    const res = await api.post("/risk-assessments/generate", {
      event_id: parseInt(selectedEventId.value),
      ...form.value,
    });
    assessments.value.unshift(res.data.data);
    showForm.value = false;
    selectedAssessment.value = res.data.data;
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal generate analisis");
  } finally {
    generating.value = false;
  }
}

async function handleDelete(assessment) {
  if (!confirm("Hapus analisis risiko ini?")) return;
  await api.delete(`/risk-assessments/${assessment.id}`);
  assessments.value = assessments.value.filter((a) => a.id !== assessment.id);
  if (selectedAssessment.value?.id === assessment.id)
    selectedAssessment.value = null;
}

const renderedContent = computed(() => {
  if (!selectedAssessment.value) return "";
  return marked(selectedAssessment.value.content);
});

function formatDate(date) {
  return new Date(date).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">AI Risk Assessment</h1>
      <p class="text-gray-500 text-sm mt-1">
        Analisis risiko dan rencana mitigasi otomatis dengan AI
      </p>
    </div>

    <!-- Pilih Event -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 mb-6">
      <label class="block text-sm font-medium text-gray-700 mb-2"
        >Pilih Event</label
      >
      <select
        @change="selectEvent($event.target.value)"
        class="w-full max-w-md border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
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

    <template v-if="selectedEventId">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sidebar: List Assessment -->
        <div class="lg:col-span-1 space-y-4">
          <button
            @click="showForm = true"
            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-3 rounded-xl text-sm transition-colors"
          >
            ⚠️ Generate Analisis Baru
          </button>

          <div v-if="loading" class="text-center py-8 text-gray-400 text-sm">
            Memuat...
          </div>

          <div
            v-else-if="assessments.length === 0"
            class="bg-white rounded-2xl border border-gray-200 p-8 text-center"
          >
            <p class="text-3xl mb-2">🛡️</p>
            <p class="text-gray-400 text-sm">Belum ada analisis risiko</p>
          </div>

          <div v-else class="space-y-2">
            <div
              v-for="a in assessments"
              :key="a.id"
              @click="selectedAssessment = a"
              :class="
                selectedAssessment?.id === a.id
                  ? 'border-indigo-400 ring-2 ring-indigo-100'
                  : 'border-gray-200'
              "
              class="bg-white rounded-xl border p-4 cursor-pointer hover:border-indigo-300 transition-colors"
            >
              <div class="flex items-center justify-between mb-2">
                <span
                  :class="riskColors[a.risk_level]?.badge"
                  class="text-xs px-2.5 py-1 rounded-full font-medium"
                >
                  {{ riskLabels[a.risk_level] ?? a.risk_level }}
                </span>
                <button
                  @click.stop="handleDelete(a)"
                  class="text-red-400 hover:text-red-600 text-xs"
                >
                  🗑️
                </button>
              </div>
              <p class="text-xs text-gray-400">
                {{ formatDate(a.created_at) }}
              </p>
            </div>
          </div>
        </div>

        <!-- Main: Detail Content -->
        <div class="lg:col-span-2">
          <div
            v-if="!selectedAssessment"
            class="bg-white rounded-2xl border border-gray-200 p-16 text-center"
          >
            <p class="text-5xl mb-3">🛡️</p>
            <p class="text-gray-400">
              Pilih analisis untuk melihat detail, atau generate baru
            </p>
          </div>

          <div v-else class="bg-white rounded-2xl border border-gray-200">
            <div
              class="p-5 border-b border-gray-200 flex items-center justify-between"
              :class="riskColors[selectedAssessment.risk_level]?.bg"
            >
              <div>
                <h3 class="font-bold text-gray-800">Hasil Analisis Risiko</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                  {{ formatDate(selectedAssessment.created_at) }}
                </p>
              </div>
              <span
                :class="riskColors[selectedAssessment.risk_level]?.badge"
                class="text-sm px-3 py-1.5 rounded-full font-semibold"
              >
                {{ riskLabels[selectedAssessment.risk_level] }}
              </span>
            </div>
            <div
              class="p-6 prose prose-sm max-w-none text-gray-700"
              v-html="renderedContent"
            ></div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Form Generate -->
    <div
      v-if="showForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            ⚠️ Generate Analisis Risiko
          </h2>
          <button
            @click="showForm = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>

        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Tipe Venue</label
            >
            <select
              v-model="form.indoor_outdoor"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="indoor">Indoor</option>
              <option value="outdoor">Outdoor</option>
              <option value="both">Indoor & Outdoor</option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Level Keamanan</label
              >
              <select
                v-model="form.security_level"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="rendah">Rendah</option>
                <option value="sedang">Sedang</option>
                <option value="tinggi">Tinggi</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Estimasi Kepadatan</label
              >
              <select
                v-model="form.expected_crowd"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="sedikit">Sedikit</option>
                <option value="sedang">Sedang</option>
                <option value="padat">Padat</option>
                <option value="sangat_padat">Sangat Padat</option>
              </select>
            </div>
          </div>

          <div class="space-y-3">
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="form.weather_concern"
                type="checkbox"
                class="w-4 h-4 text-indigo-600"
              />
              <span class="text-sm text-gray-700"
                >Ada kekhawatiran terkait cuaca</span
              >
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="form.parking_available"
                type="checkbox"
                class="w-4 h-4 text-indigo-600"
              />
              <span class="text-sm text-gray-700">Parkir tersedia memadai</span>
            </label>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Catatan Tambahan</label
            >
            <textarea
              v-model="form.additional_notes"
              rows="3"
              placeholder="Informasi tambahan terkait risiko event ini..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
        </div>

        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleGenerate"
            :disabled="generating"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-medium rounded-lg"
          >
            {{ generating ? "⏳ Menganalisis..." : "✨ Generate Analisis" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose :deep(h1) {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
}
.prose :deep(h2) {
  font-size: 1.15rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
}
.prose :deep(h3) {
  font-size: 1rem;
  font-weight: 600;
  margin: 0.75rem 0 0.25rem;
}
.prose :deep(h4) {
  font-size: 0.95rem;
  font-weight: 600;
  margin: 0.5rem 0 0.25rem;
  color: #4b5563;
}
.prose :deep(p) {
  margin: 0.5rem 0;
  line-height: 1.8;
}
.prose :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
  margin: 0.5rem 0;
}
.prose :deep(ol) {
  list-style: decimal;
  padding-left: 1.5rem;
  margin: 0.5rem 0;
}
.prose :deep(li) {
  margin: 0.25rem 0;
}
.prose :deep(strong) {
  font-weight: 600;
  color: #1f2937;
}
</style>
