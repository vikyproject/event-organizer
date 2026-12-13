<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const eventStore = useEventStore();
const selectedEventId = ref("");
const questions = ref([]);
const responses = ref([]);
const summary = ref(null);
const insight = ref("");
const loadingInsight = ref(false);
const showInsightPanel = ref(false);
const activeTab = ref("questions");

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  if (eventId) await fetchAll(eventId);
}

async function fetchAll(eventId) {
  const [qRes, rRes, sRes] = await Promise.all([
    api.get("/survey/questions", { params: { event_id: eventId } }),
    api.get("/survey/responses", { params: { event_id: eventId } }),
    api.get("/survey/summary", { params: { event_id: eventId } }),
  ]);
  questions.value = qRes.data.data;
  responses.value = rRes.data.data;
  summary.value = sRes.data.data;
}

async function generateDefault() {
  if (
    !confirm("Generate pertanyaan default? Pertanyaan yang ada akan diganti.")
  )
    return;
  await api.post("/survey/questions/default", {
    event_id: selectedEventId.value,
  });
  await fetchAll(selectedEventId.value);
}

function addQuestion() {
  questions.value.push({
    question: "",
    type: "rating",
    options: [],
    required: true,
    order: questions.value.length,
  });
}

function removeQuestion(index) {
  questions.value.splice(index, 1);
}

function addOption(q) {
  if (!q.options) q.options = [];
  q.options.push("Opsi baru");
}

async function saveQuestions() {
  try {
    await api.post("/survey/questions", {
      event_id: selectedEventId.value,
      questions: questions.value,
    });
    alert("✅ Pertanyaan tersimpan!");
    await fetchAll(selectedEventId.value);
  } catch (e) {
    alert("Gagal menyimpan");
  }
}

async function handleGenerateInsight() {
  showInsightPanel.value = true;
  loadingInsight.value = true;
  try {
    const res = await api.post("/survey/insight", {
      event_id: selectedEventId.value,
    });
    insight.value = res.data.data;
  } catch (e) {
    insight.value = e.response?.data?.message ?? "Gagal generate insight";
  } finally {
    loadingInsight.value = false;
  }
}

const renderedInsight = computed(() =>
  insight.value ? marked(insight.value) : "",
);

function getSurveyLink() {
  return `${window.location.origin}/survey/${selectedEventId.value}`;
}

function copyLink() {
  navigator.clipboard.writeText(getSurveyLink());
  alert("✅ Link survey disalin!");
}

