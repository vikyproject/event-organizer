<script setup>
import { ref, onMounted, computed, nextTick } from "vue";
import { marked } from "marked";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const status = ref(null);
const loadingStatus = ref(false);
const indexing = ref(false);
const indexingEventId = ref("");

const messages = ref([]);
const inputQuery = ref("");
const asking = ref(false);
const chatContainer = ref(null);

const sourceTypeLabels = {
  event: "🎪 Event Info",
  document: "📄 Dokumen",
  financial_summary: "💰 Keuangan",
  tournament: "🎮 Tournament",
  participant_summary: "👥 Peserta",
};

onMounted(async () => {
  await eventStore.fetchEvents();
  await fetchStatus();
  messages.value.push({
    role: "assistant",
    content:
      'Halo! 👋 Saya adalah AI Knowledge Base. Saya bisa menjawab pertanyaan berdasarkan **semua data historis event** yang sudah terindex — proposal, LPJ, keuangan, tournament, dan lainnya.\n\nContoh pertanyaan: *"Berapa total peserta di semua event tahun ini?"* atau *"Event apa yang paling menguntungkan?"*',
  });
});

async function fetchStatus() {
  loadingStatus.value = true;
  try {
    const res = await api.get("/knowledge-base/status");
    status.value = res.data.data;
  } finally {
    loadingStatus.value = false;
  }
}

async function handleIndexAll() {
  if (
    !confirm(
      "Index ulang semua event ke knowledge base? Proses ini bisa memakan waktu beberapa menit.",
    )
  )
    return;
  indexing.value = true;
  try {
    const res = await api.post("/knowledge-base/index-all");
    alert("✅ " + res.data.message);
    await fetchStatus();
  } catch (e) {
    alert("Gagal mengindex: " + (e.response?.data?.message ?? e.message));
  } finally {
    indexing.value = false;
  }
}

async function handleIndexOne() {
  if (!indexingEventId.value) return alert("Pilih event dulu!");
  indexing.value = true;
  try {
    const res = await api.post("/knowledge-base/index-event", {
      event_id: parseInt(indexingEventId.value),
    });
    alert("✅ " + res.data.message);
    await fetchStatus();
  } catch (e) {
    alert("Gagal mengindex: " + (e.response?.data?.message ?? e.message));
  } finally {
    indexing.value = false;
  }
}

async function sendQuestion() {
  const q = inputQuery.value.trim();
  if (!q || asking.value) return;

  messages.value.push({ role: "user", content: q });
  inputQuery.value = "";
  asking.value = true;

  await scrollDown();

  try {
    const res = await api.post("/knowledge-base/ask", { question: q });
    messages.value.push({
      role: "assistant",
      content: res.data.data.answer,
      sources: res.data.data.sources,
    });
  } catch (e) {
    messages.value.push({
      role: "assistant",
      content: "Maaf, terjadi kesalahan. Coba lagi.",
    });
  } finally {
    asking.value = false;
    await scrollDown();
  }
}

async function scrollDown() {
  await nextTick();
  if (chatContainer.value)
    chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
}

function renderMd(text) {
  return marked(text);
}

