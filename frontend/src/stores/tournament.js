import { defineStore } from "pinia";
import { ref } from "vue";
import api from "@/services/axios";

export const useTournamentStore = defineStore("tournament", () => {
  const tournaments = ref([]);
  const bracket = ref({});
  const currentTournament = ref(null);
  const loading = ref(false);

  async function fetchTournaments(eventId) {
    loading.value = true;
    try {
      const res = await api.get("/tournaments", {
        params: { event_id: eventId },
      });
      tournaments.value = res.data.data;
    } finally {
      loading.value = false;
    }
  }

  async function createTournament(payload) {
    const res = await api.post("/tournaments", payload);
    tournaments.value.unshift(res.data.data);
    return res.data;
  }

  async function deleteTournament(id) {
    await api.delete(`/tournaments/${id}`);
    tournaments.value = tournaments.value.filter((t) => t.id !== id);
  }

  async function registerTeam(tournamentId, payload) {
    const res = await api.post(`/tournaments/${tournamentId}/teams`, payload);
    return res.data;
  }

  async function generateBracket(tournamentId) {
    const res = await api.post(`/tournaments/${tournamentId}/bracket`);
    return res.data;
  }

  async function fetchBracket(tournamentId) {
    const res = await api.get(`/tournaments/${tournamentId}/bracket`);
    currentTournament.value = res.data.data.tournament;
    bracket.value = res.data.data.bracket;
    return res.data;
  }

  async function updateMatch(matchId, payload) {
    const res = await api.put(`/matches/${matchId}`, payload);
    return res.data;
  }

  async function generateRulebook(tournamentId) {
    const res = await api.post(`/tournaments/${tournamentId}/rulebook`);
    return res.data;
  }

  return {
    tournaments,
    bracket,
    currentTournament,
    loading,
    fetchTournaments,
    createTournament,
    deleteTournament,
    registerTeam,
    generateBracket,
    fetchBracket,
    updateMatch,
    generateRulebook,
  };
});
