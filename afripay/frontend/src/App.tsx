import React from 'react'
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import ToastContainer from './components/ui/Toast'
import ProtectedRoute from './components/auth/ProtectedRoute'
import AdminRoute from './components/auth/AdminRoute'

// Public Pages
import HomePage from './pages/public/HomePage'
import LoginPage from './pages/public/LoginPage'
import RegisterPage from './pages/public/RegisterPage'
import ForgotPasswordPage from './pages/public/ForgotPasswordPage'
import ResetPasswordPage from './pages/public/ResetPasswordPage'
import AboutPage from './pages/public/AboutPage'
import ContactPage from './pages/public/ContactPage'
import HelpCenterPage from './pages/public/HelpCenterPage'
import FAQPage from './pages/public/FAQPage'
import TermsPage from './pages/public/TermsPage'
import PrivacyPage from './pages/public/PrivacyPage'
import AMLPolicyPage from './pages/public/AMLPolicyPage'
import FeesPage from './pages/public/FeesPage'

// Customer Dashboard Pages
import DashboardLayout from './pages/dashboard/DashboardLayout'
import OverviewPage from './pages/dashboard/OverviewPage'
import WalletsPage from './pages/dashboard/WalletsPage'
import TransactionsPage from './pages/dashboard/TransactionsPage'
import CryptoPage from './pages/dashboard/CryptoPage'
import FlightsPage from './pages/dashboard/FlightsPage'
import AirtimePage from './pages/dashboard/AirtimePage'
import DataPage from './pages/dashboard/DataPage'
import BillsPage from './pages/dashboard/BillsPage'
import ReferralsPage from './pages/dashboard/ReferralsPage'
import SupportPage from './pages/dashboard/SupportPage'
import SettingsPage from './pages/dashboard/SettingsPage'

// Admin Dashboard Pages
import AdminLayout from './pages/admin/AdminLayout'
import AdminOverviewPage from './pages/admin/AdminOverviewPage'
import AdminUsersPage from './pages/admin/AdminUsersPage'
import AdminTransactionsPage from './pages/admin/AdminTransactionsPage'
import AdminKycPage from './pages/admin/AdminKycPage'
import AdminCryptoPage from './pages/admin/AdminCryptoPage'
import AdminFlightsPage from './pages/admin/AdminFlightsPage'
import AdminSettingsPage from './pages/admin/AdminSettingsPage'

const App: React.FC = () => {
  return (
    <BrowserRouter>
      <Routes>
        {/* Public Routes */}
        <Route path="/" element={<HomePage />} />
        <Route path="/login" element={<LoginPage />} />
        <Route path="/register" element={<RegisterPage />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
        <Route path="/reset-password" element={<ResetPasswordPage />} />
        <Route path="/about" element={<AboutPage />} />
        <Route path="/contact" element={<ContactPage />} />
        <Route path="/help" element={<HelpCenterPage />} />
        <Route path="/faq" element={<FAQPage />} />
        <Route path="/terms" element={<TermsPage />} />
        <Route path="/privacy" element={<PrivacyPage />} />
        <Route path="/aml-policy" element={<AMLPolicyPage />} />
        <Route path="/fees" element={<FeesPage />} />

        {/* Customer Dashboard Routes */}
        <Route
          path="/dashboard"
          element={
            <ProtectedRoute>
              <DashboardLayout />
            </ProtectedRoute>
          }
        >
          <Route index element={<OverviewPage />} />
          <Route path="wallets" element={<WalletsPage />} />
          <Route path="transactions" element={<TransactionsPage />} />
          <Route path="crypto" element={<CryptoPage />} />
          <Route path="flights" element={<FlightsPage />} />
          <Route path="airtime" element={<AirtimePage />} />
          <Route path="data" element={<DataPage />} />
          <Route path="bills" element={<BillsPage />} />
          <Route path="referrals" element={<ReferralsPage />} />
          <Route path="support" element={<SupportPage />} />
          <Route path="settings" element={<SettingsPage />} />
        </Route>

        {/* Admin Dashboard Routes */}
        <Route
          path="/admin"
          element={
            <AdminRoute>
              <AdminLayout />
            </AdminRoute>
          }
        >
          <Route index element={<AdminOverviewPage />} />
          <Route path="users" element={<AdminUsersPage />} />
          <Route path="transactions" element={<AdminTransactionsPage />} />
          <Route path="kyc" element={<AdminKycPage />} />
          <Route path="crypto" element={<AdminCryptoPage />} />
          <Route path="flights" element={<AdminFlightsPage />} />
          <Route path="settings" element={<AdminSettingsPage />} />
        </Route>

        {/* Fallback */}
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>

      <ToastContainer />
    </BrowserRouter>
  )
}

export default App
