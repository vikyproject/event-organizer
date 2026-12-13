<script setup>
import { ref, onMounted, computed } from "vue";
import { useParticipantStore } from "@/stores/participant";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const participantStore = useParticipantStore();
const eventStore = useEventStore();

const selectedEventId = ref("");
const showRegisterForm = ref(false);
const showScanner = ref(false);
const manualQr = ref("");
const scanResult = ref(null);
const qrImage = ref(null);

const showImportModal = ref(false);
const importFile = ref(null);
const importLoading = ref(false);
const importResult = ref(null);

const form = ref({
  event_id: "",
  name: "",
  email: "",
  phone: "",
  institution: "",
});

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  form.value.event_id = eventId;
  await participantStore.fetchParticipants(eventId);
  await participantStore.fetchStats(eventId);
}

async function handleRegister() {
  try {
    const res = await participantStore.registerParticipant(form.value);
    qrImage.value = res.qr_image;
    showRegisterForm.value = false;
    await participantStore.fetchStats(selectedEventId.value);
    alert("Peserta berhasil didaftarkan!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Pendaftaran gagal");
  }
}

async function handleCheckIn() {
  if (!manualQr.value.trim()) return;
  try {
    const res = await participantStore.checkIn(manualQr.value.trim());
    scanResult.value = res;
    manualQr.value = "";
    await participantStore.fetchParticipants(selectedEventId.value);
    await participantStore.fetchStats(selectedEventId.value);
  } catch (e) {
    scanResult.value = {
      success: false,
      message: e.response?.data?.message ?? "QR tidak valid",
    };
  }
}

// Import peserta
function handleFileChange(e) {
  importFile.value = e.target.files[0];
}

