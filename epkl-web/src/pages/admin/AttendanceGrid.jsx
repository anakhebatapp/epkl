import { useState, useEffect } from 'react';
import api from '../../lib/api';
import useAuthStore from '../../stores/authStore';
import FilterBar from '../../components/FilterBar';
import Pagination from '../../components/Pagination';

const API_STORAGE = (import.meta.env.VITE_API_URL || 'https://ejurnal.smk1kawunganten.sch.id/api/v1').replace('/api/v1', '/storage/app/public');

export default function AttendanceGrid() {
  const { user } = useAuthStore();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [month, setMonth] = useState(new Date().getMonth() + 1);
  const [year, setYear] = useState(new Date().getFullYear());
  const [search, setSearch] = useState('');
  const [classId, setClassId] = useState('');
  const [classes, setClasses] = useState([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [selectedDetail, setSelectedDetail] = useState(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [exporting, setExporting] = useState(false);

  // Edit attendance state
  const [editing, setEditing] = useState(false);
  const [editForm, setEditForm] = useState({ check_in_time: '', check_out_time: '', note: '' });
  const [editSaving, setEditSaving] = useState(false);

  const canEdit = user?.role === 'admin' || user?.role === 'guru';

  useEffect(() => {
    fetchClasses();
  }, []);

  useEffect(() => {
    fetchGrid();
  }, [month, year, page, search, classId]);

  const fetchClasses = async () => {
    try {
      const res = await api.get('/master/classes?all=true');
      setClasses(res.data.data);
    } catch (err) {
      console.error(err);
    }
  };

  const fetchGrid = async () => {
    setLoading(true);
    try {
      let url = `/attendances/monthly?month=${month}&year=${year}&page=${page}`;
      if (search) url += `&search=${search}`;
      if (classId) url += `&class_id=${classId}`;
      const res = await api.get(url);
      setData(res.data.data);
      setLastPage(res.data.data.last_page || 1);
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  const getStatusClass = (status) => {
    if (status === 'H') return 'status-H';
    if (status === 'S') return 'status-S';
    if (status === 'I') return 'status-I';
    if (status === 'TPP') return 'status-TPP';
    return 'status-none';
  };

  const handleCellClick = async (dayData, student, day) => {
    if (dayData.status === '-') return;
    
    setSelectedDetail({ type: 'loading', student, dayData, day });
    setDetailLoading(true);
    setEditing(false);
    
    try {
      if (dayData.attendance_id) {
        const res = await api.get(`/attendances/${dayData.attendance_id}`);
        setSelectedDetail({ type: 'attendance', data: res.data.data, student, dayData, day });
      } else if (dayData.permission_id) {
        setSelectedDetail({ type: 'permission', student, dayData, day });
      }
    } catch (err) {
      console.error(err);
      setSelectedDetail(null);
      alert('Gagal mengambil detail');
    } finally {
      setDetailLoading(false);
    }
  };

  const handleStartEdit = () => {
    if (!selectedDetail?.data) return;
    setEditForm({
      check_in_time: selectedDetail.data.check_in_time?.substring(0, 5) || '',
      check_out_time: selectedDetail.data.check_out_time?.substring(0, 5) || '',
      note: ''
    });
    setEditing(true);
  };

  const handleSaveEdit = async () => {
    if (!selectedDetail?.data) return;
    setEditSaving(true);
    try {
      const payload = {};
      if (editForm.check_in_time) payload.check_in_time = editForm.check_in_time;
      if (editForm.check_out_time) payload.check_out_time = editForm.check_out_time;
      if (editForm.note) payload.note = editForm.note;

      const res = await api.put(`/attendances/${selectedDetail.data.id}/manual`, payload);
      setSelectedDetail(prev => ({ ...prev, data: res.data.data }));
      setEditing(false);
      alert('Presensi berhasil diperbarui!');
      fetchGrid();
    } catch (err) {
      alert(err.response?.data?.message || 'Gagal memperbarui presensi');
    } finally {
      setEditSaving(false);
    }
  };

  const handleExportExcel = async () => {
    setExporting(true);
    try {
      const token = localStorage.getItem('epkl_token');
      const baseUrl = import.meta.env.VITE_API_URL || 'https://ejurnal.smk1kawunganten.sch.id/api/v1';
      let url = `${baseUrl}/attendances/monthly/export?month=${month}&year=${year}`;
      if (search) url += `&search=${search}`;
      if (classId) url += `&class_id=${classId}`;

      const res = await fetch(url, {
        headers: { 'Authorization': `Bearer ${token}`, 'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }
      });
      if (!res.ok) throw new Error('Export failed');
      const blob = await res.blob();
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = `Rekap_Presensi_${month}_${year}.xlsx`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      URL.revokeObjectURL(link.href);
    } catch (err) {
      console.error(err);
      alert('Gagal mengunduh rekap. Pastikan server mendukung fitur export.');
    } finally {
      setExporting(false);
    }
  };

  return (
    <div>
      <div className="main-header" style={{ position: 'relative', padding: 0, marginBottom: '24px', background: 'transparent', border: 'none' }}>
        <div>
          <h1 className="page-title">Monitoring Kehadiran</h1>
          <p style={{ color: 'var(--text-secondary)', marginTop: '4px' }}>
            Rekapitulasi kehadiran siswa per bulan.
          </p>
        </div>
        <button
          className="btn btn-outline"
          onClick={handleExportExcel}
          disabled={exporting}
          style={{ whiteSpace: 'nowrap' }}
        >
          {exporting ? '⏳ Mengunduh...' : '📥 Download Excel'}
        </button>
      <div className="card" style={{ marginBottom: '24px', padding: '16px' }}>
        <FilterBar onSearch={(val) => { setSearch(val); setPage(1); }} placeholder="Cari Nama Siswa...">
          <select 
            className="form-select" 
            value={classId} 
            onChange={(e) => { setClassId(e.target.value); setPage(1); }}
          >
            <option value="">Semua Kelas</option>
            {classes.map(c => (
              <option key={c.id} value={c.id}>{c.name}</option>
            ))}
          </select>
          <select 
            className="form-select" 
            value={month} 
            onChange={(e) => { setMonth(Number(e.target.value)); setPage(1); }}
          >
            {Array.from({ length: 12 }, (_, i) => i + 1).map(m => (
              <option key={m} value={m}>{new Date(0, m - 1).toLocaleString('id-ID', { month: 'long' })}</option>
            ))}
          </select>
          <select 
            className="form-select" 
            value={year} 
            onChange={(e) => { setYear(Number(e.target.value)); setPage(1); }}
          >
            {[2025, 2026, 2027].map(y => (
              <option key={y} value={y}>{y}</option>
            ))}
          </select>
        </FilterBar>
      </div>
      </div>

      <div className="card">
        {loading ? (
          <div className="card-body empty-state loading">
            Memuat data...
          </div>
        ) : !data?.grid?.length ? (
          <div className="card-body empty-state">
            <div className="icon">📋</div>
            <h3>Belum ada data</h3>
            <p>Tidak ada data siswa atau presensi untuk bulan ini.</p>
          </div>
        ) : (
          <div className="table-container" style={{ overflowX: 'hidden' }}>
            <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '8px', textAlign: 'right' }}>
              💡 <i>Tips: Jika tabel terlihat padat, silakan Zoom-Out browser Anda (Ctrl + &quot;-&quot;)</i>
            </div>
            <table style={{ width: '100%', tableLayout: 'auto', fontSize: '12px' }}>
              <thead>
                <tr>
                  <th style={{ position: 'sticky', left: 0, background: 'var(--bg-secondary)', zIndex: 10, width: '180px', padding: '8px' }}>Siswa</th>
                  {[...Array(data.days_in_month)].map((_, i) => (
                    <th key={i} style={{ textAlign: 'center', padding: '6px 2px', width: '24px' }}>{i + 1}</th>
                  ))}
                  <th style={{ textAlign: 'center', padding: '6px' }}>H</th>
                  <th style={{ textAlign: 'center', padding: '6px' }}>S</th>
                  <th style={{ textAlign: 'center', padding: '6px' }}>I</th>
                  <th style={{ textAlign: 'center', padding: '6px' }}>TPP</th>
                  <th style={{ textAlign: 'center', padding: '6px' }}>JP</th>
                </tr>
              </thead>
              <tbody>
                {data.grid.map((row) => (
                  <tr key={row.student.id}>
                    <td style={{ position: 'sticky', left: 0, background: 'var(--bg-card)', zIndex: 10, padding: '8px' }}>
                      <div style={{ fontWeight: 600, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', maxWidth: '160px' }} title={row.student.name}>{row.student.name}</div>
                      <div style={{ fontSize: '10px', color: 'var(--text-muted)', whiteSpace: 'nowrap' }}>
                        {row.student.nis} • {row.student.class}
                      </div>
                    </td>
                    {[...Array(data.days_in_month)].map((_, i) => {
                      const dayData = row.days[i + 1];
                      return (
                        <td key={i} style={{ padding: '2px' }}>
                          <div 
                            className={`grid-cell ${getStatusClass(dayData.status)}`}
                            style={{ 
                              padding: '2px 0', 
                              fontSize: '10px', 
                              minWidth: '18px', 
                              textAlign: 'center',
                              cursor: dayData.status !== '-' ? 'pointer' : 'default'
                            }}
                            title={dayData.status !== '-' ? 'Klik untuk melihat detail' : 'Tidak ada data'}
                            onClick={() => handleCellClick(dayData, row.student, i + 1)}
                          >
                            {dayData.status}
                          </div>
                        </td>
                      );
                    })}
                    <td style={{ textAlign: 'center', fontWeight: 600, color: 'var(--success)', padding: '4px' }}>{row.total_hadir}</td>
                    <td style={{ textAlign: 'center', fontWeight: 600, color: 'var(--danger)', padding: '4px' }}>{row.total_sakit}</td>
                    <td style={{ textAlign: 'center', fontWeight: 600, color: 'var(--warning)', padding: '4px' }}>{row.total_ijin}</td>
                    <td style={{ textAlign: 'center', fontWeight: 600, color: 'var(--info)', padding: '4px' }}>{row.total_tpp}</td>
                    <td style={{ textAlign: 'center', fontWeight: 600, color: 'var(--primary)', padding: '4px' }}>{row.total_jp}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {!loading && <Pagination page={page} lastPage={lastPage} onPageChange={setPage} />}

      <div style={{ display: 'flex', gap: '16px', marginTop: '16px', fontSize: '12px', color: 'var(--text-secondary)', flexWrap: 'wrap' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
          <div className="grid-cell status-H" style={{ padding: '2px 6px' }}>H</div> Hadir
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
          <div className="grid-cell status-S" style={{ padding: '2px 6px' }}>S</div> Sakit
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
          <div className="grid-cell status-I" style={{ padding: '2px 6px' }}>I</div> Ijin
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
          <div className="grid-cell status-TPP" style={{ padding: '2px 6px' }}>TPP</div> Tidak Presensi Pulang
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
          <div className="grid-cell status-none" style={{ padding: '2px 6px' }}>-</div> Kosong / Libur
        </div>
      </div>

      {selectedDetail && (
        <div className="modal-overlay" onClick={() => { setSelectedDetail(null); setEditing(false); }}>
          <div className="modal-content" onClick={e => e.stopPropagation()} style={{ maxWidth: '500px' }}>
            <div className="modal-header">
              <h3>Detail Presensi</h3>
              <button className="btn-close" onClick={() => { setSelectedDetail(null); setEditing(false); }}>×</button>
            </div>
            <div className="modal-body">
              {detailLoading ? (
                <div style={{ textAlign: 'center', padding: '20px' }}>Memuat...</div>
              ) : (
                <div>
                  <div style={{ marginBottom: '16px', paddingBottom: '16px', borderBottom: '1px solid var(--border-color)' }}>
                    <strong>{selectedDetail.student.name}</strong>
                    <div style={{ fontSize: '12px', color: 'var(--text-muted)' }}>
                      Tanggal: {selectedDetail.day} {new Date(year, month - 1).toLocaleString('id-ID', { month: 'long', year: 'numeric' })}
                    </div>
                  </div>

                  {selectedDetail.type === 'attendance' && selectedDetail.data && (
                    <div>
                      {/* Info Section */}
                      <div style={{ display: 'flex', flexDirection: 'column', gap: '12px', marginBottom: '16px' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                          <span style={{ color: 'var(--text-secondary)' }}>Status</span>
                          <span className={`badge bg-${selectedDetail.data.status === 'H' ? 'success' : 'warning'}`}>
                            {selectedDetail.data.status === 'H' ? 'Hadir' : 'Tidak Pulang'}
                          </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <span style={{ color: 'var(--text-secondary)' }}>Jam Masuk</span>
                          <strong>{selectedDetail.data.check_in_time || '-'}</strong>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <span style={{ color: 'var(--text-secondary)' }}>Jam Pulang</span>
                          <strong>{selectedDetail.data.check_out_time || '-'}</strong>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <span style={{ color: 'var(--text-secondary)' }}>JP Diperoleh</span>
                          <strong style={{ color: 'var(--primary)' }}>{selectedDetail.data.jp_earned} JP</strong>
                        </div>
                        {selectedDetail.data.is_manual && (
                          <div style={{ fontSize: '11px', color: 'var(--text-muted)', fontStyle: 'italic', background: 'rgba(245,158,11,0.1)', padding: '6px 10px', borderRadius: '6px' }}>
                            ✏️ Diedit manual oleh {selectedDetail.data.manual_editor?.name || 'Admin'}
                            {selectedDetail.data.manual_note && ` — ${selectedDetail.data.manual_note}`}
                          </div>
                        )}
                      </div>

                      {/* Photos Section */}
                      {(selectedDetail.data.check_in_photo || selectedDetail.data.check_out_photo) && (
                        <div style={{ marginBottom: '16px', paddingTop: '16px', borderTop: '1px solid var(--border-color)' }}>
                          <div style={{ fontSize: '12px', fontWeight: 600, marginBottom: '10px', color: 'var(--text-secondary)' }}>📷 Foto Presensi</div>
                          <div style={{ display: 'grid', gridTemplateColumns: selectedDetail.data.check_in_photo && selectedDetail.data.check_out_photo ? '1fr 1fr' : '1fr', gap: '12px' }}>
                            {selectedDetail.data.check_in_photo && (
                              <div style={{ textAlign: 'center' }}>
                                <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '6px', fontWeight: 600 }}>Foto Masuk</div>
                                <a href={`${API_STORAGE}/${selectedDetail.data.check_in_photo}`} target="_blank" rel="noreferrer">
                                  <img 
                                    src={`${API_STORAGE}/${selectedDetail.data.check_in_photo}`} 
                                    alt="Foto Masuk" 
                                    style={{ width: '100%', maxHeight: '200px', objectFit: 'cover', borderRadius: '8px', border: '1px solid var(--border-color)', cursor: 'pointer' }}
                                    onError={(e) => { e.target.style.display = 'none'; }}
                                  />
                                </a>
                              </div>
                            )}
                            {selectedDetail.data.check_out_photo && (
                              <div style={{ textAlign: 'center' }}>
                                <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '6px', fontWeight: 600 }}>Foto Pulang</div>
                                <a href={`${API_STORAGE}/${selectedDetail.data.check_out_photo}`} target="_blank" rel="noreferrer">
                                  <img 
                                    src={`${API_STORAGE}/${selectedDetail.data.check_out_photo}`} 
                                    alt="Foto Pulang" 
                                    style={{ width: '100%', maxHeight: '200px', objectFit: 'cover', borderRadius: '8px', border: '1px solid var(--border-color)', cursor: 'pointer' }}
                                    onError={(e) => { e.target.style.display = 'none'; }}
                                  />
                                </a>
                              </div>
                            )}
                          </div>
                        </div>
                      )}

                      {/* Edit Section */}
                      {canEdit && !editing && (
                        <div style={{ paddingTop: '12px', borderTop: '1px solid var(--border-color)' }}>
                          <button className="btn btn-outline" style={{ width: '100%', fontSize: '13px' }} onClick={handleStartEdit}>
                            ✏️ Edit Jam Masuk / Pulang
                          </button>
                        </div>
                      )}

                      {canEdit && editing && (
                        <div style={{ paddingTop: '16px', borderTop: '1px solid var(--border-color)' }}>
                          <div style={{ fontSize: '13px', fontWeight: 600, marginBottom: '12px' }}>✏️ Edit Presensi</div>
                          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '12px' }}>
                            <div>
                              <label style={{ fontSize: '12px', color: 'var(--text-secondary)', display: 'block', marginBottom: '4px' }}>Jam Masuk</label>
                              <input type="time" className="form-input" value={editForm.check_in_time} onChange={e => setEditForm({...editForm, check_in_time: e.target.value})} />
                            </div>
                            <div>
                              <label style={{ fontSize: '12px', color: 'var(--text-secondary)', display: 'block', marginBottom: '4px' }}>Jam Pulang</label>
                              <input type="time" className="form-input" value={editForm.check_out_time} onChange={e => setEditForm({...editForm, check_out_time: e.target.value})} />
                            </div>
                          </div>
                          <div style={{ marginBottom: '12px' }}>
                            <label style={{ fontSize: '12px', color: 'var(--text-secondary)', display: 'block', marginBottom: '4px' }}>Catatan (Opsional)</label>
                            <input type="text" className="form-input" placeholder="Alasan edit..." value={editForm.note} onChange={e => setEditForm({...editForm, note: e.target.value})} />
                          </div>
                          <div style={{ display: 'flex', gap: '8px' }}>
                            <button className="btn btn-primary" style={{ flex: 1, fontSize: '13px' }} onClick={handleSaveEdit} disabled={editSaving}>
                              {editSaving ? 'Menyimpan...' : 'Simpan'}
                            </button>
                            <button className="btn btn-outline" style={{ fontSize: '13px' }} onClick={() => setEditing(false)}>Batal</button>
                          </div>
                        </div>
                      )}
                    </div>
                  )}

                  {selectedDetail.type === 'permission' && (
                    <div style={{ textAlign: 'center', padding: '16px 0' }}>
                      <div style={{ fontSize: '32px', marginBottom: '8px' }}>
                        {selectedDetail.dayData.status === 'S' ? '🤒' : '📝'}
                      </div>
                      <h4>Siswa ini sedang {selectedDetail.dayData.status === 'S' ? 'Sakit' : 'Ijin'}</h4>
                      <p style={{ color: 'var(--text-secondary)', fontSize: '13px', marginTop: '4px' }}>
                        Catatan dan bukti surat dapat dilihat pada menu Izin / Sakit.
                      </p>
                    </div>
                  )}
                </div>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
