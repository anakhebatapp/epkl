import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import useAuthStore from '../../stores/authStore';
import api from '../../lib/api';
import toast from 'react-hot-toast';

export default function StudentSettings() {
  const { user, fetchMe, logout } = useAuthStore();
  const navigate = useNavigate();

  const [name, setName] = useState('');
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [companyId, setCompanyId] = useState('');
  const [guruId, setGuruId] = useState('');
  const [pembimbingIndustri, setPembimbingIndustri] = useState('');
  const [companies, setCompanies] = useState([]);
  const [gurus, setGurus] = useState([]);
  const [saving, setSaving] = useState(false);
  const [loadingOpts, setLoadingOpts] = useState(true);

  useEffect(() => {
    if (user) {
      setName(user.name || '');
      setUsername(user.username || '');
      setCompanyId(user.company?.id || '');
      setGuruId(user.guru_pembimbing?.id || '');
      setPembimbingIndustri(user.pembimbing_industri || '');
    }
  }, [user]);

  useEffect(() => {
    const loadOpts = async () => {
      try {
        const [cRes, gRes] = await Promise.all([
          api.get('/options/companies'),
          api.get('/options/gurus')
        ]);
        setCompanies(cRes.data.data || []);
        setGurus(gRes.data.data || []);
      } catch {} finally { setLoadingOpts(false); }
    };
    loadOpts();
  }, []);

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      const data = { name, username };
      if (password) data.password = password;
      if (companyId) data.company_id = companyId;
      if (guruId) data.guru_pembimbing_id = guruId;
      if (pembimbingIndustri) data.pembimbing_industri = pembimbingIndustri;

      await api.post('/auth/update-profile', data);
      await fetchMe();
      toast.success('Profil berhasil diperbarui!');
      navigate('/student/dashboard');
    } catch (err) {
      toast.error(err.response?.data?.message || 'Gagal memperbarui profil');
    } finally {
      setSaving(false);
    }
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <div className="student-page fade-in">
      <h2 className="student-page-title">Pengaturan Profil</h2>

      {/* Header Card */}
      <div className="student-card settings-header-card">
        <div className="settings-icon">⚙️</div>
        <h3>Ubah Data Profil</h3>
        <p>Perbarui informasi akun dan data PKL kamu</p>
      </div>

      {loadingOpts ? (
        <div className="student-loading"><div className="spinner" /></div>
      ) : (
        <form onSubmit={handleSave} className="student-form">
          <div className="form-section-title"><span className="section-bar" /> Data Akun</div>
          
          <div className="form-group">
            <label className="student-label">Nama Lengkap</label>
            <input className="student-input" value={name} onChange={e => setName(e.target.value)} required />
          </div>
          <div className="form-group">
            <label className="student-label">Username</label>
            <input className="student-input" value={username} onChange={e => setUsername(e.target.value)} required />
          </div>
          <div className="form-group">
            <label className="student-label">Password Baru (kosongkan jika tidak ubah)</label>
            <input className="student-input" type="password" value={password} onChange={e => setPassword(e.target.value)} />
          </div>

          <div className="form-section-title"><span className="section-bar" /> Data PKL</div>

          <div className="form-group">
            <label className="student-label">Perusahaan / DUDI</label>
            <select className="student-select full" value={companyId} onChange={e => setCompanyId(e.target.value)}>
              <option value="">-- Pilih Perusahaan --</option>
              {companies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
          <div className="form-group">
            <label className="student-label">Guru Pembimbing</label>
            <select className="student-select full" value={guruId} onChange={e => setGuruId(e.target.value)}>
              <option value="">-- Pilih Guru --</option>
              {gurus.map(g => <option key={g.id} value={g.id}>{g.name}</option>)}
            </select>
          </div>
          <div className="form-group">
            <label className="student-label">Pembimbing Industri</label>
            <input className="student-input" value={pembimbingIndustri} onChange={e => setPembimbingIndustri(e.target.value)} />
          </div>

          <button type="submit" className="btn-attendance" disabled={saving} style={{ marginTop: 16 }}>
            {saving ? <span className="spinner-sm" /> : '💾 Simpan Perubahan'}
          </button>

          <button type="button" className="btn-logout" onClick={handleLogout}>
            🚪 Keluar dari Akun
          </button>
        </form>
      )}
    </div>
  );
}
