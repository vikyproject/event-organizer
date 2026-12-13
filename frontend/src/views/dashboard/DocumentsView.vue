<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const documents = ref([]);
const loading = ref(false);
const selectedEventId = ref("");
const selectedDoc = ref(null);
const showPreview = ref(false);
const generatingLpj = ref(false);
const filterCategory = ref("");
const showImportModal = ref(false);
const importFile = ref(null);
const importLoading = ref(false);
const previewUrl = ref("");
const previewType = ref("");

const importForm = ref({
  title: "",
  category: "lainnya",
});

const groupedFormUploads = computed(() => {
  const uploads = documents.value.filter((d) => d.category === "form_upload");
  return uploads.reduce((acc, doc) => {
    const key = doc.form_title ?? "Form Lainnya";
    if (!acc[key]) acc[key] = [];
    acc[key].push(doc);
    return acc;
  }, {});
});

function handleFileChange(e) {
  importFile.value = e.target.files[0];
  // Auto-isi judul dari nama file
  if (e.target.files[0]) {
    const fileName = e.target.files[0].name.replace(/\.(pdf|docx|doc)$/i, "");
    importForm.value.title = fileName;
  }
}

async function handleImport() {
  if (!importFile.value) return alert("Pilih file dulu!");
  if (!importForm.value.title) return alert("Isi judul dokumen!");

  importLoading.value = true;
  const formData = new FormData();
  formData.append("file", importFile.value);
  formData.append("event_id", selectedEventId.value);
  formData.append("title", importForm.value.title);
  formData.append("category", importForm.value.category);

  try {
    const res = await api.post("/documents/import", formData, {
      headers: { "Content-Type": "multipart/form-data" },
    });
    documents.value.unshift(res.data.data);
    showImportModal.value = false;
    importFile.value = null;
    importForm.value = { title: "", category: "lainnya" };
    alert("✅ Dokumen berhasil diimport!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Import gagal");
  } finally {
    importLoading.value = false;
  }
}

const categoryLabels = {
  proposal: "📄 Proposal",
  proposal_sponsorship: "💼 Proposal Sponsorship",
  rundown: "🕒 Rundown",
  surat: "✉️ Surat",
  lpj: "📊 LPJ",
  tor: "📋 TOR",
  form_upload: "📎 Upload File Form",
  lainnya: "📁 Lainnya",
};

const categoryColors = {
  proposal: "bg-blue-100 text-blue-700",
  proposal_sponsorship: "bg-purple-100 text-purple-700",
  rundown: "bg-green-100 text-green-700",
  surat: "bg-yellow-100 text-yellow-700",
  lpj: "bg-red-100 text-red-700",
  tor: "bg-indigo-100 text-indigo-700",
  lainnya: "bg-gray-100 text-gray-700",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await fetchDocuments(eventId);
}

async function fetchDocuments(eventId) {
  loading.value = true;
  try {
    const res = await api.get("/documents", { params: { event_id: eventId } });
    documents.value = res.data.data;
  } finally {
    loading.value = false;
  }
}

async function generateLpj() {
  if (
    !confirm(
      "Generate LPJ otomatis dengan AI? Dokumen akan langsung tersimpan.",
    )
  )
    return;
  generatingLpj.value = true;
  try {
    const res = await api.post("/documents/generate-lpj", {
      event_id: parseInt(selectedEventId.value),
    });
    documents.value.unshift(res.data.document);
    alert("✅ LPJ berhasil di-generate dan disimpan!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal generate LPJ");
  } finally {
    generatingLpj.value = false;
  }
}

function openPreview(doc) {
  if (doc.file_type && ["pdf", "docx", "doc"].includes(doc.file_type)) {
    const url = `http://localhost:8000/files/documents/${doc.id}`;
    window.open(url, "_blank");
  } else {
    selectedDoc.value = doc;
    previewType.value = "markdown";
    showPreview.value = true;
  }
}

async function handleDelete(doc) {
  if (!confirm(`Hapus dokumen "${doc.title}"?`)) return;
  await api.delete(`/documents/${doc.id}`);
  documents.value = documents.value.filter((d) => d.id !== doc.id);
}

