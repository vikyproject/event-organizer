<script setup>
import { ref, onMounted, computed } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const activeTab = ref("vendors"); // vendors | logistics
const vendors = ref([]);
const logisticsItems = ref([]);
const summary = ref(null);
const alerts = ref([]);
const loading = ref(false);

const showVendorForm = ref(false);
const editingVendor = ref(null);
const showContractForm = ref(false);
const activeVendorForContract = ref(null);
const showLogisticsForm = ref(false);
const editingLogistics = ref(null);

const vendorForm = ref({
  name: "",
  category: "catering",
  contact_person: "",
  phone: "",
  email: "",
  address: "",
  notes: "",
  status: "prospect",
});

const contractForm = ref({
  title: "",
  total_amount: 0,
  paid_amount: 0,
  due_date: "",
  service_date: "",
  terms: "",
});

const logisticsForm = ref({
  vendor_id: "",
  item_name: "",
  source: "rental",
  quantity: 1,
  rental_cost: 0,
  pickup_date: "",
  return_due_date: "",
  condition_out: "baik",
  notes: "",
});

const categoryLabels = {
  catering: "🍽️ Catering",
  sound_system: "🔊 Sound System",
  dekorasi: "🎨 Dekorasi",
  transportasi: "🚐 Transportasi",
  percetakan: "🖨️ Percetakan",
  fotografi: "📸 Fotografi",
  venue: "🏛️ Venue",
  keamanan: "🛡️ Keamanan",
  lainnya: "📦 Lainnya",
};

const vendorStatusColors = {
  prospect: "bg-gray-100 text-gray-600",
  negotiating: "bg-yellow-100 text-yellow-700",
  confirmed: "bg-green-100 text-green-700",
  completed: "bg-blue-100 text-blue-700",
  cancelled: "bg-red-100 text-red-600",
};

const paymentStatusColors = {
  unpaid: "bg-red-100 text-red-600",
  partial: "bg-yellow-100 text-yellow-700",
  paid: "bg-green-100 text-green-700",
};

const itemStatusColors = {
  planned: "bg-gray-100 text-gray-600",
  picked_up: "bg-blue-100 text-blue-700",
  in_use: "bg-indigo-100 text-indigo-700",
  returned: "bg-green-100 text-green-700",
  overdue: "bg-red-100 text-red-600",
};

const sourceLabels = {
  rental: "💰 Sewa",
  borrowed: "🤝 Pinjam",
  owned: "🏠 Milik Sendiri",
  purchased: "🛒 Beli",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) {
    await fetchAll(eventId);
  }
}

async function fetchAll(eventId) {
  loading.value = true;
  try {
    const [vRes, lRes, sRes, aRes] = await Promise.all([
      api.get("/vendors", { params: { event_id: eventId } }),
      api.get("/logistics", { params: { event_id: eventId } }),
      api.get("/vendors/summary", { params: { event_id: eventId } }),
      api.get("/logistics/alerts", { params: { event_id: eventId } }),
    ]);
    vendors.value = vRes.data.data;
    logisticsItems.value = lRes.data.data;
    summary.value = sRes.data.data;
    alerts.value = aRes.data.data;
  } finally {
    loading.value = false;
  }
}

// === VENDOR ===
function openVendorCreate() {
  editingVendor.value = null;
  vendorForm.value = {
    name: "",
    category: "catering",
    contact_person: "",
    phone: "",
    email: "",
    address: "",
    notes: "",
    status: "prospect",
  };
  showVendorForm.value = true;
}

function openVendorEdit(vendor) {
  editingVendor.value = vendor;
  vendorForm.value = { ...vendor };
  showVendorForm.value = true;
}

