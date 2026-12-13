<script setup>
import { ref, onMounted, nextTick } from "vue";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const messages = ref([]);
const inputMessage = ref("");
const loading = ref(false);
const messagesContainer = ref(null);

const suggestedQuestions = [
  "Kapan event ini diadakan?",
  "Di mana lokasi event?",
  "Berapa kuota peserta?",
  "Ada tournament apa saja?",
  "Siapa penyelenggara event ini?",
  "Bagaimana cara check-in?",
];

onMounted(async () => {
  await eventStore.fetchEvents();
});

function selectEvent(eventId) {
  selectedEventId.value = eventId;
  messages.value = [];
  if (eventId) {
    const event = eventStore.events.find((e) => e.id == eventId);
    messages.value.push({
      role: "assistant",
      content: `Halo! 👋 Saya adalah asisten AI untuk **${event?.name}**. Silakan tanyakan apa saja tentang event ini!`,
      timestamp: new Date(),
    });
  }
}

async function sendMessage(text = null) {
  const messageText = text ?? inputMessage.value.trim();
  if (!messageText || !selectedEventId.value) return;

  // Tambahkan pesan user
  messages.value.push({
    role: "user",
    content: messageText,
    timestamp: new Date(),
  });

  inputMessage.value = "";
  loading.value = true;
  await scrollToBottom();

  // Build history (tanpa pesan pertama dari assistant)
  const history = messages.value
    .slice(1) // skip greeting
    .slice(0, -1) // skip pesan user yang baru saja ditambahkan
    .map((m) => ({
      role: m.role === "user" ? "user" : "assistant",
      content: m.content,
    }));

  try {
    const res = await api.post("/chatbot", {
      event_id: selectedEventId.value,
      message: messageText,
      history,
    });

    messages.value.push({
      role: "assistant",
      content: res.data.message,
      timestamp: new Date(),
    });
  } catch (e) {
    messages.value.push({
      role: "assistant",
      content: "Maaf, terjadi kesalahan. Silakan coba lagi. 🙏",
      timestamp: new Date(),
      error: true,
    });
  } finally {
    loading.value = false;
    await scrollToBottom();
  }
}

async function scrollToBottom() {
  await nextTick();
  if (messagesContainer.value) {
    messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
  }
}

function formatTime(date) {
  return new Date(date).toLocaleTimeString("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
  });
}

// Render markdown sederhana
function renderMarkdown(text) {
  return text
    .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>")
    .replace(/\*(.*?)\*/g, "<em>$1</em>")
    .replace(/\n/g, "<br>");
}
</script>

