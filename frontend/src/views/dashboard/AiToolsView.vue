<script setup>
import { ref, computed, onMounted, watch } from "vue";
import { marked } from "marked";
import { useAiStore } from "@/stores/ai";
import api from "@/services/axios";
import { useAuthStore } from "@/stores/auth";

const ai = useAiStore();
const activeTab = ref("concept");
const showSaveModal = ref(false);
const eventStore = useAuthStore();

const saveForm = ref({
  event_id: "",
  title: "",
  category: "proposal",
});
const saving = ref(false);
const categoryMap = {
  concept: "lainnya",
  proposal: "proposal",
  rundown: "rundown",
  letter: "surat",
};
// Otomatis set category berdasarkan tab aktif
watch(activeTab, (tab) => {
  saveForm.value.category = categoryMap[tab] ?? "lainnya";
  saveForm.value.title = "";
});

async function handleSave() {
  if (!saveForm.value.event_id || !saveForm.value.title) {
    alert("Pilih event dan isi judul dokumen!");
    return;
  }
  saving.value = true;
  try {
    await api.post("/documents", {
      event_id: parseInt(saveForm.value.event_id),
      title: saveForm.value.title,
      category: saveForm.value.category,
      content: ai.result,
      generated_by: "ai",
    });
    showSaveModal.value = false;
    alert("✅ Dokumen berhasil disimpan ke Document Center!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal menyimpan");
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  await eventStore.fetchEvents();
});

// Form concept
const conceptForm = ref({
  theme: "",
  category: "festival",
  target: "",
});

// Form proposal
const proposalForm = ref({
  event_name: "",
  theme: "",
  category: "festival",
  location: "",
  start_date: "",
  end_date: "",
  quota: 100,
  target: "",
  organization: "",
});

// Form rundown
const rundownForm = ref({
  event_name: "",
  category: "festival",
  theme: "",
  duration: "8 jam",
  sessions: 5,
});

// Form surat
const letterForm = ref({
  type: "undangan",
  event_name: "",
  organization: "",
  recipient: "",
  details: "",
});

const renderedResult = computed(() => {
  if (!ai.result) return "";
  return marked(ai.result);
});

async function handleGenerate() {
  if (activeTab.value === "concept")
    await ai.generateConcept(conceptForm.value);
  if (activeTab.value === "proposal")
    await ai.generateProposal(proposalForm.value);
  if (activeTab.value === "rundown")
    await ai.generateRundown(rundownForm.value);
  if (activeTab.value === "letter") await ai.generateLetter(letterForm.value);
}

function copyResult() {
  navigator.clipboard.writeText(ai.result);
  alert("Hasil disalin ke clipboard!");
}

const tabs = [
  { id: "concept", label: "💡 Concept Generator" },
  { id: "proposal", label: "📄 Proposal Generator" },
  { id: "rundown", label: "🕒 Rundown Generator" },
  { id: "letter", label: "✉️ Surat Generator" },
];
</script>