const suggestedQuestions = [
  "Berapa total semua event yang pernah dibuat?",
  "Event mana yang pesertanya paling banyak?",
  "Berapa total pemasukan dari semua event?",
  "Tournament apa saja yang sudah diadakan?",
];
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">RAG Knowledge Base</h1>
      <p class="text-gray-500 text-sm mt-1">
        AI tanya jawab berdasarkan data historis semua event
      </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
      <!-- Sidebar -->
      <div class="lg:col-span-1 space-y-4">
        <!-- Status -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <h3 class="font-semibold text-gray-700 text-sm mb-3">
            📊 Status Index
          </h3>
          <div v-if="loadingStatus" class="text-xs text-gray-400">
            Memuat...
          </div>
          <div v-else-if="status" class="space-y-2">
            <div class="flex justify-between text-sm">
              <span class="text-gray-500">Total Chunks</span>
              <span class="font-bold text-indigo-600">{{
                status.total_chunks
              }}</span>
            </div>
            <div class="flex justify-between text-sm">
              <span class="text-gray-500">Event Terindex</span>
              <span class="font-bold text-gray-700">{{
                status.events_indexed
              }}</span>
            </div>
            <div class="pt-2 border-t border-gray-100 space-y-1">
              <div
                v-for="(count, type) in status.by_type"
                :key="type"
                class="flex justify-between text-xs text-gray-400"
              >
                <span>{{ sourceTypeLabels[type] ?? type }}</span>
                <span>{{ count }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Index Actions -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 space-y-3">
          <h3 class="font-semibold text-gray-700 text-sm">🔄 Index Data</h3>

          <button
            @click="handleIndexAll"
            :disabled="indexing"
            class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white text-sm font-medium py-2.5 rounded-lg"
          >
            {{ indexing ? "⏳ Mengindex..." : "🔄 Index Semua Event" }}
          </button>

          <div class="pt-2 border-t border-gray-100">
            <select
              v-model="indexingEventId"
              class="w-full border border-gray-300 rounded-lg px-2 py-2 text-xs mb-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="">-- Pilih Event --</option>
              <option v-for="e in eventStore.events" :key="e.id" :value="e.id">
                {{ e.name }}
              </option>
            </select>
            <button
              @click="handleIndexOne"
              :disabled="indexing"
              class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-medium py-2 rounded-lg"
            >
              Index Event Ini Saja
            </button>
          </div>

          <p class="text-xs text-gray-400">
            💡 Index ulang setelah ada perubahan data (dokumen baru, transaksi,
            dll)
          </p>
        </div>

        <!-- Suggested Questions -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <h3 class="font-semibold text-gray-700 text-sm mb-3">
            💡 Contoh Pertanyaan
          </h3>
          <div class="space-y-1.5">
            <button
              v-for="q in suggestedQuestions"
              :key="q"
              @click="
                inputQuery = q;
                sendQuestion();
              "
              class="w-full text-left text-xs text-indigo-600 hover:bg-indigo-50 px-3 py-2 rounded-lg border border-indigo-100"
            >
              {{ q }}
            </button>
          </div>
        </div>
      </div>

      <!-- Chat Area -->
      <div
        class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 flex flex-col"
        style="height: 650px"
      >
        <div class="p-4 border-b border-gray-200 flex items-center gap-3">
          <div
            class="w-9 h-9 bg-indigo-600 rounded-xl flex items-center justify-center"
          >
            <span class="text-white text-sm">🧠</span>
          </div>
          <div>
            <p class="font-medium text-gray-800">Knowledge Base Assistant</p>
            <p class="text-xs text-green-500">● Online — RAG-powered</p>
          </div>
        </div>

        <div ref="chatContainer" class="flex-1 overflow-y-auto p-4 space-y-4">
          <div
            v-for="(msg, i) in messages"
            :key="i"
            :class="
              msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'
            "
          >
            <div
              v-if="msg.role === 'assistant'"
              class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center mr-2 mt-1 shrink-0 text-xs"
            >
              🧠
            </div>

            <div class="max-w-[80%]">
              <div
                :class="
                  msg.role === 'user'
                    ? 'bg-indigo-600 text-white rounded-2xl rounded-tr-sm'
                    : 'bg-gray-100 text-gray-800 rounded-2xl rounded-tl-sm'
                "
                class="px-4 py-3 text-sm prose prose-sm max-w-none"
                v-html="renderMd(msg.content)"
              ></div>

              <!-- Sources -->
              <div
                v-if="msg.sources && msg.sources.length > 0"
                class="mt-2 space-y-1"
              >
                <p class="text-xs text-gray-400 font-medium">📎 Sumber data:</p>
                <div
                  v-for="(s, si) in msg.sources"
                  :key="si"
                  class="text-xs bg-indigo-50 text-indigo-600 px-2.5 py-1.5 rounded-lg"
                >
                  {{ sourceTypeLabels[s.type] ?? s.type }} · {{ s.score }}%
                  relevan
                </div>
              </div>
            </div>
          </div>

          <div v-if="asking" class="flex justify-start">
            <div
              class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center mr-2 mt-1 text-xs"
            >
              🧠
            </div>
            <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-4 py-3">
              <div class="flex gap-1">
                <div
                  class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"
                  style="animation-delay: 0ms"
                ></div>
                <div
                  class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"
                  style="animation-delay: 150ms"
                ></div>
                <div
                  class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"
                  style="animation-delay: 300ms"
                ></div>
              </div>
            </div>
          </div>
        </div>

        <div class="p-4 border-t border-gray-200">
          <div class="flex gap-2">
            <input
              v-model="inputQuery"
              type="text"
              placeholder="Tanya tentang data historis event..."
              @keyup.enter="sendQuestion"
              class="flex-1 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            <button
              @click="sendQuestion"
              :disabled="!inputQuery.trim() || asking"
              class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-300 text-white px-5 py-2.5 rounded-xl text-sm font-medium"
            >
              Kirim
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose :deep(p) {
  margin: 0.25rem 0;
  line-height: 1.6;
}
.prose :deep(ul) {
  list-style: disc;
  padding-left: 1.25rem;
}
.prose :deep(strong) {
  font-weight: 600;
}
</style>
