<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useFinancialStore } from "@/stores/financial";
import { useEventStore } from "@/stores/event";

const financialStore = useFinancialStore();
const eventStore = useEventStore();

const selectedEventId = ref("");
const showForm = ref(false);
const editingTransaction = ref(null);
const showAiPanel = ref(false);

const form = ref({
  event_id: "",
  title: "",
  description: "",
  type: "expense",
  category: "lainnya_keluar",
  amount: 0,
  date: new Date().toISOString().split("T")[0],
  status: "planned",
});

const incomeCategories = [
  "tiket",
  "sponsor",
  "donasi",
  "merchandise",
  "lainnya_masuk",
];
const expenseCategories = [
  "venue",
  "konsumsi",
  "perlengkapan",
  "publikasi",
  "honorarium",
  "transportasi",
  "akomodasi",
  "lainnya_keluar",
];

const currentCategories = computed(() =>
  form.value.type === "income" ? incomeCategories : expenseCategories,
);

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  form.value.event_id = eventId;
  await financialStore.fetchTransactions(eventId);
  await financialStore.fetchSummary(eventId);
}

function openCreate(type = "expense") {
  editingTransaction.value = null;
  form.value = {
    event_id: selectedEventId.value,
    title: "",
    description: "",
    type,
    category: type === "income" ? "tiket" : "lainnya_keluar",
    amount: 0,
    date: new Date().toISOString().split("T")[0],
    status: "planned",
  };
  showForm.value = true;
}

function openEdit(transaction) {
  editingTransaction.value = transaction;
  form.value = {
    event_id: transaction.event_id,
    title: transaction.title,
    description: transaction.description ?? "",
    type: transaction.type,
    category: transaction.category,
    amount: transaction.amount,
    date: transaction.date,
    status: transaction.status,
  };
  showForm.value = true;
}

