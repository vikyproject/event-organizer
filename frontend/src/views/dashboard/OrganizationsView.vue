<script setup>
import { ref, onMounted, computed } from "vue";
import api from "@/services/axios";

const organizations = ref([]);
const loading = ref(false);
const showForm = ref(false);
const showDetail = ref(false);
const editingOrg = ref(null);
const selectedOrg = ref(null);
const searchQuery = ref("");

const form = ref({
  name: "",
  type: "kampus",
  description: "",
  email: "",
  phone: "",
  address: "",
});

const typeLabels = {
  kampus: "🏫 Kampus",
  komunitas: "👥 Komunitas",
  eo: "🎪 Event Organizer",
  institusi: "🏢 Institusi",
};

const typeColors = {
  kampus: "bg-blue-100 text-blue-700",
  komunitas: "bg-green-100 text-green-700",
  eo: "bg-purple-100 text-purple-700",
  institusi: "bg-orange-100 text-orange-700",
};

onMounted(async () => {
  await fetchOrganizations();
});

async function fetchOrganizations() {
  loading.value = true;
  try {
    const res = await api.get("/organizations");
    organizations.value = res.data.data;
  } finally {
    loading.value = false;
  }
}

async function fetchDetail(org) {
  const res = await api.get(`/organizations/${org.id}`);
  selectedOrg.value = res.data.data;
  showDetail.value = true;
}

function openCreate() {
  editingOrg.value = null;
  form.value = {
    name: "",
    type: "kampus",
    description: "",
    email: "",
    phone: "",
    address: "",
  };
  showForm.value = true;
}

function openEdit(org) {
  editingOrg.value = org;
  form.value = {
    name: org.name,
    type: org.type,
    description: org.description ?? "",
    email: org.email ?? "",
    phone: org.phone ?? "",
    address: org.address ?? "",
  };
  showForm.value = true;
}

