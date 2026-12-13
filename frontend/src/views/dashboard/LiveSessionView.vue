<script setup>
import { ref, onMounted, onUnmounted, computed } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const sessions = ref([]);
const activeSession = ref(null);
const sessionDetail = ref(null);
const showCreateSession = ref(false);
const showCreatePoll = ref(false);
const eventSource = ref(null);

const sessionForm = ref({
  title: "",
  mode: "both",
  allow_anonymous: true,
});

const pollForm = ref({
  question: "",
  options: ["", ""],
  multiple_choice: false,
});

onMounted(async () => {
  await eventStore.fetchEvents();
});

onUnmounted(() => {
  stopStream();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await fetchSessions(eventId);
}

async function fetchSessions(eventId) {
  const res = await api.get("/live-sessions", {
    params: { event_id: eventId },
  });
  sessions.value = res.data.data;
}

async function createSession() {
  try {
    const res = await api.post("/live-sessions", {
      event_id: selectedEventId.value,
      ...sessionForm.value,
    });
    sessions.value.unshift(res.data.data);
    showCreateSession.value = false;
    sessionForm.value = { title: "", mode: "both", allow_anonymous: true };
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal membuat sesi");
  }
}

async function openSession(session) {
  const res = await api.get(`/live-sessions/${session.id}`);
  activeSession.value = session;
  sessionDetail.value = res.data.data;
  startStream(session.id);
}

function closeSession() {
  activeSession.value = null;
  sessionDetail.value = null;
  stopStream();
}

async function updateStatus(status) {
  await api.put(`/live-sessions/${activeSession.value.id}/status`, { status });
  activeSession.value.status = status;
  sessionDetail.value.status = status;
}

async function deleteSession(session) {
  if (!confirm(`Hapus sesi "${session.title}"?`)) return;
  await api.delete(`/live-sessions/${session.id}`);
  sessions.value = sessions.value.filter((s) => s.id !== session.id);
}

// === POLL ===
function addPollOption() {
  pollForm.value.options.push("");
}

function removePollOption(index) {
  if (pollForm.value.options.length <= 2) return;
  pollForm.value.options.splice(index, 1);
}

async function createPoll() {
  const options = pollForm.value.options.filter((o) => o.trim());
  if (options.length < 2) return alert("Minimal 2 opsi!");
  try {
    await api.post(`/live-sessions/${activeSession.value.id}/polls`, {
      ...pollForm.value,
      options,
    });
    pollForm.value = {
      question: "",
      options: ["", ""],
      multiple_choice: false,
    };
    showCreatePoll.value = false;
    await refreshDetail();
  } catch (e) {
    alert("Gagal membuat poll");
  }
}

async function activatePoll(poll) {
  await api.put(`/live-polls/${poll.id}/activate`);
  await refreshDetail();
}

async function toggleResults(poll) {
  await api.put(`/live-polls/${poll.id}/toggle-results`);
  await refreshDetail();
}

async function deletePoll(poll) {
  if (!confirm("Hapus poll ini?")) return;
  await api.delete(`/live-polls/${poll.id}`);
  await refreshDetail();
}

// === Q&A ===
async function answerQuestion(question, answer) {
  await api.put(`/live-questions/${question.id}/answer`, { answer });
  await refreshDetail();
}

async function highlightQuestion(question) {
  await api.put(`/live-questions/${question.id}/highlight`);
  await refreshDetail();
}

async function deleteQuestion(question) {
  await api.delete(`/live-questions/${question.id}`);
  await refreshDetail();
}

async function refreshDetail() {
  const res = await api.get(`/live-sessions/${activeSession.value.id}`);
  sessionDetail.value = res.data.data;
}

// === SSE Stream ===
function startStream(sessionId) {
  stopStream();
  const token = localStorage.getItem("token");
  eventSource.value = new EventSource(
    `http://localhost:8000/api/live-sessions/${sessionId}/stream?token=${token}`,
  );
  eventSource.value.onmessage = (e) => {
    const data = JSON.parse(e.data);
    if (sessionDetail.value) {
      sessionDetail.value.polls = data.polls;
      sessionDetail.value.questions = data.questions;
      sessionDetail.value.status = data.status;
    }
  };
}

function stopStream() {
  if (eventSource.value) {
    eventSource.value.close();
    eventSource.value = null;
  }
}

function getSessionLink(session) {
  return `${window.location.origin}/live/${session.session_code}`;
}

function copyLink(session) {
  navigator.clipboard.writeText(getSessionLink(session));
  alert("✅ Link sesi disalin!");
}

const statusColors = {
  waiting: "bg-yellow-100 text-yellow-700",
  active: "bg-green-100 text-green-700",
  ended: "bg-gray-100 text-gray-500",
};

const modeLabels = {
  poll: "📊 Poll saja",
  qna: "💬 Q&A saja",
  both: "📊💬 Poll & Q&A",
};

const sortedQuestions = computed(() => {
  if (!sessionDetail.value?.questions) return [];
  return [...sessionDetail.value.questions].sort((a, b) => {
    if (a.is_highlighted !== b.is_highlighted)
      return b.is_highlighted - a.is_highlighted;
    return b.upvotes - a.upvotes;
  });
});

// Jawaban pertanyaan inline
const answerInputs = ref({});
</script>

<template>
  <div class="p-8">
    <div class="mb-6 flex items-center justify-between">
      <div>
        <div class="flex items-center gap-2">
          <button
            v-if="activeSession"
            @click="closeSession"
            class="text-gray-400 hover:text-gray-600 text-sm"
          >
            ← Kembali
          </button>
          <h1 class="text-2xl font-bold text-gray-800">
            {{
              activeSession ? "🎙️ " + activeSession.title : "Live Poll & Q&A"
            }}
          </h1>
        </div>
        <p class="text-gray-500 text-sm mt-1">
          Interaksi realtime dengan peserta seminar/webinar
        </p>
      </div>

      <!-- Status & Controls saat session aktif -->
      <div v-if="activeSession" class="flex items-center gap-3">
        <span
          :class="statusColors[sessionDetail?.status]"
          class="text-sm px-3 py-1.5 rounded-full font-medium capitalize"
        >
          {{ sessionDetail?.status }}
        </span>
        <button
          v-if="sessionDetail?.status === 'waiting'"
          @click="updateStatus('active')"
          class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
        >
          ▶️ Mulai Sesi
        </button>
        <button
          v-if="sessionDetail?.status === 'active'"
          @click="updateStatus('ended')"
          class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
        >
          ⏹️ Akhiri Sesi
        </button>
      </div>
    </div>

    <!-- Pilih Event -->
    <div
      v-if="!activeSession"
      class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
    >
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

    <!-- ==================== LIST SESSIONS ==================== -->
    <template v-if="!activeSession && selectedEventId">
      <div class="flex justify-end mb-4">
        <button
          @click="showCreateSession = true"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
        >
          + Buat Sesi Live
        </button>
      </div>

      <div
        v-if="sessions.length === 0"
        class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
      >
        <p class="text-4xl mb-3">🎙️</p>
        <p class="text-gray-400">Belum ada sesi live. Buat sesi pertama!</p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div
          v-for="session in sessions"
          :key="session.id"
          class="bg-white rounded-2xl border border-gray-200 p-5 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <div>
              <h3 class="font-bold text-gray-800">{{ session.title }}</h3>
              <p class="text-xs text-gray-400 mt-0.5">
                {{ modeLabels[session.mode] }}
              </p>
            </div>
            <span
              :class="statusColors[session.status]"
              class="text-xs px-2.5 py-1 rounded-full font-medium capitalize"
            >
              {{ session.status }}
            </span>
          </div>

          <!-- Kode sesi -->
          <div class="bg-gray-50 rounded-xl p-3 text-center mb-3">
            <p class="text-xs text-gray-400 mb-1">Kode Sesi</p>
            <p
              class="text-2xl font-bold font-mono tracking-widest text-indigo-600"
            >
              {{ session.session_code }}
            </p>
          </div>

          <div class="flex gap-2 text-center mb-3">
            <div class="flex-1 bg-gray-50 rounded-lg p-2">
              <p class="text-xs text-gray-400">Poll</p>
              <p class="font-bold text-gray-700">{{ session.polls_count }}</p>
            </div>
            <div class="flex-1 bg-gray-50 rounded-lg p-2">
              <p class="text-xs text-gray-400">Pertanyaan</p>
              <p class="font-bold text-gray-700">
                {{ session.questions_count }}
              </p>
            </div>
          </div>

          <div class="flex gap-2">
            <button
              @click="openSession(session)"
              class="flex-1 bg-indigo-50 text-indigo-700 text-xs font-medium py-2 rounded-lg hover:bg-indigo-100"
            >
              🎙️ Kelola
            </button>
            <button
              @click="copyLink(session)"
              class="flex-1 bg-gray-50 text-gray-600 text-xs font-medium py-2 rounded-lg hover:bg-gray-100"
            >
              🔗 Link
            </button>
            <button
              @click="deleteSession(session)"
              class="px-3 text-red-400 hover:text-red-600 text-xs"
            >
              🗑️
            </button>
          </div>
        </div>
      </div>
    </template>

    <!-- ==================== SESSION DETAIL (Admin Control) ==================== -->
    <template v-if="activeSession && sessionDetail">
      <!-- Info bar -->
      <div
        class="bg-indigo-600 rounded-2xl p-4 mb-6 flex items-center justify-between text-white"
      >
        <div class="flex items-center gap-4">
          <div>
            <p class="text-xs text-indigo-200">Kode Sesi</p>
            <p class="text-2xl font-bold font-mono tracking-widest">
              {{ activeSession.session_code }}
            </p>
          </div>
          <div class="border-l border-indigo-400 pl-4">
            <p class="text-xs text-indigo-200">Link Peserta</p>
            <p class="text-sm font-mono">{{ getSessionLink(activeSession) }}</p>
          </div>
        </div>
        <button
          @click="copyLink(activeSession)"
          class="bg-white/20 hover:bg-white/30 text-white text-sm px-3 py-2 rounded-lg"
        >
          📋 Salin
        </button>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- POLLS -->
        <div v-if="activeSession.mode !== 'qna'" class="space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="font-bold text-gray-800">📊 Poll</h3>
            <button
              @click="showCreatePoll = true"
              class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium px-3 py-2 rounded-lg"
            >
              + Buat Poll
            </button>
          </div>

          <div
            v-if="!sessionDetail.polls?.length"
            class="bg-white rounded-2xl border border-gray-200 p-8 text-center text-gray-400 text-sm"
          >
            Belum ada poll
          </div>

          <div
            v-for="poll in sessionDetail.polls"
            :key="poll.id"
            class="bg-white rounded-2xl border border-gray-200 p-5"
          >
            <div class="flex items-start justify-between mb-3">
              <p class="font-medium text-gray-800 text-sm">
                {{ poll.question }}
              </p>
              <div class="flex gap-1.5 shrink-0 ml-2">
                <button
                  @click="activatePoll(poll)"
                  :class="
                    poll.is_active
                      ? 'bg-green-600 text-white'
                      : 'bg-gray-100 text-gray-600'
                  "
                  class="text-xs px-2.5 py-1 rounded-lg font-medium"
                >
                  {{ poll.is_active ? "🟢 Aktif" : "Aktifkan" }}
                </button>
                <button
                  @click="toggleResults(poll)"
                  :class="
                    poll.show_results
                      ? 'bg-blue-600 text-white'
                      : 'bg-gray-100 text-gray-600'
                  "
                  class="text-xs px-2.5 py-1 rounded-lg"
                >
                  {{ poll.show_results ? "👁️ Tampil" : "Sembunyikan" }}
                </button>
                <button
                  @click="deletePoll(poll)"
                  class="text-xs text-red-400 hover:text-red-600 px-1"
                >
                  🗑️
                </button>
              </div>
            </div>

            <!-- Results -->
            <div class="space-y-2">
              <div v-for="(result, idx) in poll.results" :key="idx">
                <div class="flex justify-between text-xs text-gray-600 mb-0.5">
                  <span>{{ result.option }}</span>
                  <span
                    >{{ result.count }} vote ({{ result.percentage }}%)</span
                  >
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2">
                  <div
                    class="bg-indigo-500 h-2 rounded-full transition-all"
                    :style="{ width: result.percentage + '%' }"
                  ></div>
                </div>
              </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">
              Total: {{ poll.total_votes }} vote
            </p>
          </div>
        </div>

        <!-- Q&A -->
        <div v-if="activeSession.mode !== 'poll'" class="space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="font-bold text-gray-800">
              💬 Pertanyaan ({{ sortedQuestions.length }})
            </h3>
          </div>

          <div
            v-if="!sortedQuestions.length"
            class="bg-white rounded-2xl border border-gray-200 p-8 text-center text-gray-400 text-sm"
          >
            Belum ada pertanyaan
          </div>

          <div class="space-y-3 max-h-150 overflow-y-auto">
            <div
              v-for="q in sortedQuestions"
              :key="q.id"
              :class="
                q.is_highlighted
                  ? 'border-indigo-400 bg-indigo-50'
                  : 'border-gray-200 bg-white'
              "
              class="rounded-2xl border p-4"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="flex-1">
                  <div class="flex items-center gap-2 mb-1">
                    <span
                      v-if="q.is_highlighted"
                      class="text-xs bg-indigo-600 text-white px-2 py-0.5 rounded-full"
                      >📌 Highlighted</span
                    >
                    <span
                      v-if="q.is_answered"
                      class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full"
                      >✅ Dijawab</span
                    >
                  </div>
                  <p class="text-sm text-gray-800">{{ q.content }}</p>
                  <p class="text-xs text-gray-400 mt-1">
                    👤 {{ q.asker_name ?? "Anonim" }} · 👍 {{ q.upvotes }}
                  </p>
                  <div
                    v-if="q.answer"
                    class="mt-2 bg-green-50 rounded-lg p-2 text-xs text-green-700"
                  >
                    💬 {{ q.answer }}
                  </div>
                </div>
                <div class="flex flex-col gap-1 shrink-0">
                  <button
                    @click="highlightQuestion(q)"
                    class="text-xs text-indigo-600 hover:underline"
                  >
                    📌
                  </button>
                  <button
                    @click="deleteQuestion(q)"
                    class="text-xs text-red-400 hover:text-red-600"
                  >
                    🗑️
                  </button>
                </div>
              </div>

              <!-- Answer input -->
              <div class="mt-3 flex gap-2">
                <input
                  v-model="answerInputs[q.id]"
                  type="text"
                  placeholder="Tulis jawaban..."
                  class="flex-1 border border-gray-300 rounded-lg px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
                <button
                  @click="answerQuestion(q, answerInputs[q.id])"
                  class="bg-green-600 hover:bg-green-700 text-white text-xs px-3 py-1.5 rounded-lg"
                >
                  Jawab
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Create Session -->
    <div
      v-if="showCreateSession"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div class="p-6 border-b border-gray-200 flex justify-between">
          <h2 class="text-lg font-bold text-gray-800">+ Buat Sesi Live</h2>
          <button
            @click="showCreateSession = false"
            class="text-gray-400 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <input
            v-model="sessionForm.title"
            type="text"
            placeholder="Judul sesi (misal: Sesi QA Seminar AI)"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Mode Interaksi</label
            >
            <select
              v-model="sessionForm.mode"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            >
              <option value="both">📊💬 Poll & Q&A</option>
              <option value="poll">📊 Poll saja</option>
              <option value="qna">💬 Q&A saja</option>
            </select>
          </div>
          <label class="flex items-center gap-2 cursor-pointer">
            <input
              v-model="sessionForm.allow_anonymous"
              type="checkbox"
              class="w-4 h-4"
            />
            <span class="text-sm text-gray-700">Izinkan pertanyaan anonim</span>
          </label>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showCreateSession = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="createSession"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Buat
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Create Poll -->
    <div
      v-if="showCreatePoll"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div class="p-6 border-b border-gray-200 flex justify-between">
          <h2 class="text-lg font-bold text-gray-800">+ Buat Poll</h2>
          <button @click="showCreatePoll = false" class="text-gray-400 text-xl">
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <input
            v-model="pollForm.question"
            type="text"
            placeholder="Pertanyaan poll..."
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <div class="space-y-2">
            <label class="text-xs font-medium text-gray-500"
              >Opsi Jawaban</label
            >
            <div
              v-for="(opt, idx) in pollForm.options"
              :key="idx"
              class="flex gap-2"
            >
              <input
                v-model="pollForm.options[idx]"
                type="text"
                :placeholder="`Opsi ${idx + 1}`"
                class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm"
              />
              <button @click="removePollOption(idx)" class="text-red-400 px-2">
                ✕
              </button>
            </div>
            <button
              @click="addPollOption"
              class="text-xs text-indigo-600 hover:underline"
            >
              + Tambah opsi
            </button>
          </div>
          <label class="flex items-center gap-2 cursor-pointer">
            <input
              v-model="pollForm.multiple_choice"
              type="checkbox"
              class="w-4 h-4"
            />
            <span class="text-sm text-gray-700"
              >Boleh pilih lebih dari satu</span
            >
          </label>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showCreatePoll = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="createPoll"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Buat Poll
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
