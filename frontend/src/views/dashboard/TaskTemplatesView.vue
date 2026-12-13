<script setup>
import { ref, onMounted, computed } from "vue";
import api from "@/services/axios";

const templates = ref([]);
const loading = ref(false);
const showForm = ref(false);
const editingTemplate = ref(null);
const filterCategory = ref("");
const search = ref("");

const form = ref({
  title: "",
  description: "",
  category: "acara",
  difficulty: "sedang",
  points: 10,
});

const difficultyColors = {
  mudah: "bg-green-100 text-green-700",
  sedang: "bg-blue-100 text-blue-700",
  sulit: "bg-orange-100 text-orange-700",
  sangat_sulit: "bg-red-100 text-red-700",
};

const difficultyLabels = {
  mudah: "🟢 Mudah",
  sedang: "🔵 Sedang",
  sulit: "🟠 Sulit",
  sangat_sulit: "🔴 Sangat Sulit",
};

const categories = [
  "acara",
  "perlengkapan",
  "konsumsi",
  "publikasi",
  "humas",
  "keamanan",
  "sponsorship",
  "keuangan",
  "kesekretariatan",
  "lainnya",
];

onMounted(async () => {
  await fetchTemplates();
});

async function fetchTemplates() {
  loading.value = true;
  try {
    const res = await api.get("/task-templates");
    templates.value = res.data.data;
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  editingTemplate.value = null;
  form.value = {
    title: "",
    description: "",
    category: "acara",
    difficulty: "sedang",
    points: 10,
  };
  showForm.value = true;
}

function openEdit(template) {
  editingTemplate.value = template;
  form.value = {
    title: template.title,
    description: template.description ?? "",
    category: template.category,
    difficulty: template.difficulty,
    points: template.points,
  };
  showForm.value = true;
}

async function handleSubmit() {
  try {
    if (editingTemplate.value) {
      const res = await api.put(
        `/task-templates/${editingTemplate.value.id}`,
        form.value,
      );
      const index = templates.value.findIndex(
        (t) => t.id === editingTemplate.value.id,
      );
      if (index !== -1) templates.value[index] = res.data.data;
    } else {
      const res = await api.post("/task-templates", form.value);
      templates.value.push(res.data.data);
    }
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function handleDelete(template) {
  if (!confirm(`Hapus template "${template.title}"?`)) return;
  await api.delete(`/task-templates/${template.id}`);
  templates.value = templates.value.filter((t) => t.id !== template.id);
}

async function toggleActive(template) {
  const res = await api.put(`/task-templates/${template.id}`, {
    is_active: !template.is_active,
  });
  const index = templates.value.findIndex((t) => t.id === template.id);
  if (index !== -1) templates.value[index] = res.data.data;
}

const filtered = computed(() => {
  return templates.value.filter((t) => {
    const matchCat =
      !filterCategory.value || t.category === filterCategory.value;
    const matchSearch =
      !search.value ||
      t.title.toLowerCase().includes(search.value.toLowerCase());
    return matchCat && matchSearch;
  });
});

const groupedByCategory = computed(() => {
  return filtered.value.reduce((acc, t) => {
    if (!acc[t.category]) acc[t.category] = [];
    acc[t.category].push(t);
    return acc;
  }, {});
});
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Task Template Management</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola daftar template tugas standar event organizer
      </p>
    </div>

    <!-- Actions -->
    <div class="flex gap-3 mb-6 items-center justify-between flex-wrap">
      <div class="flex gap-2 flex-wrap">
        <input
          v-model="search"
          type="text"
          placeholder="Cari tugas..."
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56"
        />
        <select
          v-model="filterCategory"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
          <option value="">Semua Kategori</option>
          <option
            v-for="c in categories"
            :key="c"
            :value="c"
            class="capitalize"
          >
            {{ c }}
          </option>
        </select>
      </div>
      <button
        @click="openCreate"
        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
      >
        + Tambah Template
      </button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="text-center py-12 text-gray-400">
      Memuat template...
    </div>

    <!-- Grouped List -->
    <div v-else class="space-y-6">
      <div
        v-for="(items, category) in groupedByCategory"
        :key="category"
        class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
      >
        <div class="px-5 py-3 bg-gray-50 border-b border-gray-200">
          <span class="font-semibold text-gray-700 text-sm capitalize"
            >📁 {{ category }}</span
          >
          <span class="text-xs text-gray-400 ml-2"
            >({{ items.length }} tugas)</span
          >
        </div>
        <div class="divide-y divide-gray-100">
          <div
            v-for="t in items"
            :key="t.id"
            class="px-5 py-3 flex items-center justify-between hover:bg-gray-50"
          >
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <p class="font-medium text-gray-800 text-sm">{{ t.title }}</p>
                <span v-if="!t.is_active" class="text-xs text-gray-400"
                  >(nonaktif)</span
                >
              </div>
              <p v-if="t.description" class="text-xs text-gray-400 mt-0.5">
                {{ t.description }}
              </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
              <span
                :class="difficultyColors[t.difficulty]"
                class="text-xs px-2.5 py-1 rounded-full font-medium"
              >
                {{ difficultyLabels[t.difficulty] }}
              </span>
              <span class="text-sm font-bold text-indigo-600 w-12 text-center">
                {{ t.points }} pt
              </span>
              <button
                @click="toggleActive(t)"
                :class="t.is_active ? 'text-green-600' : 'text-gray-400'"
                class="text-xs hover:underline"
              >
                {{ t.is_active ? "Aktif" : "Nonaktif" }}
              </button>
              <button
                @click="openEdit(t)"
                class="text-indigo-600 hover:text-indigo-800 text-xs font-medium"
              >
                Edit
              </button>
              <button
                @click="handleDelete(t)"
                class="text-red-500 hover:text-red-700 text-xs font-medium"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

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
            {{ editingTemplate ? "Edit Template" : "Tambah Template Tugas" }}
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
              >Judul Tugas</label
            >
            <input
              v-model="form.title"
              type="text"
              placeholder="Menyusun Rundown Acara"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Deskripsi</label
            >
            <textarea
              v-model="form.description"
              rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Kategori</label
              >
              <select
                v-model="form.category"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option
                  v-for="c in categories"
                  :key="c"
                  :value="c"
                  class="capitalize"
                >
                  {{ c }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tingkat Kesulitan</label
              >
              <select
                v-model="form.difficulty"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="mudah">Mudah</option>
                <option value="sedang">Sedang</option>
                <option value="sulit">Sulit</option>
                <option value="sangat_sulit">Sangat Sulit</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Poin (1-100)</label
            >
            <input
              v-model="form.points"
              type="number"
              min="1"
              max="100"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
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
            {{ editingTemplate ? "Simpan" : "Tambahkan" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
