<script setup>
import { ref, onMounted, computed } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const maps = ref([]);
const activeMap = ref(null);
const loading = ref(false);

const showCreateModal = ref(false);
const createForm = ref({
  name: "",
  template: "blank",
  rows: 5,
  cols: 8,
  canvas_width: 1000,
  canvas_height: 700,
});

// Canvas editor state
const canvasRef = ref(null);
const selectedTool = ref("select");
const selectedElement = ref(null);
const draggingElement = ref(null);
const dragOffset = ref({ x: 0, y: 0 });
const dirtyElements = ref(new Set());
const showAssignModal = ref(false);
const participants = ref([]);
const teams = ref([]);

//layout venue
const venueLayouts = ref([]);
const showUploadLayout = ref(false);
const previewLayout = ref(null);
const layoutForm = ref({ title: "", file: null });

const elementTypeMeta = {
  chair: { color: "#a5b4fc", label: "🪑 Kursi", defaultSize: [36, 36] },
  table: { color: "#fbbf24", label: "🟫 Meja", defaultSize: [80, 50] },
  booth: { color: "#34d399", label: "🏪 Booth", defaultSize: [100, 80] },
  stage: { color: "#6366f1", label: "🎤 Stage", defaultSize: [200, 80] },
  entrance: {
    color: "#22c55e",
    label: "🚪 Pintu Masuk",
    defaultSize: [60, 20],
  },
  exit: { color: "#ef4444", label: "🚪 Pintu Keluar", defaultSize: [60, 20] },
  wall: { color: "#9ca3af", label: "🧱 Dinding", defaultSize: [120, 12] },
  label: { color: "#e5e7eb", label: "🏷️ Label Teks", defaultSize: [80, 30] },
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function fetchVenueLayouts(eventId) {
  const res = await api.get("/venue-layouts", {
    params: { event_id: eventId },
  });
  venueLayouts.value = res.data.data;
}

function handleLayoutFileChange(e) {
  layoutForm.value.file = e.target.files[0];
  if (!layoutForm.value.title) {
    layoutForm.value.title = e.target.files[0].name.replace(/\.[^/.]+$/, "");
  }
}

async function handleUploadLayout() {
  if (!layoutForm.value.file || !layoutForm.value.title) {
    return alert("Isi judul dan pilih file!");
  }
  const formData = new FormData();
  formData.append("event_id", selectedEventId.value);
  formData.append("title", layoutForm.value.title);
  formData.append("file", layoutForm.value.file);

  try {
    const res = await api.post("/venue-layouts", formData, {
      headers: { "Content-Type": "multipart/form-data" },
    });
    venueLayouts.value.unshift(res.data.data);
    showUploadLayout.value = false;
    layoutForm.value = { title: "", file: null };
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal upload");
  }
}

async function toggleLayoutPublish(layout) {
  const res = await api.put(`/venue-layouts/${layout.id}`, {
    is_published: !layout.is_published,
  });
  const index = venueLayouts.value.findIndex((l) => l.id === layout.id);
  if (index !== -1) venueLayouts.value[index] = res.data.data;
}

async function deleteLayout(layout) {
  if (!confirm(`Hapus layout "${layout.title}"?`)) return;
  await api.delete(`/venue-layouts/${layout.id}`);
  venueLayouts.value = venueLayouts.value.filter((l) => l.id !== layout.id);
}

function getLayoutUrl(layout, download = false) {
  const filename = layout.file_path.split("/").pop();
  return `http://localhost:8000/files/venue-layouts/${filename}${download ? "?download=1" : ""}`;
}

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  createForm.value.event_id = eventId;
  if (eventId) {
    await fetchMaps(eventId);
    await fetchVenueLayouts(eventId);
    const res = await api.get("/participants", {
      params: { event_id: eventId },
    });
    participants.value = res.data.data;
  }
}

async function fetchMaps(eventId) {
  loading.value = true;
  try {
    const res = await api.get("/venue-maps", { params: { event_id: eventId } });
    maps.value = res.data.data;
  } finally {
    loading.value = false;
  }
}

