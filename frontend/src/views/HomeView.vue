<script setup>
import { useAuthStore } from "@/stores/auth";
const auth = useAuthStore();
</script>

<template>
  <div class="p-8">
    <h1 class="text-2xl font-bold text-gray-800">
      Selamat datang, {{ auth.user?.name }}! 👋
    </h1>
    <p class="text-gray-500 mt-1">Role: {{ auth.user?.roles?.[0] }}</p>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-8">
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Total Events</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">0</p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Total Peserta</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">0</p>
      </div>
      <div class="bg-white rounded-2xl p-6 border border-gray-200">
        <p class="text-sm text-gray-500">Total Panitia</p>
        <p class="text-3xl font-bold text-gray-800 mt-1">0</p>
      </div>
    </div>
  </div>
</template>
