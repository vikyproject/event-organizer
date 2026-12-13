<script setup>
import { ref, onMounted, computed } from "vue";
import { useRouter } from "vue-router";
import axios from "axios";
import { marked } from "marked";

const router = useRouter();
const events = ref([]);
const loading = ref(true);
const search = ref("");
const filterCat = ref("");
const selectedEvent = ref(null);
const activeTab = ref("info");

const venueLayouts = ref([]);
const previewLayout = ref(null);

const eventForms = ref([]);
const loadingForms = ref(false);

const venueMap = ref(null);
const loadingVenueMap = ref(false);

const typeLabels = {
  participant: "🎫 Peserta",
  visitor: "👤 Pengunjung",
  volunteer: "🙋 Volunteer",
  sponsor: "💼 Sponsor",
  custom: "⚙️ Custom",
};

// Registrasi Peserta
const registerLoading = ref(false);
const registerResult = ref(null);
const participantForm = ref({
  name: "",
  email: "",
  phone: "",
  institution: "",
});

// Registrasi Pengunjung
const visitorLoading = ref(false);
const visitorResult = ref(null);
const visitorForm = ref({ name: "", email: "", phone: "" });

// Cek Tiket
const checkEmail = ref("");
const checkLoading = ref(false);
const checkResult = ref(null);

// Chatbot
const chatMessages = ref([]);
const chatInput = ref("");
const chatLoading = ref(false);
const chatContainer = ref(null);

const categories = ["festival", "seminar", "workshop", "turnamen", "konser"];

onMounted(async () => {
  try {
    const res = await axios.get("http://localhost:8000/api/public/events");
    events.value = res.data.data;
  } finally {
    loading.value = false;
  }
});

async function selectEvent(event) {
  selectedEvent.value = event;
  activeTab.value = "info";
  registerResult.value = null;
  visitorResult.value = null;
  checkResult.value = null;
  chatMessages.value = [
    {
      role: "assistant",
      content: `Halo! 👋 Saya asisten AI untuk **${event.name}**. Tanyakan apa saja!`,
    },
  ];
  // Fetch venue map
  loadingVenueMap.value = true;
  try {
    const res = await axios.get(
      `http://localhost:8000/api/public/events/${event.slug}/venue-map`,
    );
    venueMap.value = res.data.data;
  } catch {
    venueMap.value = null;
  } finally {
    loadingVenueMap.value = false;
  }
  //card layout
  const layoutRes = await axios.get(
    `http://localhost:8000/api/public/events/${event.slug}/venue-layouts`,
  );
  venueLayouts.value = layoutRes.data.data;
  // Fetch forms aktif untuk event ini
  loadingForms.value = true;
  try {
    const res = await axios.get(
      `http://localhost:8000/api/public/events/${event.slug}/forms`,
    );
    eventForms.value = res.data.data;
  } catch {
    eventForms.value = [];
  } finally {
    loadingForms.value = false;
  }
  loadingLb.value = true;
  try {
    const lbRes = await axios.get(
      `http://localhost:8000/api/public/events/${event.id}/leaderboard`,
    );
    leaderboard.value = lbRes.data.data;
  } catch {
    leaderboard.value = [];
  } finally {
    loadingLb.value = false;
  }
}

function backToList() {
  selectedEvent.value = null;
}

const filtered = computed(() => {
  return events.value.filter((e) => {
    const matchSearch =
      !search.value ||
      e.name.toLowerCase().includes(search.value.toLowerCase()) ||
      e.location?.toLowerCase().includes(search.value.toLowerCase());
    const matchCat = !filterCat.value || e.category === filterCat.value;
    return matchSearch && matchCat;
  });
});

// Registrasi Peserta (hanya untuk event published)
async function handleRegisterParticipant() {
  registerLoading.value = true;
  registerResult.value = null;
  try {
    const res = await axios.post(
      `http://localhost:8000/api/public/events/${selectedEvent.value.slug}/register`,
      { ...participantForm.value, type: "participant" },
    );
    registerResult.value = res.data;
    if (res.data.success) {
      participantForm.value = {
        name: "",
        email: "",
        phone: "",
        institution: "",
      };
    }
  } catch (e) {
    registerResult.value = {
      success: false,
      message: e.response?.data?.message ?? "Registrasi gagal",
    };
  } finally {
    registerLoading.value = false;
  }
}

