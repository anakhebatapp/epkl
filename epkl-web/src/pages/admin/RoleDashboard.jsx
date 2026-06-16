import { useEffect, useState } from 'react';
import { motion } from 'framer-motion';
import api from '../../lib/api';
import useAuthStore from '../../stores/authStore';
import AdSenseBanner from '../../components/AdSenseBanner';
import TeacherMonitoring from './TeacherMonitoring';

/**
 * Dashboard for Guru Pembimbing & Perusahaan roles.
 * Builds stats purely from existing API endpoints (no backend changes).
 */
export default function RoleDashboard() {
  const { user } = useAuthStore();
  const [loading, setLoading] = useState(true);
  const [stats, setStats] = useState(null);
  const [recentJournals, setRecentJournals] = useState([]);

  const isGuru = user?.role === 'guru';
  const roleLabel = isGuru ? 'Guru Pembimbing' : 'Perusahaan';

  useEffect(() => {
    loadDashboard();
  }, []);

  const loadDashboard = async () => {
    setLoading(true);
    try {
      const today = new Date();
      const month = today.getMonth() + 1;
      const year = today.getFullYear();
      const todayStr = today.toISOString().slice(0, 10);

      // 1. Fetch all students assigned to this user (no pagination, get all)
      const studentsRes = await api.get('/master/students?per_page=9999');
      const allStudents = studentsRes.data.data?.data || studentsRes.data.data || [];
      const totalSiswa = allStudents.length;

      // Gather student IDs for matching
      const studentIds = new Set(allStudents.map(s => s.id));

      // 2. Fetch journals for the month
      const journalsRes = await api.get(`/journals?month=${month}&year=${year}&per_page=9999`);
      const rawJournals = journalsRes.data.data?.data || journalsRes.data.data || [];
      const allJournals = Array.isArray(rawJournals) ? rawJournals : [];

      // Filter journals to only students belonging to this user
      const myJournals = allJournals.filter(j => studentIds.has(j.user_id));

      // Count reviewed vs pending
      let jurnalApproved = 0;
      let jurnalPending = 0;
      myJournals.forEach(j => {
        if (isGuru) {
          j.reviewed_guru ? jurnalApproved++ : jurnalPending++;
        } else {
          j.reviewed_perusahaan ? jurnalApproved++ : jurnalPending++;
        }
      });

      // 3. Fetch attendance for today via monthly grid
      const attendanceRes = await api.get(`/attendances/monthly?month=${month}&year=${year}&per_page=9999`);
      const attendanceData = attendanceRes.data.data;
      const grid = attendanceData?.grid || [];
      const dayOfMonth = today.getDate();

      // Filter grid to only my students
      let todayHadir = 0;
      let todayBelumPresensi = 0;
      let todayIjin = 0;

      grid.forEach(row => {
        if (!studentIds.has(row.student.id)) return;
        const dayInfo = row.days?.[dayOfMonth];
        if (!dayInfo) {
          todayBelumPresensi++;
          return;
        }
        const status = dayInfo.status;
        if (status === 'H') todayHadir++;
        else if (status === 'S' || status === 'I') todayIjin++;
        else if (status === '-') todayBelumPresensi++;
        else todayBelumPresensi++;
      });

      // If grid doesn't cover all students, mark missing as belum presensi
      const gridStudentIds = new Set(grid.map(r => r.student.id));
      allStudents.forEach(s => {
        if (!gridStudentIds.has(s.id)) {
          todayBelumPresensi++;
        }
      });

      // 4. Fetch permissions (ijin/sakit) for today
      const permissionsRes = await api.get(`/permissions?month=${month}&year=${year}&per_page=9999`);
      const permData = permissionsRes.data.data?.data || permissionsRes.data.data || [];
      const permList = Array.isArray(permData) ? permData : [];
      const todayPermissions = permList.filter(p => {
        return p.date === todayStr && studentIds.has(p.user_id);
      });

      // Adjust: if permissions exist for today but weren't counted above
      const permStudentIds = new Set(todayPermissions.map(p => p.user_id));
      // todayIjin should include permissions count (avoid double counting)
      let additionalIjin = 0;
      permStudentIds.forEach(pid => {
        // If this student was already counted as ijin via attendance grid, skip
        const inGrid = grid.find(r => r.student.id === pid);
        if (inGrid) {
          const dayInfo = inGrid.days?.[dayOfMonth];
          if (dayInfo && (dayInfo.status === 'S' || dayInfo.status === 'I')) return;
        }
        additionalIjin++;
      });
      todayIjin += additionalIjin;

      // Get recent 5 pending journals
      const pendingJournals = myJournals
        .filter(j => isGuru ? !j.reviewed_guru : !j.reviewed_perusahaan)
        .sort((a, b) => new Date(b.date) - new Date(a.date))
        .slice(0, 5);

      setStats({
        totalSiswa,
        jurnalApproved,
        jurnalPending,
        todayHadir,
        todayBelumPresensi,
        todayIjin,
      });
      setRecentJournals(pendingJournals);
    } catch (err) {
      console.error('Dashboard load error:', err);
      setStats(null);
    } finally {
      setLoading(false);
    }
  };

  const statCards = stats ? [
    { icon: '👥', value: stats.totalSiswa, label: isGuru ? 'Siswa Bimbingan' : 'Siswa PKL', color: '#6366f1' },
    { icon: '✅', value: stats.jurnalApproved, label: 'Jurnal Disetujui', color: '#22c55e' },
    { icon: '⏳', value: stats.jurnalPending, label: 'Jurnal Pending', color: '#f59e0b' },
    { icon: '📋', value: stats.todayHadir, label: 'Hadir Hari Ini', color: '#06b6d4' },
    { icon: '❌', value: stats.todayBelumPresensi, label: 'Belum Presensi', color: '#ef4444' },
    { icon: '📝', value: stats.todayIjin, label: 'Ijin/Sakit Hari Ini', color: '#8b5cf6' },
  ] : [];

  return (
    <div>
      <div style={{ marginBottom: '24px' }}>
        <h1 className="page-title">Dashboard {roleLabel}</h1>
        <p style={{ color: 'var(--text-secondary)', marginTop: '4px' }}>
          Selamat datang, {user?.name}! Berikut ringkasan data siswa Anda.
        </p>
      </div>

      <AdSenseBanner />

      {loading ? (
        <div className="stat-grid">
          {[...Array(6)].map((_, i) => (
            <div key={i} className="stat-card loading" style={{ height: '120px' }} />
          ))}
        </div>
      ) : !stats ? (
        <div className="card">
          <div className="card-body empty-state">
            <div className="icon">⚠️</div>
            <h3>Gagal memuat data</h3>
            <p style={{ marginTop: '8px' }}>Silakan coba refresh halaman.</p>
          </div>
        </div>
      ) : (
        <>
          <div className="stat-grid">
            {statCards.map((card, i) => (
              <motion.div
                key={i}
                className="stat-card"
                style={{ '--stat-color': card.color }}
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: i * 0.06 }}
              >
                <div className="stat-icon">{card.icon}</div>
                <div className="stat-value" style={{ color: card.color }}>{card.value}</div>
                <div className="stat-label">{card.label}</div>
              </motion.div>
            ))}
          </div>

          {/* Recent Pending Journals */}
          {recentJournals.length > 0 && (
            <motion.div
              className="card"
              style={{ marginTop: '24px' }}
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.4 }}
            >
              <div className="card-header">
                <h3 style={{ fontSize: '16px', fontWeight: '600' }}>⏳ Jurnal Menunggu Review</h3>
                <span className="badge badge-warning">{recentJournals.length} terbaru</span>
              </div>
              <div style={{ padding: '0' }}>
                {recentJournals.map((j, idx) => (
                  <div key={j.id} style={{
                    padding: '14px 20px',
                    borderBottom: idx < recentJournals.length - 1 ? '1px solid var(--border)' : 'none',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    gap: '12px',
                  }}>
                    <div style={{ flex: 1, minWidth: 0 }}>
                      <div style={{ fontWeight: 600, fontSize: '14px', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                        {j.kegiatan}
                      </div>
                      <div style={{ fontSize: '12px', color: 'var(--text-muted)', marginTop: '2px' }}>
                        {j.user?.name || 'Siswa'} • {j.date}
                      </div>
                    </div>
                    <span className="badge badge-warning" style={{ flexShrink: 0 }}>Pending</span>
                  </div>
                ))}
              </div>
            </motion.div>
          )}
          {/* Guru Rank Card */}
          {isGuru && (
            <TeacherMonitoring compact={true} highlightGuruId={user?.id} />
          )}

          {/* Info Card */}
          <motion.div
            className="card"
            style={{ marginTop: '24px' }}
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.5 }}
          >
            <div className="card-header">
              <h3 style={{ fontSize: '16px', fontWeight: '600' }}>🎉 ePKL v3 Aktif</h3>
            </div>
            <div className="card-body">
              <p style={{ color: 'var(--text-secondary)', fontSize: '14px' }}>
                {isGuru
                  ? 'Anda login sebagai Guru Pembimbing. Gunakan menu di sebelah kiri untuk memantau presensi, jurnal, dan data siswa bimbingan Anda.'
                  : 'Anda login sebagai Perusahaan/DUDI. Gunakan menu di sebelah kiri untuk memantau presensi dan jurnal siswa yang PKL di tempat Anda.'
                }
              </p>
            </div>
          </motion.div>
        </>
      )}
    </div>
  );
}
