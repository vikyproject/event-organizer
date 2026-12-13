<script setup>
import { ref, onMounted, computed } from "vue";
import { useRoute } from "vue-router";
import axios from "axios";

const route = useRoute();
const form = ref(null);
const loading = ref(true);
const answers = ref({});
const submitting = ref(false);
const result = ref(null);
const errors = ref({});
const fileInputs = ref({});

onMounted(async () => {
  try {
    const res = await axios.get(
      `http://localhost:8000/api/public/forms/${route.params.id}`,
    );
    form.value = res.data.data;

    // Init answers
    form.value.fields.forEach((field) => {
      if (field.type === "checkbox") {
        answers.value[field.field_key] = [];
      } else {
        answers.value[field.field_key] = "";
      }
    });
  } catch (e) {
    form.value = null;
  } finally {
    loading.value = false;
  }
});

async function handleSubmit() {
  errors.value = {};
  submitting.value = true;

  // Validasi client-side
  let hasError = false;
  form.value.fields.forEach((field) => {
    if (field.required && field.type !== "section") {
      if (field.type === "file") {
        if (!fileInputs.value[field.field_key]?.files?.length) {
          errors.value[field.field_key] = field.label + " wajib diisi";
          hasError = true;
        }
      } else {
        const val = answers.value[field.field_key];
        if (!val || (Array.isArray(val) && val.length === 0)) {
          errors.value[field.field_key] = field.label + " wajib diisi";
          hasError = true;
        }
      }
    }
  });

  if (hasError) {
    submitting.value = false;
    return;
  }

  try {
    // Pakai FormData untuk support file upload
    const formData = new FormData();

    // Tambahkan jawaban text
    Object.keys(answers.value).forEach((key) => {
      const val = answers.value[key];
      if (Array.isArray(val)) {
        val.forEach((v) => formData.append(`data[${key}][]`, v));
      } else {
        formData.append(`data[${key}]`, val);
      }
    });

    // Tambahkan files
    form.value.fields.forEach((field) => {
      if (field.type === "file") {
        const input = fileInputs.value[field.field_key];
        if (input?.files?.length) {
          formData.append(`files[${field.field_key}]`, input.files[0]);
        }
      }
    });

    const res = await axios.post(
      `http://localhost:8000/api/public/forms/${route.params.id}/submit`,
      formData,
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    result.value = res.data;
  } catch (e) {
    const errData = e.response?.data;
    if (errData?.errors) {
      errors.value = errData.errors;
    } else {
      result.value = {
        success: false,
        message: errData?.message ?? "Terjadi kesalahan",
      };
    }
  } finally {
    submitting.value = false;
  }
}

const progressPercent = computed(() => {
  if (!form.value?.fields) return 0;
  const fields = form.value.fields.filter(
    (f) => f.type !== "section" && f.required,
  );
  if (fields.length === 0) return 100;
  const filled = fields.filter((f) => {
    const val = answers.value[f.field_key];
    return (
      val &&
      (Array.isArray(val) ? val.length > 0 : val.toString().trim() !== "")
    );
  }).length;
  return Math.round((filled / fields.length) * 100);
});
</script>

<template>
  <div class="min-h-screen bg-gray-100 py-8 px-4">
    <!-- Loading -->
    <div v-if="loading" class="flex items-center justify-center min-h-screen">
      <div
        class="w-8 h-8 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
      ></div>
    </div>

    <!-- Form not found -->
    <div v-else-if="!form" class="max-w-lg mx-auto text-center py-16">
      <p class="text-5xl mb-4">😔</p>
      <h2 class="text-xl font-bold text-gray-800">Form tidak ditemukan</h2>
      <p class="text-gray-500 mt-2">
        Form mungkin sudah ditutup atau tidak tersedia
      </p>
    </div>

    <!-- Success Result -->
    <div v-else-if="result?.success" class="max-w-lg mx-auto">
      <div class="bg-white rounded-2xl shadow-sm p-8 text-center">
        <div
          class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4"
        >
          <span class="text-4xl">✅</span>
        </div>
        <h2 class="text-xl font-bold text-gray-800 mb-2">Berhasil!</h2>
        <p class="text-gray-500 text-sm">{{ result.message }}</p>

        <!-- QR Code -->
        <div v-if="result.qr_image" class="mt-6">
          <div class="bg-gray-50 rounded-2xl p-6 inline-block">
            <img
              :src="result.qr_image"
              alt="QR Code"
              class="w-44 h-44 mx-auto"
            />
            <p class="font-mono text-sm text-gray-600 mt-3 font-medium">
              {{ result.qr_code }}
            </p>
          </div>
          <p class="text-xs text-gray-400 mt-3">
            📸 Screenshot atau download QR Code ini untuk check-in
          </p>
          <button
            @click="
              () => {
                const a = document.createElement('a');
                a.href = result.qr_image;
                a.download = 'qrcode-' + result.qr_code + '.png';
                a.click();
              }
            "
            class="mt-3 text-sm text-indigo-600 hover:underline font-medium"
          >
            ⬇️ Download QR Code
          </button>
        </div>

        <div class="mt-6 bg-indigo-50 rounded-xl p-4 text-sm text-indigo-700">
          <p>
            Kode kamu: <strong class="font-mono">{{ result.qr_code }}</strong>
          </p>
          <p class="text-xs mt-1 text-indigo-500">
            Simpan kode ini sebagai backup
          </p>
        </div>
      </div>
    </div>

    <!-- Form -->
    <div v-else class="max-w-2xl mx-auto">
      <!-- Form Header Card -->
      <div class="bg-indigo-600 rounded-t-2xl p-6 text-white">
        <h1 class="text-2xl font-bold">{{ form.title }}</h1>
        <p v-if="form.description" class="text-indigo-200 text-sm mt-2">
          {{ form.description }}
        </p>

        <!-- Progress -->
        <div class="mt-4">
          <div class="flex justify-between text-xs text-indigo-200 mb-1">
            <span>Progress</span>
            <span>{{ progressPercent }}%</span>
          </div>
          <div class="w-full bg-indigo-700 rounded-full h-1.5">
            <div
              class="bg-white h-1.5 rounded-full transition-all"
              :style="{ width: progressPercent + '%' }"
            ></div>
          </div>
        </div>
      </div>

      <!-- Error global -->
      <div
        v-if="result && !result.success"
        class="bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-600 mx-0"
      >
        ❌ {{ result.message }}
      </div>

      <!-- Fields -->
      <div class="bg-white shadow-sm space-y-0">
        <div
          v-for="(field, index) in form.fields"
          :key="field.id"
          :class="
            field.type === 'section'
              ? 'bg-gray-50 border-t-2 border-indigo-200'
              : 'border-b border-gray-100'
          "
          class="px-6 py-5"
        >
          <!-- Section Header -->
          <template v-if="field.type === 'section'">
            <h3 class="font-bold text-gray-800 text-base">{{ field.label }}</h3>
            <p v-if="field.helper_text" class="text-sm text-gray-500 mt-0.5">
              {{ field.helper_text }}
            </p>
          </template>

          <!-- Regular Field -->
          <template v-else>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ field.label }}
              <span v-if="field.required" class="text-red-500 ml-0.5">*</span>
            </label>

            <!-- Text, Email, Number, Phone -->
            <input
              v-if="['text', 'email', 'number', 'phone'].includes(field.type)"
              v-model="answers[field.field_key]"
              :type="field.type === 'phone' ? 'tel' : field.type"
              :placeholder="field.placeholder"
              :class="
                errors[field.field_key]
                  ? 'border-red-300 focus:ring-red-400'
                  : 'border-gray-300 focus:ring-indigo-500'
              "
              class="w-full border rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2"
            />

            <!-- Textarea -->
            <textarea
              v-else-if="field.type === 'textarea'"
              v-model="answers[field.field_key]"
              :placeholder="field.placeholder"
              rows="3"
              :class="
                errors[field.field_key]
                  ? 'border-red-300 focus:ring-red-400'
                  : 'border-gray-300 focus:ring-indigo-500'
              "
              class="w-full border rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 resize-none"
            ></textarea>

            <!-- Date -->
            <input
              v-else-if="field.type === 'date'"
              v-model="answers[field.field_key]"
              type="date"
              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />

            <!-- Select -->
            <select
              v-else-if="field.type === 'select'"
              v-model="answers[field.field_key]"
              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="">-- Pilih --</option>
              <option v-for="opt in field.options" :key="opt" :value="opt">
                {{ opt }}
              </option>
            </select>

            <!-- Radio -->
            <div v-else-if="field.type === 'radio'" class="space-y-2">
              <label
                v-for="opt in field.options"
                :key="opt"
                class="flex items-center gap-3 cursor-pointer p-2 rounded-lg hover:bg-gray-50"
              >
                <input
                  type="radio"
                  :name="field.field_key"
                  :value="opt"
                  v-model="answers[field.field_key]"
                  class="w-4 h-4 text-indigo-600"
                />
                <span class="text-sm text-gray-700">{{ opt }}</span>
              </label>
            </div>

            <!-- Checkbox -->
            <div v-else-if="field.type === 'checkbox'" class="space-y-2">
              <label
                v-for="opt in field.options"
                :key="opt"
                class="flex items-center gap-3 cursor-pointer p-2 rounded-lg hover:bg-gray-50"
              >
                <input
                  type="checkbox"
                  :value="opt"
                  v-model="answers[field.field_key]"
                  class="w-4 h-4 text-indigo-600 rounded"
                />
                <span class="text-sm text-gray-700">{{ opt }}</span>
              </label>
            </div>

            <!-- File Upload -->
            <div v-else-if="field.type === 'file'">
              <div
                class="border-2 border-dashed rounded-xl p-5 text-center transition-colors"
                :class="
                  fileInputs[field.field_key]?.files?.length
                    ? 'border-indigo-300 bg-indigo-50'
                    : 'border-gray-300 hover:border-indigo-300'
                "
              >
                <input
                  type="file"
                  :ref="
                    (el) => {
                      if (el) fileInputs[field.field_key] = el;
                    }
                  "
                  accept="image/*,video/*,audio/*,.pdf"
                  @change="() => {}"
                  class="hidden"
                  :id="'file_' + field.field_key"
                />

                <label :for="'file_' + field.field_key" class="cursor-pointer">
                  <div v-if="!fileInputs[field.field_key]?.files?.length">
                    <p class="text-3xl mb-2">📎</p>
                    <p class="text-sm font-medium text-gray-600">
                      Klik untuk upload file
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                      Foto, Video, Audio, PDF — Max 50MB
                    </p>
                  </div>
                  <div v-else class="text-indigo-700">
                    <p class="text-2xl mb-1">✅</p>
                    <p class="text-sm font-medium">
                      {{ fileInputs[field.field_key]?.files[0]?.name }}
                    </p>
                    <p class="text-xs text-indigo-400 mt-0.5">
                      {{
                        (
                          fileInputs[field.field_key]?.files[0]?.size /
                          1024 /
                          1024
                        ).toFixed(2)
                      }}
                      MB
                    </p>
                    <p class="text-xs text-indigo-500 mt-1 underline">
                      Ganti file
                    </p>
                  </div>
                </label>
              </div>
            </div>

            <!-- Helper text -->
            <p
              v-if="field.helper_text && !errors[field.field_key]"
              class="text-xs text-gray-400 mt-1.5"
            >
              {{ field.helper_text }}
            </p>

            <!-- Error -->
            <p
              v-if="errors[field.field_key]"
              class="text-xs text-red-500 mt-1.5"
            >
              ⚠️ {{ errors[field.field_key] }}
            </p>
          </template>
        </div>
      </div>

      <div class="border-t border-gray-100 pt-4">
        <label class="block text-xs font-medium text-gray-600 mb-1">
          Kode Referral (opsional)
        </label>
        <input
          v-model="referralCode"
          type="text"
          placeholder="Masukkan kode referral teman"
          class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
        />
        <p class="text-xs text-gray-400 mt-1">
          Punya kode referral dari teman? Masukkan untuk dapat poin bonus!
        </p>
      </div>

      <!-- Submit -->
      <div class="bg-white rounded-b-2xl shadow-sm p-6">
        <button
          @click="handleSubmit"
          :disabled="submitting"
          class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-semibold py-3.5 rounded-xl text-sm transition-colors"
        >
          {{ submitting ? "⏳ Mengirim..." : "🚀 Submit Form" }}
        </button>
        <p class="text-center text-xs text-gray-400 mt-3">
          Pastikan semua data yang kamu isi sudah benar sebelum submit
        </p>
      </div>
    </div>
  </div>
</template>
