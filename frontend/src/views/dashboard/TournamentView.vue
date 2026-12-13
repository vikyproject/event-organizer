<script setup>
import { ref, onMounted, computed } from "vue";
import { marked } from "marked";
import { useTournamentStore } from "@/stores/tournament";
import { useEventStore } from "@/stores/event";
import api from "@/services/axios";

const tournamentStore = useTournamentStore();
const eventStore = useEventStore();

const selectedEventId = ref("");
const selectedTournament = ref(null);
const activeTab = ref("tournaments");

const showCreateTournament = ref(false);
const showRegisterTeam = ref(false);
const showMatchResult = ref(false);
const showRulebook = ref(false);
const rulebookContent = ref("");
const loadingRulebook = ref(false);
const selectedMatch = ref(null);

const showImportTeam = ref(false);
const importTeamFile = ref(null);
const importTeamLoading = ref(false);
const importTeamResult = ref(null);

const showEditTournament = ref(false);
const editingTournament = ref(null);

const tournamentForm = ref({
  event_id: "",
  name: "",
  game: "mobile_legends",
  custom_game: "",
  format: "single_elimination",
  max_teams: 8,
  team_size: 5,
  prize_pool: 0,
  description: "",
});

const teamForm = ref({
  name: "",
  contact_person: "",
  contact_phone: "",
});

const matchForm = ref({
  score_a: 0,
  score_b: 0,
  winner_id: "",
  notes: "",
});

onMounted(async () => {
  await eventStore.fetchEvents();
});

async function selectEvent(eventId) {
  selectedEventId.value = eventId;
  tournamentForm.value.event_id = eventId;
  await tournamentStore.fetchTournaments(eventId);
}

async function handleCreateTournament() {
  try {
    const payload = {
      event_id: parseInt(tournamentForm.value.event_id),
      name: tournamentForm.value.name,
      game:
        tournamentForm.value.game === "lainnya"
          ? tournamentForm.value.custom_game
          : tournamentForm.value.game,
      format: tournamentForm.value.format,
      max_teams: tournamentForm.value.max_teams,
      team_size: tournamentForm.value.team_size,
      prize_pool: tournamentForm.value.prize_pool,
      description: tournamentForm.value.description,
    };

    console.log("Payload bersih:", JSON.stringify(payload));

    await tournamentStore.createTournament(payload);
    showCreateTournament.value = false;
    tournamentForm.value = {
      event_id: selectedEventId.value,
      name: "",
      game: "mobile_legends",
      custom_game: "",
      format: "single_elimination",
      max_teams: 8,
      team_size: 5,
      prize_pool: 0,
      description: "",
    };
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal membuat tournament");
  }
}

// Fungsi edit tournament
const editForm = ref({
  name: "",
  max_teams: 8,
  prize_pool: 0,
  status: "registration",
});

function openEditTournament(tournament) {
  editingTournament.value = tournament;
  editForm.value = {
    name: tournament.name,
    max_teams: tournament.max_teams,
    prize_pool: tournament.prize_pool,
    status: tournament.status,
  };
  showEditTournament.value = true;
}

async function handleEditTournament() {
  try {
    await api.put(`/tournaments/${editingTournament.value.id}`, editForm.value);
    await tournamentStore.fetchTournaments(selectedEventId.value);
    showEditTournament.value = false;
    alert("Tournament berhasil diupdate!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal update tournament");
  }
}

// Fungsi import tim
function handleTeamFileChange(e) {
  importTeamFile.value = e.target.files[0];
}

async function handleImportTeams() {
  if (!importTeamFile.value) return alert("Pilih file dulu!");

  importTeamLoading.value = true;
  importTeamResult.value = null;

  const formData = new FormData();
  formData.append("file", importTeamFile.value);

  try {
    const res = await api.post(
      `/tournaments/${selectedTournament.value.id}/import-teams`,
      formData,
      { headers: { "Content-Type": "multipart/form-data" } },
    );
    importTeamResult.value = res.data;
    await tournamentStore.fetchBracket(selectedTournament.value.id);
    await tournamentStore.fetchTournaments(selectedEventId.value);
  } catch (e) {
    alert(e.response?.data?.message ?? "Import gagal");
  } finally {
    importTeamLoading.value = false;
  }
}

