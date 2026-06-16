import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { motion } from 'framer-motion';
import useAuthStore from '../stores/authStore';
import {
  HiOutlineHome, HiOutlineClipboardList, HiOutlineDocumentText,
  HiOutlineUserGroup, HiOutlineAcademicCap, HiOutlineOfficeBuilding,
  HiOutlineCog, HiOutlineLogout, HiOutlineChartBar, HiOutlineClipboardCheck,
  HiOutlineCalendar, HiOutlineMenu, HiOutlineX, HiOutlineCollection,
  HiOutlineDocumentDuplicate, HiOutlineShieldCheck
} from 'react-icons/hi';
import { useState } from 'react';

const navConfig = {
  admin: [
    { section: 'Utama', items: [
      { to: '/admin/dashboard', icon: <HiOutlineHome />, label: 'Dashboard' },
    ]},
    { section: 'Monitoring', items: [
      { to: '/admin/attendance', icon: <HiOutlineClipboardList />, label: 'Presensi' },
      { to: '/admin/journals', icon: <HiOutlineDocumentText />, label: 'Jurnal' },
    ]},
    { section: 'Data Master', items: [
      { to: '/admin/students', icon: <HiOutlineUserGroup />, label: 'Siswa' },
      { to: '/admin/teachers', icon: <HiOutlineAcademicCap />, label: 'Guru Pembimbing' },
      { to: '/admin/companies', icon: <HiOutlineOfficeBuilding />, label: 'Perusahaan' },
      { to: '/admin/classes', icon: <HiOutlineCollection />, label: 'Kelas' },
    ]},
    { section: 'Lainnya', items: [
      { to: '/admin/assessments', icon: <HiOutlineChartBar />, label: 'Penilaian' },
      { to: '/admin/settings', icon: <HiOutlineCog />, label: 'Pengaturan' },
    ]},
  ],
  guru: [
    { section: 'Utama', items: [
      { to: '/guru/dashboard', icon: <HiOutlineHome />, label: 'Dashboard' },
    ]},
    { section: 'Monitoring', items: [
      { to: '/guru/attendance', icon: <HiOutlineClipboardList />, label: 'Presensi' },
      { to: '/guru/journals', icon: <HiOutlineDocumentText />, label: 'Jurnal' },
      { to: '/guru/students', icon: <HiOutlineUserGroup />, label: 'Siswa' },
      { to: '/guru/permissions', icon: <HiOutlineShieldCheck />, label: 'Perijinan' },
    ]},
    { section: 'Lainnya', items: [
      { to: '/guru/assessments', icon: <HiOutlineChartBar />, label: 'Penilaian' },
    ]},
  ],
  siswa: [
    { section: 'Utama', items: [
      { to: '/student/dashboard', icon: <HiOutlineHome />, label: 'Dashboard' },
      { to: '/student/attendance', icon: <HiOutlineClipboardList />, label: 'Presensi' },
      { to: '/student/journals', icon: <HiOutlineDocumentText />, label: 'Jurnal' },
      { to: '/student/settings', icon: <HiOutlineCog />, label: 'Pengaturan' },
    ]},
  ],
  perusahaan: [
    { section: 'Utama', items: [
      { to: '/perusahaan/dashboard', icon: <HiOutlineHome />, label: 'Dashboard' },
      { to: '/perusahaan/attendance', icon: <HiOutlineClipboardList />, label: 'Presensi' },
      { to: '/perusahaan/journals', icon: <HiOutlineDocumentText />, label: 'Jurnal' },
      { to: '/perusahaan/assessments', icon: <HiOutlineChartBar />, label: 'Penilaian' },
    ]},
  ],
  ortu: [
    { section: 'Utama', items: [
      { to: '/ortu/attendance', icon: <HiOutlineClipboardList />, label: 'Kehadiran' },
      { to: '/ortu/journals', icon: <HiOutlineDocumentText />, label: 'Jurnal' },
    ]},
  ],
};

export default function AppLayout() {
  const { user, logout } = useAuthStore();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const sections = navConfig[user?.role] || [];

  return (
    <div className="app-layout">
      <aside className={`sidebar ${sidebarOpen ? 'open' : ''}`}>
        <div className="sidebar-header">
          <img src="/saka.png" alt="Logo" className="sidebar-logo" />
          <div>
            <div className="sidebar-title">ePKL v3</div>
            <div className="sidebar-subtitle">SMKN 1 Kawunganten</div>
          </div>
          <button className="btn btn-sm" onClick={() => setSidebarOpen(false)}
            style={{ display: 'none', marginLeft: 'auto' }}>
            <HiOutlineX />
          </button>
        </div>

        <nav className="sidebar-nav">
          {sections.map((section) => (
            <div className="nav-section" key={section.section}>
              <div className="nav-section-title">{section.section}</div>
              {section.items.map((item) => (
                <NavLink
                  key={item.to}
                  to={item.to}
                  className={({ isActive }) => `nav-item ${isActive ? 'active' : ''}`}
                  onClick={() => setSidebarOpen(false)}
                >
                  <span className="icon">{item.icon}</span>
                  {item.label}
                </NavLink>
              ))}
            </div>
          ))}
        </nav>

        <div className="sidebar-footer">
          <div className="user-card">
            <div className="user-avatar">
              {user?.name?.charAt(0)?.toUpperCase()}
            </div>
            <div className="user-info">
              <div className="user-name">{user?.name}</div>
              <div className="user-role">{user?.role}</div>
            </div>
            <button onClick={handleLogout} className="btn btn-sm" title="Logout"
              style={{ background: 'transparent', color: 'var(--danger)' }}>
              <HiOutlineLogout size={18} />
            </button>
          </div>
        </div>
      </aside>

      <main className="main-content">
        <header className="main-header">
          <button className="btn btn-sm"
            onClick={() => setSidebarOpen(!sidebarOpen)}
            style={{ display: 'none' }}>
            <HiOutlineMenu size={20} />
          </button>
          <div />
          <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
            <span style={{ fontSize: '13px', color: 'var(--text-secondary)' }}>
              {new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
            </span>
          </div>
        </header>

        <div className="main-body fade-in">
          <Outlet />
        </div>
      </main>
    </div>
  );
}
