<script setup>
import { ref, onMounted, computed } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const currentDate = ref(new Date());
const eventsByDate = ref({});
const filterEventId = ref("");
const loading = ref(false);
const selectedDay = ref(null);
const dayEvents = ref([]);
const showAddModal = ref(false);

const form = ref({
  event_id: "",
  title: "",
  description: "",
  type: "session",
  date: "",
  time: "",
  location: "",
  pic: "",
  color: "#6366f1",
});

const monthNames = [
  "Januari",
  "Februari",
  "Maret",
  "April",
  "Mei",
  "Juni",
  "Juli",
  "Agustus",
  "September",
  "Oktober",
  "November",
  "Desember",
];
const dayNames = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];

const sourceFilters = ref({
  schedule: true,
  event: true,
  task: true,
  contract: true,
  logistics: true,
});

onMounted(async () => {
  await eventStore.fetchEvents();
  await fetchCalendar();
});

async function fetchCalendar() {
  loading.value = true;
  try {
    const res = await api.get("/schedule/calendar", {
      params: {
        month: currentDate.value.getMonth() + 1,
        year: currentDate.value.getFullYear(),
        event_id: filterEventId.value || undefined,
      },
    });
    eventsByDate.value = res.data.data.events_by_date;
  } finally {
    loading.value = false;
  }
}

function prevMonth() {
  currentDate.value = new Date(
    currentDate.value.getFullYear(),
    currentDate.value.getMonth() - 1,
    1,
  );
  fetchCalendar();
}

function nextMonth() {
  currentDate.value = new Date(
    currentDate.value.getFullYear(),
    currentDate.value.getMonth() + 1,
    1,
  );
  fetchCalendar();
}

function goToday() {
  currentDate.value = new Date();
  fetchCalendar();
}

const calendarDays = computed(() => {
  const year = currentDate.value.getFullYear();
  const month = currentDate.value.getMonth();
  const firstDay = new Date(year, month, 1);
  const lastDay = new Date(year, month + 1, 0);
  const startOffset = firstDay.getDay();
  const totalDays = lastDay.getDate();

  const days = [];
  for (let i = 0; i < startOffset; i++) days.push(null);
  for (let d = 1; d <= totalDays; d++) {
    days.push(new Date(year, month, d));
  }
  return days;
});

