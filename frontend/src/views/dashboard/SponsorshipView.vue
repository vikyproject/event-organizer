<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const prospects = ref([]);
const loading = ref(false);
const showForm = ref(false);
const editingProspect = ref(null);
const showRecommend = ref(false);
const recommendResult = ref("");
const loadingRecommend = ref(false);
const showPredict = ref(false);
const predictingId = ref(null);
const predictResult = ref("");
const loadingPredict = ref(false);

const form = ref({
  company_name: "",
  industry: "",
  contact_person: "",
  contact_email: "",
  contact_phone: "",
  notes: "",
  package: "gold",
  offered_amount: 0,
  status: "prospect",
});

const statusColumns = [
  { key: "prospect", label: "🆕 Prospek", color: "bg-gray-100" },
  { key: "contacted", label: "📞 Dihubungi", color: "bg-blue-50" },
  { key: "negotiating", label: "💬 Negosiasi", color: "bg-yellow-50" },
  {
    key: "proposal_sent",
    label: "📄 Proposal Terkirim",
    color: "bg-purple-50",
  },
  { key: "confirmed", label: "✅ Konfirmasi", color: "bg-green-50" },
  { key: "rejected", label: "❌ Ditolak", color: "bg-red-50" },
];

const packageColors = {
  platinum: "bg-purple-100 text-purple-700",
  gold: "bg-yellow-100 text-yellow-700",
  silver: "bg-gray-100 text-gray-600",
  bronze: "bg-orange-100 text-orange-700",
  custom: "bg-indigo-100 text-indigo-700",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await fetchProspects(eventId);
}

async function fetchProspects(eventId) {
  loading.value = true;
  try {
    const res = await api.get("/sponsorship", {
      params: { event_id: eventId },
    });
    prospects.value = res.data.data;
  } finally {
    loading.value = false;
  }
}

const prospectsByStatus = computed(() => {
  return statusColumns.reduce((acc, col) => {
    acc[col.key] = prospects.value.filter((p) => p.status === col.key);
    return acc;
  }, {});
});

function openCreate() {
  editingProspect.value = null;
  form.value = {
    company_name: "",
    industry: "",
    contact_person: "",
    contact_email: "",
    contact_phone: "",
    notes: "",
    package: "gold",
    offered_amount: 0,
    status: "prospect",
  };
  showForm.value = true;
}

function openEdit(prospect) {
  editingProspect.value = prospect;
  form.value = { ...prospect };
  showForm.value = true;
}

