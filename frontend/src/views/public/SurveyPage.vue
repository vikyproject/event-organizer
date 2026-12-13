<script setup>
import { ref, onMounted } from "vue";
import { useRoute } from "vue-router";
import axios from "axios";

const route = useRoute();
const questions = ref([]);
const answers = ref({});
const name = ref("");
const email = ref("");
const submitted = ref(false);
const loading = ref(true);
const submitting = ref(false);

onMounted(async () => {
  const res = await axios.get(
    `http://localhost:8000/api/public/events/${route.params.eventId}/survey-questions`,
  );
  questions.value = res.data.data;
  loading.value = false;
});

async function handleSubmit() {
  submitting.value = true;
  try {
    await axios.post(
      `http://localhost:8000/api/public/events/${route.params.eventId}/survey-response`,
      {
        respondent_name: name.value,
        respondent_email: email.value,
        answers: answers.value,
      },
    );
    submitted.value = true;
  } catch (e) {
    alert("Gagal mengirim feedback");
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="min-h-screen bg-gray-50 py-10 px-4">
    <div class="max-w-xl mx-auto">
      <div v-if="submitted" class="bg-white rounded-2xl p-8 text-center">
        <p class="text-5xl mb-4">🙏</p>
        <h2 class="text-xl font-bold text-gray-800">Terima Kasih!</h2>
        <p class="text-gray-500 mt-2">
          Feedback kamu sangat berarti untuk kami.
        </p>
      </div>

      <div v-else-if="loading" class="text-center text-gray-400 py-12">
        Memuat survey...
      </div>

      <div v-else class="bg-white rounded-2xl overflow-hidden">
        <div class="bg-indigo-600 p-6 text-white">
          <h1 class="text-xl font-bold">📋 Survey Kepuasan Peserta</h1>
          <p class="text-indigo-200 text-sm mt-1">
            Bantu kami menjadi lebih baik dengan feedback kamu
          </p>
        </div>

        <div class="p-6 space-y-5">
          <input
            v-model="name"
            type="text"
            placeholder="Nama (opsional)"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <input
            v-model="email"
            type="email"
            placeholder="Email (opsional)"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />

          <div
            v-for="q in questions"
            :key="q.id"
            class="border-t border-gray-100 pt-4"
          >
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ q.question }}
              <span v-if="q.required" class="text-red-500">*</span>
            </label>

            <div v-if="q.type === 'rating'" class="flex gap-2">
              <button
                v-for="n in 5"
                :key="n"
                @click="answers[q.id] = n"
                :class="
                  answers[q.id] >= n ? 'text-yellow-400' : 'text-gray-200'
                "
                class="text-3xl"
              >
                ★
              </button>
            </div>

            <textarea
              v-else-if="q.type === 'text'"
              v-model="answers[q.id]"
              rows="3"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            ></textarea>

            <div v-else-if="q.type === 'yes_no'" class="flex gap-3">
              <button
                @click="answers[q.id] = 'Ya'"
                :class="
                  answers[q.id] === 'Ya'
                    ? 'bg-indigo-600 text-white'
                    : 'bg-gray-100'
                "
                class="px-4 py-2 rounded-lg text-sm"
              >
                Ya
              </button>
              <button
                @click="answers[q.id] = 'Tidak'"
                :class="
                  answers[q.id] === 'Tidak'
                    ? 'bg-indigo-600 text-white'
                    : 'bg-gray-100'
                "
                class="px-4 py-2 rounded-lg text-sm"
              >
                Tidak
              </button>
            </div>

            <select
              v-else-if="q.type === 'multiple_choice'"
              v-model="answers[q.id]"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
            >
              <option value="">-- Pilih --</option>
              <option v-for="opt in q.options" :key="opt" :value="opt">
                {{ opt }}
              </option>
            </select>
          </div>

          <button
            @click="handleSubmit"
            :disabled="submitting"
            class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-semibold py-3 rounded-xl text-sm"
          >
            {{ submitting ? "Mengirim..." : "🚀 Kirim Feedback" }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
