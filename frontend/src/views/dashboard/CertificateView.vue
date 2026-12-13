<script setup>
import { ref, onMounted } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const templates = ref({ participant: null, committee: null });
const certificates = ref([]);
const showTemplateForm = ref(false);
const editingType = ref("participant");
const generating = ref(false);
const showDesignEditor = ref(false);
const editingTemplate = ref(null);
const designPreviewUrl = ref("");

// === ELEMENTS (baru — gantikan textPositions) ===
const elements = ref([]);
const draggingEl = ref(null);
const previewRef = ref(null);

const defaultTextTemplates = [
  {
    type: "text",
    label: "Nama Penerima",
    value: "{{name}}",
    size: 32,
    color: "#1f2937",
    align: "center",
    bold: true,
    width: null,
    height: null,
  },
  {
    type: "text",
    label: "Nomor Sertifikat",
    value: "No. {{cert_number}}",
    size: 11,
    color: "#6b7280",
    align: "center",
    bold: false,
    width: null,
    height: null,
  },
  {
    type: "text",
    label: "Tanggal",
    value: "{{date}}",
    size: 11,
    color: "#6b7280",
    align: "center",
    bold: false,
    width: null,
    height: null,
  },
  {
    type: "text",
    label: "Nama Ketua Panitia",
    value: "Nama Ketua",
    size: 12,
    color: "#1f2937",
    align: "center",
    bold: true,
    width: null,
    height: null,
  },
  {
    type: "text",
    label: "Jabatan Ketua",
    value: "Ketua Panitia",
    size: 10,
    color: "#6b7280",
    align: "center",
    bold: false,
    width: null,
    height: null,
  },
  {
    type: "text",
    label: "Nama Pemateri",
    value: "Nama Pemateri",
    size: 12,
    color: "#1f2937",
    align: "center",
    bold: true,
    width: null,
    height: null,
  },
  {
    type: "text",
    label: "Jabatan Pemateri",
    value: "Pemateri",
    size: 10,
    color: "#6b7280",
    align: "center",
    bold: false,
    width: null,
    height: null,
  },
  {
    type: "image",
    label: "TTD Ketua Panitia",
    value: "",
    size: null,
    color: null,
    align: null,
    bold: false,
    width: 15,
    height: 8,
  },
  {
    type: "image",
    label: "TTD Pemateri",
    value: "",
    size: null,
    color: null,
    align: null,
    bold: false,
    width: 15,
    height: 8,
  },
];

function openDesignEditor(type) {
  editingTemplate.value = templates.value[type];
  if (!editingTemplate.value)
    return alert("Buat template dulu sebelum upload desain!");

  // Load elements tersimpan atau kosong
  elements.value = editingTemplate.value.elements
    ? editingTemplate.value.elements.map((el) => ({ ...el }))
    : [];

  if (editingTemplate.value.custom_design_path) {
    const filename = editingTemplate.value.custom_design_path.split("/").pop();
    designPreviewUrl.value = `http://localhost:8000/files/certificate-designs/${filename}`;
  } else {
    designPreviewUrl.value = "";
  }

  showDesignEditor.value = true;
}