function dateKey(date) {
  if (!date) return "";
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function getDayEvents(date) {
  const key = dateKey(date);
  const events = eventsByDate.value[key] ?? [];
  return events.filter((e) => sourceFilters.value[e.source]);
}

function isToday(date) {
  if (!date) return false;
  const today = new Date();
  return date.toDateString() === today.toDateString();
}

async function openDay(date) {
  if (!date) return;
  selectedDay.value = date;
  const res = await api.get("/schedule/day-detail", {
    params: { date: dateKey(date), event_id: filterEventId.value || undefined },
  });
  dayEvents.value = res.data.data;
}

function openAddSchedule() {
  form.value = {
    event_id: filterEventId.value || "",
    title: "",
    description: "",
    type: "session",
    date: selectedDay.value ? dateKey(selectedDay.value) : "",
    time: "",
    location: "",
    pic: "",
    color: "#6366f1",
  };
  showAddModal.value = true;
}

async function handleAddSchedule() {
  if (!form.value.date) return alert("Pilih tanggal dulu!");

  try {
    const startAt = form.value.time
      ? `${form.value.date}T${form.value.time}`
      : `${form.value.date}T00:00`;

    await api.post("/schedule-items", {
      event_id: form.value.event_id,
      title: form.value.title,
      description: form.value.description,
      type: form.value.type,
      start_at: startAt,
      all_day: !form.value.time,
      location: form.value.location,
      pic: form.value.pic,
      color: form.value.color,
    });
    showAddModal.value = false;
    await fetchCalendar();
    if (selectedDay.value) await openDay(selectedDay.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal menambah jadwal");
  }
}

async function deleteScheduleItem(item) {
  if (item.source !== "schedule")
    return alert("Hanya item jadwal manual yang bisa dihapus dari sini");
  const id = item.id.replace("schedule-", "");
  if (!confirm("Hapus jadwal ini?")) return;
  await api.delete(`/schedule-items/${id}`);
  await fetchCalendar();
  await openDay(selectedDay.value);
}

const sourceLabels = {
  schedule: "📅 Jadwal",
  event: "🎪 Event",
  task: "📋 Tugas Panitia",
  contract: "💰 Kontrak Vendor",
  logistics: "📦 Logistik",
};
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">
        Multi-day Schedule & Kalender
      </h1>
      <p class="text-gray-500 text-sm mt-1">
        Lihat semua jadwal dan deadline lintas event dalam satu kalender
      </p>
    </div>

    <!-- Controls -->
    <div
      class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 flex items-center justify-between flex-wrap gap-3"
    >
      <div class="flex items-center gap-3">
        <button
          @click="prevMonth"
          class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600"
        >
          ‹
        </button>
        <h2 class="font-bold text-gray-800 w-44 text-center">
          {{ monthNames[currentDate.getMonth()] }}
          {{ currentDate.getFullYear() }}
        </h2>
        <button
          @click="nextMonth"
          class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600"
        >
          ›
        </button>
        <button
          @click="goToday"
          class="text-xs text-indigo-600 hover:underline ml-2"
        >
          Hari Ini
        </button>
      </div>

      <div class="flex items-center gap-3">
        <select
          v-model="filterEventId"
          @change="fetchCalendar"
          class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
          <option value="">Semua Event</option>
          <option v-for="e in eventStore.events" :key="e.id" :value="e.id">
            {{ e.name }}
          </option>
        </select>
        <button
          @click="openAddSchedule"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
        >
          + Tambah Jadwal
        </button>
      </div>
    </div>

    <!-- Source Filter Legend -->
    <div class="flex gap-3 mb-4 flex-wrap">
      <label
        v-for="(label, src) in sourceLabels"
        :key="src"
        class="flex items-center gap-1.5 text-xs cursor-pointer bg-white px-2.5 py-1.5 rounded-lg border border-gray-200"
      >
        <input type="checkbox" v-model="sourceFilters[src]" class="w-3 h-3" />
        {{ label }}
      </label>
    </div>

    <!-- Calendar Grid -->
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
      <div class="grid grid-cols-7 bg-gray-50 border-b border-gray-200">
        <div
          v-for="d in dayNames"
          :key="d"
          class="text-center text-xs font-semibold text-gray-500 py-3"
        >
          {{ d }}
        </div>
      </div>

      <div v-if="loading" class="text-center py-16 text-gray-400">
        Memuat kalender...
      </div>

      <div v-else class="grid grid-cols-7">
        <div
          v-for="(date, i) in calendarDays"
          :key="i"
          @click="openDay(date)"
          :class="[
            date ? 'cursor-pointer hover:bg-indigo-50' : 'bg-gray-25',
            isToday(date) ? 'bg-indigo-50' : '',
          ]"
          class="min-h-24 border-b border-r border-gray-100 p-1.5"
        >
          <div v-if="date" class="h-full flex flex-col">
            <span
              :class="
                isToday(date) ? 'bg-indigo-600 text-white' : 'text-gray-600'
              "
              class="text-xs w-5 h-5 rounded-full flex items-center justify-center font-medium mb-1"
            >
              {{ date.getDate() }}
            </span>
            <div class="space-y-0.5 overflow-hidden flex-1">
              <div
                v-for="(ev, idx) in getDayEvents(date).slice(0, 3)"
                :key="idx"
                class="text-[10px] px-1 py-0.5 rounded truncate text-white flex items-center gap-0.5"
                :class="
                  ev.source === 'schedule'
                    ? 'ring-1 ring-white ring-inset font-semibold'
                    : ''
                "
                :style="{ backgroundColor: ev.color }"
              >
                <span v-if="ev.source === 'schedule'">📌</span>
                {{ ev.icon }} {{ ev.title }}
              </div>
              <p
                v-if="getDayEvents(date).length > 3"
                class="text-[10px] text-gray-400 px-1"
              >
                +{{ getDayEvents(date).length - 3 }} lainnya
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Day Detail -->
    <div
      v-if="selectedDay"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
      @click.self="selectedDay = null"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-lg max-h-[80vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            {{
              selectedDay.toLocaleDateString("id-ID", {
                weekday: "long",
                day: "numeric",
                month: "long",
                year: "numeric",
              })
            }}
          </h2>
          <button
            @click="selectedDay = null"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6">
          <button
            @click="openAddSchedule"
            class="w-full bg-indigo-50 text-indigo-700 text-sm font-medium py-2.5 rounded-lg mb-4 hover:bg-indigo-100"
          >
            + Tambah Jadwal di Hari Ini
          </button>

          <div
            v-if="dayEvents.length === 0"
            class="text-center py-8 text-gray-400 text-sm"
          >
            Tidak ada aktivitas di hari ini
          </div>

          <div v-else class="space-y-3">
            <div
              v-for="ev in dayEvents"
              :key="ev.id"
              class="border-l-4 rounded-r-lg p-3 bg-gray-50"
              :style="{ borderColor: ev.color }"
            >
              <div class="flex items-start justify-between">
                <div>
                  <p class="text-sm font-medium text-gray-800">
                    {{ ev.icon }} {{ ev.title }}
                  </p>
                  <p v-if="ev.time" class="text-xs text-gray-500 mt-0.5">
                    🕐 {{ ev.time }}
                  </p>
                  <p v-if="ev.event_name" class="text-xs text-gray-400 mt-0.5">
                    📌 {{ ev.event_name }}
                  </p>
                  <p v-if="ev.meta?.location" class="text-xs text-gray-400">
                    📍 {{ ev.meta.location }}
                  </p>
                  <p v-if="ev.meta?.pic" class="text-xs text-gray-400">
                    👤 PIC: {{ ev.meta.pic }}
                  </p>
                  <p v-if="ev.meta?.assignee" class="text-xs text-gray-400">
                    👤 {{ ev.meta.assignee }}
                  </p>
                  <p v-if="ev.meta?.vendor" class="text-xs text-gray-400">
                    🏢 {{ ev.meta.vendor }}
                  </p>
                </div>
                <button
                  v-if="ev.source === 'schedule'"
                  @click="deleteScheduleItem(ev)"
                  class="text-red-400 hover:text-red-600 text-xs"
                >
                  🗑️
                </button>
                <span v-else class="text-xs text-gray-300 italic">{{
                  sourceLabels[ev.source]
                }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Add Schedule -->
    <div
      v-if="showAddModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-60 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex justify-between items-center"
        >
          <h2 class="text-lg font-bold text-gray-800">+ Tambah Jadwal</h2>
          <button @click="showAddModal = false" class="text-gray-400 text-xl">
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <select
            v-model="form.event_id"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          >
            <option value="">-- Pilih Event --</option>
            <option v-for="e in eventStore.events" :key="e.id" :value="e.id">
              {{ e.name }}
            </option>
          </select>
          <input
            v-model="form.title"
            type="text"
            placeholder="Judul jadwal"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <select
            v-model="form.type"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          >
            <option value="session">🎤 Sesi Acara</option>
            <option value="meeting">👥 Rapat</option>
            <option value="milestone">🎯 Milestone</option>
            <option value="custom">📌 Lainnya</option>
          </select>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="text-xs text-gray-500 mb-1 block">Tanggal</label>
              <input
                v-model="form.date"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
              />
            </div>
            <div>
              <label class="text-xs text-gray-500 mb-1 block"
                >Jam (opsional)</label
              >
              <input
                v-model="form.time"
                type="time"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
              />
            </div>
          </div>
          <input
            v-model="form.location"
            type="text"
            placeholder="Lokasi"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <input
            v-model="form.pic"
            type="text"
            placeholder="Penanggung Jawab"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <input
            v-model="form.color"
            type="color"
            class="w-full h-10 border border-gray-300 rounded-lg"
          />
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showAddModal = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleAddSchedule"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Tambahkan
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