async function handleImport() {
  if (!importFile.value) return alert("Pilih file dulu!");

  importLoading.value = true;
  importResult.value = null;

  const formData = new FormData();
  formData.append("file", importFile.value);
  formData.append("event_id", selectedEventId.value);

  try {
    const res = await api.post("/participants/import", formData, {
      headers: { "Content-Type": "multipart/form-data" },
    });
    importResult.value = res.data;
    await participantStore.fetchParticipants(selectedEventId.value);
    await participantStore.fetchStats(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Import gagal");
  } finally {
    importLoading.value = false;
  }
}

async function downloadTemplate() {
  const res = await api.get("/participants/template", { responseType: "blob" });
  const url = window.URL.createObjectURL(new Blob([res.data]));
  const a = document.createElement("a");
  a.href = url;
  a.download = "template_peserta.csv";
  a.click();
  window.URL.revokeObjectURL(url);
}

const statusColors = {
  registered: "bg-blue-100 text-blue-600",
  confirmed: "bg-yellow-100 text-yellow-600",
  attended: "bg-green-100 text-green-600",
  cancelled: "bg-red-100 text-red-600",
};

const attendancePercent = computed(() => {
  return participantStore.stats?.percentage ?? 0;
});
</script>

<template>
  <div class="p-8">
    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">QR Attendance</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola pendaftaran dan kehadiran peserta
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
      <!-- Stats Cards -->
      <div
        class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6"
        v-if="participantStore.stats"
      >
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Peserta</p>
          <p class="text-3xl font-bold text-gray-800 mt-1">
            {{ participantStore.stats.total }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Hadir</p>
          <p class="text-3xl font-bold text-green-600 mt-1">
            {{ participantStore.stats.attended }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Belum Hadir</p>
          <p class="text-3xl font-bold text-blue-600 mt-1">
            {{ participantStore.stats.registered }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Persentase</p>
          <p class="text-3xl font-bold text-indigo-600 mt-1">
            {{ attendancePercent }}%
          </p>
          <!-- Progress bar -->
          <div class="w-full bg-gray-100 rounded-full h-1.5 mt-2">
            <div
              class="bg-indigo-600 h-1.5 rounded-full transition-all"
              :style="{ width: attendancePercent + '%' }"
            ></div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex gap-3 mb-6 flex-wrap">
        <button
          @click="showRegisterForm = true"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          + Daftarkan Peserta
        </button>
        <button
          @click="showImportModal = true"
          class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          📥 Import Excel
        </button>
        <button
          @click="downloadTemplate"
          class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          📄 Download Template
        </button>
        <button
          @click="showScanner = !showScanner"
          :class="
            showScanner
              ? 'bg-green-600 hover:bg-green-700'
              : 'bg-gray-800 hover:bg-gray-900'
          "
          class="text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          📷 {{ showScanner ? "Tutup Scanner" : "Buka Scanner" }}
        </button>
      </div>
      <!-- Modal Register — tambahkan di sini -->
      <div
        v-if="showRegisterForm"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
      >
        <div class="bg-white rounded-2xl w-full max-w-md">
          <div
            class="p-6 border-b border-gray-200 flex items-center justify-between"
          >
            <h2 class="text-lg font-bold text-gray-800">Daftarkan Peserta</h2>
            <button
              @click="showRegisterForm = false"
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
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Institusi</label
              >
              <input
                v-model="form.institution"
                type="text"
                placeholder="Universitas ABC"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>

          <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
            <button
              @click="showRegisterForm = false"
              class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50"
            >
              Batal
            </button>
            <button
              @click="handleRegister"
              class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
            >
              Daftarkan
            </button>
          </div>
        </div>
      </div>

      <!-- Scanner Panel -->
      <div
        v-if="showScanner"
        class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
      >
        <h3 class="font-medium text-gray-800 mb-4">Scan QR Code</h3>

        <!-- Manual input QR -->
        <div class="flex gap-3">
          <input
            v-model="manualQr"
            type="text"
            placeholder="Masukkan kode QR manual (EVT-XXXXXXXXXX)"
            class="flex-1 border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @keyup.enter="handleCheckIn"
          />
          <button
            @click="handleCheckIn"
            class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            Check In
          </button>
        </div>

        <!-- Scan Result -->
        <div
          v-if="scanResult"
          class="mt-4 p-4 rounded-lg"
          :class="
            scanResult.success
              ? 'bg-green-50 border border-green-200'
              : 'bg-red-50 border border-red-200'
          "
        >
          <p
            class="font-medium"
            :class="scanResult.success ? 'text-green-700' : 'text-red-700'"
          >
            {{ scanResult.success ? "✅" : "❌" }} {{ scanResult.message }}
          </p>
          <p v-if="scanResult.data" class="text-sm text-gray-600 mt-1">
            {{ scanResult.data.name }} — {{ scanResult.data.email }}
          </p>
        </div>
      </div>

      <!-- QR Image setelah register -->
      <div
        v-if="qrImage"
        class="bg-white rounded-2xl border border-gray-200 p-6 mb-6 text-center"
      >
        <h3 class="font-medium text-gray-800 mb-3">QR Code Peserta</h3>
        <img :src="qrImage" alt="QR Code" class="mx-auto w-48 h-48" />
        <p class="text-sm text-gray-500 mt-2">
          Screenshot atau download QR ini untuk peserta
        </p>
        <button
          @click="qrImage = null"
          class="mt-3 text-sm text-gray-400 hover:text-gray-600"
        >
          Tutup
        </button>
      </div>

      <!-- Tabel Peserta -->
      <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="font-medium text-gray-800">Daftar Peserta</h3>
        </div>

        <div
          v-if="participantStore.loading"
          class="text-center py-8 text-gray-400"
        >
          Memuat peserta...
        </div>

        <div
          v-else-if="participantStore.participants.length === 0"
          class="text-center py-8 text-gray-400"
        >
          Belum ada peserta terdaftar
        </div>

        <table v-else class="w-full text-sm">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Nama
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Email
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Institusi
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                QR Code
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Status
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Check-in
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Aksi
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="p in participantStore.participants"
              :key="p.id"
              class="hover:bg-gray-50 transition-colors"
            >
              <td class="px-6 py-4 font-medium text-gray-800">{{ p.name }}</td>
              <td class="px-6 py-4 text-gray-600">{{ p.email }}</td>
              <td class="px-6 py-4 text-gray-600">
                {{ p.institution ?? "-" }}
              </td>
              <td class="px-6 py-4">
                <code class="text-xs bg-gray-100 px-2 py-1 rounded">{{
                  p.qr_code
                }}</code>
              </td>
              <td class="px-6 py-4">
                <span
                  :class="statusColors[p.status]"
                  class="px-2.5 py-1 rounded-full text-xs font-medium capitalize"
                >
                  {{ p.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-gray-500 text-xs">
                {{
                  p.checked_in_at
                    ? new Date(p.checked_in_at).toLocaleString("id-ID")
                    : "-"
                }}
              </td>
              <td class="px-6 py-4">
                <button
                  @click="participantStore.deleteParticipant(p.id)"
                  class="text-red-500 hover:text-red-700 font-medium text-sm"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <!-- Modal Import -->
      <div
        v-if="showImportModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
      >
        <div class="bg-white rounded-2xl w-full max-w-md">
          <div
            class="p-6 border-b border-gray-200 flex items-center justify-between"
          >
            <h2 class="text-lg font-bold text-gray-800">
              Import Peserta dari Excel
            </h2>
            <button
              @click="
                showImportModal = false;
                importResult = null;
              "
              class="text-gray-400 hover:text-gray-600 text-xl"
            >
              ✕
            </button>
          </div>

          <div class="p-6 space-y-4">
            <!-- Info format -->
            <div
              class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-sm text-blue-700"
            >
              <p class="font-medium mb-1">Format kolom yang dibutuhkan:</p>
              <ul class="list-disc list-inside space-y-0.5">
                <li><strong>nama</strong> — wajib</li>
                <li><strong>email</strong> — wajib</li>
                <li><strong>no_hp</strong> — opsional</li>
                <li><strong>institusi</strong> — opsional</li>
              </ul>
              <button
                @click="downloadTemplate"
                class="mt-2 text-blue-600 hover:text-blue-800 font-medium underline text-xs"
              >
                Download template CSV
              </button>
            </div>

            <!-- File input -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Pilih File</label
              >
              <input
                type="file"
                accept=".xlsx,.xls,.csv"
                @change="handleFileChange"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
              <p class="text-xs text-gray-400 mt-1">
                Format: .xlsx, .xls, atau .csv — max 2MB
              </p>
            </div>

            <!-- Hasil import -->
            <div
              v-if="importResult"
              class="bg-green-50 border border-green-200 rounded-lg p-4 text-sm"
            >
              <p class="font-medium text-green-700 mb-1">✅ Import selesai!</p>
              <p class="text-green-600">
                Berhasil diimport:
                <strong>{{ importResult.imported }}</strong> peserta
              </p>
              <p v-if="importResult.skipped > 0" class="text-yellow-600 mt-1">
                Dilewati (duplikat):
                <strong>{{ importResult.skipped }}</strong> peserta
              </p>
            </div>
          </div>

          <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
            <button
              @click="
                showImportModal = false;
                importResult = null;
              "
              class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
            >
              Tutup
            </button>
            <button
              @click="handleImport"
              :disabled="importLoading"
              class="px-4 py-2.5 text-sm bg-green-600 hover:bg-green-700 disabled:bg-green-400 text-white font-medium rounded-lg"
            >
              {{ importLoading ? "Mengimport..." : "Import Sekarang" }}
            </button>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
