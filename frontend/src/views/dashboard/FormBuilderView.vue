<script setup>
import { ref, onMounted, computed } from "vue";
import { useFormBuilderStore } from "@/stores/formBuilder";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const formStore = useFormBuilderStore();
const eventStore = useEventStore();

const selectedEventId = ref("");
const activeView = ref("list"); // list | builder | submissions | verify
const selectedForm = ref(null);
const showCreateModal = ref(false);

// Form builder state
const builderFields = ref([]);
const dragIndex = ref(null);

// Verify state
const verifyMode = ref("qr");
const verifyInput = ref("");
const verifyName = ref("");
const verifyResult = ref(null);
const verifyLoading = ref(false);

const createFormData = ref({
  event_id: "",
  title: "",
  description: "",
  type: "participant",
  generate_qr: true,
  quota: 0,
  closes_at: "",
});

const fieldTypes = [
  { type: "text", label: "Text", icon: "📝" },
  { type: "email", label: "Email", icon: "📧" },
  { type: "number", label: "Number", icon: "🔢" },
  { type: "phone", label: "Phone", icon: "📱" },
  { type: "textarea", label: "Textarea", icon: "📄" },
  { type: "select", label: "Dropdown", icon: "📋" },
  { type: "radio", label: "Radio", icon: "🔘" },
  { type: "checkbox", label: "Checkbox", icon: "☑️" },
  { type: "date", label: "Date", icon: "📅" },
  { type: "file", label: "Upload File", icon: "📎" },
  { type: "section", label: "Section", icon: "📌" },
];

const typeLabels = {
  participant: "🎫 Peserta",
  visitor: "👤 Pengunjung",
  volunteer: "🙋 Volunteer",
  sponsor: "💼 Sponsor",
  custom: "⚙️ Custom",
};

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  createFormData.value.event_id = eventId;
  await formStore.fetchForms(eventId);
}

async function handleCreateForm() {
  try {
    const form = await formStore.createForm(createFormData.value);
    showCreateModal.value = false;
    openBuilder(form);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal membuat form");
  }
}

function openBuilder(form) {
  selectedForm.value = form;
  activeView.value = "builder";
  builderFields.value = form.fields?.map((f) => ({ ...f })) ?? [];
}

async function openSubmissions(form) {
  selectedForm.value = form;
  activeView.value = "submissions";
  await formStore.fetchSubmissions(form.id);
}

function addField(type) {
  const newField = {
    id: Date.now(),
    label: type === "section" ? "Section Header" : "Field baru",
    type,
    required: false,
    placeholder: "",
    helper_text: "",
    options: ["select", "radio", "checkbox"].includes(type)
      ? ["Opsi 1", "Opsi 2"]
      : null,
    order: builderFields.value.length,
    _isNew: true,
  };
  builderFields.value.push(newField);
}

function removeField(index) {
  builderFields.value.splice(index, 1);
}

function moveField(from, to) {
  const field = builderFields.value.splice(from, 1)[0];
  builderFields.value.splice(to, 0, field);
}

function addOption(field) {
  if (!field.options) field.options = [];
  field.options.push("Opsi baru");
}

function removeOption(field, index) {
  field.options.splice(index, 1);
}

async function saveFields() {
  try {
    const fields = builderFields.value.map((f, i) => ({
      label: f.label,
      type: f.type,
      required: f.required,
      placeholder: f.placeholder,
      helper_text: f.helper_text,
      options: f.options,
      order: i,
    }));
    await formStore.saveFields(selectedForm.value.id, fields);
    await formStore.fetchForms(selectedEventId.value);
    alert("✅ Form berhasil disimpan!");
  } catch (e) {
    alert("Gagal menyimpan: " + (e.response?.data?.message ?? e.message));
  }
}

async function handleVerify() {
  verifyLoading.value = true;
  verifyResult.value = null;
  try {
    const payload =
      verifyMode.value === "qr"
        ? { type: "qr", qr_code: verifyInput.value }
        : {
            type: "manual",
            name: verifyName.value,
            form_id: selectedForm.value?.id,
          };

    verifyResult.value = await formStore.verify(payload);
  } catch (e) {
    verifyResult.value = {
      success: false,
      message: e.response?.data?.message ?? "Verifikasi gagal",
    };
  } finally {
    verifyLoading.value = false;
  }
}

function getFormLink(formId) {
  return `${window.location.origin}/form/${formId}`;
}