async function handleCreateMap() {
  try {
    const res = await api.post("/venue-maps", {
      event_id: parseInt(selectedEventId.value),
      ...createForm.value,
    });
    maps.value.unshift(res.data.data);
    showCreateModal.value = false;
    await openMap(res.data.data);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal membuat venue map");
  }
}

async function openMap(map) {
  const res = await api.get(`/venue-maps/${map.id}`);
  activeMap.value = res.data.data;
}

function closeMap() {
  activeMap.value = null;
  selectedElement.value = null;
}

async function handleDeleteMap(map) {
  if (!confirm(`Hapus venue map "${map.name}"?`)) return;
  await api.delete(`/venue-maps/${map.id}`);
  maps.value = maps.value.filter((m) => m.id !== map.id);
}

async function togglePublish() {
  const res = await api.put(`/venue-maps/${activeMap.value.id}`, {
    is_published: !activeMap.value.is_published,
  });
  activeMap.value.is_published = res.data.data.is_published;
}

// === Canvas interactions ===

function handleCanvasClick(e) {
  if (selectedTool.value === "select") return;

  const rect = canvasRef.value.getBoundingClientRect();
  const x = e.clientX - rect.left;
  const y = e.clientY - rect.top;

  addElement(selectedTool.value, x, y);
}

async function addElement(type, x, y) {
  const meta = elementTypeMeta[type];
  try {
    const res = await api.post(`/venue-maps/${activeMap.value.id}/elements`, {
      type,
      pos_x: Math.round(x - meta.defaultSize[0] / 2),
      pos_y: Math.round(y - meta.defaultSize[1] / 2),
      width: meta.defaultSize[0],
      height: meta.defaultSize[1],
      color: meta.color,
    });
    activeMap.value.elements.push(res.data.data);
  } catch (e) {
    alert("Gagal menambah elemen");
  }
}

function startDrag(el, e) {
  if (selectedTool.value !== "select") return;
  e.stopPropagation();
  draggingElement.value = el;
  selectedElement.value = el;
  const rect = canvasRef.value.getBoundingClientRect();
  dragOffset.value = {
    x: e.clientX - rect.left - el.pos_x,
    y: e.clientY - rect.top - el.pos_y,
  };
}

function onCanvasMouseMove(e) {
  if (resizingElement.value) {
    const dx = e.clientX - resizeStart.value.x;
    const dy = e.clientY - resizeStart.value.y;
    resizingElement.value.width = Math.max(15, resizeStart.value.width + dx);
    resizingElement.value.height = Math.max(15, resizeStart.value.height + dy);
    dirtyElements.value.add(resizingElement.value.id);
    return;
  }

  if (!draggingElement.value) return;
  const rect = canvasRef.value.getBoundingClientRect();
  const newX = Math.round(e.clientX - rect.left - dragOffset.value.x);
  const newY = Math.round(e.clientY - rect.top - dragOffset.value.y);

  draggingElement.value.pos_x = Math.max(0, newX);
  draggingElement.value.pos_y = Math.max(0, newY);
  dirtyElements.value.add(draggingElement.value.id);
}

async function onCanvasMouseUp() {
  if (resizingElement.value) {
    try {
      await api.put(`/venue-elements/${resizingElement.value.id}`, {
        width: resizingElement.value.width,
        height: resizingElement.value.height,
      });
    } catch (e) {
      console.error("Gagal simpan ukuran", e);
    }
    resizingElement.value = null;
    dirtyElements.value.clear();
    return;
  }

  if (draggingElement.value && dirtyElements.value.size > 0) {
    const elementsToSave = activeMap.value.elements.filter((el) =>
      dirtyElements.value.has(el.id),
    );
    try {
      await api.post("/venue-elements/bulk-positions", {
        elements: elementsToSave.map((el) => ({
          id: el.id,
          pos_x: el.pos_x,
          pos_y: el.pos_y,
        })),
      });
    } catch (e) {
      console.error("Gagal simpan posisi", e);
    }
    dirtyElements.value.clear();
  }
  draggingElement.value = null;
}

async function updateElementLabel(el) {
  await api.put(`/venue-elements/${el.id}`, { label: el.label });
}

