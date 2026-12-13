<script setup>
import { ref, onMounted } from "vue";
import { useEventStore } from "@/stores/event";

const eventStore = useEventStore();
const showForm = ref(false);
const editingEvent = ref(null);
const organizations = ref([]);

const form = ref({
  organization_id: "",
  name: "",
  theme: "",
  category: "festival",
  location: "",
  start_date: "",
  end_date: "",
  quota: 0,
  description: "",
  status: "draft",
});

const statusColors = {
  draft: "bg-gray-100 text-gray-600",
  published: "bg-blue-100 text-blue-600",
  ongoing: "bg-green-100 text-green-600",
  completed: "bg-purple-100 text-purple-600",
  cancelled: "bg-red-100 text-red-600",
};

import api from "@/services/axios";

onMounted(async () => {
  await eventStore.fetchEvents();
  const res = await api.get("/organizations");
  organizations.value = res.data.data.filter((org) => org.is_active === true);
});

function openCreate() {
  editingEvent.value = null;
  form.value = {
    organization_id: organizations.value[0]?.id ?? "",
    name: "",
    theme: "",
    category: "festival",
    location: "",
    start_date: "",
    end_date: "",
    quota: 0,
    description: "",
    status: "draft",
  };
  showForm.value = true;
}

function openEdit(event) {
  editingEvent.value = event;
  form.value = {
    organization_id: event.organization_id,
    name: event.name,
    theme: event.theme ?? "",
    category: event.category,
    location: event.location,
    start_date: event.start_date?.slice(0, 16),
    end_date: event.end_date?.slice(0, 16),
    quota: event.quota,
    description: event.description ?? "",
    status: event.status,
  };
  showForm.value = true;
}

async function handleSubmit() {
  try {
    if (editingEvent.value) {
      await eventStore.updateEvent(editingEvent.value.id, form.value);
    } else {
      await eventStore.createEvent(form.value);
    }
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function handleDelete(id) {
  if (!confirm("Hapus event ini?")) return;
  await eventStore.deleteEvent(id);
}

function formatDate(date) {
  if (!date) return "-";
  return new Date(date).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
}
</script>

<template>
  <div class="p-8">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">Events</h1>
        <p class="text-gray-500 text-sm mt-1">Kelola semua event organisasi</p>
      </div>
      <button
        @click="openCreate"
        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
      >
        + Tambah Event
      </button>
    </div>

    <!-- Loading -->
    <div v-if="eventStore.loading" class="text-center py-12 text-gray-400">
      Memuat events...
    </div>

    <!-- Empty -->
    <div
      v-else-if="eventStore.events.length === 0"
      class="text-center py-12 bg-white rounded-2xl border border-gray-200"
    >
      <p class="text-gray-400 text-lg">Belum ada event</p>
      <p class="text-gray-400 text-sm mt-1">
        Klik "Tambah Event" untuk membuat event pertama
      </p>
    </div>

    <!-- Table -->
    <div
      v-else
      class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
    >
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Nama Event
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Kategori
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Tanggal
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Lokasi
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Status
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr
            v-for="event in eventStore.events"
            :key="event.id"
            class="hover:bg-gray-50 transition-colors"
          >
            <td class="px-6 py-4">
              <p class="font-medium text-gray-800">{{ event.name }}</p>
              <p class="text-gray-400 text-xs mt-0.5">
                {{ event.organization?.name }}
              </p>
            </td>
            <td class="px-6 py-4 capitalize text-gray-600">
              {{ event.category }}
            </td>
            <td class="px-6 py-4 text-gray-600">
              {{ formatDate(event.start_date) }}
            </td>
            <td class="px-6 py-4 text-gray-600">{{ event.location }}</td>
            <td class="px-6 py-4">
              <span
                :class="statusColors[event.status]"
                class="px-2.5 py-1 rounded-full text-xs font-medium capitalize"
              >
                {{ event.status }}
              </span>
            </td>
            <td class="px-6 py-4">
              <div class="flex gap-2">
                <button
                  @click="openEdit(event)"
                  class="text-indigo-600 hover:text-indigo-800 font-medium"
                >
                  Edit
                </button>
                <button
                  @click="handleDelete(event.id)"
                  class="text-red-500 hover:text-red-700 font-medium"
                >
                  Hapus
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Form -->
    <div
      v-if="showForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{ editingEvent ? "Edit Event" : "Tambah Event Baru" }}
          </h2>
          <button
            @click="showForm = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>

        <div class="p-6 space-y-4">
          <!-- Organisasi -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Organisasi</label
            >
            <select
              v-model="form.organization_id"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option
                v-for="org in organizations"
                :key="org.id"
                :value="org.id"
              >
                {{ org.name }}
              </option>
            </select>
          </div>

          <!-- Nama -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Nama Event</label
            >
            <input
              v-model="form.name"
              type="text"
              placeholder="Festival Jejepangan 2026"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <!-- Tema & Kategori -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tema</label
              >
              <input
                v-model="form.theme"
                type="text"
                placeholder="Budaya Jepang Modern"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Kategori</label
              >
              <select
                v-model="form.category"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="festival">Festival</option>
                <option value="seminar">Seminar</option>
                <option value="workshop">Workshop</option>
                <option value="turnamen">Turnamen</option>
                <option value="konser">Konser</option>
                <option value="lainnya">Lainnya</option>
              </select>
            </div>
          </div>

          <!-- Lokasi -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Lokasi</label
            >
            <input
              v-model="form.location"
              type="text"
              placeholder="Gedung Serbaguna Kampus"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <!-- Tanggal -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tanggal Mulai</label
              >
              <input
                v-model="form.start_date"
                type="datetime-local"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tanggal Selesai</label
              >
              <input
                v-model="form.end_date"
                type="datetime-local"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>

          <!-- Kuota & Status -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Kuota Peserta</label
              >
              <input
                v-model="form.quota"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Status</label
              >
              <select
                v-model="form.status"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="draft">Draft</option>
                <option value="published">Published</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
          </div>

          <!-- Deskripsi -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Deskripsi</label
            >
            <textarea
              v-model="form.description"
              rows="3"
              placeholder="Deskripsi singkat event..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
        </div>

        <!-- Footer -->
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 hover:text-gray-800 border border-gray-300 rounded-lg transition-colors"
          >
            Batal
          </button>
          <button
            @click="handleSubmit"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition-colors"
          >
            {{ editingEvent ? "Simpan Perubahan" : "Buat Event" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
