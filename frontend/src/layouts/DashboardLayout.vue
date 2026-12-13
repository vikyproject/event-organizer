<script setup>
import { onMounted } from "vue";
import { useAuthStore } from "@/stores/auth";

const auth = useAuthStore();

onMounted(() => {
  if (!auth.user) auth.fetchUser();
});
</script>

<template>
  <div class="min-h-screen bg-gray-50 flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col">
      <!-- Logo -->
      <div class="p-6 border-b border-gray-200">
        <div class="flex items-center gap-3">
          <div
            class="w-9 h-9 bg-indigo-600 rounded-xl flex items-center justify-center"
          >
            <span class="text-white text-sm font-bold">AI</span>
          </div>
          <span class="font-bold text-gray-800">Event Organizer</span>
        </div>
      </div>

      <!-- Nav -->
      <nav class="flex-1 p-4 space-y-1">
        <RouterLink
          to="/dashboard"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🏠</span> Dashboard
        </RouterLink>
        <RouterLink
          to="/dashboard/events"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🎪</span> Events
        </RouterLink>
        <RouterLink
          to="/dashboard/committees"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray:900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>👥</span> Panitia
        </RouterLink>
        <RouterLink
          to="/dashboard/sponsorship"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>💼</span> Sponsorship
        </RouterLink>
        <RouterLink
          to="/dashboard/ai-tools"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>✨</span> AI Tools
        </RouterLink>
        <RouterLink
          to="/dashboard/knowledge-base"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🧠</span> Knowledge Base
        </RouterLink>
        <RouterLink
          to="/dashboard/attendance"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🎟️</span> Attendance
        </RouterLink>
        <RouterLink
          to="/dashboard/financial"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>💰</span> Financial
        </RouterLink>
        <RouterLink
          to="/dashboard/tournament"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🎮</span> Tournament
        </RouterLink>
        <RouterLink
          to="/dashboard/analytics"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📈</span> Analytics
        </RouterLink>
        <RouterLink
          to="/dashboard/documents"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📁</span> Dokumen
        </RouterLink>
        <RouterLink
          to="/dashboard/users"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>👤</span> Users
        </RouterLink>
        <RouterLink
          to="/dashboard/organizations"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🏢</span> Organisasi
        </RouterLink>
        <RouterLink
          to="/dashboard/vendor-logistics"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🏢</span> Vendor & Logistik
        </RouterLink>
        <RouterLink
          to="/dashboard/form-builder"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📋</span> Form Builder
        </RouterLink>
        <RouterLink
          to="/dashboard/venue-map"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🗺️</span> Venue Map
        </RouterLink>
        <RouterLink
          to="/dashboard/risk-assessment"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>⚠️</span> Risk Assessment
        </RouterLink>
        <RouterLink
          to="/dashboard/schedule-calendar"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📅</span> Kalender
        </RouterLink>
        <RouterLink
          to="/dashboard/notifications"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🔔</span> Notifikasi
        </RouterLink>
        <RouterLink
          to="/dashboard/performance"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🏆</span> Performance
        </RouterLink>
        <RouterLink
          to="/dashboard/certificates"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📜</span> Sertifikat
        </RouterLink>
        <RouterLink
          to="/dashboard/live-sessions"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>🎙️</span> Live Session
        </RouterLink>
        <RouterLink
          to="/dashboard/task-templates"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📚</span> Task Template
        </RouterLink>
        <RouterLink
          to="/dashboard/survey"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📋</span> Survey Feedback
        </RouterLink>
        <RouterLink
          to="/dashboard/audit-log"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 transition-colors"
          active-class="bg-indigo-50 text-indigo-700 font-medium"
        >
          <span>📜</span> Audit Log
        </RouterLink>
      </nav>

      <!-- User -->
      <div class="p-4 border-t border-gray-200">
        <RouterLink
          to="/dashboard/profile"
          class="flex items-center gap-3 mb-3 hover:opacity-80"
        >
          <div
            class="w-9 h-9 bg-gray-200 rounded-full flex items-center justify-center"
          >
            <span class="text-gray-600 text-sm font-medium">
              {{ auth.user?.name?.charAt(0) ?? "U" }}
            </span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-800 truncate">
              {{ auth.user?.name }}
            </p>
            <p class="text-xs text-gray-500 truncate">
              {{ auth.user?.roles?.[0] }}
            </p>
          </div>
        </RouterLink>
        <button
          @click="auth.logout"
          class="w-full text-sm text-red-500 hover:text-red-700 py-1.5 text-left px-2 rounded hover:bg-red-50 transition-colors"
        >
          Keluar
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-auto">
      <RouterView />
    </main>
  </div>
</template>
