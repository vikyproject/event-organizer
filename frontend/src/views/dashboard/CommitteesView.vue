<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useCommitteeStore } from "@/stores/committee";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const committeeStore = useCommitteeStore();
const eventStore = useEventStore();
const selectedEventId = ref("");
const showForm = ref(false);
const showAiPanel = ref(false);
const editingCommittee = ref(null);
const userSearch = ref("");
const userResults = ref([]);
const selectedUser = ref(null);
const aiMode = ref("assignment"); // assignment | recommendation
const useExistingUser = ref(true); // toggle mode
const searchTimeout = ref(null);

const divisions = [
  "Steering Committee",
  "Acara",
  "Perlengkapan",
  "Konsumsi",
  "Publikasi & Dokumentasi",
  "Humas",
  "Keamanan",
  "Transportasi",
  "Sponsorship",
  "Keuangan",
  "Kesekretariatan",
  "Teknologi",
  "Lainnya",
];

const positions = [
  "Ketua Umum",
  "Wakil Ketua",
  "Sekretaris",
  "Bendahara",
  "Ketua Divisi",
  "Wakil Ketua Divisi",
  "Koordinator",
  "Anggota",
];

const form = ref({
  event_id: "",
  name: "",
  email: "",
  phone: "",
  division: "Acara",
  position: "Anggota",
  tasks: "",
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  form.value.event_id = parseInt(eventId);
  if (eventId) await committeeStore.fetchCommittees(eventId);
}

function openEdit(committee) {
  editingCommittee.value = committee;
  form.value = {
    event_id: committee.event_id,
    name: committee.name,
    email: committee.email ?? "",
    phone: committee.phone ?? "",
    division: committee.division,
    position: committee.position,
    tasks: committee.tasks ?? "",
  };
  showForm.value = true;
}

function toggleMode(mode) {
  useExistingUser.value = mode;
  selectedUser.value = null;
  userSearch.value = "";
  form.value.user_id = "";
  form.value.name = "";
  form.value.email = "";
  form.value.phone = "";
}

async function searchUsers() {
  clearTimeout(searchTimeout.value);
  if (userSearch.value.length < 2) {
    userResults.value = [];
    return;
  }
  searchTimeout.value = setTimeout(async () => {
    const res = await api.get("/users", {
      params: { search: userSearch.value },
    });
    userResults.value = res.data.data;
  }, 300);
}

function selectUser(user) {
  selectedUser.value = user;
  form.value.user_id = user.id;
  form.value.name = user.name;
  form.value.email = user.email;
  userSearch.value = user.name;
  userResults.value = [];
}

function openCreate() {
  editingCommittee.value = null;
  selectedUser.value = null;
  userSearch.value = "";
  userResults.value = [];
  useExistingUser.value = true;
  form.value = {
    event_id: selectedEventId.value,
    user_id: "",
    name: "",
    email: "",
    phone: "",
    division: "Acara",
    position: "Anggota",
    tasks: "",
  };
  showForm.value = true;
}

async function handleSubmit() {
  // Validasi mode pilih user
  if (useExistingUser.value && !selectedUser.value) {
    alert("Pilih user dari daftar dulu!");
    return;
  }
  // Validasi mode manual
  if (!useExistingUser.value && !form.value.name) {
    alert("Nama wajib diisi!");
    return;
  }

  try {
    if (editingCommittee.value) {
      await committeeStore.updateCommittee(editingCommittee.value.id, {
        division: form.value.division,
        position: form.value.position,
        tasks: form.value.tasks,
      });
    } else {
      await committeeStore.addCommittee(form.value);
    }
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function handleDelete(id) {
  if (!confirm("Hapus panitia ini?")) return;
  await committeeStore.deleteCommittee(id);
}

async function handleAi(mode) {
  aiMode.value = mode;
  showAiPanel.value = true;
  const eventId = parseInt(selectedEventId.value); // ← cast ke integer
  if (mode === "assignment") {
    await committeeStore.getAiAssignment(eventId);
  } else {
    await committeeStore.getAiRecommendation(eventId);
  }
}

const renderedAi = computed(() => {
  if (!committeeStore.aiResult) return "";
  return marked(committeeStore.aiResult);
});

const committeesByDivision = computed(() => {
  return committeeStore.committeesByDivision(committeeStore.committees);
});

const divisionColors = [
  "bg-indigo-50 border-indigo-200",
  "bg-purple-50 border-purple-200",
  "bg-green-50 border-green-200",
  "bg-yellow-50 border-yellow-200",
  "bg-pink-50 border-pink-200",
  "bg-blue-50 border-blue-200",
  "bg-orange-50 border-orange-200",
];
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Panitia Management</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola struktur organisasi dan tugas panitia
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
      <!-- Stats & Actions -->
      <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
        <div class="flex gap-4">
          <div class="bg-white rounded-xl border border-gray-200 px-4 py-3">
            <p class="text-xs text-gray-500">Total Panitia</p>
            <p class="text-2xl font-bold text-gray-800">
              {{ committeeStore.committees.length }}
            </p>
          </div>
          <div class="bg-white rounded-xl border border-gray-200 px-4 py-3">
            <p class="text-xs text-gray-500">Total Divisi</p>
            <p class="text-2xl font-bold text-indigo-600">
              {{ Object.keys(committeesByDivision).length }}
            </p>
          </div>
        </div>

        <div class="flex gap-3 flex-wrap">
          <button
            @click="openCreate"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            + Tambah Panitia
          </button>
          <button
            @click="handleAi('recommendation')"
            class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            ✨ Rekomendasi AI
          </button>
          <button
            @click="handleAi('assignment')"
            class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            📋 AI Job Assignment
          </button>
        </div>
      </div>

      <!-- AI Panel -->
      <div
        v-if="showAiPanel"
        class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
      >
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-medium text-gray-800">
            {{
              aiMode === "assignment"
                ? "📋 AI Job Assignment"
                : "✨ Rekomendasi Struktur Panitia"
            }}
          </h3>
          <button
            @click="showAiPanel = false"
            class="text-gray-400 hover:text-gray-600"
          >
            ✕
          </button>
        </div>
        <div
          v-if="committeeStore.loadingAi"
          class="flex items-center gap-3 text-gray-400"
        >
          <div
            class="w-5 h-5 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
          ></div>
          AI sedang membuat
          {{ aiMode === "assignment" ? "job assignment" : "rekomendasi" }}...
        </div>
        <div
          v-else
          class="prose prose-sm max-w-none text-gray-700"
          v-html="renderedAi"
        ></div>
      </div>

      <!-- Empty -->
      <div
        v-if="committeeStore.committees.length === 0 && !committeeStore.loading"
        class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
      >
        <p class="text-4xl mb-3">👥</p>
        <p class="text-gray-400">
          Belum ada panitia. Tambahkan panitia pertama!
        </p>
        <p class="text-gray-400 text-sm mt-1">
          Atau gunakan "Rekomendasi AI" untuk saran struktur panitia
        </p>
      </div>

      <!-- Struktur Organisasi per Divisi -->
      <div v-else class="space-y-4">
        <div
          v-for="(members, division, index) in committeesByDivision"
          :key="division"
          class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
        >
          <!-- Division Header -->
          <div
            class="px-6 py-4 border-b border-gray-100 flex items-center justify-between"
            :class="divisionColors[index % divisionColors.length]"
          >
            <div class="flex items-center gap-3">
              <h3 class="font-semibold text-gray-800">{{ division }}</h3>
              <span
                class="text-xs bg-white/70 text-gray-600 px-2 py-0.5 rounded-full border"
              >
                {{ members.length }} orang
              </span>
            </div>
          </div>

          <!-- Members -->
          <div class="divide-y divide-gray-50">
            <div
              v-for="member in members"
              :key="member.id"
              class="px-6 py-4 flex items-center justify-between hover:bg-gray-50 transition-colors"
            >
              <div class="flex items-center gap-3">
                <div
                  class="w-9 h-9 bg-indigo-100 rounded-full flex items-center justify-center shrink-0"
                >
                  <span class="text-indigo-700 text-sm font-bold">
                    {{ member.name?.charAt(0) ?? "?" }}
                  </span>
                </div>
                <div>
                  <p class="font-medium text-gray-800 text-sm">
                    {{ member.user?.name ?? member.name }}
                  </p>
                  <p class="text-xs text-gray-500">
                    {{
                      member.user?.email ?? member.email ?? member.phone ?? "-"
                    }}
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-4">
                <!-- Position Badge -->
                <span
                  class="text-xs bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full font-medium"
                >
                  {{ member.position }}
                </span>

                <!-- Tasks preview -->
                <p
                  v-if="member.tasks"
                  class="text-xs text-gray-400 max-w-xs truncate hidden md:block"
                >
                  {{ member.tasks }}
                </p>

                <!-- Actions -->
                <div class="flex gap-2">
                  <button
                    @click="openEdit(member)"
                    class="text-indigo-600 hover:text-indigo-800 text-sm font-medium"
                  >
                    Edit
                  </button>
                  <button
                    @click="handleDelete(member.id)"
                    class="text-red-500 hover:text-red-700 text-sm font-medium"
                  >
                    Hapus
                  </button>
                </div>
              </div>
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
      <div class="bg-white rounded-2xl w-full max-w-lg">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{ editingCommittee ? "Edit Panitia" : "Tambah Panitia" }}
          </h2>
          <button
            @click="showForm = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>

        <div class="p-6 space-y-4">
          <!-- User -->
          <div class="p-6 space-y-4">
            <!-- Toggle Mode -->
            <div class="flex gap-2 p-1 bg-gray-100 rounded-lg">
              <button
                @click="toggleMode(true)"
                :class="
                  useExistingUser
                    ? 'bg-white shadow text-indigo-700'
                    : 'text-gray-500'
                "
                class="flex-1 text-sm font-medium py-1.5 rounded-md transition-all"
              >
                👤 Pilih dari User
              </button>
              <button
                @click="toggleMode(false)"
                :class="
                  !useExistingUser
                    ? 'bg-white shadow text-indigo-700'
                    : 'text-gray-500'
                "
                class="flex-1 text-sm font-medium py-1.5 rounded-md transition-all"
              >
                ✏️ Input Manual
              </button>
            </div>

            <!-- Mode: Pilih dari User -->
            <template v-if="useExistingUser">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Cari User</label
                >
                <div class="relative">
                  <input
                    v-model="userSearch"
                    type="text"
                    placeholder="Ketik nama atau email user..."
                    @input="searchUsers"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                  <!-- Dropdown -->
                  <div
                    v-if="userResults.length > 0"
                    class="absolute top-full left-0 right-0 bg-white border border-gray-200 rounded-lg shadow-lg z-10 mt-1 max-h-48 overflow-y-auto"
                  >
                    <button
                      v-for="user in userResults"
                      :key="user.id"
                      @click="selectUser(user)"
                      class="w-full text-left px-4 py-2.5 hover:bg-gray-50 border-b border-gray-50 last:border-0"
                    >
                      <div class="flex items-center gap-3">
                        <div
                          class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center"
                        >
                          <span class="text-indigo-700 text-xs font-bold">{{
                            user.name?.charAt(0)
                          }}</span>
                        </div>
                        <div>
                          <p class="text-sm font-medium text-gray-800">
                            {{ user.name }}
                          </p>
                          <p class="text-xs text-gray-400">{{ user.email }}</p>
                        </div>
                      </div>
                    </button>
                  </div>
                </div>
                <!-- Selected user info -->
                <div
                  v-if="selectedUser"
                  class="mt-2 p-3 bg-indigo-50 rounded-lg border border-indigo-100 flex items-center gap-3"
                >
                  <div
                    class="w-8 h-8 bg-indigo-200 rounded-full flex items-center justify-center"
                  >
                    <span class="text-indigo-700 text-sm font-bold">{{
                      selectedUser.name?.charAt(0)
                    }}</span>
                  </div>
                  <div>
                    <p class="text-sm font-medium text-indigo-800">
                      {{ selectedUser.name }}
                    </p>
                    <p class="text-xs text-indigo-500">
                      {{ selectedUser.email }}
                    </p>
                  </div>
                  <button
                    @click="
                      selectedUser = null;
                      userSearch = '';
                      form.user_id = '';
                    "
                    class="ml-auto text-indigo-400 hover:text-indigo-600"
                  >
                    ✕
                  </button>
                </div>
              </div>
            </template>

            <!-- Mode: Input Manual -->
            <template v-else>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Nama Lengkap</label
                >
                <input
                  v-model="form.name"
                  type="text"
                  placeholder="Budi Santoso"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1"
                    >Email</label
                  >
                  <input
                    v-model="form.email"
                    type="email"
                    placeholder="budi@email.com"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1"
                    >No. HP</label
                  >
                  <input
                    v-model="form.phone"
                    type="text"
                    placeholder="08xxxxxxxxxx"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                  />
                </div>
              </div>
            </template>

            <!-- Division & Position — sama untuk kedua mode -->
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Divisi</label
                >
                <select
                  v-model="form.division"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <option v-for="d in divisions" :key="d" :value="d">
                    {{ d }}
                  </option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"
                  >Jabatan</label
                >
                <select
                  v-model="form.position"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <option v-for="p in positions" :key="p" :value="p">
                    {{ p }}
                  </option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tugas</label
              >
              <textarea
                v-model="form.tasks"
                rows="2"
                placeholder="Deskripsi tugas..."
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              ></textarea>
            </div>
          </div>
        </div>

        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50"
          >
            Batal
          </button>
          <button
            @click="handleSubmit"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            {{ editingCommittee ? "Simpan Perubahan" : "Tambahkan" }}
          </button>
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
  line-height: 1.7;
}
.prose :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
  margin: 0.5rem 0;
}
.prose :deep(li) {
  margin: 0.25rem 0;
}
.prose :deep(strong) {
  font-weight: 600;
}
</style>
