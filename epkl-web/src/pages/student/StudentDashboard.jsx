import { useState, useEffect } from 'react';
import useAuthStore from '../../stores/authStore';
import api from '../../lib/api';

export default function StudentDashboard() {
  const { user } = useAuthStore();
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);

  const fetchDashboard = async () => {
    try {
      const res = await api.get('/dashboard/student');
      setStats(res.data.data);
    } catch {} finally { setLoading(false); }
  };

  useEffect(() => { fetchDashboard(); }, []);

  const safeInt = (v) => parseInt(v) || 0;
  const pts = safeInt(stats?.total_points);
  const levelTitle = pts >= 500 ? 'Legend' : pts >= 300 ? 'Expert' : pts >= 150 ? 'Pro' : pts >= 50 ? 'Active' : 'Starter';
  const levelProgress = pts >= 500 ? 100 : pts >= 300 ? ((pts-300)/200)*100 : pts >= 150 ? ((pts-150)/150)*100 : pts >= 50 ? ((pts-50)/100)*100 : (pts/50)*100;

  if (loading) return <div className="student-loading"><div className="spinner" /></div>;

  return (
    <div className="student-page fade-in">
      {/* Greeting */}
      <div className="student-greeting">
        <p className="greeting-sub">Welcome back,</p>
        <h1 className="greeting-name">{user?.name || 'Siswa'}</h1>
        <p className="greeting-info"><span className="material-icon">📚</span> {user?.jurusan || 'Jurusan'}</p>
      </div>

      {/* Alerts */}
      {stats?.today_status === 'belum_absen' && (
        <div className="student-alert alert-danger">
          <span className="alert-icon">⚠️</span>
          <div className="alert-content">
            <strong>Action Required</strong>
            <p>Belum absen hari ini</p>
          </div>
        </div>
      )}
      {stats?.today_status === 'sudah_masuk' && !stats?.has_journal_today && (
        <div className="student-alert alert-warning">
          <span className="alert-icon">📝</span>
          <div className="alert-content">
            <strong>Reminder</strong>
            <p>Belum mengisi jurnal hari ini</p>
          </div>
        </div>
      )}
      {stats?.missing_journals?.length > 0 && (
        <div className="student-alert alert-info">
          <span className="alert-icon">📋</span>
          <div className="alert-content">
            <strong>Jurnal Tertinggal</strong>
            <p>{stats.missing_journals.slice(0,5).join(', ')}</p>
          </div>
        </div>
      )}

      {/* Gamification Card */}
      <div className="student-card gamification-card">
        <div className="gamification-header">
          <div>
            <div className="gamification-label">Activity Points</div>
            <div className="gamification-points">{pts} <span>pts</span></div>
          </div>
          <div className="gamification-badge">{levelTitle}</div>
        </div>
        <div className="gamification-bar-bg">
          <div className="gamification-bar-fill" style={{ width: `${Math.min(levelProgress, 100)}%` }} />
        </div>
        <div className="gamification-footer">
          <span>Level Progress</span>
          <span>{Math.round(levelProgress)}%</span>
        </div>
      </div>

      {/* Stats Grid */}
      <div className="student-stats-grid">
        <div className="student-stat-card">
          <div className="stat-icon-wrapper primary">⏱️</div>
          <div className="stat-val">{safeInt(stats?.total_jp)}</div>
          <div className="stat-lbl">Total JP</div>
        </div>
        <div className="student-stat-card">
          <div className="stat-icon-wrapper success">✅</div>
          <div className="stat-val">{safeInt(stats?.total_hadir)}</div>
          <div className="stat-lbl">Hari Hadir</div>
        </div>
        <div className="student-stat-card">
          <div className="stat-icon-wrapper secondary">📝</div>
          <div className="stat-val">{safeInt(stats?.total_jurnal)}</div>
          <div className="stat-lbl">Jurnal</div>
        </div>
        <div className="student-stat-card">
          <div className="stat-icon-wrapper warning">🏥</div>
          <div className="stat-val">{safeInt(stats?.total_sakit) + safeInt(stats?.total_ijin)}</div>
          <div className="stat-lbl">Sakit/Ijin</div>
        </div>
      </div>

      {/* Quote */}
      {stats?.quote && (
        <div className="student-card quote-card">
          <div className="quote-icon">💬</div>
          <p className="quote-text">"{stats.quote.text}"</p>
          <p className="quote-author">— {stats.quote.author}</p>
        </div>
      )}
    </div>
  );
}