<template>
  <div class="p-8 h-full">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">AI Chatbot</h1>
      <p class="text-gray-500 text-sm mt-1">
        Asisten AI untuk menjawab pertanyaan peserta event
      </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 h-[calc(100vh-220px)]">
      <!-- Sidebar -->
      <div class="lg:col-span-1 space-y-4">
        <!-- Pilih Event -->
        <div class="bg-white rounded-2xl border border-gray-200 p-4">
          <label class="block text-sm font-medium text-gray-700 mb-2"
            >Pilih Event</label
          >
          <select
            @change="selectEvent($event.target.value)"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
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

        <!-- Pertanyaan Umum -->
        <div
          class="bg-white rounded-2xl border border-gray-200 p-4"
          v-if="selectedEventId"
        >
          <p class="text-sm font-medium text-gray-700 mb-3">
            💡 Pertanyaan Umum
          </p>
          <div class="space-y-2">
            <button
              v-for="q in suggestedQuestions"
              :key="q"
              @click="sendMessage(q)"
              :disabled="loading"
              class="w-full text-left text-xs text-indigo-600 hover:bg-indigo-50 px-3 py-2 rounded-lg transition-colors border border-indigo-100 disabled:opacity-50"
            >
              {{ q }}
            </button>
          </div>
        </div>

        <!-- Info -->
        <div class="bg-indigo-50 rounded-2xl border border-indigo-100 p-4">
          <p class="text-xs text-indigo-600 font-medium mb-1">ℹ️ Info</p>
          <p class="text-xs text-indigo-500">
            Chatbot mengambil data langsung dari database event yang dipilih.
          </p>
        </div>
      </div>

      <!-- Chat Area -->
      <div
        class="lg:col-span-3 bg-white rounded-2xl border border-gray-200 flex flex-col"
      >
        <!-- Header -->
        <div class="p-4 border-b border-gray-200 flex items-center gap-3">
          <div
            class="w-9 h-9 bg-indigo-600 rounded-xl flex items-center justify-center"
          >
            <span class="text-white text-sm">🤖</span>
          </div>
          <div>
            <p class="font-medium text-gray-800">Event Assistant</p>
            <p class="text-xs text-green-500 flex items-center gap-1">
              <span
                class="w-1.5 h-1.5 bg-green-500 rounded-full inline-block"
              ></span>
              Online
            </p>
          </div>
        </div>

        <!-- Messages -->
        <div
          ref="messagesContainer"
          class="flex-1 overflow-y-auto p-4 space-y-4"
        >
          <!-- Empty state -->
          <div
            v-if="!selectedEventId"
            class="flex flex-col items-center justify-center h-full text-center gap-3"
          >
            <span class="text-5xl">🤖</span>
            <p class="text-gray-400">Pilih event untuk memulai chat</p>
          </div>

          <!-- Messages -->
          <template v-else>
            <div
              v-for="(msg, i) in messages"
              :key="i"
              :class="
                msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'
              "
            >
              <!-- Avatar assistant -->
              <div
                v-if="msg.role === 'assistant'"
                class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center mr-2 mt-1 shrink-0"
              >
                <span class="text-xs">🤖</span>
              </div>

              <!-- Bubble -->
              <div class="max-w-[75%]">
                <div
                  :class="
                    msg.role === 'user'
                      ? 'bg-indigo-600 text-white rounded-2xl rounded-tr-sm'
                      : msg.error
                        ? 'bg-red-50 text-red-600 border border-red-100 rounded-2xl rounded-tl-sm'
                        : 'bg-gray-100 text-gray-800 rounded-2xl rounded-tl-sm'
                  "
                  class="px-4 py-3 text-sm"
                >
                  <span v-html="renderMarkdown(msg.content)"></span>
                </div>
                <p
                  class="text-xs text-gray-400 mt-1"
                  :class="msg.role === 'user' ? 'text-right' : 'text-left'"
                >
                  {{ formatTime(msg.timestamp) }}
                </p>
              </div>

              <!-- Avatar user -->
              <div
                v-if="msg.role === 'user'"
                class="w-7 h-7 bg-indigo-600 rounded-full flex items-center justify-center ml-2 mt-1 shrink-0"
              >
                <span class="text-white text-xs font-bold">U</span>
              </div>
            </div>

            <!-- Loading bubble -->
            <div v-if="loading" class="flex justify-start">
              <div
                class="w-7 h-7 bg-indigo-100 rounded-full flex items-center justify-center mr-2 mt-1"
              >
                <span class="text-xs">🤖</span>
              </div>
              <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-4 py-3">
                <div class="flex gap-1 items-center">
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
          </template>
        </div>

        <!-- Input -->
        <div class="p-4 border-t border-gray-200">
          <div class="flex gap-3">
            <input
              v-model="inputMessage"
              type="text"
              placeholder="Tulis pertanyaan kamu..."
              :disabled="!selectedEventId || loading"
              class="flex-1 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-400"
              @keyup.enter="sendMessage()"
            />
            <button
              @click="sendMessage()"
              :disabled="!inputMessage.trim() || !selectedEventId || loading"
              class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-300 text-white px-4 py-2.5 rounded-xl transition-colors text-sm font-medium"
            >
              Kirim
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