function copyLink(formId) {
  navigator.clipboard.writeText(getFormLink(formId));
  alert("✅ Link form disalin!");
}

async function exportSubmissions(form) {
  window.open(`http://localhost:8000/api/forms/${form.id}/export`, "_blank");
}

const submissionCount = computed(() => formStore.submissions.length);
const verifiedCount = computed(
  () => formStore.submissions.filter((s) => s.status === "verified").length,
);
</script>

<template>
  <div class="p-8">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
      <div>
        <div class="flex items-center gap-2">
          <button
            v-if="activeView !== 'list'"
            @click="
              activeView = 'list';
              selectedForm = null;
            "
            class="text-gray-400 hover:text-gray-600 text-sm flex items-center gap-1"
          >
            ← Kembali
          </button>
          <h1 class="text-2xl font-bold text-gray-800">
            {{
              activeView === "list"
                ? "Form Builder"
                : activeView === "builder"
                  ? "🛠️ Edit Form: " + selectedForm?.title
                  : activeView === "submissions"
                    ? "📊 Submissions: " + selectedForm?.title
                    : "✅ Verifikasi"
            }}
          </h1>
        </div>
        <p class="text-gray-500 text-sm mt-1">
          Buat form pendaftaran custom untuk event
        </p>
      </div>
    </div>

    <!-- Pilih Event -->
    <div
      v-if="activeView === 'list'"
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
        <option
          v-for="event in eventStore.events"
          :key="event.id"
          :value="event.id"
        >
          {{ event.name }}
        </option>
      </select>
    </div>

    <!-- ==================== LIST VIEW ==================== -->
    <template v-if="activeView === 'list' && selectedEventId">
      <div class="flex justify-between items-center mb-4">
        <p class="text-sm text-gray-500">{{ formStore.forms.length }} form</p>
        <button
          @click="showCreateModal = true"
          class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
        >
          + Buat Form Baru
        </button>
      </div>

      <div
        v-if="formStore.forms.length === 0"
        class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
      >
        <p class="text-4xl mb-3">📋</p>
        <p class="text-gray-400">Belum ada form. Buat form pertama!</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div
          v-for="form in formStore.forms"
          :key="form.id"
          class="bg-white rounded-2xl border border-gray-200 p-5 hover:shadow-md transition-shadow"
        >
          <div class="flex items-start justify-between mb-3">
            <div>
              <h3 class="font-bold text-gray-800">{{ form.title }}</h3>
              <span class="text-xs text-gray-500">{{
                typeLabels[form.type]
              }}</span>
            </div>
            <span
              :class="
                form.is_active
                  ? 'bg-green-100 text-green-700'
                  : 'bg-red-100 text-red-600'
              "
              class="text-xs px-2 py-0.5 rounded-full font-medium"
            >
              {{ form.is_active ? "Aktif" : "Nonaktif" }}
            </span>
          </div>

          <div class="flex gap-3 text-center mb-4">
            <div class="flex-1 bg-gray-50 rounded-lg p-2">
              <p class="text-xs text-gray-400">Fields</p>
              <p class="font-bold text-gray-700">
                {{ form.fields?.length ?? 0 }}
              </p>
            </div>
            <div class="flex-1 bg-gray-50 rounded-lg p-2">
              <p class="text-xs text-gray-400">Submissions</p>
              <p class="font-bold text-indigo-600">
                {{ form.submissions_count }}
              </p>
            </div>
            <div class="flex-1 bg-gray-50 rounded-lg p-2">
              <p class="text-xs text-gray-400">QR</p>
              <p class="font-bold text-gray-700">
                {{ form.generate_qr ? "✅" : "❌" }}
              </p>
            </div>
          </div>

          <!-- Link form -->
          <div
            class="flex items-center gap-2 bg-gray-50 rounded-lg px-3 py-2 mb-3"
          >
            <p class="text-xs text-gray-500 truncate flex-1">
              /form/{{ form.id }}
            </p>
            <button
              @click="copyLink(form.id)"
              class="text-xs text-indigo-600 hover:text-indigo-800 font-medium shrink-0"
            >
              Salin
            </button>
          </div>

          <div class="grid grid-cols-2 gap-2">
            <button
              @click="openBuilder(form)"
              class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium py-2 rounded-lg"
            >
              🛠️ Edit Form
            </button>
            <button
              @click="openSubmissions(form)"
              class="bg-green-50 hover:bg-green-100 text-green-700 text-xs font-medium py-2 rounded-lg"
            >
              📊 Submissions
            </button>
            <button
              @click="
                activeView = 'verify';
                selectedForm = form;
              "
              class="bg-yellow-50 hover:bg-yellow-100 text-yellow-700 text-xs font-medium py-2 rounded-lg"
            >
              ✅ Verifikasi
            </button>
            <button
              @click="formStore.deleteForm(form.id)"
              class="bg-red-50 hover:bg-red-100 text-red-600 text-xs font-medium py-2 rounded-lg"
            >
              🗑️ Hapus
            </button>
          </div>
        </div>
      </div>
    </template>

    <!-- ==================== BUILDER VIEW ==================== -->
    <template v-if="activeView === 'builder' && selectedForm">
      <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Field Palette -->
        <div class="lg:col-span-1">
          <div
            class="bg-white rounded-2xl border border-gray-200 p-4 sticky top-4"
          >
            <h3 class="font-semibold text-gray-700 text-sm mb-3">
              ➕ Tambah Field
            </h3>
            <div class="space-y-1.5">
              <button
                v-for="ft in fieldTypes"
                :key="ft.type"
                @click="addField(ft.type)"
                class="w-full text-left px-3 py-2 text-sm text-gray-600 hover:bg-indigo-50 hover:text-indigo-700 rounded-lg transition-colors flex items-center gap-2"
              >
                <span>{{ ft.icon }}</span> {{ ft.label }}
              </button>
            </div>
          </div>
        </div>

        <!-- Builder Canvas -->
        <div class="lg:col-span-2">
          <div
            class="bg-white rounded-2xl border border-gray-200 overflow-hidden"
          >
            <!-- Form Header -->
            <div class="bg-indigo-600 p-6 text-white">
              <h2 class="text-xl font-bold">{{ selectedForm.title }}</h2>
              <p
                v-if="selectedForm.description"
                class="text-indigo-200 text-sm mt-1"
              >
                {{ selectedForm.description }}
              </p>
            </div>

            <!-- Fields -->
            <div class="p-4 space-y-3 min-h-64">
              <div
                v-if="builderFields.length === 0"
                class="text-center py-12 text-gray-300 border-2 border-dashed border-gray-200 rounded-xl"
              >
                <p class="text-3xl mb-2">📋</p>
                <p class="text-sm">
                  Klik field di sebelah kiri untuk menambahkan
                </p>
              </div>

              <div
                v-for="(field, index) in builderFields"
                :key="field.id ?? index"
                class="border border-gray-200 rounded-xl p-4 bg-gray-50 hover:border-indigo-300 transition-colors group"
              >
                <!-- Section Header -->
                <template v-if="field.type === 'section'">
                  <div class="flex items-center gap-2">
                    <input
                      v-model="field.label"
                      type="text"
                      class="flex-1 text-lg font-bold bg-transparent border-b border-gray-300 focus:outline-none focus:border-indigo-500 pb-1"
                      placeholder="Judul Section"
                    />
                    <button
                      @click="removeField(index)"
                      class="opacity-0 group-hover:opacity-100 text-red-400 hover:text-red-600 text-xs"
                    >
                      ✕
                    </button>
                  </div>
                </template>

                <!-- Regular Field -->
                <template v-else>
                  <div class="flex items-start justify-between gap-2 mb-3">
                    <div class="flex-1 space-y-2">
                      <div class="flex items-center gap-2">
                        <input
                          v-model="field.label"
                          type="text"
                          class="flex-1 text-sm font-medium bg-transparent border-b border-gray-300 focus:outline-none focus:border-indigo-500 pb-0.5"
                          :placeholder="'Label field (' + field.type + ')'"
                        />
                        <label
                          class="flex items-center gap-1 text-xs text-gray-500 cursor-pointer"
                        >
                          <input
                            v-model="field.required"
                            type="checkbox"
                            class="w-3 h-3"
                          />
                          Wajib
                        </label>
                      </div>
                      <input
                        v-model="field.placeholder"
                        type="text"
                        class="w-full text-xs text-gray-400 bg-transparent border-b border-dashed border-gray-200 focus:outline-none focus:border-indigo-400 pb-0.5"
                        placeholder="Placeholder (opsional)"
                      />
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                      <button
                        @click="index > 0 && moveField(index, index - 1)"
                        class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-gray-600 text-xs p-1"
                      >
                        ↑
                      </button>
                      <button
                        @click="
                          index < builderFields.length - 1 &&
                          moveField(index, index + 1)
                        "
                        class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-gray-600 text-xs p-1"
                      >
                        ↓
                      </button>
                      <button
                        @click="removeField(index)"
                        class="opacity-0 group-hover:opacity-100 text-red-400 hover:text-red-600 text-xs p-1"
                      >
                        ✕
                      </button>
                    </div>
                  </div>

                  <!-- Preview Input -->
                  <div class="pointer-events-none">
                    <input
                      v-if="
                        ['text', 'email', 'number', 'phone'].includes(
                          field.type,
                        )
                      "
                      type="text"
                      :placeholder="field.placeholder || field.label"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white"
                    />
                    <textarea
                      v-else-if="field.type === 'textarea'"
                      rows="2"
                      :placeholder="field.placeholder || field.label"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white"
                    ></textarea>
                    <input
                      v-else-if="field.type === 'date'"
                      type="date"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white"
                    />
                    <div
                      v-else-if="field.type === 'file'"
                      class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center bg-white"
                    >
                      <p class="text-2xl mb-1">📎</p>
                      <p class="text-xs text-gray-400">
                        Upload: Foto, Video, Audio, PDF
                      </p>
                      <p class="text-xs text-gray-300 mt-0.5">
                        Max 50MB per file
                      </p>
                    </div>
                    <div
                      v-else-if="
                        ['select', 'radio', 'checkbox'].includes(field.type)
                      "
                      class="space-y-1"
                    >
                      <!-- Options editor -->
                      <div
                        v-for="(opt, oi) in field.options"
                        :key="oi"
                        class="flex items-center gap-2 pointer-events-auto"
                      >
                        <input
                          v-if="field.type === 'radio'"
                          type="radio"
                          disabled
                        />
                        <input
                          v-else-if="field.type === 'checkbox'"
                          type="checkbox"
                          disabled
                        />
                        <input
                          v-model="field.options[oi]"
                          type="text"
                          class="flex-1 text-sm border-b border-dashed border-gray-300 bg-transparent focus:outline-none"
                        />
                        <button
                          @click="removeOption(field, oi)"
                          class="text-red-300 hover:text-red-500 text-xs"
                        >
                          ✕
                        </button>
                      </div>
                      <button
                        @click="addOption(field)"
                        class="pointer-events-auto text-xs text-indigo-500 hover:text-indigo-700 mt-1"
                      >
                        + Tambah opsi
                      </button>
                    </div>
                  </div>

                  <!-- Helper text -->
                  <input
                    v-model="field.helper_text"
                    type="text"
                    class="w-full text-xs text-gray-400 bg-transparent mt-2 focus:outline-none border-b border-dashed border-gray-100 focus:border-indigo-300"
                    placeholder="Helper text (opsional)"
                  />
                </template>
              </div>
            </div>

            <!-- Save Button -->
            <div class="p-4 border-t border-gray-200 bg-gray-50">
              <button
                @click="saveFields"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-xl text-sm"
              >
                💾 Simpan Form
              </button>
            </div>
          </div>
        </div>

        <!-- Form Settings -->
        <div class="lg:col-span-1">
          <div
            class="bg-white rounded-2xl border border-gray-200 p-4 space-y-4"
          >
            <h3 class="font-semibold text-gray-700 text-sm">
              ⚙️ Pengaturan Form
            </h3>

            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1"
                >Judul Form</label
              >
              <input
                v-model="selectedForm.title"
                type="text"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1"
                >Deskripsi</label
              >
              <textarea
                v-model="selectedForm.description"
                rows="2"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              ></textarea>
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1"
                >Kuota (0 = unlimited)</label
              >
              <input
                v-model="selectedForm.quota"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div>
              <label class="block text-xs font-medium text-gray-600 mb-1"
                >Tutup pada</label
              >
              <input
                v-model="selectedForm.closes_at"
                type="datetime-local"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>

            <div class="space-y-2">
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="selectedForm.generate_qr"
                  type="checkbox"
                  class="w-4 h-4 text-indigo-600"
                />
                <span class="text-sm text-gray-700">Generate QR Code</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  v-model="selectedForm.is_active"
                  type="checkbox"
                  class="w-4 h-4 text-indigo-600"
                />
                <span class="text-sm text-gray-700">Form aktif</span>
              </label>
            </div>

            <button
              @click="
                formStore.updateForm(selectedForm.id, {
                  title: selectedForm.title,
                  description: selectedForm.description,
                  quota: selectedForm.quota,
                  closes_at: selectedForm.closes_at,
                  generate_qr: selectedForm.generate_qr,
                  is_active: selectedForm.is_active,
                })
              "
              class="w-full bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium py-2.5 rounded-lg"
            >
              Simpan Pengaturan
            </button>

            <!-- Share Link -->
            <div class="pt-3 border-t border-gray-100">
              <p class="text-xs font-medium text-gray-600 mb-2">
                🔗 Link Form Publik
              </p>
              <div
                class="bg-gray-50 rounded-lg p-2 text-xs text-gray-500 break-all mb-2"
              >
                {{ getFormLink(selectedForm.id) }}
              </div>
              <button
                @click="copyLink(selectedForm.id)"
                class="w-full bg-indigo-50 text-indigo-700 text-xs font-medium py-2 rounded-lg hover:bg-indigo-100"
              >
                📋 Salin Link
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- ==================== SUBMISSIONS VIEW ==================== -->
    <template v-if="activeView === 'submissions' && selectedForm">
      <div class="flex gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
          <p class="text-xs text-gray-400">Total</p>
          <p class="text-2xl font-bold text-gray-800">{{ submissionCount }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
          <p class="text-xs text-gray-400">Terverifikasi</p>
          <p class="text-2xl font-bold text-green-600">{{ verifiedCount }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 px-5 py-4">
          <p class="text-xs text-gray-400">Pending</p>
          <p class="text-2xl font-bold text-yellow-600">
            {{ submissionCount - verifiedCount }}
          </p>
        </div>
        <div class="ml-auto flex items-center gap-3">
          <button
            @click="activeView = 'verify'"
            class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            ✅ Verifikasi
          </button>
          <button
            @click="exportSubmissions(selectedForm)"
            class="bg-gray-700 hover:bg-gray-800 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            📥 Export CSV
          </button>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
        <div
          v-if="formStore.submissions.length === 0"
          class="text-center py-12 text-gray-400"
        >
          Belum ada submission
        </div>
        <table v-else class="w-full text-sm">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="text-left px-4 py-3 text-gray-500 font-medium">No</th>
              <th class="text-left px-4 py-3 text-gray-500 font-medium">
                Nama
              </th>
              <th class="text-left px-4 py-3 text-gray-500 font-medium">
                Email
              </th>
              <th class="text-left px-4 py-3 text-gray-500 font-medium">
                QR Code
              </th>
              <th class="text-left px-4 py-3 text-gray-500 font-medium">
                Status
              </th>
              <th class="text-left px-4 py-3 text-gray-500 font-medium">
                Waktu
              </th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="(sub, i) in formStore.submissions"
              :key="sub.id"
              class="hover:bg-gray-50"
            >
              <td class="px-4 py-3 text-gray-500">{{ i + 1 }}</td>
              <td class="px-4 py-3 font-medium text-gray-800">
                {{ sub.submitted_name ?? "-" }}
              </td>
              <td class="px-4 py-3 text-gray-600">
                {{ sub.submitted_email ?? "-" }}
              </td>
              <td class="px-4 py-3">
                <code class="text-xs bg-gray-100 px-2 py-0.5 rounded">{{
                  sub.qr_code ?? "-"
                }}</code>
              </td>
              <td class="px-4 py-3">
                <span
                  :class="{
                    'bg-yellow-100 text-yellow-700': sub.status === 'pending',
                    'bg-green-100 text-green-700': sub.status === 'verified',
                    'bg-red-100 text-red-600': sub.status === 'rejected',
                  }"
                  class="text-xs px-2.5 py-1 rounded-full font-medium capitalize"
                >
                  {{ sub.status }}
                </span>
              </td>
              <td class="px-4 py-3 text-gray-400 text-xs">
                {{ new Date(sub.created_at).toLocaleString("id-ID") }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- ==================== VERIFY VIEW ==================== -->
    <template v-if="activeView === 'verify'">
      <div class="max-w-lg mx-auto">
        <div class="bg-white rounded-2xl border border-gray-200 p-6">
          <h3 class="font-bold text-gray-800 mb-6 text-center">
            ✅ Verifikasi Kehadiran
          </h3>

          <!-- Mode Toggle -->
          <div class="flex gap-2 p-1 bg-gray-100 rounded-xl mb-6">
            <button
              @click="verifyMode = 'qr'"
              :class="
                verifyMode === 'qr'
                  ? 'bg-white shadow text-indigo-700 font-medium'
                  : 'text-gray-500'
              "
              class="flex-1 py-2 rounded-lg text-sm transition-all"
            >
              📷 Scan QR Code
            </button>
            <button
              @click="verifyMode = 'manual'"
              :class="
                verifyMode === 'manual'
                  ? 'bg-white shadow text-indigo-700 font-medium'
                  : 'text-gray-500'
              "
              class="flex-1 py-2 rounded-lg text-sm transition-all"
            >
              ✏️ Input Manual
            </button>
          </div>

          <!-- QR Mode -->
          <div v-if="verifyMode === 'qr'" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Kode QR</label
              >
              <input
                v-model="verifyInput"
                type="text"
                placeholder="Scan atau ketik kode QR (FORM-XXXXXXXXXX)"
                @keyup.enter="handleVerify"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>

          <!-- Manual Mode -->
          <div v-else class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Pilih Form</label
              >
              <select
                v-model="selectedForm"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="">-- Pilih Form --</option>
                <option
                  v-for="form in formStore.forms"
                  :key="form.id"
                  :value="form"
                >
                  {{ form.title }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Nama Peserta</label
              >
              <input
                v-model="verifyName"
                type="text"
                placeholder="Ketik nama peserta..."
                @keyup.enter="handleVerify"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>

          <!-- Result -->
          <div
            v-if="verifyResult"
            class="mt-4 p-4 rounded-xl"
            :class="
              verifyResult.success
                ? 'bg-green-50 border border-green-200'
                : 'bg-red-50 border border-red-200'
            "
          >
            <p
              class="font-semibold text-sm"
              :class="verifyResult.success ? 'text-green-700' : 'text-red-600'"
            >
              {{ verifyResult.success ? "✅" : "❌" }}
              {{ verifyResult.message }}
            </p>
            <div
              v-if="verifyResult.data"
              class="mt-2 text-sm text-gray-600 space-y-1"
            >
              <p>👤 {{ verifyResult.data.submitted_name }}</p>
              <p>📧 {{ verifyResult.data.submitted_email }}</p>
              <p>
                🕒 Submit:
                {{
                  new Date(verifyResult.data.created_at).toLocaleString("id-ID")
                }}
              </p>
            </div>
          </div>

          <button
            @click="handleVerify"
            :disabled="verifyLoading"
            class="w-full mt-4 bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white font-semibold py-3 rounded-xl text-sm"
          >
            {{ verifyLoading ? "Memverifikasi..." : "✅ Verifikasi" }}
          </button>

          <button
            @click="
              verifyResult = null;
              verifyInput = '';
              verifyName = '';
            "
            v-if="verifyResult"
            class="w-full mt-2 bg-gray-50 hover:bg-gray-100 text-gray-600 font-medium py-2.5 rounded-xl text-sm"
          >
            Reset
          </button>
          <div
            class="bg-indigo-50 border border-indigo-100 rounded-lg px-3 py-2 mb-3 text-xs text-indigo-600"
          >
            💡 Form otomatis tampil di halaman tamu untuk peserta pilih
          </div>
        </div>
      </div>
    </template>

    <!-- Modal Create Form -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">Buat Form Baru</h2>
          <button
            @click="showCreateModal = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Judul Form</label
            >
            <input
              v-model="createFormData.title"
              type="text"
              placeholder="Form Pendaftaran Peserta"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Tipe Form</label
            >
            <select
              v-model="createFormData.type"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="participant">🎫 Peserta</option>
              <option value="visitor">👤 Pengunjung</option>
              <option value="volunteer">🙋 Volunteer</option>
              <option value="sponsor">💼 Sponsor</option>
              <option value="custom">⚙️ Custom</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Deskripsi</label
            >
            <textarea
              v-model="createFormData.description"
              rows="2"
              placeholder="Deskripsi singkat form..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
          <label class="flex items-center gap-2 cursor-pointer">
            <input
              v-model="createFormData.generate_qr"
              type="checkbox"
              class="w-4 h-4 text-indigo-600"
            />
            <span class="text-sm text-gray-700"
              >Generate QR Code saat submit</span
            >
          </label>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showCreateModal = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleCreateForm"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Buat Form
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