async function downloadTeamTemplate() {
  const res = await api.get("/tournaments/team-template", {
    responseType: "blob",
  });
  const url = window.URL.createObjectURL(new Blob([res.data]));
  const a = document.createElement("a");
  a.href = url;
  a.download = "template_tim.csv";
  a.click();
  window.URL.revokeObjectURL(url);
}

async function openTournament(tournament) {
  selectedTournament.value = tournament;
  activeTab.value = "bracket";
  await tournamentStore.fetchBracket(tournament.id);
}

async function handleRegisterTeam() {
  try {
    await tournamentStore.registerTeam(
      selectedTournament.value.id,
      teamForm.value,
    );
    showRegisterTeam.value = false;
    teamForm.value = { name: "", contact_person: "", contact_phone: "" };
    await tournamentStore.fetchBracket(selectedTournament.value.id);
    await tournamentStore.fetchTournaments(selectedEventId.value);
    alert("Tim berhasil didaftarkan!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal mendaftarkan tim");
  }
}

async function handleGenerateBracket() {
  if (!confirm("Generate bracket sekarang? Semua bracket lama akan direset."))
    return;
  try {
    await tournamentStore.generateBracket(selectedTournament.value.id);
    await tournamentStore.fetchBracket(selectedTournament.value.id);
    alert("Bracket berhasil di-generate!");
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal generate bracket");
  }
}

function openMatchResult(match) {
  selectedMatch.value = match;
  matchForm.value = {
    score_a: 0,
    score_b: 0,
    winner_id: match.team_a?.id ?? match.team_a_id,
    notes: "",
  };
  showMatchResult.value = true;
}

async function handleUpdateMatch() {
  try {
    await tournamentStore.updateMatch(selectedMatch.value.id, matchForm.value);
    showMatchResult.value = false;
    await tournamentStore.fetchBracket(selectedTournament.value.id);
  } catch (e) {
    alert(e.response?.data?.message ?? "Gagal update hasil");
  }
}

async function handleGenerateRulebook() {
  showRulebook.value = true;
  loadingRulebook.value = true;
  rulebookContent.value = "";
  try {
    const res = await tournamentStore.generateRulebook(
      selectedTournament.value.id,
    );
    rulebookContent.value = res.data;
  } catch (e) {
    rulebookContent.value = "Gagal generate rulebook";
  } finally {
    loadingRulebook.value = false;
  }
}

const renderedRulebook = computed(() => {
  if (!rulebookContent.value) return "";
  return marked(rulebookContent.value);
});

const bracketRounds = computed(() => {
  return Object.keys(tournamentStore.bracket).sort((a, b) => a - b);
});

const gameLabels = {
  mobile_legends: "Mobile Legends",
  free_fire: "Free Fire",
  pubg: "PUBG Mobile",
  valorant: "Valorant",
  lainnya: "Lainnya",
};

const formatLabels = {
  single_elimination: "Single Elimination",
  double_elimination: "Double Elimination",
  round_robin: "Round Robin",
};

const statusColors = {
  registration: "bg-blue-100 text-blue-600",
  ongoing: "bg-green-100 text-green-600",
  completed: "bg-purple-100 text-purple-600",
};

const matchStatusColors = {
  pending: "bg-gray-100 text-gray-600",
  ongoing: "bg-yellow-100 text-yellow-600",
  completed: "bg-green-100 text-green-600",
  cancelled: "bg-red-100 text-red-600",
};
</script>

