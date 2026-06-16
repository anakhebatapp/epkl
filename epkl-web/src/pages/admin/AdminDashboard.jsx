import { useEffect, useState } from 'react';
import { motion } from 'framer-motion';
import api from '../../lib/api';
import useAuthStore from '../../stores/authStore';
import TeacherMonitoring from './TeacherMonitoring';

export default function AdminDashboard() {
  const { user } = useAuthStore();
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    api.get('/dashboard/admin').then(res => {
      setStats(res.data.data);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, []);

  const statCards = stats ? [
    { icon: '👥', value: stats.total_siswa, label: 'Total Siswa', color: '#6366f1' },
    { icon: '👨‍🏫', value: stats.total_guru, label: 'Guru Pembimbing', color: '#8b5cf6' },
    { icon: '🏢', value: stats.total_perusahaan, label: 'Perusahaan', color: '#06b6d4' },
    { icon: '✅', value: stats.today_hadir, label: 'Hadir Hari Ini', color: '#22c55e' },
    { icon: '🤒', value: stats.today_sakit, label: 'Sakit Hari Ini', color: '#ef4444' },
    { icon: '📋', value: stats.today_ijin, label: 'Ijin Hari Ini', color: '#f59e0b' },
    { icon: '📝', value: stats.today_jurnal, label: 'Jurnal Hari Ini', color: '#3b82f6' },
  ] : [];

  return (
    <div>
      <div style={{ marginBottom: '24px' }}>
        <h1 className="page-title">Dashboard Admin</h1>
        <p style={{ color: 'var(--text-secondary)', marginTop: '4px' }}>
          Selamat datang, {user?.name}! Berikut ringkasan ePKL hari ini.
        </p>
      </div>

      {loading ? (
        <div className="stat-grid">
          {[...Array(7)].map((_, i) => (
            <div key={i} className="stat-card loading" style={{ height: '120px' }} />
          ))}
        </div>
      ) : (
        <div className="stat-grid">
          {statCards.map((card, i) => (
            <motion.div
              key={i}
              className="stat-card"
              style={{ '--stat-color': card.color }}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: i * 0.05 }}
            >
              <div className="stat-icon">{card.icon}</div>
              <div className="stat-value" style={{ color: card.color }}>{card.value}</div>
              <div className="stat-label">{card.label}</div>
            </motion.div>
          ))}
        </div>
      )}

      <TeacherMonitoring />

      <div className="card" style={{ marginTop: '24px' }}>
        <div className="card-header">
          <h3 style={{ fontSize: '16px', fontWeight: '600' }}>🎉 Sistem ePKL v3 Aktif</h3>
        </div>
        <div className="card-body">
          <p style={{ color: 'var(--text-secondary)', fontSize: '14px' }}>
            Sistem presensi dan jurnal PKL SMKN 1 Kawunganten berjalan normal.
            Periode PKL: Juni — Desember 2026 (Tahun Ajaran 2026/2027)
          </p>
        </div>
      </div>
    </div>
  );
}
