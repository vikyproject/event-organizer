<script setup>
import { ref, onMounted, computed } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const leaderboard = ref([]);
const loading = ref(false);
const selectedCommittee = ref(null);
const tasks = ref([]);
const showTaskForm = ref(false);
const showScoreForm = ref(false);

const taskForm = ref({
  title: "",
  description: "",
  deadline: "",
});

const scoreForm = ref({
  notes: "",
});

const badgeColors = {
  Gold: "bg-yellow-100 text-yellow-700 border-yellow-200",
  Silver: "bg-gray-100 text-gray-600 border-gray-200",
  Bronze: "bg-orange-100 text-orange-700 border-orange-200",
  Standard: "bg-blue-50 text-blue-600 border-blue-100",
  "Belum dinilai": "bg-gray-50 text-gray-400 border-gray-100",
};

const badgeEmoji = {
  Gold: "🥇",
  Silver: "🥈",
  Bronze: "🥉",
  Standard: "⭐",
  "Belum dinilai": "❓",
};

const statusColors = {
  pending: "bg-gray-100 text-gray-600",
  in_progress: "bg-blue-100 text-blue-700",
  completed: "bg-green-100 text-green-700",
  late: "bg-red-100 text-red-600",
};

const taskMode = ref("template"); // template | manual
const taskTemplates = ref([]);
const selectedTemplateId = ref("");
const templateSearch = ref("");

onMounted(async () => {
  await eventStore.fetchEvents();
  const res = await api.get("/task-templates");
  taskTemplates.value = res.data.data.filter((t) => t.is_active);
});

const filteredTemplates = computed(() => {
  if (!templateSearch.value) return taskTemplates.value;
  return taskTemplates.value.filter((t) =>
    t.title.toLowerCase().includes(templateSearch.value.toLowerCase()),
  );
});

async function handleAddTaskFromTemplate() {
  if (!selectedTemplateId.value) return alert("Pilih template tugas dulu!");
  try {
    const res = await api.post("/performance/tasks/from-template", {
      committee_id: selectedCommittee.value.id,
      task_template_id: selectedTemplateId.value,
      deadline: taskForm.value.deadline,
    });
    tasks.value.push(res.data.data);
    showTaskForm.value = false;
    selectedTemplateId.value = "";
    taskForm.value.deadline = "";
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal menambah tugas");
  }
}

async function selectEvent(eventId) {
  console.log("Selected Event:", eventId);

  selectedEventId.value = eventId;

  if (eventId) {
    await fetchLeaderboard(eventId);
  }
}

async function fetchLeaderboard(eventId) {
  loading.value = true;

  try {
    console.log("EVENT ID:", eventId);

    const res = await api.get("/performance/leaderboard", {
      params: { event_id: eventId },
    });

    console.log("RESPONSE:", res.data);
    console.log("DATA:", res.data.data);
    console.log("LENGTH:", res.data.data?.length);

    leaderboard.value = res.data.data;
  } catch (err) {
    console.error(err.response?.data);
  } finally {
    loading.value = false;
  }
}

async function openDetail(committee) {
  const res = await api.get(`/performance/committee/${committee.id}`);
  selectedCommittee.value = res.data.data;
  tasks.value = res.data.data.committee_tasks;
  scoreForm.value.notes = res.data.data.performance_score?.notes ?? "";
}

function closeDetail() {
  selectedCommittee.value = null;
  tasks.value = [];
}

async function handleAddTask() {
  console.log("Task form data:", JSON.stringify(taskForm.value)); // ← tambahkan
  console.log("Committee ID:", selectedCommittee.value.id);
  try {
    const res = await api.post("/performance/tasks", {
      committee_id: selectedCommittee.value.id,
      ...taskForm.value,
    });
    tasks.value.push(res.data.data);
    showTaskForm.value = false;
    taskForm.value = { title: "", description: "", deadline: "" };
  } catch (e) {
    console.log("Error response:", e.response?.data); // ← tambahkan
    alert(e.response?.data?.message ?? "Gagal membuat tugas");
  }
}

async function updateTaskStatus(task, status) {
  try {
    const res = await api.put(`/performance/tasks/${task.id}`, { status });
    const index = tasks.value.findIndex((t) => t.id === task.id);
    if (index !== -1) tasks.value[index] = res.data.data;
  } catch (e) {
    alert("Gagal update status");
  }
}