async function handleSubmit() {
  try {
    if (editingProspect.value) {
      const res = await api.put(
        `/sponsorship/${editingProspect.value.id}`,
        form.value,
      );
      const index = prospects.value.findIndex(
        (p) => p.id === editingProspect.value.id,
      );
      if (index !== -1) prospects.value[index] = res.data.data;
    } else {
      const res = await api.post("/sponsorship", {
        ...form.value,
        event_id: selectedEventId.value,
      });
      prospects.value.unshift(res.data.data);
    }
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function updateStatus(prospect, newStatus) {
  try {
    const res = await api.put(`/sponsorship/${prospect.id}`, {
      status: newStatus,
    });
    const index = prospects.value.findIndex((p) => p.id === prospect.id);
    if (index !== -1) prospects.value[index] = res.data.data;
  } catch (e) {
    alert("Gagal update status");
  }
}

async function handleDelete(prospect) {
  if (!confirm(`Hapus prospek "${prospect.company_name}"?`)) return;
  await api.delete(`/sponsorship/${prospect.id}`);
  prospects.value = prospects.value.filter((p) => p.id !== prospect.id);
}

async function handleRecommend() {
  showRecommend.value = true;
  loadingRecommend.value = true;
  try {
    const res = await api.post("/sponsorship/recommend", {
      event_id: parseInt(selectedEventId.value),
    });
    recommendResult.value = res.data.data;
  } catch (e) {
    recommendResult.value = "Gagal generate rekomendasi";
  } finally {
    loadingRecommend.value = false;
  }
}

async function handlePredict(prospect) {
  predictingId.value = prospect.id;
  showPredict.value = true;
  loadingPredict.value = true;
  try {
    const res = await api.post(`/sponsorship/${prospect.id}/predict`);
    predictResult.value = res.data.data;
    const index = prospects.value.findIndex((p) => p.id === prospect.id);
    if (index !== -1) prospects.value[index].acceptance_score = res.data.score;
  } catch (e) {
    predictResult.value = "Gagal generate prediksi";
  } finally {
    loadingPredict.value = false;
  }
}

const renderedRecommend = computed(() =>
  recommendResult.value ? marked(recommendResult.value) : "",
);
const renderedPredict = computed(() =>
  predictResult.value ? marked(predictResult.value) : "",
);

function formatRupiah(amount) {
  if (!amount) return "Rp 0";
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(amount);
}

const totalConfirmed = computed(() =>
  prospects.value
    .filter((p) => p.status === "confirmed")
    .reduce((sum, p) => sum + Number(p.offered_amount ?? 0), 0),
);
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Sponsorship Assistant</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola prospek sponsor dengan bantuan AI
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
      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Prospek</p>
          <p class="text-3xl font-bold text-gray-800 mt-1">
            {{ prospects.length }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Confirmed</p>
          <p class="text-3xl font-bold text-green-600 mt-1">
            {{ prospects.filter((p) => p.status === "confirmed").length }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Nilai Terkonfirmasi</p>
          <p class="text-xl font-bold text-indigo-600 mt-1">
            {{ formatRupiah(totalConfirmed) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Dalam Negosiasi</p>
          <p class="text-3xl font-bold text-yellow-600 mt-1">
            {{ prospects.filter((p) => p.status === "negotiating").length }}
          </p>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex gap-3 mb-6">
        <button
          @click="openCreate"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
        >
          + Tambah Prospek
        </button>
        <button
          @click="handleRecommend"
          class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
        >
          ✨ Rekomendasi Sponsor AI
        </button>
      </div>

      <!-- AI Recommend Panel -->
      <div
        v-if="showRecommend"
        class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
      >
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-medium text-gray-800">✨ Rekomendasi Sponsor AI</h3>
          <button
            @click="showRecommend = false"
            class="text-gray-400 hover:text-gray-600"
          >
            ✕
          </button>
        </div>
        <div
          v-if="loadingRecommend"
          class="flex items-center gap-3 text-gray-400"
        >
          <div
            class="w-5 h-5 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
          ></div>
          AI sedang mencari rekomendasi sponsor...
        </div>
        <div
          v-else
          class="prose prose-sm max-w-none text-gray-700"
          v-html="renderedRecommend"
        ></div>
      </div>

      <!-- Kanban Board -->
      <div v-if="loading" class="text-center py-12 text-gray-400">
        Memuat prospek...
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-3">
        <div
          v-for="col in statusColumns"
          :key="col.key"
          class="rounded-2xl overflow-hidden"
        >
          <div :class="col.color" class="px-3 py-2.5 border-b border-gray-200">
            <p class="text-xs font-semibold text-gray-700">{{ col.label }}</p>
            <p class="text-xs text-gray-400">
              {{ prospectsByStatus[col.key].length }} prospek
            </p>
          </div>
          <br />
          <div
            v-for="p in prospectsByStatus[col.key]"
            :key="p.id"
            class="bg-white rounded-xl border border-gray-200 p-3 hover:shadow-sm transition-shadow"
          >
            <p class="font-medium text-gray-800 text-sm">
              {{ p.company_name }}
            </p>
            <p v-if="p.industry" class="text-xs text-gray-400">
              {{ p.industry }}
            </p>

            <div class="flex items-center gap-1.5 mt-2 flex-wrap">
              <span
                v-if="p.package"
                :class="packageColors[p.package]"
                class="text-xs px-2 py-0.5 rounded-full font-medium capitalize"
                >{{ p.package }}</span
              >
              <span
                v-if="p.acceptance_score"
                class="text-xs px-2 py-0.5 rounded-full font-medium"
                :class="
                  p.acceptance_score >= 70
                    ? 'bg-green-100 text-green-700'
                    : p.acceptance_score >= 40
                      ? 'bg-yellow-100 text-yellow-700'
                      : 'bg-red-100 text-red-600'
                "
              >
                {{ p.acceptance_score }}% peluang
              </span>
            </div>

            <p
              v-if="p.offered_amount"
              class="text-xs font-semibold text-indigo-600 mt-1.5"
            >
              {{ formatRupiah(p.offered_amount) }}
            </p>
            <p
              v-if="p.notes"
              class="text-xs text-gray-500 mt-1.5 line-clamp-2 italic"
            >
              📝 {{ p.notes }}
            </p>

            <div class="flex gap-1 mt-2">
              <select
                :value="p.status"
                @change="updateStatus(p, $event.target.value)"
                class="flex-1 text-xs border border-gray-200 rounded px-1.5 py-1"
              >
                <option v-for="c in statusColumns" :key="c.key" :value="c.key">
                  {{ c.label }}
                </option>
              </select>
            </div>

            <div class="flex gap-2 mt-2">
              <button
                @click="handlePredict(p)"
                class="text-xs text-purple-600 hover:underline"
              >
                🔮 Prediksi
              </button>
              <button
                @click="openEdit(p)"
                class="text-xs text-indigo-600 hover:underline"
              >
                Edit
              </button>
              <button
                @click="handleDelete(p)"
                class="text-xs text-red-500 hover:underline"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Form -->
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
            {{ editingProspect ? "Edit Prospek" : "Tambah Prospek Sponsor" }}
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
              >Nama Perusahaan</label
            >
            <input
              v-model="form.company_name"
              type="text"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Industri</label
              >
              <input
                v-model="form.industry"
                type="text"
                placeholder="F&B, Tech, dll"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Paket</label
              >
              <select
                v-model="form.package"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="platinum">Platinum</option>
                <option value="gold">Gold</option>
                <option value="silver">Silver</option>
                <option value="bronze">Bronze</option>
                <option value="custom">Custom</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Contact Person</label
              >
              <input
                v-model="form.contact_person"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >No. HP</label
              >
              <input
                v-model="form.contact_phone"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Email</label
            >
            <input
              v-model="form.contact_email"
              type="email"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Nilai Ditawarkan (Rp)</label
            >
            <input
              v-model="form.offered_amount"
              type="number"
              min="0"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Catatan</label
            >
            <textarea
              v-model="form.notes"
              rows="2"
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
            @click="handleSubmit"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            {{ editingProspect ? "Simpan" : "Tambahkan" }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Predict -->
    <div
      v-if="showPredict"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            🔮 Prediksi Peluang Sponsorship
          </h2>
          <button
            @click="showPredict = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6">
          <div
            v-if="loadingPredict"
            class="flex items-center gap-3 text-gray-400"
          >
            <div
              class="w-5 h-5 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
            ></div>
            AI sedang menganalisis peluang...
          </div>
          <div
            v-else
            class="prose prose-sm max-w-none text-gray-700"
            v-html="renderedPredict"
          ></div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose :deep(h2) {
  font-size: 1.1rem;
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
}
.prose :deep(p) {
  margin: 0.5rem 0;
  line-height: 1.7;
}
.prose :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
}
.prose :deep(li) {
  margin: 0.25rem 0;
}
.prose :deep(strong) {
  font-weight: 600;
}
</style>