async function handleDesignUpload(e) {
  const file = e.target.files[0];
  if (!file) return;

  const formData = new FormData();
  formData.append("design", file);

  try {
    const res = await api.post(
      `/certificate-templates/${editingTemplate.value.id}/design`,
      formData,
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    editingTemplate.value = res.data.data;
    const filename = res.data.data.custom_design_path.split("/").pop();
    designPreviewUrl.value = `http://localhost:8000/files/certificate-designs/${filename}`;
    await fetchAll(selectedEventId.value);
  } catch {
    alert("Gagal upload desain");
  }
}

function addElement(template) {
  elements.value.push({
    id: "el_" + Date.now(),
    type: template.type,
    label: template.label,
    value: template.value,
    x: 50,
    y: 50,
    size: template.size,
    color: template.color,
    align: template.align,
    bold: template.bold,
    width: template.width,
    height: template.height,
    image_path: null,
    _preview: null,
  });
}

function removeElement(index) {
  elements.value.splice(index, 1);
}

function startDragEl(el, e) {
  draggingEl.value = el;
  e.preventDefault();
}

function onPreviewMouseMove(e) {
  if (!draggingEl.value || !previewRef.value) return;
  const rect = previewRef.value.getBoundingClientRect();
  const x = ((e.clientX - rect.left) / rect.width) * 100;
  const y = ((e.clientY - rect.top) / rect.height) * 100;
  draggingEl.value.x = Math.max(0, Math.min(100, Math.round(x * 10) / 10));
  draggingEl.value.y = Math.max(0, Math.min(100, Math.round(y * 10) / 10));
}

function stopDragEl() {
  draggingEl.value = null;
}

async function handleElementImageUpload(e, el) {
  const file = e.target.files[0];
  if (!file) return;

  const formData = new FormData();
  formData.append("image", file);
  formData.append("element_id", el.id);

  try {
    const res = await api.post(
      `/certificate-templates/${editingTemplate.value.id}/element-image`,
      formData,
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    el.image_path = res.data.path;
    el._preview = URL.createObjectURL(file);
    alert("✅ TTD berhasil diupload!");
  } catch {
    alert("Gagal upload TTD");
  }
}

async function saveElements() {
  try {
    // Hapus _preview sebelum kirim ke backend (tidak perlu disimpan)
    const payload = elements.value.map(({ _preview, ...el }) => el);
    await api.post(
      `/certificate-templates/${editingTemplate.value.id}/elements`,
      { elements: payload },
    );
    alert("✅ Elemen tersimpan!");
    showDesignEditor.value = false;
    await fetchAll(selectedEventId.value);
  } catch {
    alert("Gagal menyimpan elemen");
  }
}

function getElementPreviewStyle(el) {
  return {
    position: "absolute",
    left: el.x + "%",
    top: el.y + "%",
    transform: "translate(-50%, -50%)",
    cursor: "move",
    zIndex: 10,
    userSelect: "none",
  };
}

// === TEMPLATE FORM ===
const templateForm = ref({
  type: "participant",
  title: "",
  body_text: "",
  signer_name: "",
  signer_position: "",
  background_color: "#ffffff",
  accent_color: "#6366f1",
});

const defaultTexts = {
  participant:
    "atas partisipasi dan kehadirannya dalam acara {{event_name}} yang diselenggarakan pada {{event_date}} di {{location}}.",
  committee:
    "atas dedikasi dan kontribusinya sebagai panitia dalam menyukseskan acara {{event_name}} yang diselenggarakan pada {{event_date}}.",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await fetchAll(eventId);
}

async function fetchAll(eventId) {
  const [tRes, cRes] = await Promise.all([
    api.get("/certificate-templates", { params: { event_id: eventId } }),
    api.get("/certificates", { params: { event_id: eventId } }),
  ]);
  templates.value.participant =
    tRes.data.data.find((t) => t.type === "participant") ?? null;
  templates.value.committee =
    tRes.data.data.find((t) => t.type === "committee") ?? null;
  certificates.value = cRes.data.data;
}

function openTemplateForm(type) {
  editingType.value = type;
  const existing = templates.value[type];
  templateForm.value = existing
    ? { ...existing }
    : {
        type,
        title:
          type === "participant"
            ? "Sertifikat Peserta"
            : "Sertifikat Apresiasi Panitia",
        body_text: defaultTexts[type],
        signer_name: "",
        signer_position: "",
        background_color: "#ffffff",
        accent_color: "#6366f1",
      };
  showTemplateForm.value = true;
}

async function saveTemplate() {
  try {
    await api.post("/certificate-templates", {
      event_id: selectedEventId.value,
      ...templateForm.value,
    });
    showTemplateForm.value = false;
    await fetchAll(selectedEventId.value);
    alert("✅ Template tersimpan!");
  } catch {
    alert("Gagal menyimpan template");
  }
}

async function generateParticipants() {
  if (!templates.value.participant) return alert("Buat template peserta dulu!");
  generating.value = true;
  try {
    const res = await api.post("/certificates/generate-participants", {
      event_id: selectedEventId.value,
    });
    alert("✅ " + res.data.message);
    await fetchAll(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal generate");
  } finally {
    generating.value = false;
  }
}

async function generateCommittees() {
  if (!templates.value.committee) return alert("Buat template panitia dulu!");
  generating.value = true;
  try {
    const res = await api.post("/certificates/generate-committees", {
      event_id: selectedEventId.value,
    });
    alert("✅ " + res.data.message);
    await fetchAll(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal generate");
  } finally {
    generating.value = false;
  }
}

async function deleteCertificate(cert) {
  if (!confirm(`Hapus sertifikat "${cert.recipient_name}"?`)) return;
  await api.delete(`/certificates/${cert.id}`);
  certificates.value = certificates.value.filter((c) => c.id !== cert.id);
}

function getCertUrl(cert, download = false) {
  const filename = cert.file_path.split("/").pop();
  return `http://localhost:8000/files/certificates/${filename}${download ? "?download=1" : ""}`;
}
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Sertifikat Otomatis</h1>
      <p class="text-gray-500 text-sm mt-1">
        Generate sertifikat untuk peserta dan panitia
      </p>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 p-6 mb-6">
      <label class="block text-sm font-medium text-gray-700 mb-2"
        >Pilih Event</label
      >
      <select
        @change="selectEvent($event.target.value)"
        class="w-full max-w-md border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
      >
        <option value="">-- Pilih Event --</option>
        <option v-for="e in eventStore.events" :key="e.id" :value="e.id">
          {{ e.name }}
        </option>
      </select>
    </div>

    <template v-if="selectedEventId">
      <!-- Templates -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <div class="flex justify-between items-center mb-3">
            <h3 class="font-bold text-gray-800">🎫 Template Peserta</h3>
            <button
              @click="openTemplateForm('participant')"
              class="text-xs text-indigo-600 hover:underline"
            >
              {{ templates.participant ? "Edit" : "Buat Template" }}
            </button>
            <button
              @click="openDesignEditor('participant')"
              class="w-full mt-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium py-2 rounded-lg"
            >
              🎨 Upload Desain Custom
            </button>
          </div>
          <p v-if="templates.participant" class="text-sm text-gray-600">
            {{ templates.participant.title }}
          </p>
          <p v-else class="text-sm text-gray-400">Belum ada template</p>
          <button
            @click="generateParticipants"
            :disabled="generating || !templates.participant"
            class="w-full mt-3 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-300 text-white text-sm font-medium py-2 rounded-lg"
          >
            {{
              generating
                ? "⏳ Generating..."
                : "🚀 Generate untuk Peserta Hadir"
            }}
          </button>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <div class="flex justify-between items-center mb-3">
            <h3 class="font-bold text-gray-800">🏆 Template Panitia</h3>
            <button
              @click="openTemplateForm('committee')"
              class="text-xs text-indigo-600 hover:underline"
            >
              {{ templates.committee ? "Edit" : "Buat Template" }}
            </button>
            <button
              @click="openDesignEditor('committee')"
              class="w-full mt-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium py-2 rounded-lg"
            >
              🎨 Upload Desain Custom
            </button>
          </div>
          <p v-if="templates.committee" class="text-sm text-gray-600">
            {{ templates.committee.title }}
          </p>
          <p v-else class="text-sm text-gray-400">Belum ada template</p>
          <button
            @click="generateCommittees"
            :disabled="generating || !templates.committee"
            class="w-full mt-3 bg-purple-600 hover:bg-purple-700 disabled:bg-purple-300 text-white text-sm font-medium py-2 rounded-lg"
          >
            {{
              generating
                ? "⏳ Generating..."
                : "🚀 Generate untuk Semua Panitia"
            }}
          </button>
        </div>
      </div>

      <!-- List Certificates -->
      <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="font-medium text-gray-800">
            📜 Sertifikat Terbit ({{ certificates.length }})
          </h3>
        </div>
        <div
          v-if="certificates.length === 0"
          class="text-center py-12 text-gray-400"
        >
          Belum ada sertifikat digenerate
        </div>
        <div v-else class="divide-y divide-gray-100">
          <div
            v-for="cert in certificates"
            :key="cert.id"
            class="px-6 py-3 flex items-center justify-between hover:bg-gray-50"
          >
            <div>
              <p class="text-sm font-medium text-gray-800">
                {{ cert.recipient_name }}
              </p>
              <p class="text-xs text-gray-400">
                {{ cert.certificate_number }} ·
                {{
                  cert.recipient_type === "participant"
                    ? "🎫 Peserta"
                    : "🏆 Panitia"
                }}
              </p>
            </div>
            <div class="flex gap-2">
              <a
                :href="getCertUrl(cert)"
                target="_blank"
                class="text-xs text-indigo-600 hover:underline px-2 py-1"
                >👁️ Lihat</a
              >
              <a
                :href="getCertUrl(cert, true)"
                class="text-xs text-green-600 hover:underline px-2 py-1"
                >⬇️ Download</a
              >
              <button
                @click="deleteCertificate(cert)"
                class="text-xs text-red-500 hover:underline px-2 py-1"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Template Form -->
    <div
      v-if="showTemplateForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex justify-between items-center"
        >
          <h2 class="text-lg font-bold text-gray-800">
            Template Sertifikat
            {{ editingType === "participant" ? "Peserta" : "Panitia" }}
          </h2>
          <button
            @click="showTemplateForm = false"
            class="text-gray-400 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <input
            v-model="templateForm.title"
            type="text"
            placeholder="Judul Sertifikat"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <div>
            <label v-pre class="text-xs text-gray-500 mb-1 block"
              >Isi Teks (pakai {{ name }}, {{ event_name }}, {{ event_date }},
              {{ location }})</label
            >
            <textarea
              v-model="templateForm.body_text"
              rows="3"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            ></textarea>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <input
              v-model="templateForm.signer_name"
              type="text"
              placeholder="Nama Penandatangan"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
            <input
              v-model="templateForm.signer_position"
              type="text"
              placeholder="Jabatan"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="text-xs text-gray-500 mb-1 block"
                >Warna Background</label
              >
              <input
                v-model="templateForm.background_color"
                type="color"
                class="w-full h-10 border border-gray-300 rounded-lg"
              />
            </div>
            <div>
              <label class="text-xs text-gray-500 mb-1 block"
                >Warna Aksen</label
              >
              <input
                v-model="templateForm.accent_color"
                type="color"
                class="w-full h-10 border border-gray-300 rounded-lg"
              />
            </div>
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showTemplateForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="saveTemplate"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Simpan
          </button>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal Design Editor -->
  <div
    v-if="showDesignEditor"
    class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
  >
    <div
      class="bg-white rounded-2xl w-full max-w-5xl max-h-[90vh] overflow-y-auto"
    >
      <div
        class="p-5 border-b border-gray-200 flex justify-between items-center"
      >
        <h2 class="text-lg font-bold text-gray-800">
          🎨 Desain Sertifikat Custom
        </h2>
        <button @click="showDesignEditor = false" class="text-gray-400 text-xl">
          ✕
        </button>
      </div>

      <div class="p-6 grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Panel Kiri: Tambah Elemen -->
        <div class="lg:col-span-1 space-y-3">
          <p class="text-xs font-semibold text-gray-500">+ TAMBAH ELEMEN</p>
          <div class="space-y-1.5">
            <button
              v-for="t in defaultTextTemplates"
              :key="t.label"
              @click="addElement(t)"
              class="w-full text-left text-xs px-3 py-2 rounded-lg border border-gray-200 hover:bg-indigo-50 hover:border-indigo-300 transition-colors"
            >
              <span>{{ t.type === "image" ? "🖊️" : "📝" }}</span>
              {{ t.label }}
            </button>
          </div>
        </div>

        <!-- Preview Canvas -->
        <div class="lg:col-span-2">
          <p class="text-xs text-gray-500 mb-2">
            🖱️ Drag elemen untuk atur posisi
          </p>
          <div
            ref="previewRef"
            class="relative bg-gray-100 rounded-xl overflow-hidden border-2 border-dashed border-gray-200 select-none"
            style="padding-top: 70.7%"
            @mousemove="onPreviewMouseMove"
            @mouseup="stopDragEl"
            @mouseleave="stopDragEl"
          >
            <div class="absolute inset-0">
              <!-- Background -->
              <img
                v-if="designPreviewUrl"
                :src="designPreviewUrl"
                class="w-full h-full object-contain pointer-events-none"
              />
              <div
                v-else
                class="w-full h-full flex items-center justify-center text-gray-300"
              >
                <div class="text-center">
                  <p class="text-4xl mb-2">🖼️</p>
                  <p class="text-sm">Upload desain dulu</p>
                </div>
              </div>

              <!-- Elements Preview -->
              <div
                v-for="el in elements"
                :key="el.id"
                :style="getElementPreviewStyle(el)"
                @mousedown="startDragEl(el, $event)"
              >
                <!-- Text Element -->
                <div
                  v-if="el.type === 'text'"
                  :style="{
                    fontSize: Math.max(7, (el.size || 14) * 0.35) + 'px',
                    color: el.color || '#1f2937',
                    fontWeight: el.bold ? 'bold' : 'normal',
                    textAlign: el.align || 'center',
                    whiteSpace: 'nowrap',
                  }"
                  class="bg-white/70 border border-dashed border-indigo-400 rounded px-1.5 py-0.5"
                >
                  {{ el.label }}
                </div>

                <!-- Image Element -->
                <div
                  v-else-if="el.type === 'image'"
                  class="bg-white/70 border border-dashed border-green-400 rounded px-1.5 py-0.5 text-center"
                >
                  <img
                    v-if="el._preview || el.image_path"
                    :src="
                      el._preview ||
                      `http://localhost:8000/storage/${el.image_path}`
                    "
                    class="h-6 object-contain mx-auto"
                  />
                  <span v-else class="text-[9px] text-green-600"
                    >🖊️ {{ el.label }}</span
                  >
                </div>
              </div>
            </div>
          </div>

          <!-- Upload Desain -->
          <div class="mt-3">
            <label class="text-xs text-gray-500 block mb-1"
              >Upload File Desain (PNG/JPG)</label
            >
            <input
              type="file"
              accept=".jpg,.jpeg,.png"
              @change="handleDesignUpload"
              class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2"
            />
          </div>
        </div>

        <!-- Panel Kanan: Edit Elemen -->
        <div class="lg:col-span-1 space-y-3 max-h-[60vh] overflow-y-auto pr-1">
          <p class="text-xs font-semibold text-gray-500">
            ELEMEN AKTIF ({{ elements.length }})
          </p>

          <div
            v-if="elements.length === 0"
            class="text-xs text-gray-400 text-center py-4"
          >
            Tambahkan elemen dari panel kiri
          </div>

          <div
            v-for="(el, idx) in elements"
            :key="el.id"
            class="bg-gray-50 rounded-xl p-3 space-y-2 border border-gray-200"
          >
            <div class="flex justify-between items-center">
              <span class="text-xs font-medium text-gray-700">
                {{ el.type === "image" ? "🖊️" : "📝" }} {{ el.label }}
              </span>
              <button
                @click="removeElement(idx)"
                class="text-red-400 hover:text-red-600 text-xs"
              >
                ✕
              </button>
            </div>

            <!-- Text element controls -->
            <template v-if="el.type === 'text'">
              <input
                v-model="el.value"
                type="text"
                placeholder="Nilai/teks"
                class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
              />
              <div class="grid grid-cols-2 gap-1">
                <div>
                  <label class="text-[10px] text-gray-400">X%</label>
                  <input
                    v-model.number="el.x"
                    type="number"
                    min="0"
                    max="100"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
                <div>
                  <label class="text-[10px] text-gray-400">Y%</label>
                  <input
                    v-model.number="el.y"
                    type="number"
                    min="0"
                    max="100"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
              </div>
              <div class="grid grid-cols-2 gap-1">
                <div>
                  <label class="text-[10px] text-gray-400">Font Size</label>
                  <input
                    v-model.number="el.size"
                    type="number"
                    min="8"
                    max="80"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
                <div>
                  <label class="text-[10px] text-gray-400">Warna</label>
                  <input
                    v-model="el.color"
                    type="color"
                    class="w-full h-7 rounded border border-gray-300"
                  />
                </div>
              </div>
              <div class="flex items-center gap-2">
                <select
                  v-model="el.align"
                  class="flex-1 border border-gray-300 rounded px-2 py-1 text-xs"
                >
                  <option value="left">Kiri</option>
                  <option value="center">Tengah</option>
                  <option value="right">Kanan</option>
                </select>
                <label class="flex items-center gap-1 text-xs cursor-pointer">
                  <input type="checkbox" v-model="el.bold" />
                  Bold
                </label>
              </div>
            </template>

            <!-- Image element controls -->
            <template v-else-if="el.type === 'image'">
              <div class="grid grid-cols-2 gap-1">
                <div>
                  <label class="text-[10px] text-gray-400">X%</label>
                  <input
                    v-model.number="el.x"
                    type="number"
                    min="0"
                    max="100"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
                <div>
                  <label class="text-[10px] text-gray-400">Y%</label>
                  <input
                    v-model.number="el.y"
                    type="number"
                    min="0"
                    max="100"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
              </div>
              <div class="grid grid-cols-2 gap-1">
                <div>
                  <label class="text-[10px] text-gray-400">Lebar%</label>
                  <input
                    v-model.number="el.width"
                    type="number"
                    min="1"
                    max="50"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
                <div>
                  <label class="text-[10px] text-gray-400">Tinggi%</label>
                  <input
                    v-model.number="el.height"
                    type="number"
                    min="1"
                    max="50"
                    class="w-full border border-gray-300 rounded px-2 py-1 text-xs"
                  />
                </div>
              </div>
              <div>
                <label class="text-[10px] text-gray-400 block mb-1"
                  >Upload TTD (PNG transparan)</label
                >
                <input
                  type="file"
                  accept=".png"
                  @change="(e) => handleElementImageUpload(e, el)"
                  class="w-full text-[10px] border border-gray-300 rounded px-1 py-1"
                />
                <div
                  v-if="el._preview || el.image_path"
                  class="mt-1 bg-gray-100 rounded p-1"
                >
                  <img
                    :src="
                      el._preview ||
                      `http://localhost:8000/storage/${el.image_path}`
                    "
                    class="h-8 object-contain mx-auto"
                  />
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>

      <div class="p-5 border-t border-gray-200 flex gap-3 justify-end">
        <button
          @click="showDesignEditor = false"
          class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
        >
          Batal
        </button>
        <button
          @click="saveElements"
          class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
        >
          💾 Simpan Semua
        </button>
      </div>
    </div>
  </div>
</template>