async function rateTask(task, rating) {
  try {
    const res = await api.put(`/performance/tasks/${task.id}`, { rating });
    const index = tasks.value.findIndex((t) => t.id === task.id);
    if (index !== -1) tasks.value[index] = res.data.data;
  } catch (e) {
    alert("Gagal memberi rating");
  }
}

async function deleteTask(task) {
  if (!confirm("Hapus tugas ini?")) return;
  await api.delete(`/performance/tasks/${task.id}`);
  tasks.value = tasks.value.filter((t) => t.id !== task.id);
}

async function handleCalculateScore() {
  try {
    await api.post("/performance/calculate", {
      committee_id: selectedCommittee.value.id,
      notes: scoreForm.value.notes,
    });
    alert("✅ Score berhasil dihitung!");
    showScoreForm.value = false;
    await fetchLeaderboard(selectedEventId.value);
    await openDetail(selectedCommittee.value);
  } catch (e) {
    alert("Gagal menghitung score");
  }
}

function formatDate(date) {
  if (!date) return "-";
  return new Date(date).toLocaleDateString("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
}

const rankEmoji = (index) => {
  if (index === 0) return "🥇";
  if (index === 1) return "🥈";
  if (index === 2) return "🥉";
  return `#${index + 1}`;
};
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">
        Achievement & Performance
      </h1>
      <p class="text-gray-500 text-sm mt-1">
        Penilaian performa dan ranking panitia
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

    <template v-if="selectedEventId && !selectedCommittee">
      <!-- Leaderboard -->
      <div v-if="loading" class="text-center py-12 text-gray-400">
        Memuat leaderboard...
      </div>

      <div
        v-else-if="leaderboard.length === 0"
        class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
      >
        <p class="text-4xl mb-3">🏆</p>
        <p class="text-gray-400">Belum ada panitia di event ini</p>
      </div>

      <div
        v-else
        class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
      >
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="font-bold text-gray-800">🏆 Leaderboard Panitia</h3>
        </div>
        <div class="divide-y divide-gray-100">
          <div
            v-for="(c, index) in leaderboard"
            :key="c.id"
            @click="openDetail(c)"
            class="px-6 py-4 flex items-center gap-4 hover:bg-gray-50 cursor-pointer transition-colors"
          >
            <div
              class="w-10 text-center font-bold text-lg"
              :class="index < 3 ? '' : 'text-gray-400 text-sm'"
            >
              {{ rankEmoji(index) }}
            </div>

            <div
              class="w-10 h-10 bg-indigo-100 rounded-full flex items-center justify-center shrink-0"
            >
              <span class="text-indigo-700 font-bold">{{
                c.name?.charAt(0)
              }}</span>
            </div>

            <div class="flex-1">
              <p class="font-medium text-gray-800">{{ c.name }}</p>
              <p class="text-xs text-gray-400">
                {{ c.division }} · {{ c.position }}
              </p>
            </div>

            <div class="text-center">
              <p class="text-xs text-gray-400">Tugas</p>
              <p class="text-sm font-semibold text-gray-700">
                {{ c.completed_tasks }}/{{ c.total_tasks }}
              </p>
            </div>

            <div class="text-center w-20">
              <p class="text-xs text-gray-400">Poin</p>
              <p class="text-lg font-bold text-indigo-600">{{ c.score }}</p>
            </div>

            <span
              :class="badgeColors[c.badge]"
              class="text-xs px-3 py-1.5 rounded-full font-medium border"
            >
              {{ badgeEmoji[c.badge] }} {{ c.badge }}
            </span>
          </div>
        </div>
      </div>
    </template>

    <!-- Detail Panitia -->
    <template v-if="selectedCommittee">
      <button
        @click="closeDetail"
        class="text-gray-400 hover:text-gray-600 text-sm mb-4 flex items-center gap-1"
      >
        ← Kembali ke Leaderboard
      </button>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Info & Score -->
        <div class="lg:col-span-1 space-y-4">
          <div
            class="bg-white rounded-2xl border border-gray-200 p-6 text-center"
          >
            <div
              class="w-16 h-16 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3"
            >
              <span class="text-indigo-700 text-2xl font-bold">{{
                selectedCommittee.name?.charAt(0)
              }}</span>
            </div>
            <h3 class="font-bold text-gray-800">
              {{ selectedCommittee.name }}
            </h3>
            <p class="text-sm text-gray-500">
              {{ selectedCommittee.division }} ·
              {{ selectedCommittee.position }}
            </p>

            <div v-if="selectedCommittee.performance_score" class="mt-4">
              <span
                :class="badgeColors[selectedCommittee.performance_score.badge]"
                class="inline-block text-sm px-4 py-2 rounded-full font-semibold border"
              >
                {{ badgeEmoji[selectedCommittee.performance_score.badge] }}
                {{ selectedCommittee.performance_score.badge }}
              </span>
              <p class="text-3xl font-bold text-indigo-600 mt-3">
                {{ selectedCommittee.performance_score.total_score }}
              </p>
              <p class="text-xs text-gray-400">Total Score</p>
            </div>
          </div>

          <!-- Score Display -->
          <div
            v-if="selectedCommittee.performance_score"
            class="bg-white rounded-2xl border border-gray-200 p-6 text-center"
          >
            <p class="text-xs text-gray-400 mb-1">🎯 Total Poin</p>
            <p class="text-4xl font-bold text-indigo-600">
              {{ selectedCommittee.performance_score.total_score }}
            </p>
            <span
              :class="badgeColors[selectedCommittee.performance_score.badge]"
              class="inline-block text-sm px-4 py-2 rounded-full font-semibold border mt-3"
            >
              {{ badgeEmoji[selectedCommittee.performance_score.badge] }}
              {{ selectedCommittee.performance_score.badge }}
            </span>
            <p
              v-if="selectedCommittee.performance_score.notes"
              class="text-xs text-gray-400 mt-3 italic"
            >
              "{{ selectedCommittee.performance_score.notes }}"
            </p>
          </div>

          <button
            @click="showScoreForm = true"
            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-3 rounded-xl text-sm transition-colors"
          >
            🎯 Hitung / Update Score
          </button>
        </div>

        <!-- Tasks -->
        <div class="lg:col-span-2">
          <div class="bg-white rounded-2xl border border-gray-200">
            <div
              class="px-6 py-4 border-b border-gray-200 flex items-center justify-between"
            >
              <h3 class="font-bold text-gray-800">📋 Daftar Tugas</h3>
              <button
                @click="showTaskForm = true"
                class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium px-3 py-2 rounded-lg"
              >
                + Tambah Tugas
              </button>
            </div>

            <div
              v-if="tasks.length === 0"
              class="text-center py-10 text-gray-400 text-sm"
            >
              Belum ada tugas
            </div>

            <div v-else class="divide-y divide-gray-100">
              <div v-for="task in tasks" :key="task.id" class="px-6 py-4">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex-1">
                    <p class="font-medium text-gray-800 text-sm">
                      {{ task.title }}
                    </p>
                    <p
                      v-if="task.description"
                      class="text-xs text-gray-400 mt-0.5"
                    >
                      {{ task.description }}
                    </p>
                    <div class="flex items-center gap-2 mt-1">
                      <p class="text-xs text-gray-400">
                        Deadline: {{ formatDate(task.deadline) }}
                      </p>
                      <span
                        v-if="task.template"
                        class="text-xs font-bold text-indigo-600"
                      >
                        🎯 {{ task.template.points }} pt
                      </span>
                      <span
                        v-if="task.points_earned > 0"
                        class="text-xs font-bold text-green-600"
                      >
                        +{{ task.points_earned }} didapat
                      </span>
                    </div>
                  </div>
                  <span
                    :class="statusColors[task.status]"
                    class="text-xs px-2.5 py-1 rounded-full font-medium capitalize shrink-0"
                  >
                    {{ task.status.replace("_", " ") }}
                  </span>
                </div>
                <div class="flex items-start justify-between gap-3">
                  <div class="flex-1">
                    <p class="font-medium text-gray-800 text-sm">
                      {{ task.title }}
                    </p>
                    <p
                      v-if="task.description"
                      class="text-xs text-gray-400 mt-0.5"
                    >
                      {{ task.description }}
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                      Deadline: {{ formatDate(task.deadline) }}
                    </p>
                  </div>
                  <span
                    :class="statusColors[task.status]"
                    class="text-xs px-2.5 py-1 rounded-full font-medium capitalize shrink-0"
                  >
                    {{ task.status.replace("_", " ") }}
                  </span>
                </div>

                <div class="flex items-center justify-between mt-3">
                  <div class="flex gap-1.5">
                    <button
                      @click="updateTaskStatus(task, 'in_progress')"
                      class="text-xs bg-blue-50 text-blue-600 px-2.5 py-1 rounded-lg hover:bg-blue-100"
                    >
                      Mulai
                    </button>
                    <button
                      @click="updateTaskStatus(task, 'completed')"
                      class="text-xs bg-green-50 text-green-600 px-2.5 py-1 rounded-lg hover:bg-green-100"
                    >
                      Selesai
                    </button>
                    <button
                      @click="deleteTask(task)"
                      class="text-xs bg-red-50 text-red-500 px-2.5 py-1 rounded-lg hover:bg-red-100"
                    >
                      Hapus
                    </button>
                  </div>

                  <!-- Rating -->
                  <div class="flex gap-0.5">
                    <button
                      v-for="star in 5"
                      :key="star"
                      @click="rateTask(task, star)"
                      class="text-sm"
                      :class="
                        (task.rating ?? 0) >= star
                          ? 'text-yellow-400'
                          : 'text-gray-200'
                      "
                    >
                      ★
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Tambah Tugas -->
    <div
      v-if="showTaskForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">Tambah Tugas</h2>
          <button
            @click="showTaskForm = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>

        <!-- Mode Toggle -->
        <div class="px-6 pt-4">
          <div class="flex gap-2 p-1 bg-gray-100 rounded-xl">
            <button
              @click="taskMode = 'template'"
              :class="
                taskMode === 'template'
                  ? 'bg-white shadow text-indigo-700 font-medium'
                  : 'text-gray-500'
              "
              class="flex-1 py-2 rounded-lg text-sm"
            >
              📋 Dari Template
            </button>
            <button
              @click="taskMode = 'manual'"
              :class="
                taskMode === 'manual'
                  ? 'bg-white shadow text-indigo-700 font-medium'
                  : 'text-gray-500'
              "
              class="flex-1 py-2 rounded-lg text-sm"
            >
              ✏️ Manual
            </button>
          </div>
        </div>

        <div class="p-6 space-y-4">
          <!-- Mode Template -->
          <template v-if="taskMode === 'template'">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Cari Tugas</label
              >
              <input
                v-model="templateSearch"
                type="text"
                placeholder="Ketik kata kunci..."
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div
              class="border border-gray-200 rounded-lg max-h-56 overflow-y-auto"
            >
              <label
                v-for="t in filteredTemplates"
                :key="t.id"
                class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer border-b border-gray-50 last:border-0"
              >
                <input
                  type="radio"
                  :value="t.id"
                  v-model="selectedTemplateId"
                  class="w-4 h-4 text-indigo-600"
                />
                <div class="flex-1">
                  <p class="text-sm text-gray-800">{{ t.title }}</p>
                  <p class="text-xs text-gray-400 capitalize">
                    {{ t.category }} · {{ t.difficulty.replace("_", " ") }}
                  </p>
                </div>
                <span class="text-xs font-bold text-indigo-600"
                  >{{ t.points }} pt</span
                >
              </label>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Deadline</label
              >
              <input
                v-model="taskForm.deadline"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </template>

          <!-- Mode Manual -->
          <template v-else>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Judul Tugas</label
              >
              <input
                v-model="taskForm.title"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Deskripsi</label
              >
              <textarea
                v-model="taskForm.description"
                rows="2"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              ></textarea>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Deadline</label
              >
              <input
                v-model="taskForm.deadline"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </template>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showTaskForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="
              taskMode === 'template'
                ? handleAddTaskFromTemplate()
                : handleAddTask()
            "
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Tambahkan
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Hitung Score -->
    <div
      v-if="showScoreForm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">🎯 Hitung Score</h2>
          <button
            @click="showScoreForm = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div class="bg-indigo-50 rounded-xl p-4 text-center">
            <p class="text-xs text-indigo-500 mb-1">
              Total Poin dari Tugas Selesai
            </p>
            <p class="text-3xl font-bold text-indigo-700">
              {{
                tasks
                  .filter((t) => ["completed", "late"].includes(t.status))
                  .reduce((sum, t) => sum + (t.points_earned || 0), 0)
              }}
            </p>
            <p class="text-xs text-gray-400 mt-1">
              dari
              {{
                tasks.filter((t) => ["completed", "late"].includes(t.status))
                  .length
              }}
              tugas selesai
            </p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Catatan (opsional)</label
            >
            <textarea
              v-model="scoreForm.notes"
              rows="3"
              placeholder="Catatan penilaian..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showScoreForm = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleCalculateScore"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Hitung Score
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