async function handleSubmit() {
  try {
    if (editingTransaction.value) {
      await financialStore.updateTransaction(
        editingTransaction.value.id,
        form.value,
      );
    } else {
      await financialStore.addTransaction(form.value);
    }
    await financialStore.fetchSummary(selectedEventId.value);
    showForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function handleDelete(id) {
  if (!confirm("Hapus transaksi ini?")) return;
  await financialStore.deleteTransaction(id);
  await financialStore.fetchSummary(selectedEventId.value);
}

async function handleAiAnalysis() {
  showAiPanel.value = true;
  await financialStore.getAiAnalysis(selectedEventId.value);
}

const renderedAi = computed(() => {
  if (!financialStore.aiAnalysis) return "";
  return marked(financialStore.aiAnalysis);
});

function formatRupiah(amount) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(amount);
}

const statusColors = {
  planned: "bg-yellow-100 text-yellow-700",
  completed: "bg-green-100 text-green-700",
  cancelled: "bg-red-100 text-red-700",
};
</script>

<template>
  <div class="p-8">
    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Financial Management</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola keuangan event secara lengkap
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
      <!-- Summary Cards -->
      <div
        class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6"
        v-if="financialStore.summary"
      >
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Pemasukan</p>
          <p class="text-xl font-bold text-green-600 mt-1">
            {{ formatRupiah(financialStore.summary.total_income) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Pengeluaran</p>
          <p class="text-xl font-bold text-red-500 mt-1">
            {{ formatRupiah(financialStore.summary.total_expense) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Saldo</p>
          <p
            class="text-xl font-bold mt-1"
            :class="
              financialStore.summary.balance >= 0
                ? 'text-indigo-600'
                : 'text-red-600'
            "
          >
            {{ formatRupiah(financialStore.summary.balance) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Rencana Pengeluaran</p>
          <p class="text-xl font-bold text-yellow-600 mt-1">
            {{ formatRupiah(financialStore.summary.planned_expense) }}
          </p>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex gap-3 mb-6 flex-wrap">
        <button
          @click="openCreate('income')"
          class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          + Tambah Pemasukan
        </button>
        <button
          @click="openCreate('expense')"
          class="bg-red-500 hover:bg-red-600 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          + Tambah Pengeluaran
        </button>
        <button
          @click="handleAiAnalysis"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
        >
          ✨ Analisis AI
        </button>
      </div>

      <!-- AI Analysis Panel -->
      <div
        v-if="showAiPanel"
        class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
      >
        <div class="flex items-center justify-between mb-4">
          <h3 class="font-medium text-gray-800">✨ Analisis Keuangan AI</h3>
          <button
            @click="showAiPanel = false"
            class="text-gray-400 hover:text-gray-600"
          >
            ✕
          </button>
        </div>
        <div
          v-if="financialStore.loadingAi"
          class="flex items-center gap-3 text-gray-400"
        >
          <div
            class="w-5 h-5 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
          ></div>
          AI sedang menganalisis keuangan...
        </div>
        <div
          v-else
          class="prose prose-sm max-w-none text-gray-700"
          v-html="renderedAi"
        ></div>
      </div>

      <!-- Tabel Transaksi -->
      <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="font-medium text-gray-800">Daftar Transaksi</h3>
        </div>

        <div
          v-if="financialStore.loading"
          class="text-center py-8 text-gray-400"
        >
          Memuat transaksi...
        </div>

        <div
          v-else-if="financialStore.transactions.length === 0"
          class="text-center py-8 text-gray-400"
        >
          Belum ada transaksi
        </div>

        <table v-else class="w-full text-sm">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Tanggal
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Keterangan
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Kategori
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Tipe
              </th>
              <th class="text-right px-6 py-3 text-gray-500 font-medium">
                Jumlah
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Status
              </th>
              <th class="text-left px-6 py-3 text-gray-500 font-medium">
                Aksi
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="t in financialStore.transactions"
              :key="t.id"
              class="hover:bg-gray-50 transition-colors"
            >
              <td class="px-6 py-4 text-gray-600 text-xs">{{ t.date }}</td>
              <td class="px-6 py-4">
                <p class="font-medium text-gray-800">{{ t.title }}</p>
                <p v-if="t.description" class="text-xs text-gray-400 mt-0.5">
                  {{ t.description }}
                </p>
              </td>
              <td class="px-6 py-4 text-gray-600 capitalize">
                {{ t.category }}
              </td>
              <td class="px-6 py-4">
                <span
                  :class="
                    t.type === 'income'
                      ? 'bg-green-100 text-green-700'
                      : 'bg-red-100 text-red-600'
                  "
                  class="px-2.5 py-1 rounded-full text-xs font-medium"
                >
                  {{ t.type === "income" ? "↑ Masuk" : "↓ Keluar" }}
                </span>
              </td>
              <td
                class="px-6 py-4 text-right font-medium"
                :class="t.type === 'income' ? 'text-green-600' : 'text-red-500'"
              >
                {{ t.type === "income" ? "+" : "-"
                }}{{ formatRupiah(t.amount) }}
              </td>
              <td class="px-6 py-4">
                <span
                  :class="statusColors[t.status]"
                  class="px-2.5 py-1 rounded-full text-xs font-medium capitalize"
                >
                  {{ t.status }}
                </span>
              </td>
              <td class="px-6 py-4">
                <div class="flex gap-2">
                  <button
                    @click="openEdit(t)"
                    class="text-indigo-600 hover:text-indigo-800 font-medium"
                  >
                    Edit
                  </button>
                  <button
                    @click="handleDelete(t.id)"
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
            {{
              editingTransaction
                ? "Edit Transaksi"
                : form.type === "income"
                  ? "+ Tambah Pemasukan"
                  : "+ Tambah Pengeluaran"
            }}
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
              >Keterangan</label
            >
            <input
              v-model="form.title"
              type="text"
              placeholder="Nama transaksi"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tipe</label
              >
              <select
                v-model="form.type"
                @change="
                  form.category =
                    form.type === 'income' ? 'tiket' : 'lainnya_keluar'
                "
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="income">Pemasukan</option>
                <option value="expense">Pengeluaran</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Kategori</label
              >
              <select
                v-model="form.category"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option
                  v-for="cat in currentCategories"
                  :key="cat"
                  :value="cat"
                >
                  {{ cat }}
                </option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Jumlah (Rp)</label
              >
              <input
                v-model="form.amount"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Tanggal</label
              >
              <input
                v-model="form.date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Status</label
            >
            <select
              v-model="form.status"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="planned">Direncanakan</option>
              <option value="completed">Terealisasi</option>
              <option value="cancelled">Dibatalkan</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Deskripsi</label
            >
            <textarea
              v-model="form.description"
              rows="2"
              placeholder="Keterangan tambahan..."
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
            {{ editingTransaction ? "Simpan Perubahan" : "Tambahkan" }}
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