async function deleteElement(el) {
  if (!confirm("Hapus elemen ini?")) return;
  await api.delete(`/venue-elements/${el.id}`);
  activeMap.value.elements = activeMap.value.elements.filter(
    (e) => e.id !== el.id,
  );
  selectedElement.value = null;
}

function openAssign(el) {
  selectedElement.value = el;
  showAssignModal.value = true;
}

async function handleAssign(participantId) {
  try {
    const res = await api.put(
      `/venue-elements/${selectedElement.value.id}/assign`,
      {
        participant_id: participantId || null,
      },
    );
    const index = activeMap.value.elements.findIndex(
      (e) => e.id === selectedElement.value.id,
    );
    if (index !== -1) activeMap.value.elements[index] = res.data.data;
    showAssignModal.value = false;
  } catch (e) {
    alert("Gagal assign peserta");
  }
}

function elementStyle(el) {
  return {
    position: "absolute",
    left: el.pos_x + "px",
    top: el.pos_y + "px",
    width: el.width + "px",
    height: el.height + "px",
    backgroundColor: el.color || elementTypeMeta[el.type]?.color || "#e5e7eb",
    transform: `rotate(${el.rotation || 0}deg)`,
    cursor: selectedTool.value === "select" ? "move" : "crosshair",
    border:
      selectedElement.value?.id === el.id
        ? "2px solid #4f46e5"
        : "1px solid rgba(0,0,0,0.1)",
  };
}

const occupiedCount = computed(() => {
  if (!activeMap.value) return 0;
  return activeMap.value.elements.filter((e) => e.participant_id || e.team_id)
    .length;
});

const seatCount = computed(() => {
  if (!activeMap.value) return 0;
  return activeMap.value.elements.filter((e) =>
    ["chair", "table"].includes(e.type),
  ).length;
});

async function updateElementSize(el) {
  try {
    await api.put(`/venue-elements/${el.id}`, {
      width: el.width,
      height: el.height,
    });
  } catch (e) {
    alert("Gagal update ukuran");
  }
}

async function updateElementRotation(el) {
  try {
    await api.put(`/venue-elements/${el.id}`, {
      rotation: el.rotation,
    });
  } catch (e) {
    alert("Gagal update rotasi");
  }
}

function quickRotate(el, degree) {
  el.rotation = degree;
  updateElementRotation(el);
}

async function updateElementColor(el) {
  try {
    await api.put(`/venue-elements/${el.id}`, {
      color: el.color,
    });
  } catch (e) {
    alert("Gagal update warna");
  }
}
const resizingElement = ref(null);
const resizeStart = ref({ x: 0, y: 0, width: 0, height: 0 });

function startResize(el, e) {
  e.stopPropagation();
  resizingElement.value = el;
  resizeStart.value = {
    x: e.clientX,
    y: e.clientY,
    width: el.width,
    height: el.height,
  };
}
const bgOpacity = ref(60);

async function handleBackgroundUpload(e) {
  const file = e.target.files[0];
  if (!file) return;

  const formData = new FormData();
  formData.append("background", file);

  try {
    const res = await api.post(
      `/venue-maps/${activeMap.value.id}/background`,
      formData,
      {
        headers: { "Content-Type": "multipart/form-data" },
      },
    );
    activeMap.value.background_image = res.data.data.background_image;
  } catch (err) {
    alert("Gagal upload background");
  }
}

async function handleRemoveBackground() {
  if (!confirm("Hapus background peta?")) return;
  await api.delete(`/venue-maps/${activeMap.value.id}/background`);
  activeMap.value.background_image = null;
}

const backgroundUrl = computed(() => {
  if (!activeMap.value?.background_image) return null;
  const filename = activeMap.value.background_image.split("/").pop();
  return `http://localhost:8000/files/venue-backgrounds/${filename}`;
});
</script>