// Registrasi Pengunjung (untuk event published & ongoing)
async function handleRegisterVisitor() {
  visitorLoading.value = true;
  visitorResult.value = null;
  try {
    const res = await axios.post(
      `http://localhost:8000/api/public/events/${selectedEvent.value.slug}/register`,
      { ...visitorForm.value, type: "visitor" },
    );
    visitorResult.value = res.data;
    if (res.data.success) {
      visitorForm.value = { name: "", email: "", phone: "" };
    }
  } catch (e) {
    visitorResult.value = {
      success: false,
      message: e.response?.data?.message ?? "Registrasi gagal",
    };
  } finally {
    visitorLoading.value = false;
  }
}

async function handleCheck() {
  if (!checkEmail.value) return;
  checkLoading.value = true;
  checkResult.value = null;
  try {
    const res = await axios.post(
      `http://localhost:8000/api/public/events/${selectedEvent.value.slug}/check-registration`,
      { email: checkEmail.value },
    );
    checkResult.value = res.data;
  } catch (e) {
    checkResult.value = {
      success: false,
      message: e.response?.data?.message ?? "Email tidak ditemukan",
    };
  } finally {
    checkLoading.value = false;
  }
}

async function sendChat() {
  const msg = chatInput.value.trim();
  if (!msg || chatLoading.value) return;

  chatMessages.value.push({ role: "user", content: msg });
  chatInput.value = "";
  chatLoading.value = true;
  await scrollChat();

  const history = chatMessages.value
    .slice(1, -1)
    .map((m) => ({ role: m.role, content: m.content }));

  try {
    const res = await axios.post("http://localhost:8000/api/chatbot/public", {
      event_id: selectedEvent.value.id,
      message: msg,
      history,
    });
    chatMessages.value.push({ role: "assistant", content: res.data.message });
  } catch {
    chatMessages.value.push({
      role: "assistant",
      content: "Maaf, asisten tidak tersedia. 🙏",
    });
  } finally {
    chatLoading.value = false;
    await scrollChat();
  }
}

async function scrollChat() {
  await new Promise((r) => setTimeout(r, 50));
  if (chatContainer.value) {
    chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
  }
}

function renderMd(text) {
  return text
    .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>")
    .replace(/\n/g, "<br>");
}

function formatDate(date) {
  if (!date) return "-";
  return new Date(date).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  });
}

const statusColors = {
  published: "bg-blue-100 text-blue-700",
  ongoing: "bg-green-100 text-green-700",
  completed: "bg-gray-100 text-gray-500",
};

