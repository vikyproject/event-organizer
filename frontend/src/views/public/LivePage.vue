<script setup>
import { ref, onMounted, onUnmounted, computed } from "vue";
import { useRoute } from "vue-router";
import axios from "axios";

const route = useRoute();
const sessionCode = ref(route.params.code?.toUpperCase() ?? "");
const codeInput = ref("");
const session = ref(null);
const loading = ref(false);
const name = ref("");
const nameSet = ref(false);

const activePoll = ref(null);
const selectedOptions = ref([]);
const hasVoted = ref(false);
const pollResults = ref(null);

const questions = ref([]);
const questionInput = ref("");
const sendingQ = ref(false);

const eventSource = ref(null);
const voterIdentifier = ref("");

onMounted(() => {
  // Generate unique identifier untuk voter
  voterIdentifier.value =
    localStorage.getItem("voter_id") || Math.random().toString(36).substr(2, 9);
  localStorage.setItem("voter_id", voterIdentifier.value);

  // Auto-join kalau ada kode di URL
  if (sessionCode.value) {
    joinSession(sessionCode.value);
  }
});

onUnmounted(() => {
  stopStream();
});

async function joinByCode() {
  if (!codeInput.value) return;
  await joinSession(codeInput.value.toUpperCase());
}

async function joinSession(code) {
  loading.value = true;
  try {
    const res = await axios.post("http://localhost:8000/api/live/join", {
      code,
    });
    session.value = res.data.data;
    startStream(session.value.id);
  } catch (e) {
    alert(e.response?.data?.message ?? "Kode tidak valid");
  } finally {
    loading.value = false;
  }
}

function startStream(sessionId) {
  stopStream();
  eventSource.value = new EventSource(
    `http://localhost:8000/api/live/sessions/${sessionId}/stream`,
  );
  eventSource.value.onmessage = (e) => {
    const data = JSON.parse(e.data);

    if (data.status === "ended") {
      session.value.status = "ended";
      stopStream();
      return;
    }

    // Update active poll
    if (data.active_poll) {
      if (!activePoll.value || activePoll.value.id !== data.active_poll.id) {
        // Poll baru! Reset vote state
        activePoll.value = data.active_poll;
        selectedOptions.value = [];
        hasVoted.value = false;
        pollResults.value = null;
      } else {
        activePoll.value = data.active_poll;
        if (data.active_poll.show_results && hasVoted.value) {
          pollResults.value = data.active_poll.results;
        }
      }
    } else {
      activePoll.value = null;
    }

    questions.value = data.questions ?? [];
  };
}

function stopStream() {
  if (eventSource.value) {
    eventSource.value.close();
    eventSource.value = null;
  }
}

function toggleOption(index) {
  if (hasVoted.value) return;
  if (activePoll.value?.multiple_choice) {
    const idx = selectedOptions.value.indexOf(index);
    if (idx === -1) selectedOptions.value.push(index);
    else selectedOptions.value.splice(idx, 1);
  } else {
    selectedOptions.value = [index];
  }
}

async function submitVote() {
  if (!selectedOptions.value.length) return alert("Pilih opsi dulu!");
  try {
    const res = await axios.post(
      `http://localhost:8000/api/live/polls/${activePoll.value.id}/vote`,
      {
        selected_options: selectedOptions.value,
        voter_name: nameSet.value ? name.value : null,
        voter_identifier: voterIdentifier.value,
      },
    );
    hasVoted.value = true;
    if (res.data.results) pollResults.value = res.data.results;
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal vote");
  }
}

async function sendQuestion() {
  if (!questionInput.value.trim()) return;
  sendingQ.value = true;
  try {
    await axios.post(
      `http://localhost:8000/api/live/sessions/${session.value.id}/ask`,
      {
        content: questionInput.value,
        asker_name: nameSet.value ? name.value : null,
      },
    );
    questionInput.value = "";
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal kirim pertanyaan");
  } finally {
    sendingQ.value = false;
  }
}