const sentimentColors = {
  positive: "bg-green-100 text-green-700",
  neutral: "bg-gray-100 text-gray-600",
  negative: "bg-red-100 text-red-600",
};
const sentimentEmoji = { positive: "😊", neutral: "😐", negative: "😞" };
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">
        Feedback Survey & AI Sentiment
      </h1>
      <p class="text-gray-500 text-sm mt-1">
        Kumpulkan feedback peserta dengan analisis sentimen otomatis
      </p>
    </div>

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
      <!-- Summary -->
      <div v-if="summary" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Total Respons</p>
          <p class="text-3xl font-bold text-gray-800 mt-1">
            {{ summary.total_responses }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Rata-rata Rating</p>
          <p class="text-3xl font-bold text-indigo-600 mt-1">
            ⭐ {{ summary.avg_rating }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Sentimen Positif</p>
          <p class="text-3xl font-bold text-green-600 mt-1">
            {{ summary.sentiment_counts.positive }}
          </p>
        </div>
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
          <p class="text-sm text-gray-500">Sentimen Negatif</p>
          <p class="text-3xl font-bold text-red-500 mt-1">
            {{ summary.sentiment_counts.negative }}
          </p>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex gap-2 mb-4">
        <button
          @click="activeTab = 'questions'"
          :class="
            activeTab === 'questions'
              ? 'bg-indigo-600 text-white'
              : 'bg-white text-gray-600 border'
          "
          class="px-4 py-2 rounded-lg text-sm font-medium"
        >
          📝 Pertanyaan
        </button>
        <button
          @click="activeTab = 'responses'"
          :class="
            activeTab === 'responses'
              ? 'bg-indigo-600 text-white'
              : 'bg-white text-gray-600 border'
          "
          class="px-4 py-2 rounded-lg text-sm font-medium"
        >
          📊 Respons
        </button>
      </div>

      <!-- TAB QUESTIONS -->
      <template v-if="activeTab === 'questions'">
        <div class="flex gap-3 mb-4">
          <button
            @click="generateDefault"
            class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            ✨ Pakai Template Default
          </button>
          <button
            @click="addQuestion"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            + Tambah Pertanyaan
          </button>
          <button
            @click="copyLink"
            class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-sm font-medium px-4 py-2.5 rounded-lg ml-auto"
          >
            🔗 Salin Link Survey
          </button>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
          <div
            v-for="(q, i) in questions"
            :key="i"
            class="border border-gray-200 rounded-xl p-4"
          >
            <div class="flex items-start gap-3">
              <div class="flex-1 space-y-2">
                <input
                  v-model="q.question"
                  type="text"
                  placeholder="Tulis pertanyaan..."
                  class="w-full border-b border-gray-300 text-sm py-1 focus:outline-none focus:border-indigo-500"
                />
                <div class="flex items-center gap-3">
                  <select
                    v-model="q.type"
                    class="text-xs border border-gray-300 rounded px-2 py-1"
                  >
                    <option value="rating">⭐ Rating 1-5</option>
                    <option value="text">📝 Teks Bebas</option>
                    <option value="yes_no">✅ Ya/Tidak</option>
                    <option value="multiple_choice">📋 Pilihan Ganda</option>
                  </select>
                  <label class="flex items-center gap-1 text-xs text-gray-500">
                    <input type="checkbox" v-model="q.required" /> Wajib
                  </label>
                </div>
                <div v-if="q.type === 'multiple_choice'" class="space-y-1">
                  <input
                    v-for="(opt, oi) in q.options"
                    :key="oi"
                    v-model="q.options[oi]"
                    type="text"
                    class="w-full text-xs border-b border-dashed border-gray-200 py-0.5"
                  />
                  <button @click="addOption(q)" class="text-xs text-indigo-500">
                    + Tambah opsi
                  </button>
                </div>
              </div>
              <button
                @click="removeQuestion(i)"
                class="text-red-400 hover:text-red-600 text-xs"
              >
                ✕
              </button>
            </div>
          </div>
          <button
            @click="saveQuestions"
            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg text-sm"
          >
            💾 Simpan Pertanyaan
          </button>
        </div>
      </template>

      <!-- TAB RESPONSES -->
      <template v-if="activeTab === 'responses'">
        <button
          @click="handleGenerateInsight"
          class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg mb-4"
        >
          ✨ Generate AI Insight
        </button>

        <div
          v-if="showInsightPanel"
          class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
        >
          <div class="flex justify-between mb-3">
            <h3 class="font-medium text-gray-800">✨ AI Insight</h3>
            <button @click="showInsightPanel = false" class="text-gray-400">
              ✕
            </button>
          </div>
          <div v-if="loadingInsight" class="text-gray-400 text-sm">
            Menganalisis...
          </div>
          <div
            v-else
            class="prose prose-sm max-w-none"
            v-html="renderedInsight"
          ></div>
        </div>

        <div
          class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
        >
          <div
            v-if="responses.length === 0"
            class="text-center py-12 text-gray-400"
          >
            Belum ada respons
          </div>
          <div v-else class="divide-y divide-gray-100">
            <div v-for="r in responses" :key="r.id" class="p-4">
              <div class="flex justify-between items-start mb-2">
                <div>
                  <p class="text-sm font-medium text-gray-800">
                    {{ r.respondent_name }}
                  </p>
                  <p class="text-xs text-gray-400">{{ r.respondent_email }}</p>
                </div>
                <div class="flex items-center gap-2">
                  <span
                    v-if="r.overall_rating"
                    class="text-xs bg-yellow-50 text-yellow-700 px-2 py-1 rounded-full"
                    >⭐ {{ r.overall_rating }}</span
                  >
                  <span
                    v-if="r.sentiment"
                    :class="sentimentColors[r.sentiment]"
                    class="text-xs px-2 py-1 rounded-full font-medium"
                  >
                    {{ sentimentEmoji[r.sentiment] }} {{ r.sentiment }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </template>
  </div>
</template>

<style scoped>
.prose :deep(h2) {
  font-size: 1.1rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
}
.prose :deep(h3) {
  font-size: 1rem;
  font-weight: 600;
  margin: 0.75rem 0 0.25rem;
}
.prose :deep(p) {
  margin: 0.5rem 0;
  line-height: 1.7;
}
.prose :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
}
</style>