const statusLabels = {
  published: "🟢 Buka Pendaftaran",
  ongoing: "🔴 Sedang Berlangsung",
  completed: "✅ Selesai",
};
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-30">
      <div
        class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between"
      >
        <div class="flex items-center gap-3">
          <button
            v-if="selectedEvent"
            @click="backToList"
            class="text-gray-500 hover:text-gray-700 text-sm flex items-center gap-1"
          >
            ← Kembali
          </button>
          <div class="flex items-center gap-2">
            <div
              class="w-7 h-7 bg-indigo-600 rounded-lg flex items-center justify-center"
            >
              <span class="text-white text-xs font-bold">AI</span>
            </div>
            <span class="font-bold text-gray-800 text-sm">Event Organizer</span>
          </div>
        </div>
        <button
          @click="router.push('/login')"
          class="text-sm text-indigo-600 hover:text-indigo-800 font-medium border border-indigo-200 px-3 py-1.5 rounded-lg"
        >
          Login Admin
        </button>
      </div>
    </nav>

    <!-- ==================== LIST EVENT ==================== -->
    <div v-if="!selectedEvent">
      <!-- Hero -->
      <div
        class="bg-linear-to-br from-indigo-600 to-purple-700 text-white py-14 px-4"
      >
        <div class="max-w-3xl mx-auto text-center">
          <h1 class="text-3xl font-bold mb-3">🎪 Temukan Event Menarik</h1>
          <p class="text-indigo-200 mb-6">
            Daftar dan ikuti event seru di sekitarmu
          </p>
          <input
            v-model="search"
            type="text"
            placeholder="Cari nama event atau lokasi..."
            class="w-full max-w-md px-4 py-3 rounded-xl text-gray-800 text-sm focus:outline-none shadow-sm"
          />
        </div>
      </div>

      <div class="max-w-5xl mx-auto px-4 py-8">
        <!-- Filter -->
        <div class="flex gap-2 mb-6 flex-wrap">
          <button
            @click="filterCat = ''"
            :class="
              filterCat === ''
                ? 'bg-indigo-600 text-white'
                : 'bg-white text-gray-600 border border-gray-200'
            "
            class="px-4 py-1.5 rounded-full text-sm font-medium transition-colors"
          >
            Semua
          </button>
          <button
            v-for="cat in categories"
            :key="cat"
            @click="filterCat = cat"
            :class="
              filterCat === cat
                ? 'bg-indigo-600 text-white'
                : 'bg-white text-gray-600 border border-gray-200'
            "
            class="px-4 py-1.5 rounded-full text-sm font-medium capitalize transition-colors"
          >
            {{ cat }}
          </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center py-16">
          <div
            class="w-8 h-8 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin mx-auto"
          ></div>
        </div>

        <!-- Empty -->
        <div v-else-if="filtered.length === 0" class="text-center py-16">
          <p class="text-4xl mb-3">🔍</p>
          <p class="text-gray-400">Tidak ada event yang ditemukan</p>
        </div>

        <!-- Grid -->
        <div
          v-else
          class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5"
        >
          <div
            v-for="event in filtered"
            :key="event.id"
            @click="selectEvent(event)"
            class="bg-white rounded-2xl border border-gray-200 overflow-hidden hover:shadow-lg transition-all cursor-pointer hover:-translate-y-0.5"
          >
            <!-- Banner placeholder -->
            <div
              class="h-36 bg-linear-to-br from-indigo-400 to-purple-600 flex items-center justify-center"
            >
              <span class="text-5xl">{{
                event.category === "turnamen"
                  ? "🎮"
                  : event.category === "seminar"
                    ? "🎓"
                    : event.category === "konser"
                      ? "🎵"
                      : "🎪"
              }}</span>
            </div>

            <div class="p-4">
              <div class="flex items-center justify-between mb-2">
                <span
                  :class="statusColors[event.status]"
                  class="text-xs px-2 py-0.5 rounded-full font-medium"
                >
                  {{ statusLabels[event.status] ?? event.status }}
                </span>
                <span class="text-xs text-gray-400 capitalize">{{
                  event.category
                }}</span>
              </div>

              <h3 class="font-bold text-gray-800 mb-1">{{ event.name }}</h3>
              <p class="text-xs text-gray-500 mb-3">
                📅 {{ formatDate(event.start_date) }}
              </p>
              <p class="text-xs text-gray-500">📍 {{ event.location }}</p>

              <div
                class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between"
              >
                <div class="w-full bg-gray-100 rounded-full h-1.5 mr-3">
                  <div
                    class="bg-indigo-500 h-1.5 rounded-full"
                    :style="{
                      width:
                        Math.min(
                          ((event.participants_count ?? 0) /
                            (event.quota || 1)) *
                            100,
                          100,
                        ) + '%',
                    }"
                  ></div>
                </div>
                <span class="text-xs text-gray-400 whitespace-nowrap">
                  {{ event.participants_count }}/{{ event.quota }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ==================== DETAIL EVENT ==================== -->
    <div v-else>
      <!-- Hero Event -->
      <div class="bg-linear-to-br from-indigo-600 to-purple-700 text-white">
        <div class="max-w-5xl mx-auto px-4 py-10">
          <div class="flex items-start gap-4">
            <div
              class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center text-3xl shrink-0"
            >
              🎪
            </div>
            <div>
              <p class="text-indigo-200 text-sm capitalize mb-1">
                {{ selectedEvent.category }}
              </p>
              <h1 class="text-2xl font-bold">{{ selectedEvent.name }}</h1>
              <p
                v-if="selectedEvent.theme"
                class="text-indigo-200 text-sm mt-1"
              >
                {{ selectedEvent.theme }}
              </p>
              <div class="flex items-center gap-3 mt-3 text-sm text-indigo-200">
                <span>📅 {{ formatDate(selectedEvent.start_date) }}</span>
                <span>📍 {{ selectedEvent.location }}</span>
              </div>
            </div>
          </div>

          <!-- Stats -->
          <div class="grid grid-cols-3 gap-3 mt-6">
            <div class="bg-white/10 rounded-xl p-3 text-center">
              <p class="text-xl font-bold">
                {{ selectedEvent.participants_count ?? 0 }}
              </p>
              <p class="text-indigo-200 text-xs mt-0.5">Peserta</p>
            </div>
            <div class="bg-white/10 rounded-xl p-3 text-center">
              <p class="text-xl font-bold">
                {{
                  Math.max(
                    0,
                    (selectedEvent.quota ?? 0) -
                      (selectedEvent.participants_count ?? 0),
                  )
                }}
              </p>
              <p class="text-indigo-200 text-xs mt-0.5">Sisa Kuota</p>
            </div>
            <div class="bg-white/10 rounded-xl p-3 text-center">
              <span
                :class="
                  selectedEvent.status === 'published'
                    ? 'text-green-300'
                    : 'text-yellow-300'
                "
                class="text-sm font-bold"
              >
                {{ statusLabels[selectedEvent.status] }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="max-w-5xl mx-auto px-4 py-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Tabs -->
          <div class="lg:col-span-2">
            <div
              class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
            >
              <!-- Tab Nav -->
              <div class="flex border-b border-gray-200 overflow-x-auto">
                <button
                  v-for="tab in [
                    { id: 'info', label: 'ℹ️ Info' },
                    { id: 'forms', label: '🎫 Pilih Form' },
                    { id: 'venue', label: '🗺️ Layout Venue' },
                    { id: 'cek', label: '🔍 Cek Tiket' },
                    {
                      id: 'turnamen',
                      label: '🎮 Tournament',
                      hide: !selectedEvent.tournaments_count,
                    },
                    { id: 'chatbot', label: '💬 Tanya AI' },
                  ].filter((t) => !t.hide)"
                  :key="tab.id"
                  @click="activeTab = tab.id"
                  :class="
                    activeTab === tab.id
                      ? 'border-b-2 border-indigo-600 text-indigo-700 font-medium bg-indigo-50/50'
                      : 'text-gray-500 hover:text-gray-700'
                  "
                  class="px-4 py-3 text-sm whitespace-nowrap transition-colors shrink-0"
                >
                  {{ tab.label }}
                </button>
              </div>

              <!-- VENUE MAP -->
              <div v-if="activeTab === 'venue'" class="p-6">
                <div
                  v-if="loadingVenueMap"
                  class="text-center py-8 text-gray-400"
                >
                  Memuat layout venue...
                </div>

                <!-- Kalau benar-benar tidak ada apapun (map kosong DAN layout kosong) -->
                <div
                  v-else-if="
                    (!venueMap || venueMap.elements?.length === 0) &&
                    venueLayouts.length === 0
                  "
                  class="text-center py-12 bg-gray-50 rounded-xl"
                >
                  <p class="text-3xl mb-2">🗺️</p>
                  <p class="text-gray-400 text-sm">
                    Layout venue belum tersedia
                  </p>
                </div>

                <template v-else>
                  <!-- Interactive Map — hanya tampil kalau ada elemen -->
                  <div v-if="venueMap && venueMap.elements?.length > 0">
                    <h3 class="font-semibold text-gray-800 mb-3">
                      {{ venueMap.name }}
                    </h3>
                    <div
                      class="overflow-auto bg-gray-50 rounded-xl border border-gray-200 p-4"
                      style="max-height: 500px"
                    >
                      <div
                        class="relative"
                        :style="{
                          width: venueMap.canvas_width + 'px',
                          height: venueMap.canvas_height + 'px',
                        }"
                      >
                        <img
                          v-if="venueMap.background_image"
                          :src="`http://localhost:8000/files/venue-backgrounds/${venueMap.background_image.split('/').pop()}`"
                          class="absolute inset-0 w-full h-full object-contain pointer-events-none opacity-60"
                        />
                        <div
                          v-for="el in venueMap.elements"
                          :key="el.id"
                          :style="{
                            position: 'absolute',
                            left: el.pos_x + 'px',
                            top: el.pos_y + 'px',
                            width: el.width + 'px',
                            height: el.height + 'px',
                            backgroundColor: el.color || '#e5e7eb',
                            transform: `rotate(${el.rotation || 0}deg)`,
                          }"
                          class="rounded-md flex items-center justify-center text-xs font-medium text-gray-700 shadow-sm"
                        >
                          {{ el.label }}
                        </div>
                      </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-3">
                      💡 Geser untuk melihat seluruh layout kalau venue cukup
                      besar
                    </p>
                  </div>

                  <!-- Layout Desain (upload file) — hanya tampil kalau ada data -->
                  <div
                    v-if="venueLayouts.length > 0"
                    :class="
                      venueMap && venueMap.elements?.length > 0 ? 'mt-6' : ''
                    "
                  >
                    <p class="text-sm font-semibold text-gray-700 mb-3">
                      📐 Layout Desain
                    </p>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                      <div
                        v-for="layout in venueLayouts"
                        :key="layout.id"
                        @click="previewLayout = layout"
                        class="bg-gray-50 rounded-xl overflow-hidden cursor-pointer hover:shadow-md transition-shadow border border-gray-200"
                      >
                        <div
                          class="h-24 bg-gray-100 flex items-center justify-center"
                        >
                          <img
                            v-if="layout.file_type === 'image'"
                            :src="`http://localhost:8000/files/venue-layouts/${layout.file_path.split('/').pop()}`"
                            class="w-full h-full object-cover"
                          />
                          <span v-else class="text-3xl">📄</span>
                        </div>
                        <p
                          class="text-xs font-medium text-gray-700 p-2 truncate"
                        >
                          {{ layout.title }}
                        </p>
                      </div>
                    </div>
                  </div>
                </template>
              </div>

              <!-- INFO -->
              <div v-if="activeTab === 'info'" class="p-6 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                  <div class="bg-gray-50 rounded-xl p-3">
                    <p class="text-xs text-gray-400 mb-1">Mulai</p>
                    <p class="text-sm font-medium">
                      {{ formatDate(selectedEvent.start_date) }}
                    </p>
                  </div>
                  <div class="bg-gray-50 rounded-xl p-3">
                    <p class="text-xs text-gray-400 mb-1">Selesai</p>
                    <p class="text-sm font-medium">
                      {{ formatDate(selectedEvent.end_date) }}
                    </p>
                  </div>
                </div>
                <div class="bg-gray-50 rounded-xl p-3">
                  <p class="text-xs text-gray-400 mb-1">Lokasi</p>
                  <p class="text-sm font-medium">
                    {{ selectedEvent.location }}
                  </p>
                </div>
                <div v-if="selectedEvent.description">
                  <p class="text-sm font-semibold text-gray-700 mb-2">
                    Tentang Event
                  </p>
                  <p class="text-sm text-gray-600 leading-relaxed">
                    {{ selectedEvent.description }}
                  </p>
                </div>

                <!-- Aturan pendaftaran -->
                <div class="bg-indigo-50 rounded-xl p-4 text-sm">
                  <p class="font-semibold text-indigo-800 mb-2">
                    📋 Informasi Pendaftaran
                  </p>
                  <ul class="space-y-1.5 text-indigo-700 text-xs">
                    <li v-if="selectedEvent.status === 'published'">
                      ✅ Pendaftaran <strong>peserta</strong> dibuka
                    </li>
                    <li v-if="selectedEvent.status === 'ongoing'">
                      🔒 Pendaftaran <strong>peserta</strong> sudah ditutup
                    </li>
                    <li
                      v-if="
                        ['published', 'ongoing'].includes(selectedEvent.status)
                      "
                    >
                      ✅ Pendaftaran <strong>pengunjung</strong> masih dibuka
                    </li>
                    <li>📧 Simpan QR Code setelah mendaftar untuk check-in</li>
                  </ul>
                </div>
              </div>

              <!-- DAFTAR PESERTA -->
              <!-- PILIH FORM -->
              <div v-if="activeTab === 'forms'" class="p-6">
                <div class="mb-4">
                  <h3 class="font-semibold text-gray-800">
                    Form Pendaftaran Tersedia
                  </h3>
                  <p class="text-xs text-gray-400 mt-1">
                    Pilih form sesuai jenis pendaftaran yang kamu inginkan
                  </p>
                </div>

                <!-- Loading -->
                <div v-if="loadingForms" class="text-center py-8 text-gray-400">
                  <div
                    class="w-6 h-6 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin mx-auto mb-2"
                  ></div>
                  Memuat form...
                </div>

                <!-- Empty -->
                <div
                  v-else-if="eventForms.length === 0"
                  class="text-center py-12 bg-gray-50 rounded-xl"
                >
                  <p class="text-3xl mb-2">📋</p>
                  <p class="text-gray-400 text-sm">
                    Belum ada form pendaftaran tersedia
                  </p>
                </div>

                <!-- Form List -->
                <div v-else class="space-y-3">
                  <div
                    v-for="form in eventForms"
                    :key="form.id"
                    class="border border-gray-200 rounded-xl p-4 hover:border-indigo-300 transition-colors"
                  >
                    <div class="flex items-start justify-between">
                      <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                          <h4 class="font-semibold text-gray-800">
                            {{ form.title }}
                          </h4>
                          <span
                            class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"
                          >
                            {{ typeLabels[form.type] ?? form.type }}
                          </span>
                        </div>
                        <p
                          v-if="form.description"
                          class="text-sm text-gray-500 mb-2"
                        >
                          {{ form.description }}
                        </p>
                        <div
                          class="flex items-center gap-3 text-xs text-gray-400"
                        >
                          <span v-if="form.quota > 0">
                            👥 {{ form.submissions_count }}/{{ form.quota }}
                            pendaftar
                          </span>
                          <span v-else
                            >👥 {{ form.submissions_count }} pendaftar</span
                          >
                        </div>
                      </div>

                      <div class="shrink-0 ml-4">
                        <span
                          v-if="form.is_full"
                          class="text-xs bg-red-100 text-red-600 px-3 py-1.5 rounded-lg font-medium"
                        >
                          Kuota Penuh
                        </span>
                        <span
                          v-else-if="form.is_closed"
                          class="text-xs bg-gray-100 text-gray-500 px-3 py-1.5 rounded-lg font-medium"
                        >
                          Ditutup
                        </span>
                        <a
                          v-else
                          :href="`/form/${form.id}`"
                          target="_blank"
                          class="text-xs bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-medium transition-colors inline-block"
                        >
                          Daftar →
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- DAFTAR PENGUNJUNG -->
              <div v-if="activeTab === 'pengunjung'" class="p-6">
                <div class="mb-4">
                  <h3 class="font-semibold text-gray-800">
                    Form Pendaftaran Pengunjung
                  </h3>
                  <p class="text-xs text-gray-400 mt-1">
                    Untuk yang ingin hadir sebagai pengunjung umum
                  </p>
                </div>

                <div
                  class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 mb-4 text-xs text-yellow-700"
                >
                  👋 Pengunjung dapat hadir meskipun event sedang berlangsung
                </div>

                <div
                  v-if="visitorResult"
                  class="mb-4 p-4 rounded-xl text-sm"
                  :class="
                    visitorResult.success
                      ? 'bg-green-50 border border-green-200'
                      : 'bg-red-50 border border-red-200'
                  "
                >
                  <p
                    class="font-medium"
                    :class="
                      visitorResult.success ? 'text-green-700' : 'text-red-600'
                    "
                  >
                    {{ visitorResult.success ? "✅" : "❌" }}
                    {{ visitorResult.message }}
                  </p>
                  <div
                    v-if="visitorResult.success && visitorResult.qr_image"
                    class="mt-4 text-center"
                  >
                    <div
                      class="bg-white rounded-2xl p-4 inline-block shadow border border-green-100"
                    >
                      <img
                        :src="visitorResult.qr_image"
                        class="w-36 h-36 mx-auto"
                      />
                      <p class="font-mono text-xs text-gray-500 mt-2">
                        {{ visitorResult.qr_code }}
                      </p>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">
                      📸 Screenshot QR ini untuk check-in pengunjung
                    </p>
                    <button
                      @click="visitorResult = null"
                      class="mt-2 text-xs text-indigo-600 hover:underline"
                    >
                      Daftarkan pengunjung lain
                    </button>
                  </div>
                </div>

                <div v-if="!visitorResult?.success" class="space-y-3">
                  <input
                    v-model="visitorForm.name"
                    type="text"
                    placeholder="Nama Lengkap *"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                  <input
                    v-model="visitorForm.email"
                    type="email"
                    placeholder="Email *"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                  <input
                    v-model="visitorForm.phone"
                    type="text"
                    placeholder="No. HP"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                  <button
                    @click="handleRegisterVisitor"
                    :disabled="visitorLoading"
                    class="w-full bg-green-600 hover:bg-green-700 disabled:bg-green-400 text-white font-semibold py-3 rounded-xl text-sm"
                  >
                    {{
                      visitorLoading
                        ? "⏳ Mendaftar..."
                        : "👤 Daftar sebagai Pengunjung"
                    }}
                  </button>
                </div>
              </div>

              <!-- CEK TIKET -->
              <div v-if="activeTab === 'cek'" class="p-6">
                <h3 class="font-semibold text-gray-800 mb-2">
                  Cek Status Registrasi
                </h3>
                <p class="text-sm text-gray-500 mb-4">
                  Masukkan email untuk melihat QR Code kamu
                </p>

                <div
                  v-if="checkResult"
                  class="mb-4 p-4 rounded-xl"
                  :class="
                    checkResult.success
                      ? 'bg-green-50 border border-green-200'
                      : 'bg-red-50 border border-red-200'
                  "
                >
                  <p
                    class="font-medium text-sm"
                    :class="
                      checkResult.success ? 'text-green-700' : 'text-red-600'
                    "
                  >
                    {{ checkResult.success ? "✅" : "❌" }}
                    {{ checkResult.message }}
                  </p>
                  <div
                    v-if="checkResult.success && checkResult.qr_image"
                    class="mt-3 text-center"
                  >
                    <div
                      class="bg-white rounded-2xl p-4 inline-block shadow border border-green-100"
                    >
                      <img
                        :src="checkResult.qr_image"
                        class="w-36 h-36 mx-auto"
                      />
                      <p class="font-mono text-xs text-gray-500 mt-2">
                        {{ checkResult.participant?.qr_code }}
                      </p>
                    </div>
                    <div
                      class="flex justify-center gap-4 mt-2 text-xs text-gray-500"
                    >
                      <span>👤 {{ checkResult.participant?.name }}</span>
                      <span class="capitalize"
                        >📌 {{ checkResult.participant?.status }}</span
                      >
                    </div>
                  </div>
                </div>

                <div class="flex gap-2">
                  <input
                    v-model="checkEmail"
                    type="email"
                    placeholder="email@kamu.com"
                    @keyup.enter="handleCheck"
                    class="flex-1 border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                  <button
                    @click="handleCheck"
                    :disabled="checkLoading"
                    class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white px-5 py-2.5 rounded-lg text-sm font-medium"
                  >
                    {{ checkLoading ? "..." : "Cek" }}
                  </button>
                </div>
              </div>

              <!-- CHATBOT -->
              <div
                v-if="activeTab === 'chatbot'"
                class="flex flex-col"
                style="height: 480px"
              >
                <div
                  class="px-4 py-2.5 border-b border-gray-100 bg-indigo-50 flex items-center gap-2"
                >
                  <span class="text-lg">🤖</span>
                  <div>
                    <p class="text-xs font-semibold text-indigo-800">
                      Event AI Assistant
                    </p>
                    <p class="text-xs text-indigo-400">
                      Tanyakan info tentang event ini
                    </p>
                  </div>
                </div>

                <div
                  ref="chatContainer"
                  class="flex-1 overflow-y-auto p-4 space-y-3"
                >
                  <div
                    v-for="(msg, i) in chatMessages"
                    :key="i"
                    :class="
                      msg.role === 'user'
                        ? 'flex justify-end'
                        : 'flex justify-start'
                    "
                  >
                    <div
                      v-if="msg.role === 'assistant'"
                      class="w-6 h-6 bg-indigo-100 rounded-full flex items-center justify-center mr-2 mt-1 shrink-0 text-xs"
                    >
                      🤖
                    </div>
                    <div
                      :class="
                        msg.role === 'user'
                          ? 'bg-indigo-600 text-white rounded-2xl rounded-tr-sm'
                          : 'bg-gray-100 text-gray-800 rounded-2xl rounded-tl-sm'
                      "
                      class="px-3.5 py-2.5 text-sm max-w-xs"
                    >
                      <span v-html="renderMd(msg.content)"></span>
                    </div>
                  </div>
                  <div v-if="chatLoading" class="flex justify-start">
                    <div
                      class="w-6 h-6 bg-indigo-100 rounded-full flex items-center justify-center mr-2 mt-1 text-xs"
                    >
                      🤖
                    </div>
                    <div
                      class="bg-gray-100 rounded-2xl rounded-tl-sm px-4 py-3"
                    >
                      <div class="flex gap-1">
                        <div
                          class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"
                          style="animation-delay: 0ms"
                        ></div>
                        <div
                          class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"
                          style="animation-delay: 150ms"
                        ></div>
                        <div
                          class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"
                          style="animation-delay: 300ms"
                        ></div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="p-3 border-t border-gray-100">
                  <div class="flex gap-1.5 flex-wrap mb-2">
                    <button
                      v-for="q in [
                        'Kapan eventnya?',
                        'Di mana?',
                        'Sisa kuota?',
                        'Ada turnamen?',
                      ]"
                      :key="q"
                      @click="
                        chatInput = q;
                        sendChat();
                      "
                      class="text-xs bg-indigo-50 text-indigo-600 px-2.5 py-1 rounded-full hover:bg-indigo-100"
                    >
                      {{ q }}
                    </button>
                  </div>
                  <div class="flex gap-2">
                    <input
                      v-model="chatInput"
                      type="text"
                      placeholder="Tulis pertanyaan..."
                      @keyup.enter="sendChat"
                      class="flex-1 border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                    <button
                      @click="sendChat"
                      :disabled="!chatInput.trim() || chatLoading"
                      class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-300 text-white px-4 py-2 rounded-xl text-sm font-medium"
                    >
                      Kirim
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="space-y-4">
            <div
              class="bg-white rounded-2xl border border-gray-200 p-5 space-y-3"
            >
              <h4 class="font-semibold text-gray-800 text-sm">Aksi Cepat</h4>

              <button
                @click="activeTab = 'forms'"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-xl text-sm"
              >
                🎫 Lihat Form Pendaftaran
              </button>

              <button
                @click="activeTab = 'cek'"
                class="w-full bg-gray-50 hover:bg-gray-100 text-gray-700 font-medium py-2.5 rounded-xl text-sm border border-gray-200"
              >
                🔍 Cek Tiket Saya
              </button>

              <button
                @click="activeTab = 'chatbot'"
                class="w-full bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-medium py-2.5 rounded-xl text-sm"
              >
                💬 Tanya AI
              </button>
            </div>

            <!-- Event summary -->
            <div
              class="bg-white rounded-2xl border border-gray-200 p-5 space-y-3 text-sm"
            >
              <h4 class="font-semibold text-gray-800">Detail</h4>
              <div class="space-y-2 text-xs text-gray-600">
                <p>📅 {{ formatDate(selectedEvent.start_date) }}</p>
                <p>📍 {{ selectedEvent.location }}</p>
                <p>
                  👥 {{ selectedEvent.participants_count }}/{{
                    selectedEvent.quota
                  }}
                  peserta
                </p>
                <p>🏢 {{ selectedEvent.organization?.name }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Preview -->
    <div
      v-if="previewLayout"
      class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 p-4"
      @click="previewLayout = null"
    >
      <div
        class="bg-white rounded-2xl max-w-3xl max-h-[85vh] overflow-auto p-4"
        @click.stop
      >
        <div class="flex justify-end mb-2">
          <button @click="previewLayout = null" class="text-gray-400 text-xl">
            ✕
          </button>
        </div>
        <img
          v-if="previewLayout.file_type === 'image'"
          :src="`http://localhost:8000/files/venue-layouts/${previewLayout.file_path.split('/').pop()}`"
          class="max-w-full"
        />
      </div>
    </div>

    <!-- Footer -->
    <footer
      class="bg-white border-t border-gray-200 py-6 text-center text-sm text-gray-400 mt-8"
    >
      © 2026 AI Event Organizer · Powered by Gemini AI 🤖
    </footer>
  </div>
</template>
