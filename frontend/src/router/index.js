import { createRouter, createWebHistory } from "vue-router";

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    // ==========================================
    // PUBLIC ROUTES — tidak butuh login
    // ==========================================
    {
      path: "/guest",
      name: "guest",
      component: () => import("@/views/public/GuestPage.vue"),
      meta: { public: true },
    },
    {
      path: "/events",
      redirect: "/guest",
    },
    {
      path: "/events/:slug",
      redirect: "/guest",
    },
    {
      path: "/form/:id",
      name: "public-form",
      component: () => import("@/views/public/FormPage.vue"),
      meta: { public: true },
    },
    {
      path: "/survey/:eventId",
      name: "public-survey",
      component: () => import("@/views/public/SurveyPage.vue"),
      meta: { public: true },
    },
    {
      path: "/live/:code?",
      name: "live-session",
      component: () => import("@/views/public/LivePage.vue"),
      meta: { public: true },
    },

    // ==========================================
    // AUTH
    // ==========================================
    {
      path: "/login",
      name: "login",
      component: () => import("@/views/LoginView.vue"),
      meta: { guest: true },
    },

    // ==========================================
    // DASHBOARD — butuh login
    // ==========================================
    {
      path: "/dashboard",
      component: () => import("@/layouts/DashboardLayout.vue"),
      meta: { requiresAuth: true },
      children: [
        {
          path: "",
          name: "dashboard",
          component: () => import("@/views/dashboard/HomeView.vue"),
        },
        {
          path: "events",
          name: "events",
          component: () => import("@/views/dashboard/EventsView.vue"),
        },
        {
          path: "committees",
          name: "committees",
          component: () => import("@/views/dashboard/CommitteesView.vue"),
        },
        {
          path: "ai-tools",
          name: "ai-tools",
          component: () => import("@/views/dashboard/AiToolsView.vue"),
        },
        {
          path: "attendance",
          name: "attendance",
          component: () => import("@/views/dashboard/AttendanceView.vue"),
        },
        {
          path: "financial",
          name: "financial",
          component: () => import("@/views/dashboard/FinancialView.vue"),
        },
        {
          path: "tournament",
          name: "tournament",
          component: () => import("@/views/dashboard/TournamentView.vue"),
        },
        {
          path: "analytics",
          name: "analytics",
          component: () => import("@/views/dashboard/AnalyticsView.vue"),
        },
        {
          path: "chatbot",
          name: "chatbot",
          component: () => import("@/views/dashboard/ChatbotView.vue"),
        },
        {
          path: "users",
          name: "users",
          component: () => import("@/views/dashboard/UsersView.vue"),
        },
        {
          path: "profile",
          name: "profile",
          component: () => import("@/views/dashboard/ProfileView.vue"),
        },
        {
          path: "organizations",
          name: "organizations",
          component: () => import("@/views/dashboard/OrganizationsView.vue"),
        },
        {
          path: "documents",
          name: "documents",
          component: () => import("@/views/dashboard/DocumentsView.vue"),
        },
        {
          path: "form-builder",
          name: "form-builder",
          component: () => import("@/views/dashboard/FormBuilderView.vue"),
        },
        {
          path: "risk-assessment",
          name: "risk-assessment",
          component: () => import("@/views/dashboard/RiskAssessmentView.vue"),
        },
        {
          path: "notifications",
          name: "notifications",
          component: () => import("@/views/dashboard/NotificationView.vue"),
        },
        {
          path: "performance",
          name: "performance",
          component: () => import("@/views/dashboard/PerformanceView.vue"),
        },
        {
          path: "task-templates",
          name: "task-templates",
          component: () => import("@/views/dashboard/TaskTemplatesView.vue"),
        },
        {
          path: "sponsorship",
          name: "sponsorship",
          component: () => import("@/views/dashboard/SponsorshipView.vue"),
        },
        {
          path: "knowledge-base",
          name: "knowledge-base",
          component: () => import("@/views/dashboard/KnowledgeBaseView.vue"),
        },
        {
          path: "audit-log",
          name: "audit-log",
          component: () => import("@/views/dashboard/AuditLogView.vue"),
        },
        {
          path: "venue-map",
          name: "venue-map",
          component: () => import("@/views/dashboard/VenueMapView.vue"),
        },
        {
          path: "vendor-logistics",
          name: "vendor-logistics",
          component: () => import("@/views/dashboard/VendorLogisticsView.vue"),
        },
        {
          path: "schedule-calendar",
          name: "schedule-calendar",
          component: () => import("@/views/dashboard/ScheduleCalendarView.vue"),
        },
        {
          path: "survey",
          name: "survey",
          component: () => import("@/views/dashboard/SurveyView.vue"),
        },
        {
          path: "certificates",
          name: "certificates",
          component: () => import("@/views/dashboard/CertificateView.vue"),
        },
        {
          path: "live-sessions",
          name: "live-sessions",
          component: () => import("@/views/dashboard/LiveSessionView.vue"),
        },
      ],
    },

    {
      path: "/",
      redirect: "/dashboard",
    },
  ],
});

router.beforeEach((to, from) => {
  const token = localStorage.getItem("token");

  if (to.meta.public) return true;
  if (to.meta.guest && token) return "/dashboard";
  if (to.meta.requiresAuth && !token) return "/login";

  return true;
});

export default router;
