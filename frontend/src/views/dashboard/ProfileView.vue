<script setup>
import { ref, onMounted } from "vue";
import { useAuthStore } from "@/stores/auth";
import api from "@/services/axios";

const auth = useAuthStore();
const activeTab = ref("profile");
const saving = ref(false);

const profileForm = ref({
  name: "",
  email: "",
});

const passwordForm = ref({
  current_password: "",
  new_password: "",
  new_password_confirmation: "",
});

const generalSettings = ref({
  app_name: "",
  app_description: "",
});

const profileMsg = ref("");
const passwordMsg = ref("");
const settingsMsg = ref("");

onMounted(async () => {
  // Load profil
  if (auth.user) {
    profileForm.value.name = auth.user.name;
    profileForm.value.email = auth.user.email;
  }

  // Load settings
  const res = await api.get("/settings");
  const settings = res.data.data;

  settings.forEach((s) => {
    if (s.key === "app_name") generalSettings.value.app_name = s.value;
    if (s.key === "app_description")
      generalSettings.value.app_description = s.value;
  });
});

async function saveProfile() {
  saving.value = true;
  profileMsg.value = "";
  try {
    const res = await api.put("/profile", profileForm.value);
    auth.user = res.data.data;
    profileMsg.value = "✅ Profil berhasil diupdate!";
  } catch (e) {
    profileMsg.value =
      "❌ " + (e.response?.data?.message ?? "Gagal update profil");
  } finally {
    saving.value = false;
  }
}

async function savePassword() {
  saving.value = true;
  passwordMsg.value = "";
  try {
    await api.put("/profile/password", passwordForm.value);
    passwordMsg.value = "✅ Password berhasil diubah!";
    passwordForm.value = {
      current_password: "",
      new_password: "",
      new_password_confirmation: "",
    };
  } catch (e) {
    passwordMsg.value =
      "❌ " + (e.response?.data?.message ?? "Gagal ganti password");
  } finally {
    saving.value = false;
  }
}

async function saveSettings() {
  saving.value = true;
  settingsMsg.value = "";
  try {
    const settings = [
      { key: "app_name", value: generalSettings.value.app_name },
      { key: "app_description", value: generalSettings.value.app_description },
    ];
    console.log("Payload settings:", JSON.stringify({ settings })); // ← tambahkan
    await api.put("/settings", { settings });
    settingsMsg.value = "✅ Settings berhasil disimpan!";
  } catch (e) {
    console.log("Error:", e.response?.data); // ← tambahkan
    settingsMsg.value = "❌ " + (e.response?.data?.message ?? "Gagal");
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Profile & Settings</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola profil dan konfigurasi sistem
      </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
      <!-- Sidebar Profile Card -->
      <div class="lg:col-span-1">
        <div
          class="bg-white rounded-2xl border border-gray-200 p-6 text-center"
        >
          <!-- Avatar -->
          <div
            class="w-20 h-20 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-4"
          >
            <span class="text-indigo-700 text-3xl font-bold">
              {{ auth.user?.name?.charAt(0).toUpperCase() }}
            </span>
          </div>
          <h3 class="font-bold text-gray-800">{{ auth.user?.name }}</h3>
          <p class="text-sm text-gray-500 mt-0.5">{{ auth.user?.email }}</p>
          <span
            class="inline-block mt-2 px-3 py-1 bg-indigo-50 text-indigo-700 text-xs rounded-full font-medium"
          >
            {{ auth.user?.roles?.[0] ?? "No Role" }}
          </span>
        </div>

        <!-- Tab Nav -->
        <div
          class="bg-white rounded-2xl border border-gray-200 p-3 mt-4 space-y-1"
        >
          <button
            v-for="tab in [
              { id: 'profile', label: '👤 Edit Profil' },
              { id: 'password', label: '🔑 Ganti Password' },
              { id: 'general', label: '⚙️ General Settings' },
            ]"
            :key="tab.id"
            @click="activeTab = tab.id"
            :class="
              activeTab === tab.id
                ? 'bg-indigo-50 text-indigo-700 font-medium'
                : 'text-gray-600 hover:bg-gray-50'
            "
            class="w-full text-left px-3 py-2.5 rounded-lg text-sm transition-colors"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="lg:col-span-3">
        <!-- Edit Profil -->
        <div
          v-if="activeTab === 'profile'"
          class="bg-white rounded-2xl border border-gray-200 p-6"
        >
          <h2 class="text-lg font-bold text-gray-800 mb-6">Edit Profil</h2>

          <div class="space-y-4 max-w-lg">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Lengkap</label
              >
              <input
                v-model="profileForm.name"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Email</label
              >
              <input
                v-model="profileForm.email"
                type="email"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div
              v-if="profileMsg"
              :class="
                profileMsg.startsWith('✅')
                  ? 'bg-green-50 text-green-700'
                  : 'bg-red-50 text-red-600'
              "
              class="text-sm px-4 py-3 rounded-lg"
            >
              {{ profileMsg }}
            </div>

            <button
              @click="saveProfile"
              :disabled="saving"
              class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition-colors"
            >
              {{ saving ? "Menyimpan..." : "Simpan Profil" }}
            </button>
          </div>
        </div>

        <!-- Ganti Password -->
        <div
          v-if="activeTab === 'password'"
          class="bg-white rounded-2xl border border-gray-200 p-6"
        >
          <h2 class="text-lg font-bold text-gray-800 mb-6">Ganti Password</h2>

          <div class="space-y-4 max-w-lg">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Password Saat Ini</label
              >
              <input
                v-model="passwordForm.current_password"
                type="password"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Password Baru</label
              >
              <input
                v-model="passwordForm.new_password"
                type="password"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Konfirmasi Password Baru</label
              >
              <input
                v-model="passwordForm.new_password_confirmation"
                type="password"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div
              v-if="passwordMsg"
              :class="
                passwordMsg.startsWith('✅')
                  ? 'bg-green-50 text-green-700'
                  : 'bg-red-50 text-red-600'
              "
              class="text-sm px-4 py-3 rounded-lg"
            >
              {{ passwordMsg }}
            </div>

            <button
              @click="savePassword"
              :disabled="saving"
              class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition-colors"
            >
              {{ saving ? "Menyimpan..." : "Ganti Password" }}
            </button>
          </div>
        </div>

        <!-- General Settings -->
        <div
          v-if="activeTab === 'general'"
          class="bg-white rounded-2xl border border-gray-200 p-6"
        >
          <h2 class="text-lg font-bold text-gray-800 mb-6">General Settings</h2>

          <div class="space-y-4 max-w-lg">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Aplikasi</label
              >
              <input
                v-model="generalSettings.app_name"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Deskripsi Aplikasi</label
              >
              <textarea
                v-model="generalSettings.app_description"
                rows="2"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              ></textarea>
            </div>

            <div
              v-if="settingsMsg"
              :class="
                settingsMsg.startsWith('✅')
                  ? 'bg-green-50 text-green-700'
                  : 'bg-red-50 text-red-600'
              "
              class="text-sm px-4 py-3 rounded-lg"
            >
              {{ settingsMsg }}
            </div>

            <button
              @click="saveSettings"
              :disabled="saving"
              class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-medium px-6 py-2.5 rounded-lg transition-colors"
            >
              {{ saving ? "Menyimpan..." : "Simpan Settings" }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
