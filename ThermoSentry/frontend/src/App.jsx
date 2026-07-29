import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import { AlertProvider } from './context/AlertContext';
import { WebSocketProvider } from './context/WebSocketContext';
import AppLayout from './components/Layout/AppLayout';
import ProtectedRoute from './components/common/ProtectedRoute';
import LoginPage from './pages/LoginPage';
import FloorPlanPage from './pages/FloorPlanPage';
import RackDetailPage from './pages/RackDetailPage';
import AlertsPage from './pages/AlertsPage';
import ReportsPage from './pages/ReportsPage';
import AdminPage from './pages/AdminPage';
import ObservabilityPage from './pages/ObservabilityPage';
import NotFoundPage from './pages/NotFoundPage';
import './styles/global.css';

function App() {
  return (
    <AuthProvider>
      <AlertProvider>
        <WebSocketProvider>
          <Router>
            <Routes>
              <Route path="/login" element={<LoginPage />} />
              <Route
                path="/"
                element={
                  <ProtectedRoute>
                    <AppLayout />
                  </ProtectedRoute>
                }
              >
                <Route index element={<FloorPlanPage />} />
                <Route path="rack/:id" element={<RackDetailPage />} />
                <Route path="alerts" element={<AlertsPage />} />
                <Route
                  path="reports"
                  element={
                    <ProtectedRoute requiredRoles={['ROLE_ADMIN', 'ROLE_FACILITY_ENGINEER']}>
                      <ReportsPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="admin"
                  element={
                    <ProtectedRoute requiredRoles={['ROLE_ADMIN']}>
                      <AdminPage />
                    </ProtectedRoute>
                  }
                />
                <Route
                  path="admin/observability"
                  element={
                    <ProtectedRoute requiredRoles={['ROLE_ADMIN']}>
                      <ObservabilityPage />
                    </ProtectedRoute>
                  }
                />
              </Route>
              <Route path="/404" element={<NotFoundPage />} />
              <Route path="*" element={<Navigate to="/404" replace />} />
            </Routes>
          </Router>
        </WebSocketProvider>
      </AlertProvider>
    </AuthProvider>
  );
}

export default App;