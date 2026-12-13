<script setup>
import { ref, onMounted } from "vue";
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
const showForm = ref(false);
const editingUser = ref(null);
const searchQuery = ref("");
const searchTimeout = ref(null);

const form = ref({
  name: "",
  email: "",
  password: "",
  role: "event_manager",
  is_active: true,
});

const roleColors = {
  super_admin: "bg-red-100 text-red-700",
  organization_admin: "bg-purple-100 text-purple-700",
  event_manager: "bg-indigo-100 text-indigo-700",
  committee: "bg-blue-100 text-blue-700",
  participant: "bg-green-100 text-green-700",
  sponsor: "bg-yellow-100 text-yellow-700",
};

const roleLabels = {
  super_admin: "Super Admin",
  organization_admin: "Org Admin",
  event_manager: "Event Manager",
  committee: "Panitia",
  participant: "Peserta",
  sponsor: "Sponsor",
};

onMounted(async () => {
  await userStore.fetchUsers();
  await userStore.fetchRoles();
});

function handleSearch() {
  clearTimeout(searchTimeout.value);
  searchTimeout.value = setTimeout(() => {
    userStore.fetchUsers(searchQuery.value);
  }, 400);
}

function openCreate() {
  editingUser.value = null;
  form.value = {
    name: "",
    email: "",
    password: "",
    role: "event_manager",
    is_active: true,
  };
  showForm.value = true;
}

function openEdit(user) {
  editingUser.value = user;
  form.value = {
    name: user.name,
    email: user.email,
    password: "",
    role: user.roles?.[0]?.name ?? "event_manager",
    is_active: user.is_active,
  };
  showForm.value = true;
}

async function handleSubmit() {
  try {
    const payload = { ...form.value };
    if (!payload.password) delete payload.password;

    if (editingUser.value) {
      await userStore.updateUser(editingUser.value.id, payload);
    } else {
      await userStore.createUser(payload);
    }
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function handleDelete(user) {
  if (!confirm(`Hapus user ${user.name}?`)) return;
  try {
    await userStore.deleteUser(user.id);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal menghapus user");
  }
}

async function toggleActive(user) {
  await userStore.updateUser(user.id, { is_active: !user.is_active });
}
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">User Management</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola semua pengguna dan hak akses
      </p>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Total User</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">
          {{ userStore.users.length }}
        </p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">User Aktif</p>
        <p class="text-3xl font-bold text-green-600 mt-1">
          {{ userStore.users.filter((u) => u.is_active).length }}
        </p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Event Manager</p>
        <p class="text-3xl font-bold text-indigo-600 mt-1">
          {{
            userStore.users.filter(
              (u) => u.roles?.[0]?.name === "event_manager",
            ).length
          }}
        </p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <p class="text-sm text-gray-500">Admin</p>
        <p class="text-3xl font-bold text-purple-600 mt-1">
          {{
            userStore.users.filter((u) =>
              ["super_admin", "organization_admin"].includes(
                u.roles?.[0]?.name,
              ),
            ).length
          }}
        </p>
      </div>
    </div>

    <!-- Actions & Search -->
    <div class="flex gap-3 mb-6 flex-wrap items-center justify-between">
      <input
        v-model="searchQuery"
        @input="handleSearch"
        type="text"
        placeholder="Cari nama atau email..."
        class="border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 w-72"
      />
      <button
        @click="openCreate"
        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
      >
        + Tambah User
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
      <div v-if="userStore.loading" class="text-center py-8 text-gray-400">
        Memuat users...
      </div>

      <table v-else class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">User</th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">Role</th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Status
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">
              Bergabung
            </th>
            <th class="text-left px-6 py-3 text-gray-500 font-medium">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr
            v-for="user in userStore.users"
            :key="user.id"
            class="hover:bg-gray-50 transition-colors"
          >
            <td class="px-6 py-4">
              <div class="flex items-center gap-3">
                <div
                  class="w-9 h-9 bg-indigo-100 rounded-full flex items-center justify-center shrink-0"
                >
                  <span class="text-indigo-700 text-sm font-bold">
                    {{ user.name?.charAt(0).toUpperCase() }}
                  </span>
                </div>
                <div>
                  <p class="font-medium text-gray-800">{{ user.name }}</p>
                  <p class="text-xs text-gray-400">{{ user.email }}</p>
                </div>
              </div>
            </td>
            <td class="px-6 py-4">
              <span
                :class="
                  roleColors[user.roles?.[0]?.name] ??
                  'bg-gray-100 text-gray-600'
                "
                class="px-2.5 py-1 rounded-full text-xs font-medium"
              >
                {{
                  roleLabels[user.roles?.[0]?.name] ??
                  user.roles?.[0]?.name ??
                  "No Role"
                }}
              </span>
            </td>
            <td class="px-6 py-4">
              <button
                @click="toggleActive(user)"
                :class="
                  user.is_active
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-600'
                "
                class="px-2.5 py-1 rounded-full text-xs font-medium transition-colors hover:opacity-80"
              >
                {{ user.is_active ? "Aktif" : "Nonaktif" }}
              </button>
            </td>
            <td class="px-6 py-4 text-gray-500 text-xs">
              {{ new Date(user.created_at).toLocaleDateString("id-ID") }}
            </td>
            <td class="px-6 py-4">
              <div class="flex gap-2">
                <button
                  @click="openEdit(user)"
                  class="text-indigo-600 hover:text-indigo-800 font-medium"
                >
                  Edit
                </button>
                <button
                  v-if="!user.roles?.find((r) => r.name === 'super_admin')"
                  @click="handleDelete(user)"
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
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{ editingUser ? "Edit User" : "Tambah User Baru" }}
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
              >Nama Lengkap</label
            >
            <input
              v-model="form.name"
              type="text"
              placeholder="John Doe"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Email</label
            >
            <input
              v-model="form.email"
              type="email"
              placeholder="john@email.com"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Password {{ editingUser ? "(kosongkan jika tidak diubah)" : "" }}
            </label>
            <input
              v-model="form.password"
              type="password"
              placeholder="Min. 8 karakter"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Role</label
            >
            <select
              v-model="form.role"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option
                v-for="role in userStore.roles"
                :key="role.id"
                :value="role.name"
              >
                {{ roleLabels[role.name] ?? role.name }}
              </option>
            </select>
          </div>
          <div class="flex items-center gap-3">
            <input
              v-model="form.is_active"
              type="checkbox"
              id="is_active"
              class="w-4 h-4 text-indigo-600 rounded"
            />
            <label for="is_active" class="text-sm text-gray-700"
              >User aktif</label
            >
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
            {{ editingUser ? "Simpan Perubahan" : "Buat User" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