async function handleSubmit() {
  try {
    if (editingOrg.value) {
      await api.put(`/organizations/${editingOrg.value.id}`, form.value);
    } else {
      await api.post("/organizations", form.value);
    }
    await fetchOrganizations();
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function handleDelete(org) {
  if (
    !confirm(
      `Hapus organisasi "${org.name}"? Semua event terkait akan ikut terhapus.`,
    )
  )
    return;
  try {
    await api.delete(`/organizations/${org.id}`);
    await fetchOrganizations();
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal menghapus");
  }
}

async function toggleActive(org) {
  try {
    await api.put(`/organizations/${org.id}`, { is_active: !org.is_active });
    const index = organizations.value.findIndex((o) => o.id === org.id);
    if (index !== -1) {
      organizations.value[index].is_active = !org.is_active;
    }
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal update status");
  }
}

const filteredOrganizations = computed(() => {
  if (!searchQuery.value) return organizations.value;
  return organizations.value.filter(
    (org) =>
      org.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      org.type.toLowerCase().includes(searchQuery.value.toLowerCase()),
  );
});
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Organization Management</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola semua organisasi dalam sistem
      </p>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Total Organisasi</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">
          {{ organizations.length }}
        </p>
      </div>
      <div
        v-for="(label, type) in typeLabels"
        :key="type"
        class="bg-white rounded-2xl border border-gray-200 p-5"
      >
        <p class="text-sm text-gray-500">{{ label }}</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">
          {{ organizations.filter((o) => o.type === type).length }}
        </p>
      </div>
    </div>

    <!-- Actions & Search -->
    <div class="flex gap-3 mb-6 items-center justify-between flex-wrap">
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Cari organisasi..."
        class="border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 w-72"
      />
      <button
        @click="openCreate"
        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
      >
        + Tambah Organisasi
      </button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="text-center py-12 text-gray-400">
      Memuat organisasi...
    </div>

    <!-- Empty -->
    <div
      v-else-if="filteredOrganizations.length === 0"
      class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
    >
      <p class="text-4xl mb-3">🏢</p>
      <p class="text-gray-400">Belum ada organisasi</p>
    </div>

    <!-- Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div
        v-for="org in filteredOrganizations"
        :key="org.id"
        class="bg-white rounded-2xl border border-gray-200 p-6 hover:shadow-md transition-shadow"
      >
        <!-- Header -->
        <div class="flex items-start justify-between mb-4">
          <div class="flex items-center gap-3">
            <!-- Logo / Avatar -->
            <div
              class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center shrink-0"
            >
              <span class="text-indigo-700 text-lg font-bold">
                {{ org.name?.charAt(0).toUpperCase() }}
              </span>
            </div>
            <div>
              <h3 class="font-bold text-gray-800 text-sm">{{ org.name }}</h3>
              <span
                :class="typeColors[org.type]"
                class="text-xs px-2 py-0.5 rounded-full font-medium"
              >
                {{ typeLabels[org.type] ?? org.type }}
              </span>
            </div>
          </div>
          <!-- Active Toggle -->
          <button
            @click="toggleActive(org)"
            :class="
              org.is_active
                ? 'bg-green-100 text-green-700'
                : 'bg-red-100 text-red-600'
            "
            class="text-xs px-2 py-1 rounded-full font-medium"
          >
            {{ org.is_active ? "Aktif" : "Nonaktif" }}
          </button>
        </div>

        <!-- Info -->
        <div class="space-y-1.5 mb-4">
          <p
            v-if="org.email"
            class="text-xs text-gray-500 flex items-center gap-1.5"
          >
            <span>📧</span> {{ org.email }}
          </p>
          <p
            v-if="org.phone"
            class="text-xs text-gray-500 flex items-center gap-1.5"
          >
            <span>📱</span> {{ org.phone }}
          </p>
          <p
            v-if="org.address"
            class="text-xs text-gray-500 flex items-center gap-1.5"
          >
            <span>📍</span> {{ org.address }}
          </p>
          <p
            v-if="org.description"
            class="text-xs text-gray-400 mt-2 line-clamp-2"
          >
            {{ org.description }}
          </p>
        </div>

        <!-- Actions -->
        <div class="flex gap-2 pt-4 border-t border-gray-100">
          <button
            @click="fetchDetail(org)"
            class="flex-1 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-medium py-2 rounded-lg transition-colors"
          >
            Detail
          </button>
          <button
            @click="openEdit(org)"
            class="flex-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium py-2 rounded-lg transition-colors"
          >
            Edit
          </button>
          <button
            @click="handleDelete(org)"
            class="px-3 py-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors text-xs"
          >
            Hapus
          </button>
        </div>
      </div>
    </div>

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
            {{ editingOrg ? "Edit Organisasi" : "Tambah Organisasi Baru" }}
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
              >Nama Organisasi</label
            >
            <input
              v-model="form.name"
              type="text"
              placeholder="Himpunan Mahasiswa SI"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Tipe Organisasi</label
            >
            <select
              v-model="form.type"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="kampus">🏫 Kampus</option>
              <option value="komunitas">👥 Komunitas</option>
              <option value="eo">🎪 Event Organizer</option>
              <option value="institusi">🏢 Institusi</option>
            </select>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Email</label
              >
              <input
                v-model="form.email"
                type="email"
                placeholder="org@email.com"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >No. Telepon</label
              >
              <input
                v-model="form.phone"
                type="text"
                placeholder="08xxxxxxxxxx"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Alamat</label
            >
            <input
              v-model="form.address"
              type="text"
              placeholder="Jl. Contoh No. 1"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Deskripsi</label
            >
            <textarea
              v-model="form.description"
              rows="3"
              placeholder="Deskripsi singkat organisasi..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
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
            {{ editingOrg ? "Simpan Perubahan" : "Buat Organisasi" }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Detail -->
    <div
      v-if="showDetail && selectedOrg"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{ selectedOrg.name }}
          </h2>
          <button
            @click="showDetail = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>

        <div class="p-6">
          <!-- Info Organisasi -->
          <div class="grid grid-cols-2 gap-4 mb-6">
            <div class="bg-gray-50 rounded-xl p-4">
              <p class="text-xs text-gray-500 mb-1">Tipe</p>
              <p class="font-medium text-gray-800">
                {{ typeLabels[selectedOrg.type] }}
              </p>
            </div>
            <div class="bg-gray-50 rounded-xl p-4">
              <p class="text-xs text-gray-500 mb-1">Status</p>
              <p
                class="font-medium"
                :class="
                  selectedOrg.is_active ? 'text-green-600' : 'text-red-500'
                "
              >
                {{ selectedOrg.is_active ? "Aktif" : "Nonaktif" }}
              </p>
            </div>
            <div class="bg-gray-50 rounded-xl p-4" v-if="selectedOrg.email">
              <p class="text-xs text-gray-500 mb-1">Email</p>
              <p class="font-medium text-gray-800">{{ selectedOrg.email }}</p>
            </div>
            <div class="bg-gray-50 rounded-xl p-4" v-if="selectedOrg.phone">
              <p class="text-xs text-gray-500 mb-1">Telepon</p>
              <p class="font-medium text-gray-800">{{ selectedOrg.phone }}</p>
            </div>
          </div>

          <!-- Deskripsi -->
          <div v-if="selectedOrg.description" class="mb-6">
            <p class="text-sm font-medium text-gray-700 mb-2">Deskripsi</p>
            <p class="text-sm text-gray-600">{{ selectedOrg.description }}</p>
          </div>

          <!-- Daftar Events -->
          <div>
            <p class="text-sm font-medium text-gray-700 mb-3">
              Events ({{ selectedOrg.events?.length ?? 0 }})
            </p>
            <div
              v-if="!selectedOrg.events?.length"
              class="text-center py-6 text-gray-400 text-sm bg-gray-50 rounded-xl"
            >
              Belum ada event
            </div>
            <div v-else class="space-y-2">
              <div
                v-for="event in selectedOrg.events"
                :key="event.id"
                class="flex items-center justify-between p-3 bg-gray-50 rounded-xl"
              >
                <div>
                  <p class="text-sm font-medium text-gray-800">
                    {{ event.name }}
                  </p>
                  <p class="text-xs text-gray-400 mt-0.5">
                    {{ event.category }} · {{ event.location }}
                  </p>
                </div>
                <span
                  :class="{
                    'bg-gray-100 text-gray-600': event.status === 'draft',
                    'bg-blue-100 text-blue-600': event.status === 'published',
                    'bg-green-100 text-green-600': event.status === 'ongoing',
                    'bg-purple-100 text-purple-600':
                      event.status === 'completed',
                    'bg-red-100 text-red-600': event.status === 'cancelled',
                  }"
                  class="text-xs px-2 py-1 rounded-full font-medium capitalize"
                >
                  {{ event.status }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
