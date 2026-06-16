import { useState, useEffect } from 'react';
import api from '../../../lib/api';
import useAuthStore from '../../../stores/authStore';
import FilterBar from '../../../components/FilterBar';
import Pagination from '../../../components/Pagination';

export default function StudentsPage() {
  const { user } = useAuthStore();
  const isAdmin = user?.role === 'admin';
  const [students, setStudents] = useState([]);
  const [classes, setClasses] = useState([]);
  const [companies, setCompanies] = useState([]);
  const [gurus, setGurus] = useState([]);
  const [loading, setLoading] = useState(true);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [search, setSearch] = useState('');
  const [classId, setClassId] = useState('');
  
  const [showImportModal, setShowImportModal] = useState(false);
  const [importFile, setImportFile] = useState(null);
  const [importing, setImporting] = useState(false);

  // Form states
  const [showFormModal, setShowFormModal] = useState(false);
  const [editId, setEditId] = useState(null);
  const [formData, setFormData] = useState({
    name: '', username: '', nis_nip: '', class_id: '',
    company_id: '', guru_pembimbing_id: '', pembimbing_industri: ''
  });

  useEffect(() => {
    fetchClasses();
    fetchOptions();
  }, []);

  useEffect(() => {
    fetchStudents();
  }, [page, search, classId]);

  const fetchClasses = async () => {
    try {
      const res = await api.get('/master/classes?all=true');
      setClasses(res.data.data);
    } catch (err) {
      console.error(err);
    }
  };

  const fetchOptions = async () => {
    try {
      const [compRes, guruRes] = await Promise.all([
        api.get('/options/companies'),
        api.get('/options/gurus')
      ]);
      setCompanies(compRes.data.data);
      setGurus(guruRes.data.data);
    } catch (err) {
      console.error(err);
    }
  };

  const fetchStudents = async () => {
    setLoading(true);
    try {
      let url = `/master/students?page=${page}`;
      if (search) url += `&search=${search}`;
      if (classId) url += `&class_id=${classId}`;
      
      const res = await api.get(url);
      setStudents(res.data.data.data);
      setLastPage(res.data.data.last_page);
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  const handleImport = async (e) => {
    e.preventDefault();
    if (!importFile) return;

    setImporting(true);
    const formDataObj = new FormData();
    formDataObj.append('file', importFile);

    try {
      await api.post('/master/students/import', formDataObj, {
        headers: { 'Content-Type': 'multipart/form-data' }
      });
      alert('Data siswa berhasil diimport!');
      setShowImportModal(false);
      setImportFile(null);
      fetchStudents();
    } catch (err) {
      alert(err.response?.data?.message || 'Gagal mengimport data');
    } finally {
      setImporting(false);
    }
  };

  const handleDownloadTemplate = () => {
    const link = document.createElement('a');
    link.href = '/templates/template_siswa.xlsx';
    link.download = 'template_siswa.xlsx';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  const handleDelete = async (id) => {
    if (!window.confirm('Yakin ingin menghapus siswa ini?')) return;
    try {
      await api.delete(`/master/students/${id}`);
      fetchStudents();
    } catch (err) {
      alert('Gagal menghapus siswa');
    }
  };

  const openAddForm = () => {
    setEditId(null);
    setFormData({
      name: '', username: '', nis_nip: '', class_id: '',
      company_id: '', guru_pembimbing_id: '', pembimbing_industri: ''
    });
    setShowFormModal(true);
  };

  const openEditForm = (student) => {
    setEditId(student.id);
    setFormData({
      name: student.name,
      username: student.username,
      nis_nip: student.nis_nip,
      class_id: student.class_id || '',
      company_id: student.company_id || '',
      guru_pembimbing_id: student.guru_pembimbing_id || '',
      pembimbing_industri: student.pembimbing_industri || ''
    });
    setShowFormModal(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      if (editId) {
        await api.put(`/master/students/${editId}`, formData);
      } else {
        await api.post('/master/students', formData);
      }
      setShowFormModal(false);
      fetchStudents();
    } catch (err) {
      alert(err.response?.data?.message || 'Gagal menyimpan data');
    }
  };

  return (
    <div>
      <div className="main-header" style={{ position: 'relative', padding: 0, marginBottom: '24px', background: 'transparent', border: 'none' }}>
        <div>
          <h1 className="page-title">Data Master Siswa</h1>
          <p style={{ color: 'var(--text-secondary)', marginTop: '4px' }}>
            Kelola data siswa yang mengikuti PKL.
          </p>
        </div>
        {isAdmin && (
          <div style={{ display: 'flex', gap: '12px' }}>
            <button className="btn btn-outline" onClick={() => setShowImportModal(true)}>
              Import Excel
            </button>
            <button className="btn btn-primary" onClick={openAddForm}>
              + Tambah Manual
            </button>
          </div>
        )}
      </div>

      <div className="card" style={{ marginBottom: '24px', padding: '16px' }}>
        <FilterBar onSearch={(val) => { setSearch(val); setPage(1); }} placeholder="Cari NIS atau Nama...">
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
        </FilterBar>
      </div>

      <div className="card">
        {loading ? (
          <div className="card-body empty-state loading">Memuat data...</div>
        ) : (
          <div className="table-container">
            <table style={{ width: '100%' }}>
              <thead>
                <tr>
                  <th style={{ textAlign: 'left', padding: '16px' }}>Siswa</th>
                  <th style={{ textAlign: 'left', padding: '16px' }}>Username</th>
                  <th style={{ textAlign: 'left', padding: '16px' }}>Kelas</th>
                  <th style={{ textAlign: 'left', padding: '16px' }}>Perusahaan</th>
                  <th style={{ textAlign: 'left', padding: '16px' }}>Guru Pembimbing</th>
                  {isAdmin && <th style={{ textAlign: 'center', padding: '16px' }}>Aksi</th>}
                </tr>
              </thead>
              <tbody>
                {students.length === 0 ? (
                  <tr>
                    <td colSpan="6" style={{ textAlign: 'center', padding: '32px', color: 'var(--text-muted)' }}>Tidak ada data</td>
                  </tr>
                ) : (
                  students.map(student => (
                    <tr key={student.id} style={{ borderBottom: '1px solid var(--border)' }}>
                      <td style={{ padding: '16px' }}>
                        <div style={{ fontWeight: 600 }}>{student.name}</div>
                        <div style={{ fontSize: '12px', color: 'var(--text-muted)' }}>NIS: {student.nis_nip}</div>
                      </td>
                      <td style={{ padding: '16px' }}>{student.username}</td>
                      <td style={{ padding: '16px' }}>{student.kelas?.name || '-'}</td>
                      <td style={{ padding: '16px' }}>{student.company?.name || '-'}</td>
                      <td style={{ padding: '16px', fontSize: '13px' }}>{student.guru_pembimbing?.name || '-'}</td>
                      {isAdmin && (
                        <td style={{ padding: '16px', textAlign: 'center' }}>
                          <button className="btn btn-outline" style={{ padding: '6px 12px', fontSize: '12px', marginRight: '8px' }} onClick={() => openEditForm(student)}>Edit</button>
                          <button className="btn btn-outline" style={{ padding: '6px 12px', fontSize: '12px', color: 'var(--danger)', borderColor: 'var(--danger)' }} onClick={() => handleDelete(student.id)}>Hapus</button>
                        </td>
                      )}
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {!loading && <Pagination page={page} lastPage={lastPage} onPageChange={setPage} />}

      {/* Import Modal */}
      {showImportModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 }}>
          <div className="card" style={{ width: '600px', padding: '24px', maxHeight: '90vh', overflowY: 'auto' }}>
            <h3 style={{ marginBottom: '16px' }}>Import Data Siswa</h3>
            <p style={{ color: 'var(--text-secondary)', marginBottom: '16px', fontSize: '14px' }}>
              Upload file Excel (.xlsx/.csv) dengan kolom: <b>nama, username, nisn, class_id, company_id, guru_id</b>. <br/>
              <i>Password default akan sama dengan NISN. Kolom class_id, company_id, dan guru_id dapat diisi menggunakan angka ID pada tabel referensi di bawah ini.</i>
            </p>
            
            {/* Referensi ID */}
            <div style={{ display: 'flex', gap: '16px', marginBottom: '16px' }}>
              <div style={{ flex: 1, border: '1px solid var(--border)', borderRadius: '8px', overflow: 'hidden' }}>
                <div style={{ background: 'var(--bg-secondary)', padding: '6px 12px', fontSize: '12px', fontWeight: 600 }}>ID Kelas</div>
                <div style={{ maxHeight: '150px', overflowY: 'auto', fontSize: '12px' }}>
                  {classes.map(c => <div key={c.id} style={{ padding: '4px 12px', borderBottom: '1px solid var(--border)' }}><b>{c.id}</b> = {c.name}</div>)}
                </div>
              </div>
              <div style={{ flex: 1, border: '1px solid var(--border)', borderRadius: '8px', overflow: 'hidden' }}>
                <div style={{ background: 'var(--bg-secondary)', padding: '6px 12px', fontSize: '12px', fontWeight: 600 }}>ID Perusahaan</div>
                <div style={{ maxHeight: '150px', overflowY: 'auto', fontSize: '12px' }}>
                  {companies.map(c => <div key={c.id} style={{ padding: '4px 12px', borderBottom: '1px solid var(--border)' }}><b>{c.id}</b> = {c.name}</div>)}
                </div>
              </div>
              <div style={{ flex: 1, border: '1px solid var(--border)', borderRadius: '8px', overflow: 'hidden' }}>
                <div style={{ background: 'var(--bg-secondary)', padding: '6px 12px', fontSize: '12px', fontWeight: 600 }}>ID Guru</div>
                <div style={{ maxHeight: '150px', overflowY: 'auto', fontSize: '12px' }}>
                  {gurus.map(g => <div key={g.id} style={{ padding: '4px 12px', borderBottom: '1px solid var(--border)' }}><b>{g.id}</b> = {g.name}</div>)}
                </div>
              </div>
            </div>

            <button 
              type="button"
              onClick={handleDownloadTemplate}
              style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', color: 'var(--primary-light)', fontSize: '13px', marginBottom: '16px', textDecoration: 'none', background: 'none', border: 'none', cursor: 'pointer', padding: 0 }}
            >
              📥 Download Template Excel Siswa
            </button>
            <form onSubmit={handleImport}>
              <input 
                type="file" 
                accept=".xlsx,.xls,.csv" 
                className="form-input" 
                onChange={(e) => setImportFile(e.target.files[0])}
                style={{ marginBottom: '16px' }}
                required
              />
              <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px' }}>
                <button type="button" className="btn btn-outline" onClick={() => setShowImportModal(false)}>Batal</button>
                <button type="submit" className="btn btn-primary" disabled={importing}>
                  {importing ? 'Mengupload...' : 'Import'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Form Modal */}
      {showFormModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 }}>
          <div className="card" style={{ width: '500px', padding: '24px', maxHeight: '90vh', overflowY: 'auto' }}>
            <h3 style={{ marginBottom: '16px' }}>{editId ? 'Edit Siswa' : 'Tambah Siswa'}</h3>
            <form onSubmit={handleSubmit}>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>Nama Lengkap</label>
                <input type="text" className="form-input" value={formData.name} onChange={(e) => setFormData({...formData, name: e.target.value})} required />
              </div>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>NIS / NISN</label>
                <input type="text" className="form-input" value={formData.nis_nip} onChange={(e) => setFormData({...formData, nis_nip: e.target.value})} required />
              </div>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>Username Login</label>
                <input type="text" className="form-input" value={formData.username} onChange={(e) => setFormData({...formData, username: e.target.value})} required />
              </div>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>Kelas</label>
                <select className="form-input" value={formData.class_id} onChange={(e) => setFormData({...formData, class_id: e.target.value})} required>
                  <option value="">Pilih Kelas</option>
                  {classes.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
              </div>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>Perusahaan / DUDI</label>
                <select className="form-input" value={formData.company_id} onChange={(e) => setFormData({...formData, company_id: e.target.value})}>
                  <option value="">-- Belum Dipilih --</option>
                  {companies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
              </div>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>Guru Pembimbing</label>
                <select className="form-input" value={formData.guru_pembimbing_id} onChange={(e) => setFormData({...formData, guru_pembimbing_id: e.target.value})}>
                  <option value="">-- Belum Dipilih --</option>
                  {gurus.map(g => <option key={g.id} value={g.id}>{g.name}</option>)}
                </select>
              </div>
              <div style={{ marginBottom: '24px' }}>
                <label style={{ display: 'block', marginBottom: '8px' }}>Pembimbing Industri <span style={{ color: 'var(--text-muted)', fontWeight: 400 }}>(Nama PIC di perusahaan)</span></label>
                <input type="text" className="form-input" placeholder="Contoh: Pak Budi — Manager HRD" value={formData.pembimbing_industri} onChange={(e) => setFormData({...formData, pembimbing_industri: e.target.value})} />
              </div>
              <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px' }}>
                <button type="button" className="btn btn-outline" onClick={() => setShowFormModal(false)}>Batal</button>
                <button type="submit" className="btn btn-primary">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