async function handleVendorSubmit() {
  try {
    if (editingVendor.value) {
      const res = await api.put(
        `/vendors/${editingVendor.value.id}`,
        vendorForm.value,
      );
      const idx = vendors.value.findIndex(
        (v) => v.id === editingVendor.value.id,
      );
      if (idx !== -1)
        vendors.value[idx] = { ...vendors.value[idx], ...res.data.data };
    } else {
      const res = await api.post("/vendors", {
        ...vendorForm.value,
        event_id: selectedEventId.value,
      });
      vendors.value.unshift({
        ...res.data.data,
        contracts: [],
        logistics_items_count: 0,
      });
    }
    showVendorForm.value = false;
    await fetchAll(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function deleteVendor(vendor) {
  if (!confirm(`Hapus vendor "${vendor.name}"?`)) return;
  await api.delete(`/vendors/${vendor.id}`);
  vendors.value = vendors.value.filter((v) => v.id !== vendor.id);
}

// === CONTRACT ===
function openContractForm(vendor) {
  activeVendorForContract.value = vendor;
  contractForm.value = {
    title: "",
    total_amount: 0,
    paid_amount: 0,
    due_date: "",
    service_date: "",
    terms: "",
  };
  showContractForm.value = true;
}

async function handleContractSubmit() {
  try {
    await api.post(
      `/vendors/${activeVendorForContract.value.id}/contracts`,
      contractForm.value,
    );
    showContractForm.value = false;
    await fetchAll(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal menambah kontrak");
  }
}

async function updateContractPaid(contract, amount) {
  try {
    await api.put(`/vendor-contracts/${contract.id}`, { paid_amount: amount });
    await fetchAll(selectedEventId.value);
  } catch (e) {
    alert("Gagal update pembayaran");
  }
}

// === LOGISTICS ===
function openLogisticsCreate() {
  editingLogistics.value = null;
  logisticsForm.value = {
    vendor_id: "",
    item_name: "",
    source: "rental",
    quantity: 1,
    rental_cost: 0,
    pickup_date: "",
    return_due_date: "",
    condition_out: "baik",
    notes: "",
  };
  showLogisticsForm.value = true;
}

function openLogisticsEdit(item) {
  editingLogistics.value = item;
  logisticsForm.value = { ...item };
  showLogisticsForm.value = true;
}

async function handleLogisticsSubmit() {
  try {
    if (editingLogistics.value) {
      const res = await api.put(
        `/logistics/${editingLogistics.value.id}`,
        logisticsForm.value,
      );
      const idx = logisticsItems.value.findIndex(
        (i) => i.id === editingLogistics.value.id,
      );
      if (idx !== -1) logisticsItems.value[idx] = res.data.data;
    } else {
      const res = await api.post("/logistics", {
        ...logisticsForm.value,
        event_id: selectedEventId.value,
      });
      logisticsItems.value.unshift(res.data.data);
    }
    showLogisticsForm.value = false;
  } catch (e) {
    alert(e.response?.data?.message ?? "Terjadi kesalahan");
  }
}

async function updateLogisticsStatus(item, status) {
  try {
    const res = await api.put(`/logistics/${item.id}`, { status });
    const idx = logisticsItems.value.findIndex((i) => i.id === item.id);
    if (idx !== -1) logisticsItems.value[idx] = res.data.data;
  } catch (e) {
    alert("Gagal update status");
  }
}

async function deleteLogistics(item) {
  if (!confirm(`Hapus item "${item.item_name}"?`)) return;
  await api.delete(`/logistics/${item.id}`);
  logisticsItems.value = logisticsItems.value.filter((i) => i.id !== item.id);
}

function formatRupiah(amount) {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(amount ?? 0);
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
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">
        Vendor & Logistics Tracker
      </h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola vendor, kontrak, dan inventaris barang event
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
        <option v-for="e in eventStore.events" :key="e.id" :value="e.id">
          {{ e.name }}
        </option>
      </select>
    </div>

    <template v-if="selectedEventId">
      <!-- Alerts -->
      <div
        v-if="alerts.length > 0"
        class="bg-red-50 border border-red-200 rounded-2xl p-4 mb-6"
      >
        <p class="text-sm font-semibold text-red-700 mb-2">
          ⚠️ Perlu Perhatian ({{ alerts.length }})
        </p>
        <div class="space-y-1">
          <p v-for="item in alerts" :key="item.id" class="text-xs text-red-600">
            {{ item.item_name }} —
            {{
              item.days_left < 0
                ? `Terlambat ${Math.abs(item.days_left)} hari`
                : `${item.days_left} hari lagi`
            }}
            (deadline: {{ formatDate(item.return_due_date) }})
          </p>
        </div>
      </div>

      <!-- Summary -->
      <div v-if="summary" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Vendor</p>
          <p class="text-3xl font-bold text-gray-800 mt-1">
            {{ summary.total_vendors }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Nilai Kontrak</p>
          <p class="text-xl font-bold text-indigo-600 mt-1">
            {{ formatRupiah(summary.total_contract_value) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Belum Dibayar</p>
          <p class="text-xl font-bold text-red-500 mt-1">
            {{ formatRupiah(summary.total_outstanding) }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Telat Bayar</p>
          <p class="text-3xl font-bold text-orange-600 mt-1">
            {{ summary.overdue_payments }}
          </p>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex gap-2 mb-4">
        <button
          @click="activeTab = 'vendors'"
          :class="
            activeTab === 'vendors'
              ? 'bg-indigo-600 text-white'
              : 'bg-white text-gray-600 border border-gray-200'
          "
          class="px-4 py-2 rounded-lg text-sm font-medium"
        >
          🏢 Vendor
        </button>
        <button
          @click="activeTab = 'logistics'"
          :class="
            activeTab === 'logistics'
              ? 'bg-indigo-600 text-white'
              : 'bg-white text-gray-600 border border-gray-200'
          "
          class="px-4 py-2 rounded-lg text-sm font-medium"
        >
          📦 Inventaris
        </button>
      </div>

      <!-- ===== TAB VENDOR ===== -->
      <template v-if="activeTab === 'vendors'">
        <div class="flex justify-end mb-4">
          <button
            @click="openVendorCreate"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            + Tambah Vendor
          </button>
        </div>

        <div
          v-if="vendors.length === 0"
          class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
        >
          <p class="text-4xl mb-3">🏢</p>
          <p class="text-gray-400">Belum ada vendor</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="v in vendors"
            :key="v.id"
            class="bg-white rounded-2xl border border-gray-200 p-5"
          >
            <div class="flex items-start justify-between mb-3">
              <div>
                <h3 class="font-bold text-gray-800">{{ v.name }}</h3>
                <p class="text-xs text-gray-400">
                  {{ categoryLabels[v.category] }}
                </p>
              </div>
              <span
                :class="vendorStatusColors[v.status]"
                class="text-xs px-2.5 py-1 rounded-full font-medium capitalize"
                >{{ v.status }}</span
              >
            </div>

            <div class="space-y-1 text-xs text-gray-500 mb-3">
              <p v-if="v.contact_person">👤 {{ v.contact_person }}</p>
              <p v-if="v.phone">📱 {{ v.phone }}</p>
            </div>

            <!-- Contracts -->
            <div
              v-if="v.contracts?.length > 0"
              class="space-y-2 mb-3 border-t border-gray-100 pt-3"
            >
              <div
                v-for="c in v.contracts"
                :key="c.id"
                class="bg-gray-50 rounded-lg p-3"
              >
                <div class="flex justify-between items-start mb-1">
                  <p class="text-xs font-medium text-gray-700">{{ c.title }}</p>
                  <span
                    :class="paymentStatusColors[c.payment_status]"
                    class="text-xs px-2 py-0.5 rounded-full font-medium"
                    >{{ c.payment_status }}</span
                  >
                </div>
                <p class="text-xs text-gray-500">
                  {{ formatRupiah(c.paid_amount) }} /
                  {{ formatRupiah(c.total_amount) }}
                </p>
                <p v-if="c.due_date" class="text-xs text-gray-400 mt-0.5">
                  Jatuh tempo: {{ formatDate(c.due_date) }}
                </p>
                <input
                  type="number"
                  :value="c.paid_amount"
                  @change="updateContractPaid(c, $event.target.value)"
                  placeholder="Update jumlah dibayar"
                  class="w-full text-xs border border-gray-200 rounded px-2 py-1 mt-2"
                />
              </div>
            </div>

            <div class="flex gap-2">
              <button
                @click="openContractForm(v)"
                class="flex-1 bg-purple-50 text-purple-700 text-xs font-medium py-1.5 rounded-lg hover:bg-purple-100"
              >
                + Kontrak
              </button>
              <button
                @click="openVendorEdit(v)"
                class="flex-1 bg-indigo-50 text-indigo-700 text-xs font-medium py-1.5 rounded-lg hover:bg-indigo-100"
              >
                Edit
              </button>
              <button
                @click="deleteVendor(v)"
                class="px-3 text-red-500 text-xs hover:bg-red-50 rounded-lg"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      </template>

      <!-- ===== TAB LOGISTICS ===== -->
      <template v-if="activeTab === 'logistics'">
        <div class="flex justify-end mb-4">
          <button
            @click="openLogisticsCreate"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            + Tambah Item
          </button>
        </div>

        <div
          class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
        >
          <div
            v-if="logisticsItems.length === 0"
            class="text-center py-12 text-gray-400"
          >
            Belum ada item logistik
          </div>
          <table v-else class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Item
                </th>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Sumber
                </th>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Vendor
                </th>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Ambil
                </th>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Kembali Sebelum
                </th>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Status
                </th>
                <th class="text-left px-4 py-3 text-gray-500 font-medium">
                  Aksi
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="item in logisticsItems"
                :key="item.id"
                class="hover:bg-gray-50"
              >
                <td class="px-4 py-3 font-medium text-gray-800">
                  {{ item.item_name }}
                  <span class="text-gray-400">x{{ item.quantity }}</span>
                </td>
                <td class="px-4 py-3 text-gray-600">
                  {{ sourceLabels[item.source] }}
                </td>
                <td class="px-4 py-3 text-gray-500 text-xs">
                  {{ item.vendor?.name ?? "-" }}
                </td>
                <td class="px-4 py-3 text-gray-500 text-xs">
                  {{ formatDate(item.pickup_date) }}
                </td>
                <td class="px-4 py-3 text-gray-500 text-xs">
                  {{ formatDate(item.return_due_date) }}
                </td>
                <td class="px-4 py-3">
                  <select
                    :value="item.status"
                    @change="updateLogisticsStatus(item, $event.target.value)"
                    :class="itemStatusColors[item.status]"
                    class="text-xs px-2 py-1 rounded-full font-medium border-0"
                  >
                    <option value="planned">Direncanakan</option>
                    <option value="picked_up">Diambil</option>
                    <option value="in_use">Digunakan</option>
                    <option value="returned">Dikembalikan</option>
                  </select>
                </td>
                <td class="px-4 py-3">
                  <div class="flex gap-2">
                    <button
                      @click="openLogisticsEdit(item)"
                      class="text-indigo-600 text-xs"
                    >
                      Edit
                    </button>
                    <button
                      @click="deleteLogistics(item)"
                      class="text-red-500 text-xs"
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
    </template>

    <!-- Modal Vendor -->
    <div
      v-if="showVendorForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-lg">
        <div
          class="p-6 border-b border-gray-200 flex justify-between items-center"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{ editingVendor ? "Edit Vendor" : "Tambah Vendor" }}
          </h2>
          <button @click="showVendorForm = false" class="text-gray-400 text-xl">
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <input
            v-model="vendorForm.name"
            type="text"
            placeholder="Nama Vendor"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <div class="grid grid-cols-2 gap-4">
            <select
              v-model="vendorForm.category"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            >
              <option
                v-for="(label, cat) in categoryLabels"
                :key="cat"
                :value="cat"
              >
                {{ label }}
              </option>
            </select>
            <select
              v-model="vendorForm.status"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            >
              <option value="prospect">Prospect</option>
              <option value="negotiating">Negosiasi</option>
              <option value="confirmed">Confirmed</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <input
              v-model="vendorForm.contact_person"
              type="text"
              placeholder="Contact Person"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
            <input
              v-model="vendorForm.phone"
              type="text"
              placeholder="No. HP"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
          </div>
          <input
            v-model="vendorForm.email"
            type="email"
            placeholder="Email"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <textarea
            v-model="vendorForm.notes"
            rows="2"
            placeholder="Catatan"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          ></textarea>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showVendorForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleVendorSubmit"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Simpan
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Contract -->
    <div
      v-if="showContractForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-lg">
        <div
          class="p-6 border-b border-gray-200 flex justify-between items-center"
        >
          <h2 class="text-lg font-bold text-gray-800">
            Kontrak untuk {{ activeVendorForContract?.name }}
          </h2>
          <button
            @click="showContractForm = false"
            class="text-gray-400 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <input
            v-model="contractForm.title"
            type="text"
            placeholder="Judul Kontrak"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <div class="grid grid-cols-2 gap-4">
            <input
              v-model="contractForm.total_amount"
              type="number"
              placeholder="Total Nilai"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
            <input
              v-model="contractForm.paid_amount"
              type="number"
              placeholder="Sudah Dibayar"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="text-xs text-gray-500"
                >Jatuh Tempo Pembayaran</label
              >
              <input
                v-model="contractForm.due_date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
              />
            </div>
            <div>
              <label class="text-xs text-gray-500">Tanggal Layanan</label>
              <input
                v-model="contractForm.service_date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
              />
            </div>
          </div>
          <textarea
            v-model="contractForm.terms"
            rows="2"
            placeholder="Syarat & Ketentuan"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          ></textarea>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showContractForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleContractSubmit"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Simpan Kontrak
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Logistics -->
    <div
      v-if="showLogisticsForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-lg">
        <div
          class="p-6 border-b border-gray-200 flex justify-between items-center"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{ editingLogistics ? "Edit Item" : "Tambah Item Logistik" }}
          </h2>
          <button
            @click="showLogisticsForm = false"
            class="text-gray-400 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <input
            v-model="logisticsForm.item_name"
            type="text"
            placeholder="Nama Barang"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <div class="grid grid-cols-2 gap-4">
            <select
              v-model="logisticsForm.source"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            >
              <option
                v-for="(label, src) in sourceLabels"
                :key="src"
                :value="src"
              >
                {{ label }}
              </option>
            </select>
            <input
              v-model="logisticsForm.quantity"
              type="number"
              min="1"
              placeholder="Jumlah"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            />
          </div>
          <select
            v-model="logisticsForm.vendor_id"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          >
            <option value="">-- Tanpa Vendor --</option>
            <option v-for="v in vendors" :key="v.id" :value="v.id">
              {{ v.name }}
            </option>
          </select>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="text-xs text-gray-500">Tanggal Ambil</label>
              <input
                v-model="logisticsForm.pickup_date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
              />
            </div>
            <div>
              <label class="text-xs text-gray-500">Kembali Sebelum</label>
              <input
                v-model="logisticsForm.return_due_date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
              />
            </div>
          </div>
          <textarea
            v-model="logisticsForm.notes"
            rows="2"
            placeholder="Catatan"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          ></textarea>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showLogisticsForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleLogisticsSubmit"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Simpan
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
