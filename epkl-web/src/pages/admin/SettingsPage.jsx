import React, { useState, useEffect } from 'react';
import api from '../../lib/api';

export default function SettingsPage() {
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [settings, setSettings] = useState({
    jp_divisor: 30
  });

  useEffect(() => {
    fetchSettings();
  }, []);

  const fetchSettings = async () => {
    setLoading(true);
    try {
      const res = await api.get('/master/settings');
      if (res.data.success) {
        setSettings({
          jp_divisor: res.data.data.jp_divisor
        });
      }
    } catch (err) {
      console.error(err);
      alert('Gagal mengambil pengaturan');
    } finally {
      setLoading(false);
    }
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      const res = await api.put('/master/settings', settings);
      if (res.data.success) {
        alert('Pengaturan berhasil disimpan!');
      }
    } catch (err) {
      console.error(err);
      alert('Gagal menyimpan pengaturan');
    } finally {
      setSaving(false);
    }
  };

  if (loading) return <div>Memuat pengaturan...</div>;

  return (
    <div>
      <div className="main-header">
        <h1>Pengaturan Aplikasi</h1>
      </div>

      <div className="card" style={{ maxWidth: '600px' }}>
        <div className="card-header">
          <h3>Konfigurasi Perhitungan</h3>
        </div>
        <div className="card-body">
          <form onSubmit={handleSave}>
            <div className="form-group" style={{ marginBottom: '20px' }}>
              <label style={{ display: 'block', marginBottom: '8px', fontWeight: 'bold' }}>
                Pembagi Jam Pelajaran (JP)
              </label>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <input
                  type="number"
                  className="form-control"
                  style={{ width: '150px' }}
                  value={settings.jp_divisor}
                  onChange={(e) => setSettings({ ...settings, jp_divisor: e.target.value })}
                  min="1"
                  required
                />
                <span>menit = 1 JP</span>
              </div>
              <small style={{ display: 'block', color: 'var(--text-secondary)', marginTop: '8px' }}>
                Nilai ini digunakan untuk menghitung jumlah JP yang didapat siswa berdasarkan durasi presensi mereka. Contoh: Jika 30 menit = 1 JP, maka siswa yang hadir selama 240 menit (4 jam) akan mendapatkan 8 JP.
              </small>
            </div>

            <div style={{ marginTop: '24px' }}>
              <button 
                type="submit" 
                className="btn btn-primary"
                disabled={saving}
              >
                {saving ? 'Menyimpan...' : 'Simpan Pengaturan'}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}