async function upvoteQuestion(question) {
  try {
    await axios.post(
      `http://localhost:8000/api/live/questions/${question.id}/upvote`,
      {
        voter_identifier: voterIdentifier.value,
      },
    );
    question.upvotes++;
  } catch {}
}
</script>

<template>
  <div class="min-h-screen bg-gray-900 text-white">
    <!-- Navbar -->
    <nav
      class="bg-gray-800 border-b border-gray-700 px-4 py-3 flex items-center gap-3"
    >
      <div
        class="w-7 h-7 bg-indigo-600 rounded-lg flex items-center justify-center text-xs font-bold"
      >
        AI
      </div>
      <span class="font-semibold text-sm">Live Session</span>
      <span
        v-if="session"
        class="ml-auto text-xs bg-gray-700 px-2 py-1 rounded font-mono"
        >{{ session.session_code }}</span
      >
    </nav>

    <!-- Nama peserta -->
    <div v-if="session && !nameSet" class="max-w-md mx-auto px-4 py-8">
      <div class="bg-gray-800 rounded-2xl p-6">
        <h2 class="text-lg font-bold mb-4">Siapa nama kamu?</h2>
        <input
          v-model="name"
          type="text"
          placeholder="Nama (opsional)"
          class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-2.5 text-sm text-white mb-3"
          @keyup.enter="nameSet = true"
        />
        <button
          @click="nameSet = true"
          class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg text-sm"
        >
          {{ name ? `Masuk sebagai ${name}` : "Masuk sebagai Anonim" }}
        </button>
      </div>
    </div>

    <!-- Join Session -->
    <div
      v-else-if="!session"
      class="flex items-center justify-center min-h-[80vh] px-4"
    >
      <div class="bg-gray-800 rounded-2xl p-8 w-full max-w-sm text-center">
        <p class="text-5xl mb-4">🎙️</p>
        <h2 class="text-xl font-bold mb-2">Join Live Session</h2>
        <p class="text-gray-400 text-sm mb-6">Masukkan kode dari presenter</p>
        <input
          v-model="codeInput"
          type="text"
          placeholder="Kode sesi (contoh: AB1234)"
          maxlength="6"
          class="w-full bg-gray-700 border border-gray-600 rounded-xl px-4 py-3 text-center text-xl font-bold font-mono tracking-widest text-white mb-4 uppercase"
          @keyup.enter="joinByCode"
        />
        <button
          @click="joinByCode"
          :disabled="loading"
          class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-semibold py-3 rounded-xl"
        >
          {{ loading ? "Joining..." : "Join Sekarang" }}
        </button>
      </div>
    </div>

    <!-- Session Ended -->
    <div
      v-else-if="session.status === 'ended'"
      class="flex items-center justify-center min-h-[60vh]"
    >
      <div class="text-center">
        <p class="text-5xl mb-4">🏁</p>
        <h2 class="text-xl font-bold">Sesi Telah Berakhir</h2>
        <p class="text-gray-400 mt-2">Terima kasih sudah berpartisipasi!</p>
      </div>
    </div>

    <!-- Waiting -->
    <div
      v-else-if="session.status === 'waiting'"
      class="flex items-center justify-center min-h-[60vh]"
    >
      <div class="text-center">
        <div
          class="w-12 h-12 border-4 border-indigo-400 border-t-indigo-600 rounded-full animate-spin mx-auto mb-4"
        ></div>
        <h2 class="text-xl font-bold">Menunggu Presenter...</h2>
        <p class="text-gray-400 mt-2 text-sm">Sesi akan segera dimulai</p>
      </div>
    </div>

    <!-- Active Session Content -->
    <div
      v-else-if="nameSet && session.status === 'active'"
      class="max-w-lg mx-auto px-4 py-6 space-y-5"
    >
      <!-- Active Poll -->
      <div
        v-if="activePoll && session.mode !== 'qna'"
        class="bg-gray-800 rounded-2xl p-6"
      >
        <p class="text-xs text-indigo-400 font-semibold mb-2">📊 POLL AKTIF</p>
        <h3 class="font-bold text-lg mb-4">{{ activePoll.question }}</h3>

        <!-- Belum vote -->
        <div v-if="!hasVoted" class="space-y-2">
          <button
            v-for="(option, idx) in activePoll.options"
            :key="idx"
            @click="toggleOption(idx)"
            :class="
              selectedOptions.includes(idx)
                ? 'border-indigo-500 bg-indigo-500/20'
                : 'border-gray-600 hover:border-gray-400'
            "
            class="w-full text-left border-2 rounded-xl px-4 py-3 text-sm transition-colors"
          >
            {{ option }}
          </button>
          <button
            @click="submitVote"
            :disabled="!selectedOptions.length"
            class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-600 text-white font-semibold py-3 rounded-xl text-sm mt-2"
          >
            Submit Vote
          </button>
        </div>

        <!-- Sudah vote -->
        <div v-else class="space-y-3">
          <p class="text-green-400 text-sm font-medium">✅ Vote terkirim!</p>
          <div v-if="pollResults" class="space-y-2">
            <div v-for="(result, idx) in pollResults" :key="idx">
              <div class="flex justify-between text-xs text-gray-400 mb-1">
                <span>{{ result.option }}</span>
                <span>{{ result.percentage }}% ({{ result.count }})</span>
              </div>
              <div class="w-full bg-gray-700 rounded-full h-2">
                <div
                  class="bg-indigo-500 h-2 rounded-full transition-all"
                  :style="{ width: result.percentage + '%' }"
                ></div>
              </div>
            </div>
            <p class="text-xs text-gray-500 text-right">
              Total {{ activePoll.total_votes }} vote
            </p>
          </div>
          <div v-else class="text-gray-400 text-sm text-center py-2">
            Menunggu presenter tampilkan hasil...
          </div>
        </div>
      </div>

      <!-- Tidak ada poll aktif -->
      <div
        v-else-if="session.mode !== 'qna'"
        class="bg-gray-800 rounded-2xl p-6 text-center text-gray-500 text-sm"
      >
        <p class="text-3xl mb-2">📊</p>
        Menunggu poll dari presenter...
      </div>

      <!-- Q&A -->
      <div v-if="session.mode !== 'poll'" class="bg-gray-800 rounded-2xl p-5">
        <p class="text-xs text-indigo-400 font-semibold mb-3">💬 TANYA JAWAB</p>

        <!-- Form tanya -->
        <div class="flex gap-2 mb-4">
          <input
            v-model="questionInput"
            type="text"
            placeholder="Tulis pertanyaanmu..."
            @keyup.enter="sendQuestion"
            class="flex-1 bg-gray-700 border border-gray-600 rounded-xl px-3 py-2.5 text-sm text-white"
          />
          <button
            @click="sendQuestion"
            :disabled="sendingQ"
            class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-600 text-white px-4 py-2.5 rounded-xl text-sm font-medium"
          >
            Kirim
          </button>
        </div>

        <!-- Pertanyaan yang di-highlight / dijawab -->
        <div v-if="questions.length" class="space-y-3">
          <p class="text-xs text-gray-500">Pertanyaan Terpilih</p>
          <div
            v-for="q in questions"
            :key="q.id"
            :class="
              q.is_highlighted
                ? 'border-indigo-500 bg-indigo-500/10'
                : 'border-gray-700'
            "
            class="border rounded-xl p-3"
          >
            <p class="text-sm">{{ q.content }}</p>
            <p class="text-xs text-gray-500 mt-1">
              👤 {{ q.asker_name ?? "Anonim" }}
            </p>
            <div
              v-if="q.answer"
              class="mt-2 bg-green-500/10 rounded-lg p-2 text-sm text-green-400"
            >
              💬 {{ q.answer }}
            </div>
            <div class="flex justify-end mt-2">
              <button
                @click="upvoteQuestion(q)"
                class="text-xs text-gray-400 hover:text-white flex items-center gap-1"
              >
                👍 {{ q.upvotes }}
              </button>
            </div>
          </div>
        </div>
        <div v-else class="text-center text-gray-500 text-sm py-3">
          Jadilah yang pertama bertanya!
        </div>
      </div>
    </div>
  </div>
</template>