<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-800">Tournament Management</h1>
      <p class="text-gray-500 text-sm mt-1">
        Kelola turnamen esport dengan bracket otomatis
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

    <template v-if="selectedEventId">
      <!-- Tabs -->
      <div class="flex gap-2 mb-6">
        <button
          @click="
            activeTab = 'tournaments';
            selectedTournament = null;
          "
          :class="
            activeTab === 'tournaments'
              ? 'bg-indigo-600 text-white'
              : 'bg-white text-gray-600 border border-gray-200'
          "
          class="px-4 py-2 rounded-lg text-sm font-medium transition-colors"
        >
          🏆 Tournaments
        </button>
        <button
          v-if="selectedTournament"
          @click="activeTab = 'bracket'"
          :class="
            activeTab === 'bracket'
              ? 'bg-indigo-600 text-white'
              : 'bg-white text-gray-600 border border-gray-200'
          "
          class="px-4 py-2 rounded-lg text-sm font-medium transition-colors"
        >
          🎮 Bracket — {{ selectedTournament.name }}
        </button>
      </div>

      <!-- Tournament List -->
      <template v-if="activeTab === 'tournaments'">
        <div class="flex justify-between items-center mb-4">
          <p class="text-sm text-gray-500">
            {{ tournamentStore.tournaments.length }} tournament
          </p>
          <button
            @click="showCreateTournament = true"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
          >
            + Buat Tournament
          </button>
        </div>

        <div
          v-if="tournamentStore.tournaments.length === 0"
          class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
        >
          <p class="text-4xl mb-3">🏆</p>
          <p class="text-gray-400">
            Belum ada tournament. Buat tournament pertama!
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="t in tournamentStore.tournaments"
            :key="t.id"
            class="bg-white rounded-2xl border border-gray-200 p-6 hover:shadow-md transition-shadow"
          >
            <div class="flex items-start justify-between mb-3">
              <div>
                <h3 class="font-bold text-gray-800">{{ t.name }}</h3>
                <p class="text-sm text-gray-500 mt-0.5">
                  {{ gameLabels[t.game] ?? t.game }}
                </p>
              </div>
              <span
                :class="statusColors[t.status]"
                class="px-2.5 py-1 rounded-full text-xs font-medium capitalize"
              >
                {{ t.status }}
              </span>
            </div>

            <div class="grid grid-cols-3 gap-3 mb-4 text-center">
              <div class="bg-gray-50 rounded-lg p-2">
                <p class="text-xs text-gray-400">Format</p>
                <p class="text-xs font-medium text-gray-700 mt-0.5">
                  {{ formatLabels[t.format] }}
                </p>
              </div>
              <div class="bg-gray-50 rounded-lg p-2">
                <p class="text-xs text-gray-400">Tim</p>
                <p class="text-sm font-bold text-gray-700 mt-0.5">
                  {{ t.teams_count }}/{{ t.max_teams }}
                </p>
              </div>
              <div class="bg-gray-50 rounded-lg p-2">
                <p class="text-xs text-gray-400">Prize</p>
                <p class="text-xs font-medium text-gray-700 mt-0.5">
                  {{
                    t.prize_pool > 0
                      ? "Rp " + Number(t.prize_pool).toLocaleString("id-ID")
                      : "-"
                  }}
                </p>
              </div>
            </div>

            <div class="flex gap-2">
              <button
                @click="openTournament(t)"
                class="flex-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-sm font-medium py-2 rounded-lg transition-colors"
              >
                Kelola Bracket
              </button>
              <button
                @click="openEditTournament(t)"
                class="px-3 py-2 text-indigo-500 hover:bg-indigo-50 rounded-lg transition-colors text-sm"
              >
                Edit
              </button>
              <button
                @click="tournamentStore.deleteTournament(t.id)"
                class="px-3 py-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors text-sm"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      </template>

      <!-- Bracket View -->
      <template v-if="activeTab === 'bracket' && selectedTournament">
        <!-- Action Buttons -->
        <div class="flex gap-3 mb-6 flex-wrap">
          <button
            @click="showRegisterTeam = true"
            class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            + Daftarkan Tim
          </button>
          <button
            @click="showImportTeam = true"
            class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            📥 Import Tim Excel
          </button>
          <button
            @click="downloadTeamTemplate"
            class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            📄 Download Template
          </button>
          <button
            @click="handleGenerateBracket"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            ⚡ Generate Bracket
          </button>
          <button
            @click="handleGenerateRulebook"
            class="bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
          >
            📋 Generate Rulebook AI
          </button>
        </div>

        <!-- Teams List -->
        <div
          class="bg-white rounded-2xl border border-gray-200 p-6 mb-6"
          v-if="tournamentStore.currentTournament"
        >
          <h3 class="font-medium text-gray-800 mb-4">
            Tim Terdaftar ({{
              tournamentStore.currentTournament.teams?.length ?? 0
            }}/{{ selectedTournament.max_teams }})
          </h3>
          <div
            v-if="!tournamentStore.currentTournament.teams?.length"
            class="text-gray-400 text-sm"
          >
            Belum ada tim terdaftar
          </div>
          <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div
              v-for="(team, i) in tournamentStore.currentTournament.teams"
              :key="team.id"
              class="bg-gray-50 rounded-lg p-3 text-center"
            >
              <div
                class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-2"
              >
                <span class="text-indigo-700 text-xs font-bold">{{
                  i + 1
                }}</span>
              </div>
              <p class="text-sm font-medium text-gray-800">{{ team.name }}</p>
              <p class="text-xs text-gray-400 mt-0.5">
                {{ team.contact_person }}
              </p>
            </div>
          </div>
        </div>

        <!-- Bracket -->
        <div
          v-if="bracketRounds.length > 0"
          class="bg-white rounded-2xl border border-gray-200 p-6"
        >
          <h3 class="font-medium text-gray-800 mb-6">Bracket Pertandingan</h3>
          <div class="flex gap-6 overflow-x-auto pb-4">
            <div v-for="round in bracketRounds" :key="round" class="min-w-48">
              <h4 class="text-sm font-semibold text-gray-600 mb-3 text-center">
                Babak {{ round }}
              </h4>
              <div class="space-y-3">
                <div
                  v-for="match in tournamentStore.bracket[round]"
                  :key="match.id"
                  class="border border-gray-200 rounded-xl overflow-hidden"
                >
                  <!-- Team A -->
                  <div
                    class="px-3 py-2 flex items-center justify-between"
                    :class="
                      match.winner_id === match.team_a_id && match.winner_id
                        ? 'bg-green-50'
                        : 'bg-white'
                    "
                  >
                    <span class="text-sm font-medium text-gray-700">
                      {{ match.team_a?.name ?? "TBD" }}
                    </span>
                    <span class="text-sm font-bold text-gray-800">{{
                      match.score_a ?? "-"
                    }}</span>
                  </div>
                  <div class="h-px bg-gray-100"></div>
                  <!-- Team B -->
                  <div
                    class="px-3 py-2 flex items-center justify-between"
                    :class="
                      match.winner_id === match.team_b_id && match.winner_id
                        ? 'bg-green-50'
                        : 'bg-white'
                    "
                  >
                    <span class="text-sm font-medium text-gray-700">
                      {{ match.team_b?.name ?? "TBD" }}
                    </span>
                    <span class="text-sm font-bold text-gray-800">{{
                      match.score_b ?? "-"
                    }}</span>
                  </div>
                  <!-- Status & Action -->
                  <div
                    class="px-3 py-2 bg-gray-50 flex items-center justify-between"
                  >
                    <span
                      :class="matchStatusColors[match.status]"
                      class="text-xs px-2 py-0.5 rounded-full font-medium"
                    >
                      {{ match.status }}
                    </span>
                    <button
                      v-if="
                        match.status !== 'completed' &&
                        match.team_a &&
                        match.team_b
                      "
                      @click="openMatchResult(match)"
                      class="text-xs text-indigo-600 hover:text-indigo-800 font-medium"
                    >
                      Input Hasil
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          v-else
          class="bg-white rounded-2xl border border-gray-200 p-12 text-center"
        >
          <p class="text-4xl mb-3">⚡</p>
          <p class="text-gray-400">
            Daftarkan tim dulu, lalu klik "Generate Bracket"
          </p>
        </div>

        <!-- Rulebook Panel -->
        <div
          v-if="showRulebook"
          class="bg-white rounded-2xl border border-gray-200 p-6 mt-6"
        >
          <div class="flex items-center justify-between mb-4">
            <h3 class="font-medium text-gray-800">📋 Rulebook Tournament</h3>
            <button
              @click="showRulebook = false"
              class="text-gray-400 hover:text-gray-600"
            >
              ✕
            </button>
          </div>
          <div
            v-if="loadingRulebook"
            class="flex items-center gap-3 text-gray-400"
          >
            <div
              class="w-5 h-5 border-2 border-indigo-200 border-t-indigo-600 rounded-full animate-spin"
            ></div>
            AI sedang membuat rulebook...
          </div>
          <div
            v-else
            class="prose prose-sm max-w-none text-gray-700"
            v-html="renderedRulebook"
          ></div>
        </div>
      </template>
    </template>

    <!-- Modal Create Tournament -->
    <div
      v-if="showCreateTournament"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div
        class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
      >
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">Buat Tournament Baru</h2>
          <button
            @click="showCreateTournament = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Nama Tournament</label
            >
            <input
              v-model="tournamentForm.name"
              type="text"
              placeholder="ML Championship 2026"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Game</label
              >
              <select
                v-model="tournamentForm.game"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="mobile_legends">Mobile Legends</option>
                <option value="free_fire">Free Fire</option>
                <option value="pubg">PUBG Mobile</option>
                <option value="valorant">Valorant</option>
                <option value="lainnya">Lainnya</option>
              </select>
              <!-- Input muncul kalau pilih Lainnya -->
              <input
                v-if="tournamentForm.game === 'lainnya'"
                v-model="tournamentForm.custom_game"
                type="text"
                placeholder="Tulis nama game..."
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm mt-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Format</label
              >
              <select
                v-model="tournamentForm.format"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="single_elimination">Single Elimination</option>
                <option value="double_elimination">Double Elimination</option>
                <option value="round_robin">Round Robin</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-3 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Max Tim</label
              >
              <input
                v-model="tournamentForm.max_teams"
                type="number"
                min="2"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Pemain/Tim</label
              >
              <input
                v-model="tournamentForm.team_size"
                type="number"
                min="1"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1"
                >Prize Pool</label
              >
              <input
                v-model="tournamentForm.prize_pool"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Deskripsi</label
            >
            <textarea
              v-model="tournamentForm.description"
              rows="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showCreateTournament = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleCreateTournament"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Buat Tournament
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Register Team -->
    <div
      v-if="showRegisterTeam"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">Daftarkan Tim</h2>
          <button
            @click="showRegisterTeam = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Nama Tim</label
            >
            <input
              v-model="teamForm.name"
              type="text"
              placeholder="Team Alpha"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Contact Person</label
            >
            <input
              v-model="teamForm.contact_person"
              type="text"
              placeholder="Nama ketua tim"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >No. HP</label
            >
            <input
              v-model="teamForm.contact_phone"
              type="text"
              placeholder="08xxxxxxxxxx"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showRegisterTeam = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleRegisterTeam"
            class="px-4 py-2.5 text-sm bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg"
          >
            Daftarkan Tim
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Match Result -->
    <div
      v-if="showMatchResult"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
    >
      <div class="bg-white rounded-2xl w-full max-w-md" v-if="selectedMatch">
        <div
          class="p-6 border-b border-gray-200 flex items-center justify-between"
        >
          <h2 class="text-lg font-bold text-gray-800">
            Input Hasil Pertandingan
          </h2>
          <button
            @click="showMatchResult = false"
            class="text-gray-400 hover:text-gray-600 text-xl"
          >
            ✕
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Skor {{ selectedMatch.team_a?.name }}
              </label>
              <input
                v-model="matchForm.score_a"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Skor {{ selectedMatch.team_b?.name }}
              </label>
              <input
                v-model="matchForm.score_b"
                type="number"
                min="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Pemenang</label
            >
            <select
              v-model="matchForm.winner_id"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option :value="selectedMatch.team_a?.id">
                {{ selectedMatch.team_a?.name }}
              </option>
              <option :value="selectedMatch.team_b?.id">
                {{ selectedMatch.team_b?.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Catatan</label
            >
            <textarea
              v-model="matchForm.notes"
              rows="2"
              placeholder="Catatan pertandingan..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            ></textarea>
          </div>
        </div>
        <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
          <button
            @click="showMatchResult = false"
            class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
          >
            Batal
          </button>
          <button
            @click="handleUpdateMatch"
            class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
          >
            Simpan Hasil
          </button>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal Import Tim -->
  <div
    v-if="showImportTeam"
    class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
  >
    <div class="bg-white rounded-2xl w-full max-w-md">
      <div
        class="p-6 border-b border-gray-200 flex items-center justify-between"
      >
        <h2 class="text-lg font-bold text-gray-800">Import Tim dari Excel</h2>
        <button
          @click="
            showImportTeam = false;
            importTeamResult = null;
          "
          class="text-gray-400 hover:text-gray-600 text-xl"
        >
          ✕
        </button>
      </div>

      <div class="p-6 space-y-4">
        <!-- Info format -->
        <div
          class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-sm text-blue-700"
        >
          <p class="font-medium mb-1">Format kolom yang dibutuhkan:</p>
          <ul class="list-disc list-inside space-y-0.5">
            <li><strong>nama_tim</strong> — wajib</li>
            <li><strong>contact_person</strong> — wajib</li>
            <li><strong>no_hp</strong> — opsional</li>
          </ul>
          <button
            @click="downloadTeamTemplate"
            class="mt-2 text-blue-600 hover:text-blue-800 font-medium underline text-xs"
          >
            Download template CSV
          </button>
        </div>

        <!-- Kuota info -->
        <div class="bg-gray-50 rounded-lg p-3 text-sm text-gray-600">
          Tim terdaftar:
          <strong>{{
            tournamentStore.currentTournament?.teams?.length ?? 0
          }}</strong>
          / {{ selectedTournament?.max_teams }}
        </div>

        <!-- File input -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Pilih File</label
          >
          <input
            type="file"
            accept=".xlsx,.xls,.csv"
            @change="handleTeamFileChange"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm"
          />
          <p class="text-xs text-gray-400 mt-1">
            Format: .xlsx, .xls, atau .csv — max 2MB
          </p>
        </div>

        <!-- Hasil import -->
        <div
          v-if="importTeamResult"
          class="bg-green-50 border border-green-200 rounded-lg p-4 text-sm"
        >
          <p class="font-medium text-green-700 mb-1">✅ Import selesai!</p>
          <p class="text-green-600">
            Berhasil diimport:
            <strong>{{ importTeamResult.imported }}</strong> tim
          </p>
          <div v-if="importTeamResult.skipped > 0" class="mt-2">
            <p class="text-yellow-600">
              Dilewati: <strong>{{ importTeamResult.skipped }}</strong> tim
            </p>
            <ul class="list-disc list-inside text-yellow-600 text-xs mt-1">
              <li v-for="s in importTeamResult.details.skipped_teams" :key="s">
                {{ s }}
              </li>
            </ul>
          </div>
        </div>
      </div>

      <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
        <button
          @click="
            showImportTeam = false;
            importTeamResult = null;
          "
          class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
        >
          Tutup
        </button>
        <button
          @click="handleImportTeams"
          :disabled="importTeamLoading"
          class="px-4 py-2.5 text-sm bg-teal-600 hover:bg-teal-700 disabled:bg-teal-400 text-white font-medium rounded-lg"
        >
          {{ importTeamLoading ? "Mengimport..." : "Import Sekarang" }}
        </button>
      </div>
    </div>
  </div>
  <!-- Modal Edit Tournament -->
  <div
    v-if="showEditTournament"
    class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
  >
    <div class="bg-white rounded-2xl w-full max-w-md">
      <div
        class="p-6 border-b border-gray-200 flex items-center justify-between"
      >
        <h2 class="text-lg font-bold text-gray-800">Edit Tournament</h2>
        <button
          @click="showEditTournament = false"
          class="text-gray-400 hover:text-gray-600 text-xl"
        >
          ✕
        </button>
      </div>

      <div class="p-6 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Nama Tournament</label
          >
          <input
            v-model="editForm.name"
            type="text"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Max Tim</label
            >
            <input
              v-model="editForm.max_teams"
              type="number"
              min="2"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"
              >Prize Pool</label
            >
            <input
              v-model="editForm.prize_pool"
              type="number"
              min="0"
              class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1"
            >Status</label
          >
          <select
            v-model="editForm.status"
            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option value="registration">Registration</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
          </select>
        </div>
      </div>

      <div class="p-6 border-t border-gray-200 flex gap-3 justify-end">
        <button
          @click="showEditTournament = false"
          class="px-4 py-2.5 text-sm text-gray-600 border border-gray-300 rounded-lg"
        >
          Batal
        </button>
        <button
          @click="handleEditTournament"
          class="px-4 py-2.5 text-sm bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg"
        >
          Simpan
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.prose :deep(h1) {
  font-size: 1.2rem;
  font-weight: 700;
  margin: 1rem 0 0.5rem;
}
.prose :deep(h2) {
  font-size: 1.1rem;
  font-weight: 600;
  margin: 0.75rem 0 0.25rem;
}
.prose :deep(h3) {
  font-size: 1rem;
  font-weight: 600;
  margin: 0.5rem 0 0.25rem;
}
.prose :deep(p) {
  margin: 0.5rem 0;
  line-height: 1.7;
}
.prose :deep(ul) {
  list-style: disc;
  padding-left: 1.5rem;
}
.prose :deep(ol) {
  list-style: decimal;
  padding-left: 1.5rem;
}
.prose :deep(li) {
  margin: 0.25rem 0;
}
</style>