function downloadFile(doc) {
  if (doc.file_path) {
    const url = `http://localhost:8000/files/documents/${doc.id}?download=1`;
    const a = document.createElement("a");
    a.href = url;
    a.download = doc.original_filename ?? doc.title;
    a.click();
  } else {
    const blob = new Blob([doc.content], { type: "text/plain;charset=utf-8" });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `${doc.title}.md`;
    a.click();
    window.URL.revokeObjectURL(url);
  }
}

function copyContent(doc) {
  navigator.clipboard.writeText(doc.content);
  alert("Konten disalin ke clipboard!");
}

const renderedPreview = computed(() => {
  if (!selectedDoc.value) return "";
  return marked(selectedDoc.value.content);
});

const filteredDocuments = computed(() => {
  let docs = documents.value;

  if (filterCategory.value === "__form_uploads__") {
    // Tampilkan semua form uploads, group by form_title
    return docs.filter((d) => d.category === "form_upload");
  }

  if (filterCategory.value) {
    return docs.filter((d) => d.category === filterCategory.value);
  }

  // Default: sembunyikan form_upload dari list utama
  return docs.filter((d) => d.category !== "form_upload");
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
      <h1 class="text-2xl font-bold text-gray-800">Document Center</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola semua dokumen event dalam satu tempat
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
      <!-- Badge Form Uploads -->
      <div
        v-if="documents.filter((d) => d.category === 'form_upload').length > 0"
        class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-3 flex items-center justify-between mb-4"
      >
        <div class="flex items-center gap-2 text-sm text-indigo-700">
          <span>📎</span>
          <span>
            <strong>{{
              documents.filter((d) => d.category === "form_upload").length
            }}</strong>
            file dari form submission
          </span>
        </div>
        <button
          @click="filterCategory = '__form_uploads__'"
          class="text-xs text-indigo-600 hover:text-indigo-800 font-medium underline"
        >
          Lihat semua →
        </button>
      </div>

      <!-- Actions & Filter -->
      <div class="flex gap-3 mb-6 flex-wrap items-center justify-between">
        <div class="flex gap-2 flex-wrap">
          <select
            v-model="filterCategory"
            class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option value="">Semua Kategori</option>
            <option value="__form_uploads__">📎 Upload File Form</option>
            <option
              v-for="(label, cat) in categoryLabels"
              :key="cat"
              :value="cat"
            >
              {{ label }}
            </option>
          </select>
          <span class="text-sm text-gray-400 self-center">
            {{ filteredDocuments.length }} dokumen
          </span>
        </div>
        <div class="flex gap-3">
          <button
            @click="showImportModal = true"
            class="bg-gray-700 hover:bg-gray-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            📥 Import File
          </button>
          <button
            @click="generateLpj"
            :disabled="generatingLpj"
            class="bg-purple-600 hover:bg-purple-700 disabled:bg-purple-400 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            {{ generatingLpj ? "⏳ Generating..." : "📊 Generate LPJ AI" }}
          </button>
          <RouterLink
            to="/dashboard/ai-tools"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            ✨ Buat Dokumen Baru
          </RouterLink>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="text-center py-12 text-gray-400">
        Memuat dokumen...
      </div>

      <!-- ============ MODE: Dokumen Biasa ============ -->
      <template v-else-if="filterCategory !== '__form_uploads__'">
        <!-- Empty -->
        <div
          v-if="filteredDocuments.length === 0"
          class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
        >
          <p class="text-4xl mb-3">📁</p>
          <p class="text-gray-400">Belum ada dokumen</p>
          <RouterLink
            to="/dashboard/ai-tools"
            class="inline-block mt-4 bg-indigo-600 text-white text-sm font-medium px-4 py-2 rounded-lg"
          >
            Buka AI Tools
          </RouterLink>
        </div>

        <!-- Document Grid -->
        <div
          v-else
          class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
        >
          <div
            v-for="doc in filteredDocuments"
            :key="doc.id"
            class="bg-white rounded-2xl border border-gray-200 p-5 hover:shadow-md transition-shadow"
          >
            <!-- Header -->
            <div class="flex items-start justify-between mb-3">
              <span
                :class="categoryColors[doc.category]"
                class="text-xs px-2.5 py-1 rounded-full font-medium"
              >
                {{ categoryLabels[doc.category] }}
              </span>
              <div class="flex items-center gap-1.5">
                <span
                  v-if="doc.file_type"
                  class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-mono uppercase"
                >
                  {{ doc.file_type }}
                </span>
                <span class="text-xs text-gray-400">
                  {{
                    doc.generated_by === "ai"
                      ? "🤖"
                      : doc.generated_by === "import"
                        ? "📥"
                        : "✏️"
                  }}
                </span>
              </div>
            </div>

            <!-- Title -->
            <h3 class="font-semibold text-gray-800 mb-2 line-clamp-2">
              {{ doc.title }}
            </h3>

            <!-- Preview content -->
            <p class="text-xs text-gray-400 mb-4 line-clamp-3">
              {{ doc.content?.replace(/[#*`]/g, "").slice(0, 150) }}...
            </p>

            <!-- Date -->
            <p class="text-xs text-gray-400 mb-4">
              {{ formatDate(doc.created_at) }}
            </p>

            <!-- Actions -->
            <div class="flex gap-2 pt-3 border-t border-gray-100">
              <button
                @click="openPreview(doc)"
                class="flex-1 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-medium py-2 rounded-lg"
              >
                👁️ Preview
              </button>
              <button
                @click="downloadFile(doc)"
                class="px-3 py-2 bg-green-50 hover:bg-green-100 text-green-700 rounded-lg text-xs"
              >
                ⬇️
              </button>
              <button
                @click="handleDelete(doc)"
                class="px-3 py-2 bg-red-50 hover:bg-red-100 text-red-500 rounded-lg text-xs"
              >
                🗑️
              </button>
            </div>
          </div>
        </div>
      </template>

      <!-- ============ MODE: Form Uploads ============ -->
      <div v-else class="space-y-6">
        <!-- Empty form uploads -->
        <div
          v-if="Object.keys(groupedFormUploads).length === 0"
          class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
        >
          <p class="text-4xl mb-3">📎</p>
          <p class="text-gray-400">Belum ada file dari form submission</p>
        </div>

        <!-- Group by form_title -->
        <div
          v-else
          v-for="(files, formTitle) in groupedFormUploads"
          :key="formTitle"
          class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
        >
          <div
            class="px-5 py-3 bg-indigo-50 border-b border-indigo-100 flex items-center gap-2"
          >
            <span class="text-sm font-semibold text-indigo-800"
              >📋 {{ formTitle }}</span
            >
            <span
              class="text-xs text-indigo-500 bg-indigo-100 px-2 py-0.5 rounded-full"
            >
              {{ files.length }} file
            </span>
          </div>
          <div class="divide-y divide-gray-100">
            <div
              v-for="doc in files"
              :key="doc.id"
              class="px-5 py-4 flex items-center justify-between hover:bg-gray-50"
            >
              <div class="flex items-center gap-3">
                <span class="text-2xl">
                  {{
                    doc.file_type === "image"
                      ? "🖼️"
                      : doc.file_type === "video"
                        ? "🎬"
                        : doc.file_type === "audio"
                          ? "🎵"
                          : "📄"
                  }}
                </span>
                <div>
                  <p class="text-sm font-medium text-gray-800">
                    {{ doc.title }}
                  </p>
                  <p class="text-xs text-gray-400 mt-0.5">
                    {{ doc.original_filename }} ·
                    {{ formatDate(doc.created_at) }}
                  </p>
                </div>
              </div>
              <div class="flex gap-2">
                <a
                  :href="
                    doc.file_path
                      ? `http://localhost:8000/storage/${doc.file_path}`
                      : `http://localhost:8000/files/documents/${doc.id}`
                  "
                  target="_blank"
                  class="text-xs text-indigo-600 hover:text-indigo-800 font-medium px-3 py-1.5 border border-indigo-200 rounded-lg"
                >
                  👁️ Lihat
                </a>
                <button
                  @click="handleDelete(doc)"
                  class="text-xs text-red-500 hover:text-red-700 px-3 py-1.5 border border-red-100 rounded-lg"
                >
                  🗑️
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Preview -->
    <div
      v-if="showPreview && selectedDoc"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-5xl h-[90vh] flex flex-col">
        <div
          class="p-4 border-b border-gray-200 flex items-center justify-between"
        >
          <div>
            <h2 class="text-lg font-bold text-gray-800">
              {{ selectedDoc.title }}
            </h2>
            <span
              :class="categoryColors[selectedDoc.category]"
              class="text-xs px-2 py-0.5 rounded-full font-medium mt-1 inline-block"
            >
              {{ categoryLabels[selectedDoc.category] }}
            </span>
          </div>
          <div class="flex gap-2">
            <button
              @click="downloadFile(selectedDoc)"
              class="text-sm text-green-600 hover:text-green-800 px-3 py-1.5 border border-green-200 rounded-lg"
            >
              ⬇️ Download
            </button>
            <button
              @click="showPreview = false"
              class="text-gray-400 hover:text-gray-600 text-xl px-2"
            >
              ✕
            </button>
          </div>
        </div>

        <!-- Preview Area -->
        <div class="flex-1 overflow-hidden">
          <!-- PDF Preview -->
          <iframe
            v-if="previewType === 'pdf'"
            :src="previewUrl"
            class="w-full h-full border-0"
            type="application/pdf"
          />

          <!-- Office Preview (Google Docs Viewer) -->
          <div
            v-else-if="previewType === 'office'"
            class="w-full h-full flex flex-col"
          >
            <div
              class="bg-yellow-50 border-b border-yellow-200 px-4 py-2 text-xs text-yellow-700 flex items-center gap-2"
            >
              <span>⚠️</span>
              Preview via Google Docs Viewer — butuh koneksi internet.
              <a
                :href="`http://localhost:8000/api/documents/${selectedDoc.id}/file`"
                target="_blank"
                class="underline font-medium"
              >
                Buka langsung
              </a>
            </div>
            <iframe :src="previewUrl" class="w-full flex-1 border-0" />
          </div>

          <!-- Markdown Preview -->
          <div v-else class="flex-1 overflow-y-auto p-6">
            <div
              class="prose prose-sm max-w-none text-gray-700"
              v-html="renderedPreview"
            ></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal Import File -->
  <div
    v-if="showImportModal"
    class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
  >
    <div class="bg-white rounded-2xl w-full max-w-md">
      <div
        class="p-6 border-b border-gray-200 flex items-center justify-between"
      >
        <h2 class="text-lg font-bold text-gray-800">📥 Import Dokumen</h2>
        <button
          @click="showImportModal = false"
          class="text-gray-400 hover:text-gray-600 text-xl"
        >
          ✕
        </button>
      </div>

      <div class="p-6 space-y-4">
        <!-- Info -->
        <div
          class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-700"
        >
          <p class="font-medium mb-1">Format yang didukung:</p>
          <div class="flex gap-3 mt-2">
            <span
              class="bg-white border border-blue-200 px-3 py-1 rounded-lg text-xs font-medium"
              >📄 PDF</span
            >
          </div>
          <p class="text-xs mt-2 opacity-70">Maksimal ukuran file: 10MB</p>
        </div>

        <!-- File Input -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Pilih File</label
          >
          <input
            type="file"
            accept=".pdf"
            @change="handleFileChange"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <p v-if="importFile" class="text-xs text-green-600 mt-1">
            ✅ {{ importFile.name }} ({{ (importFile.size / 1024).toFixed(1) }}
            KB)
          </p>
        </div>

        <!-- Judul -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Judul Dokumen</label
          >
          <input
            v-model="importForm.title"
            type="text"
            placeholder="Nama dokumen..."
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>

        <!-- Kategori -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Kategori</label
          >
          <select
            v-model="importForm.category"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option
              v-for="(label, cat) in categoryLabels"
              :key="cat"
              :value="cat"
            >
              {{ label }}
            </option>
          </select>
        </div>
      </div>

      <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
        <button
          @click="showImportModal = false"
          class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
        >
          Batal
        </button>
        <button
          @click="handleImport"
          :disabled="importLoading"
          class="px-4 py-2.5 text-sm bg-gray-700 hover:bg-gray-800 disabled:bg-gray-400 text-white font-medium rounded-lg"
        >
          {{ importLoading ? "Mengimport..." : "📥 Import Sekarang" }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose :deep(h1) {
  font-size: 1.3rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
  color: #1f2937;
}
.prose :deep(h2) {
  font-size: 1.15rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
  color: #1f2937;
}
.prose :deep(h3) {
  font-size: 1rem;
  font-weight: 600;
  margin: 0.75rem 0 0.25rem;
  color: #374151;
}
.prose :deep(h4) {
  font-size: 0.9rem;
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
.prose :deep(table) {
  width: 100%;
  border-collapse: collapse;
  margin: 1rem 0;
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
.prose :deep(blockquote) {
  border-left: 3px solid #e5e7eb;
  padding-left: 1rem;
  color: #6b7280;
}
</style>
