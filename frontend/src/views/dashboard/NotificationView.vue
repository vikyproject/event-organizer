<script setup>
import { ref, onMounted, computed } from "vue";
import { useNotificationStore } from "@/stores/notification";
import { useEventStore } from "@/stores/event";

const notifStore = useNotificationStore();
const eventStore = useEventStore();

const selectedEventId = ref("");
const showSendModal = ref(false);
const selectedRecipients = ref([]);
const recipientFilter = ref("all"); // all, participants, committees

const form = ref({
  type: "announcement",
  subject: "",
  message: "",
});

const typeLabels = {
  reminder_meeting: "📅 Reminder Rapat",
  deadline_task: "⏰ Deadline Tugas",
  payment_reminder: "💰 Reminder Pembayaran",
  announcement: "📢 Pengumuman",
  custom: "✉️ Custom",
};

const statusColors = {
  pending: "bg-yellow-100 text-yellow-700",
  sent: "bg-green-100 text-green-700",
  failed: "bg-red-100 text-red-600",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) {
    await notifStore.fetchLogs(eventId);
    await notifStore.fetchRecipients(eventId);
  }
}

const allRecipients = computed(() => {
  if (recipientFilter.value === "participants")
    return notifStore.recipients.participants;
  if (recipientFilter.value === "committees")
    return notifStore.recipients.committees;
  return [
    ...notifStore.recipients.participants,
    ...notifStore.recipients.committees,
  ];
});

function toggleRecipient(recipient) {
  const index = selectedRecipients.value.findIndex(
    (r) => r.email === recipient.email,
  );
  if (index !== -1) {
    selectedRecipients.value.splice(index, 1);
  } else {
    selectedRecipients.value.push(recipient);
  }
}

function isSelected(recipient) {
  return selectedRecipients.value.some((r) => r.email === recipient.email);
}

function selectAll() {
  selectedRecipients.value = [...allRecipients.value];
}

function clearSelection() {
  selectedRecipients.value = [];
}