<template>
  <div class="p-8">
    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">AI Tools</h1>
      <p class="text-gray-500 text-sm mt-1">
        Generate dokumen event secara otomatis dengan AI
      </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Left: Form -->
      <div class="bg-white rounded-2xl border border-gray-200">
        <!-- Tabs -->
        <div class="flex border-b border-gray-200 overflow-x-auto">
          <button
            v-for="tab in tabs"
            :key="tab.id"
            @click="
              activeTab = tab.id;
              ai.result = '';
            "
            :class="
              activeTab === tab.id
                ? 'border-b-2 border-indigo-600 text-indigo-600 font-medium'
                : 'text-gray-500 hover:text-gray-700'
            "
            class="px-4 py-3 text-sm whitespace-nowrap transition-colors"
          >
            {{ tab.label }}
          </button>
        </div>

        <div class="p-6 space-y-4">
          <!-- CONCEPT FORM -->
          <template v-if="activeTab === 'concept'">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tema Event</label
              >
              <input
                v-model="conceptForm.theme"
                type="text"
                placeholder="Budaya Jepang Modern"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Jenis Acara</label
              >
              <select
                v-model="conceptForm.category"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="festival">Festival</option>
                <option value="seminar">Seminar</option>
                <option value="workshop">Workshop</option>
                <option value="turnamen">Turnamen Esport</option>
                <option value="konser">Konser</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Target Peserta</label
              >
              <input
                v-model="conceptForm.target"
                type="text"
                placeholder="Mahasiswa dan komunitas jejepangan"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </template>

          <!-- PROPOSAL FORM -->
          <template v-if="activeTab === 'proposal'">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Event</label
              >
              <input
                v-model="proposalForm.event_name"
                type="text"
                placeholder="Festival Jejepangan 2026"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Organisasi</label
              >
              <input
                v-model="proposalForm.organization"
                type="text"
                placeholder="Himpunan Mahasiswa SI"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Tema</label
                >
                <input
                  v-model="proposalForm.theme"
                  type="text"
                  placeholder="Budaya Jepang"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Kategori</label
                >
                <select
                  v-model="proposalForm.category"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <option value="festival">Festival</option>
                  <option value="seminar">Seminar</option>
                  <option value="workshop">Workshop</option>
                  <option value="turnamen">Turnamen</option>
                  <option value="konser">Konser</option>
                </select>
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Lokasi</label
              >
              <input
                v-model="proposalForm.location"
                type="text"
                placeholder="Gedung Serbaguna Kampus"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Tanggal Mulai</label
                >
                <input
                  v-model="proposalForm.start_date"
                  type="date"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Tanggal Selesai</label
                >
                <input
                  v-model="proposalForm.end_date"
                  type="date"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Kuota Peserta</label
                >
                <input
                  v-model="proposalForm.quota"
                  type="number"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Target Peserta</label
                >
                <input
                  v-model="proposalForm.target"
                  type="text"
                  placeholder="Mahasiswa"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
            </div>
          </template>

          <!-- RUNDOWN FORM -->
          <template v-if="activeTab === 'rundown'">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Event</label
              >
              <input
                v-model="rundownForm.event_name"
                type="text"
                placeholder="Festival Jejepangan 2026"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tema</label
              >
              <input
                v-model="rundownForm.theme"
                type="text"
                placeholder="Budaya Jepang Modern"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Kategori</label
                >
                <select
                  v-model="rundownForm.category"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <option value="festival">Festival</option>
                  <option value="seminar">Seminar</option>
                  <option value="workshop">Workshop</option>
                  <option value="turnamen">Turnamen</option>
                  <option value="konser">Konser</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Durasi Total</label
                >
                <input
                  v-model="rundownForm.duration"
                  type="text"
                  placeholder="8 jam"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Jumlah Sesi</label
              >
              <input
                v-model="rundownForm.sessions"
                type="number"
                min="1"
                max="20"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </template>

          <!-- SURAT FORM -->
          <template v-if="activeTab === 'letter'">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Jenis Surat</label
              >
              <select
                v-model="letterForm.type"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="undangan">Surat Undangan</option>
                <option value="sponsor">Surat Permohonan Sponsor</option>
                <option value="tugas">Surat Tugas</option>
                <option value="kerjasama">Surat Kerjasama</option>
                <option value="izin">Surat Izin Kegiatan</option>
                <option value="peminjaman">Surat Peminjaman</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Event</label
              >
              <input
                v-model="letterForm.event_name"
                type="text"
                placeholder="Festival Jejepangan 2026"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Organisasi</label
              >
              <input
                v-model="letterForm.organization"
                type="text"
                placeholder="Himpunan Mahasiswa SI"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Ditujukan Kepada</label
              >
              <input
                v-model="letterForm.recipient"
                type="text"
                placeholder="Dekan Fakultas Teknik"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Detail Tambahan</label
              >
              <textarea
                v-model="letterForm.details"
                rows="3"
                placeholder="Informasi tambahan yang perlu disertakan..."
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              ></textarea>
            </div>
          </template>

          <!-- Generate Button -->
          <button
            @click="handleGenerate"
            :disabled="ai.loading"
            class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-medium rounded-lg py-3 text-sm transition-colors flex items-center justify-center gap-2"
          >
            <span v-if="ai.loading">⏳ Sedang generate...</span>
            <span v-else>✨ Generate dengan AI</span>
          </button>
        </div>
      </div>

      <!-- Right: Result -->
      <div class="bg-white rounded-2xl border border-gray-200 flex flex-col">
        <div
          class="p-4 border-b border-gray-200 flex items-center justify-between"
        >
          <h3 class="font-medium text-gray-800">Hasil Generate</h3>
          <div class="flex gap-2" v-if="ai.result">
            <button
              @click="copyResult"
              class="text-sm text-gray-500 hover:text-gray-700 font-medium px-3 py-1.5 border border-gray-200 rounded-lg"
            >
              📋 Salin
            </button>
            <button
              @click="showSaveModal = true"
              class="text-sm text-indigo-600 hover:text-indigo-800 font-medium px-3 py-1.5 border border-indigo-200 rounded-lg bg-indigo-50"
            >
              💾 Simpan
            </button>
          </div>
        </div>

        <div class="flex-1 p-6 overflow-y-auto">
          <!-- Loading -->
          <div
            v-if="ai.loading"
            class="flex flex-col items-center justify-center h-full gap-3"
          >
            <div
              class="w-10 h-10 border-4 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
            ></div>
            <p class="text-gray-400 text-sm">AI sedang membuat dokumen...</p>
          </div>

          <!-- Error -->
          <div v-else-if="ai.error" class="text-red-500 text-sm">
            {{ ai.error }}
          </div>

          <!-- Empty -->
          <div
            v-else-if="!ai.result"
            class="flex flex-col items-center justify-center h-full text-center gap-2"
          >
            <p class="text-4xl">✨</p>
            <p class="text-gray-400 text-sm">
              Hasil generate AI akan muncul di sini
            </p>
          </div>

          <!-- Result -->
          <div
            v-else
            class="prose prose-sm max-w-none text-gray-700"
            v-html="renderedResult"
          ></div>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal Simpan Dokumen -->
  <div
    v-if="showSaveModal"
    class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
  >
    <div class="bg-white rounded-2xl w-full max-w-md">
      <div
        class="p-6 border-b border-gray-200 flex items-center justify-between"
      >
        <h2 class="text-lg font-bold text-gray-800">
          💾 Simpan ke Document Center
        </h2>
        <button
          @click="showSaveModal = false"
          class="text-gray-400 hover:text-gray-600 text-xl"
        >
          ✕
        </button>
      </div>
      <div class="p-6 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Event</label
          >
          <select
            v-model="saveForm.event_id"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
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
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Judul Dokumen</label
          >
          <input
            v-model="saveForm.title"
            type="text"
            :placeholder="`Contoh: Proposal Festival 2026`"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Kategori</label
          >
          <select
            v-model="saveForm.category"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option value="proposal">Proposal Kegiatan</option>
            <option value="proposal_sponsorship">Proposal Sponsorship</option>
            <option value="rundown">Rundown</option>
            <option value="surat">Surat</option>
            <option value="lpj">LPJ</option>
            <option value="tor">TOR</option>
            <option value="lainnya">Lainnya</option>
          </select>
        </div>
      </div>
      <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
        <button
          @click="showSaveModal = false"
          class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
        >
          Batal
        </button>
        <button
          @click="handleSave"
          :disabled="saving"
          class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-medium rounded-lg"
        >
          {{ saving ? "Menyimpan..." : "Simpan Dokumen" }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose :deep(h1) {
  font-size: 1.25rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
  color: #1f2937;
}
.prose :deep(h2) {
  font-size: 1.1rem;
  font-weight: 600;
  margin: 1rem 0 0.5rem;
  color: #1f2937;
}
.prose :deep(h3) {
  font-size: 1rem;
  font-weight: 600;
  margin: 0.75rem 0 0.25rem;
  color: #374151;
}
.prose :deep(p) {
  margin: 0.5rem 0;
  line-height: 1.7;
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
.prose :deep(table) {
  width: 100%;
  border-collapse: collapse;
  margin: 1rem 0;
  font-size: 0.85rem;
}
.prose :deep(th) {
  background: #f3f4f6;
  padding: 0.5rem 0.75rem;
  text-align: left;
  border: 1px solid #e5e7eb;
  font-weight: 600;
}
.prose :deep(td) {
  padding: 0.5rem 0.75rem;
  border: 1px solid #e5e7eb;
}
.prose :deep(strong) {
  font-weight: 600;
  color: #1f2937;
}
</style>