<template>
  <div class="p-8">
    <div class="mb-6 flex items-center justify-between">
      <div>
        <div class="flex items-center gap-2">
          <button
            v-if="activeMap"
            @click="closeMap"
            class="text-gray-400 hover:text-gray-600 text-sm"
          >
            ← Kembali
          </button>
          <h1 class="text-2xl font-bold text-gray-800">
            {{ activeMap ? "🗺️ " + activeMap.name : "Venue Map Planner" }}
          </h1>
        </div>
        <p class="text-gray-500 text-sm mt-1">
          Rancang layout venue secara visual
        </p>
      </div>
      <button
        v-if="activeMap"
        @click="togglePublish"
        :class="
          activeMap.is_published
            ? 'bg-green-600 hover:bg-green-700'
            : 'bg-gray-700 hover:bg-gray-800'
        "
        class="text-white text-sm font-medium px-4 py-2.5 rounded-lg"
      >
        {{ activeMap.is_published ? "✅ Published" : "📤 Publish ke Publik" }}
      </button>
    </div>

    <!-- Pilih Event -->
    <div
      v-if="!activeMap"
      class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
    >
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

    <!-- ==================== LIST MAPS ==================== -->
    <template v-if="!activeMap && selectedEventId">
      <div class="flex justify-end mb-4">
        <button
          @click="showCreateModal = true"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
        >
          + Buat Venue Map
        </button>
      </div>

      <div
        v-if="maps.length === 0"
        class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
      >
        <p class="text-4xl mb-3">🗺️</p>
        <p class="text-gray-400">Belum ada venue map. Buat yang pertama!</p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div
          v-for="m in maps"
          :key="m.id"
          class="bg-white rounded-2xl border border-gray-200 p-5 hover:shadow-md transition-shadow"
        >
          <div class="flex items-center justify-between mb-2">
            <h3 class="font-bold text-gray-800">{{ m.name }}</h3>
            <span
              v-if="m.is_published"
              class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full"
              >Published</span
            >
          </div>
          <p class="text-xs text-gray-400 capitalize mb-3">
            {{ m.template.replace("_", " ") }} · {{ m.elements_count }} elemen
          </p>
          <div class="flex gap-2">
            <button
              @click="openMap(m)"
              class="flex-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium py-2 rounded-lg"
            >
              🛠️ Edit Map
            </button>
            <button
              @click="handleDeleteMap(m)"
              class="px-3 py-2 text-red-500 hover:bg-red-50 rounded-lg text-xs"
            >
              Hapus
            </button>
          </div>
        </div>
      </div>
      <!-- Section: Layout File Upload -->
      <div class="mt-8">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-bold text-gray-800">
            📐 Layout Desain (File Upload)
          </h2>
          <button
            @click="showUploadLayout = true"
            class="bg-gray-700 hover:bg-gray-800 text-white text-sm font-medium px-4 py-2 rounded-lg"
          >
            + Upload Layout
          </button>
        </div>

        <div
          v-if="venueLayouts.length === 0"
          class="bg-white rounded-2xl border border-gray-200 p-8 text-center"
        >
          <p class="text-3xl mb-2">📐</p>
          <p class="text-gray-400 text-sm">Belum ada layout yang diupload</p>
        </div>

        <div
          v-else
          class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4"
        >
          <div
            v-for="layout in venueLayouts"
            :key="layout.id"
            class="bg-white rounded-2xl border border-gray-200 overflow-hidden hover:shadow-md transition-shadow"
          >
            <!-- Thumbnail -->
            <div
              @click="previewLayout = layout"
              class="h-36 bg-gray-100 flex items-center justify-center cursor-pointer relative group"
            >
              <img
                v-if="layout.file_type === 'image'"
                :src="getLayoutUrl(layout)"
                class="w-full h-full object-cover"
              />
              <span v-else class="text-5xl">📄</span>
              <div
                class="absolute inset-0 bg-black/0 group-hover:bg-black/20 flex items-center justify-center transition-colors"
              >
                <span
                  class="text-white text-xs font-medium opacity-0 group-hover:opacity-100"
                  >🔍 Lihat Full</span
                >
              </div>
            </div>

            <div class="p-3">
              <p class="text-sm font-medium text-gray-800 truncate">
                {{ layout.title }}
              </p>
              <div class="flex items-center justify-between mt-2">
                <button
                  @click="toggleLayoutPublish(layout)"
                  :class="
                    layout.is_published ? 'text-green-600' : 'text-gray-400'
                  "
                  class="text-xs hover:underline"
                >
                  {{ layout.is_published ? "✅ Published" : "Belum Publish" }}
                </button>
                <button
                  @click="deleteLayout(layout)"
                  class="text-xs text-red-500 hover:underline"
                >
                  Hapus
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- ==================== EDITOR ==================== -->
    <template v-if="activeMap">
      <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <!-- Toolbar -->
        <div class="lg:col-span-1 space-y-3">
          <div class="bg-white rounded-2xl border border-gray-200 p-3">
            <p class="text-xs font-semibold text-gray-500 mb-2 px-1">TOOLS</p>
            <button
              @click="selectedTool = 'select'"
              :class="
                selectedTool === 'select'
                  ? 'bg-indigo-100 text-indigo-700'
                  : 'text-gray-600 hover:bg-gray-50'
              "
              class="w-full text-left px-3 py-2 rounded-lg text-sm mb-1"
            >
              👆 Pilih & Geser
            </button>
            <div v-for="(meta, type) in elementTypeMeta" :key="type">
              <button
                @click="selectedTool = type"
                :class="
                  selectedTool === type
                    ? 'bg-indigo-100 text-indigo-700'
                    : 'text-gray-600 hover:bg-gray-50'
                "
                class="w-full text-left px-3 py-2 rounded-lg text-sm mb-1"
              >
                {{ meta.label }}
              </button>
            </div>
          </div>

          <!-- Background Upload -->
          <div
            class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2"
          >
            <p class="text-xs font-semibold text-gray-500">
              🖼️ Background Peta
            </p>
            <input
              type="file"
              accept="image/*"
              @change="handleBackgroundUpload"
              class="w-full text-xs border border-gray-300 rounded-lg px-2 py-1.5"
            />
            <button
              v-if="activeMap.background_image"
              @click="handleRemoveBackground"
              class="w-full bg-red-50 text-red-600 text-xs font-medium py-1.5 rounded-lg hover:bg-red-100"
            >
              Hapus Background
            </button>
            <div class="flex items-center gap-2 mt-2">
              <input
                v-model="bgOpacity"
                type="range"
                min="10"
                max="100"
                class="flex-1"
              />
              <span class="text-xs text-gray-400 w-10">{{ bgOpacity }}%</span>
            </div>
          </div>

          <!-- Stats -->
          <div
            class="bg-white rounded-2xl border border-gray-200 p-4 space-y-2"
          >
            <div class="flex justify-between text-xs">
              <span class="text-gray-400">Total Kursi/Meja</span>
              <span class="font-bold text-gray-700">{{ seatCount }}</span>
            </div>
            <div class="flex justify-between text-xs">
              <span class="text-gray-400">Sudah Diisi</span>
              <span class="font-bold text-green-600">{{ occupiedCount }}</span>
            </div>
          </div>

          <!-- Selected Element Panel -->
          <div
            v-if="selectedElement"
            class="bg-white rounded-2xl border border-gray-200 p-4 space-y-3"
          >
            <p class="text-xs font-semibold text-gray-500">ELEMEN DIPILIH</p>
            <input
              v-model="selectedElement.label"
              @blur="updateElementLabel(selectedElement)"
              type="text"
              placeholder="Label..."
              class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />

            <!-- Tambahkan kontrol Width & Height -->
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="text-xs text-gray-400">Lebar</label>
                <input
                  v-model.number="selectedElement.width"
                  type="number"
                  min="10"
                  @change="updateElementSize(selectedElement)"
                  class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="text-xs text-gray-400">Tinggi</label>
                <input
                  v-model.number="selectedElement.height"
                  type="number"
                  min="10"
                  @change="updateElementSize(selectedElement)"
                  class="w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
            </div>

            <!-- Tambahkan kontrol Rotasi -->
            <div>
              <div class="flex justify-between text-xs text-gray-400 mb-1">
                <span>Rotasi</span>
                <span>{{ selectedElement.rotation || 0 }}°</span>
              </div>
              <input
                v-model.number="selectedElement.rotation"
                type="range"
                min="0"
                max="360"
                step="5"
                @input="updateElementRotation(selectedElement)"
                class="w-full"
              />
              <div class="flex gap-1 mt-1">
                <button
                  @click="quickRotate(selectedElement, 0)"
                  class="flex-1 text-xs bg-gray-50 hover:bg-gray-100 py-1 rounded"
                >
                  0°
                </button>
                <button
                  @click="quickRotate(selectedElement, 45)"
                  class="flex-1 text-xs bg-gray-50 hover:bg-gray-100 py-1 rounded"
                >
                  45°
                </button>
                <button
                  @click="quickRotate(selectedElement, 90)"
                  class="flex-1 text-xs bg-gray-50 hover:bg-gray-100 py-1 rounded"
                >
                  90°
                </button>
                <button
                  @click="quickRotate(selectedElement, 180)"
                  class="flex-1 text-xs bg-gray-50 hover:bg-gray-100 py-1 rounded"
                >
                  180°
                </button>
              </div>
            </div>

            <!-- Tambahkan kontrol Warna -->
            <div>
              <label class="text-xs text-gray-400 block mb-1">Warna</label>
              <input
                v-model="selectedElement.color"
                type="color"
                @change="updateElementColor(selectedElement)"
                class="w-full h-8 border border-gray-300 rounded-lg cursor-pointer"
              />
            </div>

            <div
              v-if="['chair', 'table', 'booth'].includes(selectedElement.type)"
            >
              <p class="text-xs text-gray-400 mb-1">
                {{
                  selectedElement.participant?.name
                    ? "👤 " + selectedElement.participant.name
                    : "Belum di-assign"
                }}
              </p>
              <button
                @click="openAssign(selectedElement)"
                class="w-full bg-indigo-50 text-indigo-700 text-xs font-medium py-1.5 rounded-lg hover:bg-indigo-100"
              >
                Assign Peserta
              </button>
            </div>

            <button
              @click="deleteElement(selectedElement)"
              class="w-full bg-red-50 text-red-600 text-xs font-medium py-1.5 rounded-lg hover:bg-red-100"
            >
              🗑️ Hapus Elemen
            </button>
          </div>
        </div>

        <!-- Canvas -->
        <div class="lg:col-span-4">
          <div
            class="bg-white rounded-2xl border border-gray-200 p-4 overflow-auto"
            style="max-height: 700px"
          >
            <div
              ref="canvasRef"
              @click="handleCanvasClick"
              @mousemove="onCanvasMouseMove"
              @mouseup="onCanvasMouseUp"
              @mouseleave="onCanvasMouseUp"
              class="relative bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl"
              :style="{
                width: activeMap.canvas_width + 'px',
                height: activeMap.canvas_height + 'px',
              }"
            >
              <!-- Background Image Layer -->
              <img
                v-if="backgroundUrl"
                :src="backgroundUrl"
                class="absolute inset-0 w-full h-full object-contain pointer-events-none"
                :style="{ opacity: bgOpacity / 100 }"
              />
              <
              <div
                v-for="el in activeMap.elements"
                :key="el.id"
                :style="elementStyle(el)"
                @mousedown="startDrag(el, $event)"
                class="rounded-md flex items-center justify-center text-xs font-medium text-gray-700 select-none shadow-sm group"
              >
                <div class="text-center px-1 truncate">
                  <div v-if="el.label">{{ el.label }}</div>
                  <div
                    v-if="el.participant"
                    class="text-[9px] text-indigo-800 font-bold truncate"
                  >
                    {{ el.participant.name }}
                  </div>
                </div>

                <!-- Resize Handle -->
                <div
                  v-if="
                    selectedTool === 'select' && selectedElement?.id === el.id
                  "
                  @mousedown.stop="startResize(el, $event)"
                  class="absolute -bottom-1 -right-1 w-3 h-3 bg-indigo-600 rounded-full cursor-se-resize border-2 border-white"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Create Map -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-lg">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">🗺️ Buat Venue Map</h2>
          <button
            @click="showCreateModal = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Nama Map</label
            >
            <input
              v-model="createForm.name"
              type="text"
              placeholder="Layout Aula Utama"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2"
              >Template</label
            >
            <div class="grid grid-cols-2 gap-2">
              <button
                v-for="t in [
                  { id: 'blank', label: '⬜ Blank', desc: 'Mulai dari kosong' },
                  {
                    id: 'theater',
                    label: '🎭 Theater',
                    desc: 'Baris kursi ke stage',
                  },
                  {
                    id: 'classroom',
                    label: '🏫 Classroom',
                    desc: 'Meja berbaris',
                  },
                  { id: 'banquet', label: '🍽️ Banquet', desc: 'Meja bundar' },
                  { id: 'u_shape', label: '🔄 U-Shape', desc: 'Meja bentuk U' },
                ]"
                :key="t.id"
                @click="createForm.template = t.id"
                :class="
                  createForm.template === t.id
                    ? 'border-indigo-500 bg-indigo-50'
                    : 'border-gray-200'
                "
                class="border-2 rounded-xl p-3 text-left"
              >
                <p class="text-sm font-medium">{{ t.label }}</p>
                <p class="text-xs text-gray-400">{{ t.desc }}</p>
              </button>
            </div>
          </div>
          <div
            v-if="createForm.template !== 'blank'"
            class="grid grid-cols-2 gap-4"
          >
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Baris</label
              >
              <input
                v-model="createForm.rows"
                type="number"
                min="1"
                max="30"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Kolom</label
              >
              <input
                v-model="createForm.cols"
                type="number"
                min="1"
                max="30"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showCreateModal = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleCreateMap"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Buat Map
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Assign -->
    <div
      v-if="showAssignModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">Assign Peserta</h2>
          <button
            @click="showAssignModal = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 max-h-72 overflow-y-auto space-y-1">
          <button
            @click="handleAssign(null)"
            class="w-full text-left px-3 py-2 rounded-lg text-sm text-red-500 hover:bg-red-50"
          >
            ✕ Kosongkan
          </button>
          <button
            v-for="p in participants"
            :key="p.id"
            @click="handleAssign(p.id)"
            class="w-full text-left px-3 py-2 rounded-lg text-sm hover:bg-gray-50"
          >
            {{ p.name }}
            <span class="text-xs text-gray-400">({{ p.email }})</span>
          </button>
        </div>
      </div>
    </div>
    <!-- Modal Upload Layout -->
    <div
      v-if="showUploadLayout"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            📐 Upload Layout Desain
          </h2>
          <button
            @click="showUploadLayout = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Judul</label
            >
            <input
              v-model="layoutForm.title"
              type="text"
              placeholder="Layout Final Aula Utama"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >File (Gambar atau PDF)</label
            >
            <input
              type="file"
              accept=".jpg,.jpeg,.png,.webp,.pdf"
              @change="handleLayoutFileChange"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
            <p class="text-xs text-gray-400 mt-1">Max 10MB</p>
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showUploadLayout = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleUploadLayout"
            class="px-4 py-2.5 text-sm bg-gray-700 hover:bg-gray-800 text-white font-medium rounded-lg"
          >
            Upload
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Preview Full -->
    <div
      v-if="previewLayout"
      class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 p-4"
      @click="previewLayout = null"
    >
      <div
        class="bg-white rounded-2xl max-w-4xl max-h-[90vh] overflow-hidden flex flex-col"
        @click.stop
      >
        <div
          class="p-4 border-b border-gray-200 flex items-center justify-between"
        >
          <h3 class="font-bold text-gray-800">{{ previewLayout.title }}</h3>
          <div class="flex gap-2">
            <a
              :href="getLayoutUrl(previewLayout, true)"
              class="text-xs bg-green-50 text-green-700 px-3 py-1.5 rounded-lg font-medium"
              >⬇️ Download</a
            >
            <button
              @click="previewLayout = null"
              class="text-gray-400 hover:text-gray-600 text-xl px-2"
            >
              ✕
            </button>
          </div>
        </div>
        <div
          class="flex-1 overflow-auto p-4 flex items-center justify-center bg-gray-50"
        >
          <img
            v-if="previewLayout.file_type === 'image'"
            :src="getLayoutUrl(previewLayout)"
            class="max-w-full max-h-full object-contain"
          />
          <iframe
            v-else
            :src="getLayoutUrl(previewLayout)"
            class="w-full h-[70vh] border-0"
          ></iframe>
        </div>
      </div>
    </div>
  </div>
</template>