async function handleSend() {
  if (selectedRecipients.value.length === 0) {
    alert("Pilih minimal 1 penerima!");
    return;
  }
  if (!form.value.subject || !form.value.message) {
    alert("Isi subject dan pesan!");
    return;
  }

  try {
    const res = await notifStore.sendNotification({
      event_id: parseInt(selectedEventId.value),
      type: form.value.type,
      recipients: selectedRecipients.value.map((r) => ({
        email: r.email,
        name: r.name,
      })),
      subject: form.value.subject,
      message: form.value.message,
    });

    alert("✅ " + res.message);
    showSendModal.value = false;
    selectedRecipients.value = [];
    form.value = { type: "announcement", subject: "", message: "" };
    await notifStore.fetchLogs(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal mengirim");
  }
}

async function handleResend(log) {
  try {
    await notifStore.resend(log.id);
    await notifStore.fetchLogs(selectedEventId.value);
    alert("✅ Berhasil dikirim ulang");
  } catch (e) {
    alert("Gagal mengirim ulang");
  }
}

function formatDate(date) {
  return new Date(date).toLocaleString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

// Template pesan cepat
const quickTemplates = {
  reminder_meeting: {
    subject: "Reminder: Rapat Persiapan Event",
    message:
      "Halo,\n\nMengingatkan untuk hadir di rapat persiapan event yang akan dilaksanakan sesuai jadwal.\n\nMohon konfirmasi kehadiran kamu.\n\nTerima kasih.",
  },
  deadline_task: {
    subject: "Reminder: Deadline Tugas Mendekat",
    message:
      "Halo,\n\nMengingatkan bahwa deadline pengerjaan tugas kamu akan segera tiba. Mohon segera diselesaikan dan dilaporkan ke koordinator divisi.\n\nTerima kasih atas kerja samanya.",
  },
  payment_reminder: {
    subject: "Reminder: Pembayaran Tertunda",
    message:
      "Halo,\n\nMengingatkan bahwa terdapat pembayaran yang masih perlu diselesaikan terkait event ini.\n\nMohon segera diproses agar tidak menghambat persiapan event.\n\nTerima kasih.",
  },
  announcement: {
    subject: "Pengumuman Penting",
    message:
      "Halo,\n\nBerikut adalah pengumuman penting terkait event:\n\n[Tulis pengumuman di sini]\n\nTerima kasih atas perhatiannya.",
  },
};

function applyTemplate() {
  const t = quickTemplates[form.value.type];
  if (t) {
    form.value.subject = t.subject;
    form.value.message = t.message;
  }
}
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Smart Notification</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kirim notifikasi email ke peserta dan panitia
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
      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Terkirim</p>
          <p class="text-3xl font-bold text-gray-800 mt-1">
            {{ notifStore.logs.length }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Sukses</p>
          <p class="text-3xl font-bold text-green-600 mt-1">
            {{ notifStore.logs.filter((l) => l.status === "sent").length }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Gagal</p>
          <p class="text-3xl font-bold text-red-500 mt-1">
            {{ notifStore.logs.filter((l) => l.status === "failed").length }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Penerima Tersedia</p>
          <p class="text-3xl font-bold text-indigo-600 mt-1">
            {{
              notifStore.recipients.participants.length +
              notifStore.recipients.committees.length
            }}
          </p>
        </div>
      </div>

      <div class="flex justify-end mb-4">
        <button
          @click="showSendModal = true"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          ✉️ Kirim Notifikasi
        </button>
      </div>

      <!-- History -->
      <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="font-medium text-gray-800">Riwayat Notifikasi</h3>
        </div>

        <div v-if="notifStore.loading" class="text-center py-8 text-gray-400">
          Memuat...
        </div>

        <div
          v-else-if="notifStore.logs.length === 0"
          class="text-center py-8 text-gray-400"
        >
          Belum ada notifikasi terkirim
        </div>

        <table v-else class="w-full text-sm">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Tipe
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Penerima
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Subject
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Status
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Waktu
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Aksi
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="log in notifStore.logs"
              :key="log.id"
              class="hover:bg-gray-50"
            >
              <td class="px-6 py-4 text-gray-600 text-xs">
                {{ typeLabels[log.type] ?? log.type }}
              </td>
              <td class="px-6 py-4">
                <p class="font-medium text-gray-800">
                  {{ log.recipient_name ?? "-" }}
                </p>
                <p class="text-xs text-gray-400">{{ log.recipient_email }}</p>
              </td>
              <td class="px-6 py-4 text-gray-600">{{ log.subject }}</td>
              <td class="px-6 py-4">
                <span
                  :class="statusColors[log.status]"
                  class="text-xs px-2.5 py-1 rounded-full font-medium capitalize"
                >
                  {{ log.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-gray-400 text-xs">
                {{ formatDate(log.created_at) }}
              </td>
              <td class="px-6 py-4">
                <button
                  v-if="log.status === 'failed'"
                  @click="handleResend(log)"
                  class="text-indigo-600 hover:text-indigo-800 text-xs font-medium"
                >
                  🔄 Kirim Ulang
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- Modal Send -->
    <div
      v-if="showSendModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            ✉️ Kirim Notifikasi Email
          </h2>
          <button
            @click="showSendModal = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>

        <div class="p-6 space-y-5">
          <!-- Tipe -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Tipe Notifikasi</label
            >
            <div class="flex gap-2">
              <select
                v-model="form.type"
                class="flex-1 border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option
                  v-for="(label, type) in typeLabels"
                  :key="type"
                  :value="type"
                >
                  {{ label }}
                </option>
              </select>
              <button
                @click="applyTemplate"
                class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-600 px-3 rounded-lg font-medium"
              >
                Pakai Template
              </button>
            </div>
          </div>

          <!-- Pilih Penerima -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <label class="text-sm font-medium text-gray-700">
                Pilih Penerima ({{ selectedRecipients.length }} dipilih)
              </label>
              <div class="flex gap-2">
                <button
                  @click="selectAll"
                  class="text-xs text-indigo-600 hover:underline"
                >
                  Pilih Semua
                </button>
                <button
                  @click="clearSelection"
                  class="text-xs text-gray-400 hover:underline"
                >
                  Reset
                </button>
              </div>
            </div>

            <div class="flex gap-2 mb-2">
              <button
                @click="recipientFilter = 'all'"
                :class="
                  recipientFilter === 'all'
                    ? 'bg-indigo-600 text-white'
                    : 'bg-gray-100 text-gray-600'
                "
                class="text-xs px-3 py-1.5 rounded-lg font-medium"
              >
                Semua
              </button>
              <button
                @click="recipientFilter = 'participants'"
                :class="
                  recipientFilter === 'participants'
                    ? 'bg-indigo-600 text-white'
                    : 'bg-gray-100 text-gray-600'
                "
                class="text-xs px-3 py-1.5 rounded-lg font-medium"
              >
                Peserta
              </button>
              <button
                @click="recipientFilter = 'committees'"
                :class="
                  recipientFilter === 'committees'
                    ? 'bg-indigo-600 text-white'
                    : 'bg-gray-100 text-gray-600'
                "
                class="text-xs px-3 py-1.5 rounded-lg font-medium"
              >
                Panitia
              </button>
            </div>

            <div
              class="border border-gray-200 rounded-lg max-h-48 overflow-y-auto"
            >
              <div
                v-if="allRecipients.length === 0"
                class="text-center py-6 text-gray-400 text-sm"
              >
                Tidak ada penerima tersedia
              </div>
              <label
                v-for="r in allRecipients"
                :key="r.email"
                class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer border-b border-gray-50 last:border-0"
              >
                <input
                  type="checkbox"
                  :checked="isSelected(r)"
                  @change="toggleRecipient(r)"
                  class="w-4 h-4 text-indigo-600 rounded"
                />
                <div class="flex-1">
                  <p class="text-sm text-gray-800">{{ r.name }}</p>
                  <p class="text-xs text-gray-400">{{ r.email }}</p>
                </div>
                <span
                  class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded"
                >
                  {{ r.type === "participant" ? "Peserta" : "Panitia" }}
                </span>
              </label>
            </div>
          </div>

          <!-- Subject -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Subject</label
            >
            <input
              v-model="form.subject"
              type="text"
              placeholder="Judul email"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <!-- Message -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Pesan</label
            >
            <textarea
              v-model="form.message"
              rows="6"
              placeholder="Tulis pesan notifikasi..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
        </div>

        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showSendModal = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleSend"
            :disabled="notifStore.sending"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-medium rounded-lg"
          >
            {{
              notifStore.sending
                ? "⏳ Mengirim..."
                : `✉️ Kirim ke ${selectedRecipients.length} Penerima`
            }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
