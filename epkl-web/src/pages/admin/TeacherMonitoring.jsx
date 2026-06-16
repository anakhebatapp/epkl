import { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import api from '../../lib/api';

const MONTHS = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

export default function TeacherMonitoring({ compact = false, highlightGuruId = null }) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [month, setMonth] = useState(new Date().getMonth() + 1);
  const [year, setYear] = useState(new Date().getFullYear());

  useEffect(() => {
    fetchData();
  }, [month, year]);

  const fetchData = async () => {
    setLoading(true);
    try {
      const res = await api.get('/dashboard/teacher-monitoring', { params: { month, year } });
      if (res.data.success) setData(res.data.data);
    } catch (err) {
      console.error('Teacher monitoring error:', err);
    } finally {
      setLoading(false);
    }
  };

  const getBadgeStyle = (persen) => {
    if (persen >= 80) return { background: 'rgba(34,197,94,0.15)', color: '#16a34a', border: '1px solid rgba(34,197,94,0.3)' };
    if (persen >= 50) return { background: 'rgba(245,158,11,0.15)', color: '#d97706', border: '1px solid rgba(245,158,11,0.3)' };
    return { background: 'rgba(239,68,68,0.15)', color: '#dc2626', border: '1px solid rgba(239,68,68,0.3)' };
  };

  const getRankEmoji = (rank) => {
    if (rank === 1) return '🥇';
    if (rank === 2) return '🥈';
    if (rank === 3) return '🥉';
    return `#${rank}`;
  };

  // Compact mode for guru dashboard: show only their rank
  if (compact && highlightGuruId && data) {
    const myRank = data.rankings.find(r => r.guru_id === highlightGuruId);
    if (!myRank) return null;

    return (
      <motion.div
        className="card"
        style={{ marginTop: '24px' }}
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ delay: 0.35 }}
      >
        <div className="card-header">
          <h3 style={{ fontSize: '16px', fontWeight: '600' }}>🏆 Peringkat Anda</h3>
          <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>{MONTHS[month - 1]} {year}</span>
        </div>
        <div className="card-body" style={{ padding: '20px' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '20px' }}>
            <div style={{ fontSize: '36px', fontWeight: 800, color: 'var(--primary)', minWidth: '60px', textAlign: 'center' }}>
              {getRankEmoji(myRank.rank)}
            </div>
            <div style={{ flex: 1 }}>
              <div style={{ fontSize: '14px', fontWeight: 600, marginBottom: '8px' }}>
                Peringkat {myRank.rank} dari {data.rankings.length} guru
              </div>
              <div style={{ background: 'var(--bg-secondary)', borderRadius: '8px', height: '12px', overflow: 'hidden', marginBottom: '8px' }}>
                <div style={{
                  width: `${Math.min(myRank.persen_keaktifan, 100)}%`,
                  height: '100%',
                  borderRadius: '8px',
                  background: myRank.persen_keaktifan >= 80 ? 'linear-gradient(90deg, #22c55e, #16a34a)' :
                    myRank.persen_keaktifan >= 50 ? 'linear-gradient(90deg, #f59e0b, #d97706)' :
                    'linear-gradient(90deg, #ef4444, #dc2626)',
                  transition: 'width 0.5s ease'
                }} />
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', color: 'var(--text-muted)' }}>
                <span>{myRank.actual_journals}/{myRank.expected_journals} jurnal siswa</span>
                <span style={{ fontWeight: 700, ...getBadgeStyle(myRank.persen_keaktifan), padding: '2px 8px', borderRadius: '12px', fontSize: '11px' }}>
                  {myRank.persen_keaktifan}%
                </span>
              </div>
            </div>
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '12px', marginTop: '16px', paddingTop: '16px', borderTop: '1px solid var(--border)' }}>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '20px', fontWeight: 700, color: '#22c55e' }}>{myRank.jurnal_verified}</div>
              <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Diverifikasi</div>
            </div>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '20px', fontWeight: 700, color: '#f59e0b' }}>{myRank.jurnal_pending}</div>
              <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Pending</div>
            </div>
            <div style={{ textAlign: 'center' }}>
              <div style={{ fontSize: '20px', fontWeight: 700, color: 'var(--primary)' }}>{myRank.siswa_aktif}/{myRank.total_siswa}</div>
              <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>Siswa Aktif</div>
            </div>
          </div>
        </div>
      </motion.div>
    );
  }

  // Full mode for admin dashboard
  return (
    <motion.div
      className="card"
      style={{ marginTop: '24px' }}
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ delay: 0.3 }}
    >
      <div className="card-header" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '12px' }}>
        <h3 style={{ fontSize: '16px', fontWeight: '600' }}>🏆 Monitoring Keaktifan Guru Pembimbing</h3>
        <div style={{ display: 'flex', gap: '8px' }}>
          <select className="form-select" style={{ fontSize: '13px', padding: '4px 8px' }}
            value={month} onChange={e => setMonth(Number(e.target.value))}>
            {MONTHS.map((m, i) => <option key={i} value={i + 1}>{m}</option>)}
          </select>
          <select className="form-select" style={{ fontSize: '13px', padding: '4px 8px' }}
            value={year} onChange={e => setYear(Number(e.target.value))}>
            {[2025, 2026, 2027].map(y => <option key={y} value={y}>{y}</option>)}
          </select>
        </div>
      </div>

      {loading ? (
        <div className="card-body" style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>
          Memuat data monitoring...
        </div>
      ) : !data?.rankings?.length ? (
        <div className="card-body empty-state">
          <div className="icon">👨‍🏫</div>
          <h3>Belum ada data guru</h3>
          <p>Tidak ada guru pembimbing yang terdaftar.</p>
        </div>
      ) : (
        <div style={{ overflowX: 'auto' }}>
          <table style={{ width: '100%', fontSize: '13px' }}>
            <thead>
              <tr style={{ borderBottom: '2px solid var(--border)' }}>
                <th style={{ padding: '12px 16px', textAlign: 'center', width: '50px' }}>Rank</th>
                <th style={{ padding: '12px 16px', textAlign: 'left' }}>Nama Guru</th>
                <th style={{ padding: '12px 16px', textAlign: 'center' }}>Siswa</th>
                <th style={{ padding: '12px 16px', textAlign: 'center' }}>
                  <span title="Jurnal yang belum diverifikasi">⏳ Pending</span>
                </th>
                <th style={{ padding: '12px 16px', textAlign: 'center' }}>
                  <span title="Jurnal yang sudah diverifikasi">✅ Verified</span>
                </th>
                <th style={{ padding: '12px 16px', textAlign: 'center' }}>Siswa Aktif</th>
                <th style={{ padding: '12px 16px', textAlign: 'center', minWidth: '180px' }}>% Keaktifan Jurnal</th>
              </tr>
            </thead>
            <tbody>
              {data.rankings.map((r, idx) => (
                <tr key={r.guru_id} style={{
                  borderBottom: '1px solid var(--border)',
                  background: highlightGuruId === r.guru_id ? 'rgba(99,102,241,0.08)' : 'transparent'
                }}>
                  <td style={{ padding: '12px 16px', textAlign: 'center', fontWeight: 700, fontSize: '16px' }}>
                    {getRankEmoji(r.rank)}
                  </td>
                  <td style={{ padding: '12px 16px' }}>
                    <div style={{ fontWeight: 600 }}>
                      {r.guru_name}
                      {highlightGuruId === r.guru_id && (
                        <span style={{ marginLeft: '8px', fontSize: '10px', background: 'var(--primary)', color: '#fff', padding: '2px 6px', borderRadius: '4px' }}>Anda</span>
                      )}
                    </div>
                  </td>
                  <td style={{ padding: '12px 16px', textAlign: 'center' }}>{r.total_siswa}</td>
                  <td style={{ padding: '12px 16px', textAlign: 'center' }}>
                    <span style={{ fontWeight: 600, color: r.jurnal_pending > 0 ? '#d97706' : 'var(--text-muted)' }}>
                      {r.jurnal_pending}
                    </span>
                  </td>
                  <td style={{ padding: '12px 16px', textAlign: 'center' }}>
                    <span style={{ fontWeight: 600, color: '#16a34a' }}>{r.jurnal_verified}</span>
                  </td>
                  <td style={{ padding: '12px 16px', textAlign: 'center' }}>
                    {r.siswa_aktif}/{r.total_siswa}
                  </td>
                  <td style={{ padding: '12px 16px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <div style={{ flex: 1, background: 'var(--bg-secondary)', borderRadius: '6px', height: '8px', overflow: 'hidden' }}>
                        <div style={{
                          width: `${Math.min(r.persen_keaktifan, 100)}%`,
                          height: '100%',
                          borderRadius: '6px',
                          background: r.persen_keaktifan >= 80 ? '#22c55e' :
                            r.persen_keaktifan >= 50 ? '#f59e0b' : '#ef4444',
                          transition: 'width 0.5s ease'
                        }} />
                      </div>
                      <span style={{
                        fontSize: '12px', fontWeight: 700, minWidth: '48px', textAlign: 'right',
                        ...getBadgeStyle(r.persen_keaktifan), padding: '2px 8px', borderRadius: '12px'
                      }}>
                        {r.persen_keaktifan}%
                      </span>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </motion.div>
  );
}
