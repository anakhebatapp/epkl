import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { Toaster } from 'react-hot-toast';
import useAuthStore from './stores/authStore';
import AppLayout from './layouts/AppLayout';
import StudentLayout from './layouts/StudentLayout';
import LoginPage from './pages/LoginPage';
import AdminDashboard from './pages/admin/AdminDashboard';
import AttendanceGrid from './pages/admin/AttendanceGrid';
import JournalsPage from './pages/admin/JournalsPage';

// Master Data
import StudentsPage from './pages/admin/master/StudentsPage';
import TeachersPage from './pages/admin/master/TeachersPage';
import CompaniesPage from './pages/admin/master/CompaniesPage';
import ClassesPage from './pages/admin/master/ClassesPage';
import SettingsPage from './pages/admin/SettingsPage';

// Student Pages
import StudentDashboard from './pages/student/StudentDashboard';
import StudentAttendance from './pages/student/StudentAttendance';
import StudentJournals from './pages/student/StudentJournals';
import StudentJournalForm from './pages/student/StudentJournalForm';
import StudentHistory from './pages/student/StudentHistory';
import StudentSettings from './pages/student/StudentSettings';

// Other Pages
import PermissionsPage from './pages/admin/PermissionsPage';
import ParentTrackingPage from './pages/public/ParentTrackingPage';
import PrivacyPolicy from './pages/public/PrivacyPolicy';
import RoleDashboard from './pages/admin/RoleDashboard';

// Placeholder for pages not yet built
function ComingSoon({ title }) {
  return (
    <div>
      <h1 className="page-title">{title}</h1>
      <div className="card" style={{ marginTop: '16px' }}>
        <div className="card-body empty-state">
          <div className="icon">🚧</div>
          <h3>Dalam Pengembangan</h3>
          <p style={{ marginTop: '8px' }}>Halaman ini sedang dikembangkan.</p>
        </div>
      </div>
    </div>
  );
}

function ProtectedRoute({ children, roles }) {
  const { user, token } = useAuthStore();
  if (!token) return <Navigate to="/login" replace />;
  if (roles && !roles.includes(user?.role)) return <Navigate to="/login" replace />;
  return children;
}

export default function App() {
  return (
    <BrowserRouter>
      <Toaster position="top-right" toastOptions={{
        style: { background: '#1e293b', color: '#f1f5f9', border: '1px solid rgba(255,255,255,0.08)' }
      }} />
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/" element={<Navigate to="/login" replace />} />

        {/* Admin */}
        <Route path="/admin" element={<ProtectedRoute roles={['admin']}><AppLayout /></ProtectedRoute>}>
          <Route path="dashboard" element={<AdminDashboard />} />
          <Route path="attendance" element={<AttendanceGrid />} />
          <Route path="journals" element={<JournalsPage />} />
          <Route path="students" element={<StudentsPage />} />
          <Route path="teachers" element={<TeachersPage />} />
          <Route path="companies" element={<CompaniesPage />} />
          <Route path="classes" element={<ClassesPage />} />
          <Route path="assessments" element={<ComingSoon title="Penilaian" />} />
          <Route path="settings" element={<SettingsPage />} />
        </Route>

        {/* Guru */}
        <Route path="/guru" element={<ProtectedRoute roles={['guru']}><AppLayout /></ProtectedRoute>}>
          <Route path="dashboard" element={<RoleDashboard />} />
          <Route path="attendance" element={<AttendanceGrid />} />
          <Route path="journals" element={<JournalsPage />} />
          <Route path="students" element={<StudentsPage />} />
          <Route path="permissions" element={<PermissionsPage />} />
          <Route path="assessments" element={<ComingSoon title="Penilaian" />} />
        </Route>

        {/* Student (PWA — Mobile-First with Bottom Nav) */}
        <Route path="/student" element={<ProtectedRoute roles={['siswa']}><StudentLayout /></ProtectedRoute>}>
          <Route path="dashboard" element={<StudentDashboard />} />
          <Route path="attendance" element={<StudentAttendance />} />
          <Route path="journals" element={<StudentJournals />} />
          <Route path="journals/create" element={<StudentJournalForm />} />
          <Route path="history" element={<StudentHistory />} />
          <Route path="settings" element={<StudentSettings />} />
        </Route>

        {/* Perusahaan */}
        <Route path="/perusahaan" element={<ProtectedRoute roles={['perusahaan']}><AppLayout /></ProtectedRoute>}>
          <Route path="dashboard" element={<RoleDashboard />} />
          <Route path="attendance" element={<AttendanceGrid />} />
          <Route path="journals" element={<JournalsPage />} />
          <Route path="students" element={<StudentsPage />} />
          <Route path="assessments" element={<ComingSoon title="Penilaian" />} />
        </Route>

        {/* Orang Tua (Public) */}
        <Route path="/ortu" element={<ParentTrackingPage />} />

        {/* Public Information */}
        <Route path="/privacy-policy" element={<PrivacyPolicy />} />
      </Routes>
    </BrowserRouter>
  );
}
