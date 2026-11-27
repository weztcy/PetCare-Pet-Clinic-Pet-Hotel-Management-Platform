import React from "react";
import ReactDOM from "react-dom/client";
import {
  BrowserRouter,
  Routes,
  Route,
  Navigate,
  useLocation,
} from "react-router-dom";
import { AppProvider, useApp } from "./lib/context";
import { Layout } from "./components/Layout";
import { Loading } from "./components/UI";
import { AuthPage } from "./features/auth/AuthPage";
import { Dashboard } from "./features/dashboard/Dashboard";
import { Directory, ProviderDetail } from "./features/providers/Providers";
import { PetsPage, PetDetail, HealthPage } from "./features/pets/Pets";
import {
  BookingsPage,
  BookingDetail,
  CalendarPage,
} from "./features/bookings/Bookings";
import { ManagePage } from "./features/operations/Manage";
import {
  ReportsPage,
  TransactionsPage,
  AdminPage,
} from "./features/operations/Admin";
import {
  SettingsPage,
  NotificationsPage,
  HelpPage,
} from "./features/account/Account";
import "./styles.css";
function Protected({ children }: { children: React.ReactNode }) {
  const { user, loading } = useApp(),
    l = useLocation();
  if (loading) return <Loading />;
  return user ? (
    children
  ) : (
    <Navigate
      to={"/login?next=" + encodeURIComponent(l.pathname + l.search)}
      replace
    />
  );
}
function App() {
  return (
    <BrowserRouter>
      <AppProvider>
        <Routes>
          <Route path="login" element={<AuthPage />} />
          <Route path="register" element={<AuthPage />} />
          <Route path="auth" element={<AuthPage />} />
          <Route element={<Layout />}>
            <Route index element={<Dashboard />} />
            <Route path="providers" element={<Directory />} />
            <Route path="providers/:id" element={<ProviderDetail />} />
            <Route
              path="pets"
              element={
                <Protected>
                  <PetsPage />
                </Protected>
              }
            />
            <Route
              path="pets/:id"
              element={
                <Protected>
                  <PetDetail />
                </Protected>
              }
            />
            <Route
              path="health"
              element={
                <Protected>
                  <HealthPage />
                </Protected>
              }
            />
            <Route
              path="bookings"
              element={
                <Protected>
                  <BookingsPage />
                </Protected>
              }
            />
            <Route
              path="bookings/:id"
              element={
                <Protected>
                  <BookingDetail />
                </Protected>
              }
            />
            <Route
              path="calendar"
              element={
                <Protected>
                  <CalendarPage />
                </Protected>
              }
            />
            <Route
              path="manage/:section"
              element={
                <Protected>
                  <ManagePage />
                </Protected>
              }
            />
            <Route
              path="admin/:section"
              element={
                <Protected>
                  <AdminPage />
                </Protected>
              }
            />
            <Route
              path="transactions"
              element={
                <Protected>
                  <TransactionsPage />
                </Protected>
              }
            />
            <Route
              path="reports"
              element={
                <Protected>
                  <ReportsPage />
                </Protected>
              }
            />
            <Route
              path="notifications"
              element={
                <Protected>
                  <NotificationsPage />
                </Protected>
              }
            />
            <Route
              path="settings"
              element={
                <Protected>
                  <SettingsPage />
                </Protected>
              }
            />
            <Route path="help" element={<HelpPage />} />
            <Route path="*" element={<Navigate to="/" replace />} />
          </Route>
        </Routes>
      </AppProvider>
    </BrowserRouter>
  );
}
ReactDOM.createRoot(document.getElementById("root")!).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>,
);
