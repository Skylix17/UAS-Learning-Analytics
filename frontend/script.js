// ════════════════════════════════════════════════════════════════════════════
// GLOBAL STATE
// ════════════════════════════════════════════════════════════════════════════
let guruChartInstance     = null;
let analisisChartInstance = null;
let grafikPerAssessmentInstance = null;

// ════════════════════════════════════════════════════════════════════════════
// SHARED UTILITIES
// ════════════════════════════════════════════════════════════════════════════

async function cekLogin() {
  try {
    const res  = await fetch('../backend/cek_session.php');
    const data = await res.json();
    if (!data.login) { window.location.href = 'index.html'; return null; }
    const el = document.getElementById('welcome');
    if (el) el.innerText = 'Selamat datang, ' + data.name + '!';
    return data;
  } catch {
    window.location.href = 'index.html'; return null;
  }
}

function logout() { window.location.href = '../backend/logout.php'; }

async function postJSON(url, body) {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });
  return res.json();
}

// ════════════════════════════════════════════════════════════════════════════
// NAVIGASI SIDEBAR  ← FIX UTAMA: fungsi navTo yang hilang
// ════════════════════════════════════════════════════════════════════════════

const PAGE_TITLES = {
  viewDashboard : 'Dashboard',
  viewMapel     : 'Mata Pelajaran',
  viewAssessment: 'Assessment & Soal',
  viewAnalisis  : 'Analisis AI',
  viewJawaban   : 'Jawaban Siswa',
  // siswa
  viewSiswaMapel     : 'Pilih Mata Pelajaran',
  viewSiswaAssessment: 'Pilih Assessment',
  viewSiswaSoal      : 'Kerjakan Soal',
  viewSiswaHasil     : 'Hasil Assessment',
  viewSiswaAnalisis  : 'Analisis Saya',
};

function navTo(viewId, liEl) {
  // Sembunyikan semua view
  document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));

  // Tampilkan view yang dituju
  const target = document.getElementById(viewId);
  if (target) target.classList.add('active');

  // Update judul halaman
  const titleEl = document.getElementById('pageTitle');
  if (titleEl) titleEl.textContent = PAGE_TITLES[viewId] || '';

  // Update active state sidebar
  if (liEl) {
    document.querySelectorAll('#sideNav li').forEach(li => li.classList.remove('active'));
    liEl.classList.add('active');
  }

  // Lazy-load data saat masuk view tertentu (guru)
  if (viewId === 'viewMapel')      muatMapel();
  if (viewId === 'viewAssessment') { muatMapel(); muatAssessmentList(); }
  if (viewId === 'viewAnalisis')   muatAnalisis();
  if (viewId === 'viewJawaban')    muatDropdownJawaban();

  // Lazy-load data saat masuk view tertentu (siswa)
  if (viewId === 'viewSiswaMapel')  muatMapelSiswa();
  if (viewId === 'viewSiswaAnalisis') muatAnalisisSiswa();
}

// ════════════════════════════════════════════════════════════════════════════
// GURU — MATA PELAJARAN
// ════════════════════════════════════════════════════════════════════════════


// ════════════════════════════════════════════════════════════════════════════
// GURU — MATA PELAJARAN (CRUD)
// ════════════════════════════════════════════════════════════════════════════

async function muatMapel() {
  try {
    const res  = await fetch('../backend/ambil_mapel.php');
    const data = await res.json();

    const list     = document.getElementById('listMapel');
    const total    = document.getElementById('totalMapel');
    const selMapel = document.getElementById('mapelSelect');

    if (list)     list.innerHTML    = '';
    if (selMapel) selMapel.innerHTML = '<option value="">Pilih Mata Pelajaran</option>';

    data.forEach(m => {
      if (list) {
        const li = document.createElement('li');
        li.innerHTML = `
          <span class="item-name">${m.subject_name}</span>
          <button class="btn-icon" title="Edit" onclick="bukaEditMapel(${m.id}, '${m.subject_name.replace(/'/g,"\\'")}')">✏️ Edit</button>
          <button class="btn-icon danger" title="Hapus" onclick="hapusMapel(${m.id}, '${m.subject_name.replace(/'/g,"\\'")}')">🗑 Hapus</button>`;
        list.appendChild(li);
      }
      if (selMapel) {
        const opt = document.createElement('option');
        opt.value = m.id; opt.textContent = m.subject_name;
        selMapel.appendChild(opt);
      }
    });

    if (total) total.innerText = data.length;
  } catch(e) { console.error('Gagal muat mapel:', e); }
}

async function tambahMapel() {
  const input = document.getElementById('mapelInput');
  const nama  = input?.value.trim();
  if (!nama) { alert('Nama mata pelajaran harus diisi!'); return; }

  const btn = document.querySelector('#formMapel button');
  if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

  try {
    const data = await postJSON('../backend/tambah_mapel.php', { subject_name: nama });
    if (data.success) { input.value = ''; await muatMapel(); }
    else alert(data.message || 'Gagal menyimpan!');
  } catch { alert('Terjadi kesalahan.'); }
  finally { if (btn) { btn.disabled = false; btn.textContent = 'Tambah'; } }
}

function bukaEditMapel(id, nama) {
  document.getElementById('editMapelId').value   = id;
  document.getElementById('editMapelNama').value = nama;
  bukaModal('modalEditMapel');
}

async function simpanEditMapel() {
  const id   = parseInt(document.getElementById('editMapelId').value);
  const nama = document.getElementById('editMapelNama').value.trim();
  if (!nama) { alert('Nama tidak boleh kosong!'); return; }

  const btn = document.getElementById('btnSimpanMapel');
  btn.disabled = true; btn.textContent = 'Menyimpan...';

  try {
    const data = await postJSON('../backend/edit_mapel.php', { id, subject_name: nama });
    if (data.success) { tutupModal('modalEditMapel'); await muatMapel(); }
    else alert(data.message || 'Gagal mengedit!');
  } catch { alert('Terjadi kesalahan.'); }
  finally { btn.disabled = false; btn.textContent = 'Simpan'; }
}

async function hapusMapel(id, nama) {
  if (!confirm(`Hapus mata pelajaran "${nama}"?\nSemua assessment, soal, dan data jawaban siswa di dalamnya juga akan ikut terhapus.`)) return;
  try {
    const data = await postJSON('../backend/hapus_mapel.php', { id });
    if (data.success) await muatMapel();
    else alert(data.message || 'Gagal menghapus!');
  } catch { alert('Terjadi kesalahan.'); }
}

// ════════════════════════════════════════════════════════════════════════════
// GURU — ASSESSMENT (CRUD)
// ════════════════════════════════════════════════════════════════════════════

async function muatAssessmentList() {
  try {
    const res  = await fetch('../backend/ambil_assessment.php?guru=1');
    const data = await res.json();
    const list    = document.getElementById('listAssessment');
    const selSoal = document.getElementById('assessmentSelectSoal');
    if (list)    list.innerHTML    = '';
    if (selSoal) selSoal.innerHTML = '<option value="">Pilih Assessment</option>';
    data.forEach(a => {
      if (list) {
        const li = document.createElement('li');
        li.innerHTML = `
          <span class="item-name">${a.title}</span>
          <span class="item-meta">${a.subject_name} · ${a.total_soal} soal</span>
          <button class="btn-icon" title="Edit" onclick="bukaEditAssessment(${a.id}, '${a.title.replace(/'/g,"\\'")}')">✏️ Edit</button>
          <button class="btn-icon danger" title="Hapus" onclick="hapusAssessment(${a.id}, '${a.title.replace(/'/g,"\\'")}')">🗑 Hapus</button>`;
        list.appendChild(li);
      }
      if (selSoal) {
        const opt = document.createElement('option');
        opt.value = a.id; opt.textContent = a.title;
        selSoal.appendChild(opt);
      }
    });
  } catch(e) { console.error('Gagal muat assessment:', e); }
}

async function tambahAssessment() {
  const inputJudul = document.getElementById('assessmentInput');
  const selMapel   = document.getElementById('mapelSelect');
  const list       = document.getElementById('listAssessment');
  const title      = inputJudul?.value.trim();
  const subject_id = parseInt(selMapel?.value);

  if (!title)      { alert('Judul assessment harus diisi!'); return; }
  if (!subject_id) { alert('Pilih mata pelajaran terlebih dahulu!'); return; }

  const btn = document.querySelector('#viewAssessment .box:first-child button');
  if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

  try {
    const data = await postJSON('../backend/tambah_assessment.php', { title, subject_id });
    if (data.success) {
      inputJudul.value = '';
      await muatAssessmentList();
    } else alert(data.message || 'Gagal menyimpan!');
  } catch { alert('Terjadi kesalahan.'); }
  finally { if (btn) { btn.disabled = false; btn.textContent = 'Buat'; } }
}

function bukaEditAssessment(id, title) {
  document.getElementById('editAssessmentId').value    = id;
  document.getElementById('editAssessmentTitle').value = title;
  bukaModal('modalEditAssessment');
}

async function simpanEditAssessment() {
  const id    = parseInt(document.getElementById('editAssessmentId').value);
  const title = document.getElementById('editAssessmentTitle').value.trim();
  if (!title) { alert('Judul tidak boleh kosong!'); return; }

  const btn = document.getElementById('btnSimpanAssessment');
  btn.disabled = true; btn.textContent = 'Menyimpan...';

  try {
    const data = await postJSON('../backend/edit_assessment.php', { id, title });
    if (data.success) { tutupModal('modalEditAssessment'); await muatAssessmentList(); }
    else alert(data.message || 'Gagal mengedit!');
  } catch { alert('Terjadi kesalahan.'); }
  finally { btn.disabled = false; btn.textContent = 'Simpan'; }
}

async function hapusAssessment(id, title) {
  if (!confirm(`Hapus assessment "${title}"?\nSemua soal dan data jawaban siswa di dalamnya juga akan ikut terhapus.`)) return;
  try {
    const data = await postJSON('../backend/hapus_assessment.php', { id });
    if (data.success) await muatAssessmentList();
    else alert(data.message || 'Gagal menghapus!');
  } catch { alert('Terjadi kesalahan.'); }
}

// ════════════════════════════════════════════════════════════════════════════
// GURU — SOAL (CRUD)
// ════════════════════════════════════════════════════════════════════════════

async function muatSoalGuru() {
  const assessmentId = parseInt(document.getElementById('assessmentSelectSoal')?.value);
  const list = document.getElementById('listSoal');
  if (!list) return;
  if (!assessmentId) { list.innerHTML = ''; return; }

  list.innerHTML = '<li style="color:var(--muted);font-size:.8rem">Memuat...</li>';
  try {
    const res  = await fetch(`../backend/ambil_soal_guru.php?assessment_id=${assessmentId}`);
    const data = await res.json();
    list.innerHTML = '';
    if (!data.length) {
      list.innerHTML = '<li style="color:var(--muted);font-size:.8rem">Belum ada soal.</li>'; return;
    }
    data.forEach((q, i) => {
      const li = document.createElement('li');
      const jawabLabel = ['A','B','C','D'][[,'a','b','c','d'].indexOf(q.correct_answer) - 1] || q.correct_answer.toUpperCase();
      li.innerHTML = `
        <span class="item-name"><b>${i+1}.</b> ${q.question}
          <span style="color:var(--accent);font-size:.73rem;margin-left:6px">✓ ${jawabLabel}</span>
        </span>
        <button class="btn-icon" title="Edit" onclick="bukaEditSoal(${JSON.stringify(q).replace(/"/g,'&quot;')})">✏️ Edit</button>
        <button class="btn-icon danger" title="Hapus" onclick="hapusSoal(${q.id}, this)">🗑 Hapus</button>`;
      list.appendChild(li);
    });
  } catch(e) { console.error(e); list.innerHTML = '<li style="color:var(--danger)">Gagal memuat soal.</li>'; }
}

async function tambahSoal() {
  const assessment_id = parseInt(document.getElementById('assessmentSelectSoal')?.value);
  const question      = document.getElementById('soalInput')?.value.trim();
  const option_a      = document.getElementById('optA')?.value.trim();
  const option_b      = document.getElementById('optB')?.value.trim();
  const option_c      = document.getElementById('optC')?.value.trim();
  const option_d      = document.getElementById('optD')?.value.trim();
  const correct       = document.getElementById('jawabanBenar')?.value;

  if (!assessment_id)        { alert('Pilih assessment terlebih dahulu!'); return; }
  if (!question)             { alert('Pertanyaan harus diisi!'); return; }
  if (!option_a || !option_b){ alert('Minimal opsi A dan B harus diisi!'); return; }
  if (!correct)              { alert('Pilih jawaban yang benar!'); return; }

  const btn = document.querySelector('#formSoal .input-row button');
  if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

  try {
    const data = await postJSON('../backend/tambah_soal.php', {
      assessment_id, question, option_a, option_b, option_c, option_d, correct_answer: correct
    });
    if (data.success) {
      ['soalInput','optA','optB','optC','optD'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
      });
      document.getElementById('jawabanBenar').value = '';
      await muatSoalGuru();
    } else alert(data.message || 'Gagal menyimpan soal!');
  } catch { alert('Terjadi kesalahan.'); }
  finally { if (btn) { btn.disabled = false; btn.textContent = 'Tambah Soal'; } }
}

function bukaEditSoal(q) {
  document.getElementById('editSoalId').value       = q.id;
  document.getElementById('editSoalQuestion').value = q.question;
  document.getElementById('editOptA').value         = q.option_a || '';
  document.getElementById('editOptB').value         = q.option_b || '';
  document.getElementById('editOptC').value         = q.option_c || '';
  document.getElementById('editOptD').value         = q.option_d || '';
  document.getElementById('editJawabanBenar').value = q.correct_answer;
  bukaModal('modalEditSoal');
}

async function simpanEditSoal() {
  const id       = parseInt(document.getElementById('editSoalId').value);
  const question = document.getElementById('editSoalQuestion').value.trim();
  const option_a = document.getElementById('editOptA').value.trim();
  const option_b = document.getElementById('editOptB').value.trim();
  const option_c = document.getElementById('editOptC').value.trim();
  const option_d = document.getElementById('editOptD').value.trim();
  const correct  = document.getElementById('editJawabanBenar').value;

  if (!question || !option_a || !option_b) { alert('Pertanyaan, opsi A, dan opsi B wajib diisi!'); return; }

  const btn = document.getElementById('btnSimpanSoal');
  btn.disabled = true; btn.textContent = 'Menyimpan...';

  try {
    const data = await postJSON('../backend/edit_soal.php', {
      id, question, option_a, option_b, option_c, option_d, correct_answer: correct
    });
    if (data.success) { tutupModal('modalEditSoal'); await muatSoalGuru(); }
    else alert(data.message || 'Gagal mengedit!');
  } catch { alert('Terjadi kesalahan.'); }
  finally { btn.disabled = false; btn.textContent = 'Simpan'; }
}

async function hapusSoal(id, btnEl) {
  if (!confirm('Hapus soal ini?')) return;
  try {
    const data = await postJSON('../backend/hapus_soal.php', { id });
    if (data.success) { btnEl.closest('li').remove(); }
    else alert(data.message || 'Gagal menghapus!');
  } catch { alert('Terjadi kesalahan.'); }
}

// ════════════════════════════════════════════════════════════════════════════
// MODAL HELPERS
// ════════════════════════════════════════════════════════════════════════════

function bukaModal(id) {
  document.getElementById(id).classList.add('open');
}
function tutupModal(id) {
  document.getElementById(id).classList.remove('open');
}
// Tutup modal jika klik backdrop
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-backdrop')) {
    e.target.classList.remove('open');
  }
});

async function loadGuru() {
  await cekLogin();
  await muatMapel();
  await muatDashboard();
}

async function muatDashboard() {
  try {
    const res  = await fetch('../backend/ambil_nilai_siswa.php');
    const data = await res.json();
    if (data.error) return;

    document.getElementById('cardSiswa').textContent      = data.summary?.total_siswa ?? 0;
    document.getElementById('cardRata').textContent       = data.summary?.rata_kelas  ?? '—';
    document.getElementById('cardAssessment').textContent = data.grafik.length;

    // Ringkasan AI
    const rata = parseFloat(data.summary?.rata_kelas) || 0;
    let ringkasan;
    if (!data.siswa.length) {
      ringkasan = 'Belum ada siswa yang mengerjakan assessment. Tambahkan soal agar siswa dapat mulai belajar.';
    } else if (rata >= 85) {
      ringkasan = `Kelas dalam kondisi sangat baik! Rata-rata ${rata} — dorong siswa berprestasi untuk mentoring teman sebaya.`;
    } else if (rata >= 70) {
      ringkasan = `Rata-rata kelas ${rata} tergolong baik. Fokuskan perhatian pada ${data.siswa.filter(s => parseFloat(s.rata_nilai) < 70).length} siswa yang masih di bawah standar.`;
    } else if (rata >= 55) {
      ringkasan = `Rata-rata kelas ${rata} perlu ditingkatkan. Pertimbangkan sesi review sebelum assessment berikutnya.`;
    } else {
      ringkasan = `Rata-rata kelas ${rata} masih rendah. Disarankan mengubah strategi pengajaran dan memberikan latihan tambahan intensif.`;
    }
    const ringkasanEl = document.getElementById('aiRingkasan');
    if (ringkasanEl) ringkasanEl.textContent = ringkasan;

    // Grafik bar
    const ctx = document.getElementById('guruChart');
    if (!ctx) return;
    if (guruChartInstance) guruChartInstance.destroy();

    const adaData = data.grafik.length && data.grafik.some(g => g.avg_score);
    const emptyEl = document.getElementById('chartEmpty');

    if (!adaData) {
      if (emptyEl) emptyEl.style.display = 'block';
      return;
    }
    if (emptyEl) emptyEl.style.display = 'none';

    guruChartInstance = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: data.grafik.map(g => g.title),
        datasets: [{
          label: 'Rata-rata Nilai',
          data: data.grafik.map(g => parseFloat(g.avg_score) || 0),
          backgroundColor: ['rgba(56,189,248,.75)','rgba(129,140,248,.75)','rgba(52,211,153,.75)','rgba(251,146,60,.75)'],
          borderRadius: 6, borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              afterLabel: (ctx) => `Peserta: ${data.grafik[ctx.dataIndex].total_peserta} siswa`
            }
          }
        },
        scales: {
          x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,.04)' } },
          y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,.04)' }, min: 0, max: 100 }
        }
      }
    });
  } catch(e) { console.error('Gagal muat dashboard:', e); }
}

// ════════════════════════════════════════════════════════════════════════════
// GURU — ANALISIS AI
// ════════════════════════════════════════════════════════════════════════════

async function muatAnalisis() {
  try {
    const res  = await fetch('../backend/ambil_nilai_siswa.php');
    const data = await res.json();
    if (data.error) return;

    const cardSiswa = document.getElementById('aiCardSiswa');
    const cardRata  = document.getElementById('aiCardRata');
    if (cardSiswa) cardSiswa.textContent = data.summary?.total_siswa ?? 0;
    if (cardRata)  cardRata.textContent  = data.summary?.rata_kelas  ?? '—';

    // Populate dropdown mata pelajaran
    const selMapel = document.getElementById('analisisMapelSelect');
    if (selMapel) {
      const resMapel = await fetch('../backend/ambil_mapel.php');
      const mapelData = await resMapel.json();
      if (Array.isArray(mapelData) && mapelData.length) {
        selMapel.innerHTML = '<option value="">— Pilih Mata Pelajaran —</option>' +
          mapelData.map(m =>
            `<option value="${m.id}">${m.subject_name}</option>`
          ).join('');
      }
    }

    const ctx2 = document.getElementById('analisisChart');
    if (ctx2) {
      if (analisisChartInstance) analisisChartInstance.destroy();
      if (data.grafik.length) {
        analisisChartInstance = new Chart(ctx2, {
          type: 'line',
          data: {
            labels: data.grafik.map(g => g.title),
            datasets: [{
              label: 'Rata-rata',
              data: data.grafik.map(g => parseFloat(g.avg_score) || 0),
              borderColor: '#38bdf8', backgroundColor: 'rgba(56,189,248,.08)',
              borderWidth: 2, tension: 0.4, fill: true,
              pointBackgroundColor: data.grafik.map(g => {
                const v = parseFloat(g.avg_score) || 0;
                return v>=85 ? '#34d399' : v>=70 ? '#38bdf8' : v>=55 ? '#facc15' : '#f87171';
              }),
              pointRadius: 5, pointHoverRadius: 7
            }]
          },
          options: {
            responsive: true,
            plugins: {
              legend: { display: false },
              tooltip: {
                callbacks: {
                  afterLabel: (ctx) => `Peserta: ${data.grafik[ctx.dataIndex].total_peserta} siswa`
                }
              }
            },
            scales: {
              x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,.04)' } },
              y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,.04)' }, min: 0, max: 100 }
            }
          }
        });
      }
    }

    const tbody = document.getElementById('tblSiswa');
    if (!tbody) return;

    if (!data.siswa.length) {
      tbody.innerHTML = `<tr><td colspan="5" style="color:var(--muted);padding:24px;text-align:center">
        Belum ada siswa yang mengerjakan assessment.</td></tr>`;
      return;
    }

    tbody.innerHTML = data.siswa.map(s => {
      const nilai = parseFloat(s.rata_nilai) || 0;
      let pillClass, pillText;
      if      (nilai >= 85) { pillClass = 'pill-green';  pillText = 'Sangat Baik'; }
      else if (nilai >= 70) { pillClass = 'pill-blue';   pillText = 'Baik'; }
      else if (nilai >= 55) { pillClass = 'pill-yellow'; pillText = 'Cukup'; }
      else                  { pillClass = 'pill-red';    pillText = 'Perlu Peningkatan'; }

      const warnaNilai = nilai>=85 ? '#34d399' : nilai>=70 ? '#38bdf8' : nilai>=55 ? '#facc15' : '#f87171';

      return `<tr>
        <td><b>${s.name}</b></td>
        <td>${s.total_dikerjakan} assessment</td>
        <td><b style="color:${warnaNilai}">${s.rata_nilai}</b></td>
        <td><span class="pill ${pillClass}">${pillText}</span></td>
        <td style="font-size:.78rem;color:var(--muted);max-width:260px;line-height:1.5">${s.recommendation || '—'}</td>
      </tr>`;
    }).join('');

    const perluPerhatian = data.siswa.filter(s => parseFloat(s.rata_nilai) < 55);
    if (perluPerhatian.length > 0) {
      const alertEl = document.getElementById('analisisAlert');
      if (alertEl) {
        alertEl.style.display = 'block';
        alertEl.textContent   = `⚠️ ${perluPerhatian.length} siswa memerlukan perhatian khusus: ${perluPerhatian.map(s => s.name).join(', ')}`;
      }
    }

  } catch(e) { console.error('Gagal muat analisis:', e); }
}

// ════════════════════════════════════════════════════════════════════════════
// ANALISIS — GRAFIK PER ASSESSMENT SPESIFIK
// ════════════════════════════════════════════════════════════════════════════

async function muatAssessmentByMapel() {
  const selMapel = document.getElementById('analisisMapelSelect');
  const selAssessment = document.getElementById('analisisAssessmentSelect');
  const mapelId = selMapel ? selMapel.value : '';

  // Reset assessment dropdown
  selAssessment.innerHTML = '<option value="">— Pilih Assessment —</option>';
  selAssessment.disabled = true;

  // Reset grafik & tabel
  const infoBar    = document.getElementById('assessmentInfoBar');
  const grafikWrap = document.getElementById('grafikPerAssessmentWrap');
  const tabelWrap  = document.getElementById('tabelPerAssessmentWrap');
  const emptyMsg   = document.getElementById('assessmentEmptyMsg');
  if (infoBar)    infoBar.style.display    = 'none';
  if (grafikWrap) grafikWrap.style.display = 'none';
  if (tabelWrap)  tabelWrap.style.display  = 'none';
  if (emptyMsg)   emptyMsg.style.display   = 'none';
  if (grafikPerAssessmentInstance) { grafikPerAssessmentInstance.destroy(); grafikPerAssessmentInstance = null; }

  if (!mapelId) return;

  try {
    const res  = await fetch(`../backend/ambil_assessment.php?guru=1`);
    const data = await res.json();
    const list = data.filter(a => String(a.subject_id) === String(mapelId));

    if (list.length) {
      selAssessment.innerHTML = '<option value="">— Pilih Assessment —</option>' +
        list.map(a =>
          `<option value="${a.id}">${a.title} (${a.total_soal} soal)</option>`
        ).join('');
      selAssessment.disabled = false;
    } else {
      selAssessment.innerHTML = '<option value="">Tidak ada assessment di mapel ini</option>';
    }
  } catch(e) { console.error('Gagal muat assessment by mapel:', e); }
}

async function muatGrafikPerAssessment() {
  const sel = document.getElementById('analisisAssessmentSelect');
  const assessmentId = sel ? sel.value : '';

  const infoBar      = document.getElementById('assessmentInfoBar');
  const grafikWrap   = document.getElementById('grafikPerAssessmentWrap');
  const tabelWrap    = document.getElementById('tabelPerAssessmentWrap');
  const emptyMsg     = document.getElementById('assessmentEmptyMsg');

  // Reset
  if (infoBar)    infoBar.style.display    = 'none';
  if (grafikWrap) grafikWrap.style.display = 'none';
  if (tabelWrap)  tabelWrap.style.display  = 'none';
  if (emptyMsg)   emptyMsg.style.display   = 'none';
  if (grafikPerAssessmentInstance) { grafikPerAssessmentInstance.destroy(); grafikPerAssessmentInstance = null; }

  if (!assessmentId) return;

  try {
    const res  = await fetch(`../backend/ambil_nilai_per_assessment.php?assessment_id=${assessmentId}`);
    const data = await res.json();
    if (data.error) return;

    // Tampilkan info bar
    if (infoBar) {
      infoBar.style.display = 'flex';
      document.getElementById('infoTotalPeserta').textContent = data.total_peserta;
      document.getElementById('infoRataRata').textContent     = data.rata_rata || '—';
      document.getElementById('infoTotalSoal').textContent    = data.total_soal;
      document.getElementById('infoMapel').textContent        = data.assessment.subject_name;
    }

    if (!data.siswa || data.siswa.length === 0) {
      if (emptyMsg) emptyMsg.style.display = 'block';
      return;
    }

    // ── Grafik batang nilai per siswa ──
    if (grafikWrap) {
      grafikWrap.style.display = 'block';
      const ctx = document.getElementById('grafikPerAssessment');
      const nilaiList = data.siswa.map(s => parseFloat(s.score) || 0);
      const colors = nilaiList.map(v =>
        v >= 85 ? 'rgba(52,211,153,.85)' :
        v >= 70 ? 'rgba(56,189,248,.85)' :
        v >= 55 ? 'rgba(250,204,21,.85)' :
                  'rgba(248,113,113,.85)'
      );
      const borderColors = nilaiList.map(v =>
        v >= 85 ? '#34d399' : v >= 70 ? '#38bdf8' : v >= 55 ? '#facc15' : '#f87171'
      );
      grafikPerAssessmentInstance = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: data.siswa.map(s => s.name),
          datasets: [{
            label: 'Nilai',
            data: nilaiList,
            backgroundColor: colors,
            borderColor: borderColors,
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: (ctx) => {
                  const v = ctx.parsed.y;
                  const status = v>=85 ? 'Sangat Baik' : v>=70 ? 'Baik' : v>=55 ? 'Cukup' : 'Perlu Peningkatan';
                  return [`Nilai: ${v}`, `Status: ${status}`];
                }
              }
            }
          },
          scales: {
            x: {
              ticks: { color: '#94a3b8', font: { size: 12 } },
              grid: { color: 'rgba(255,255,255,.04)' }
            },
            y: {
              ticks: { color: '#94a3b8' },
              grid: { color: 'rgba(255,255,255,.06)' },
              min: 0, max: 100,
              title: { display: true, text: 'Nilai', color: '#64748b', font: { size: 11 } }
            }
          }
        }
      });
    }

    // ── Tabel rincian ──
    if (tabelWrap) {
      tabelWrap.style.display = 'block';
      const tbody = document.getElementById('tblPerAssessment');
      tbody.innerHTML = data.siswa.map((s, i) => {
        const nilai = parseFloat(s.score) || 0;
        let pillClass, pillText;
        if      (nilai >= 85) { pillClass = 'pill-green';  pillText = 'Sangat Baik'; }
        else if (nilai >= 70) { pillClass = 'pill-blue';   pillText = 'Baik'; }
        else if (nilai >= 55) { pillClass = 'pill-yellow'; pillText = 'Cukup'; }
        else                  { pillClass = 'pill-red';    pillText = 'Perlu Peningkatan'; }
        const warna = nilai>=85 ? '#34d399' : nilai>=70 ? '#38bdf8' : nilai>=55 ? '#facc15' : '#f87171';
        const tgl = s.submitted_at ? new Date(s.submitted_at).toLocaleString('id-ID',{
          day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'
        }) : '—';
        return `<tr>
          <td style="color:var(--muted)">${i + 1}</td>
          <td><b>${s.name}</b></td>
          <td><b style="color:${warna};font-size:1.05rem">${nilai}</b></td>
          <td><span class="pill ${pillClass}">${pillText}</span></td>
          <td style="font-size:.78rem;color:var(--muted)">${tgl}</td>
        </tr>`;
      }).join('');
    }

  } catch(e) { console.error('Gagal muat grafik per assessment:', e); }
}

// ════════════════════════════════════════════════════════════════════════════
// SISWA — LOAD DASHBOARD
// ════════════════════════════════════════════════════════════════════════════

async function loadSiswa() {
  await cekLogin();
  await muatMapelSiswa();
}

async function muatMapelSiswa() {
  try {
    const res  = await fetch('../backend/ambil_subjects_siswa.php');
    const data = await res.json();
    const list = document.getElementById('listMapelSiswa');
    if (!list) return;
    list.innerHTML = '';
    if (!data.length) {
      list.innerHTML = '<li style="color:var(--muted)">Belum ada mata pelajaran tersedia.</li>';
      return;
    }
    data.forEach(m => {
      const li = document.createElement('li');
      li.style.cssText = 'cursor:pointer;padding:12px 14px;border:1px solid var(--border);border-radius:8px;margin-bottom:8px;transition:background .15s';
      li.innerHTML = `<b>${m.subject_name}</b> <span style="font-size:.75rem;color:var(--muted)">— ${m.teacher_name || ''}</span>`;
      li.onclick = () => muatAssessmentSiswa(m.id, m.subject_name);
      list.appendChild(li);
    });
  } catch(e) { console.error('Gagal muat mapel siswa:', e); }
}

async function muatAssessmentSiswa(subjectId, subjectName) {
  try {
    const res  = await fetch(`../backend/ambil_assessment.php?subject_id=${subjectId}`);
    const data = await res.json();

    // Pindah ke view assessment
    document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
    const vAssess = document.getElementById('viewSiswaAssessment');
    if (vAssess) vAssess.classList.add('active');
    const titleEl = document.getElementById('pageTitle');
    if (titleEl) titleEl.textContent = subjectName;

    const list = document.getElementById('listAssessmentSiswa');
    if (!list) return;
    list.innerHTML = '';
    if (!data.length) {
      list.innerHTML = '<li style="color:var(--muted)">Belum ada assessment untuk mata pelajaran ini.</li>';
      return;
    }
    data.forEach(a => {
      const li = document.createElement('li');
      li.style.cssText = 'cursor:pointer;padding:12px 14px;border:1px solid var(--border);border-radius:8px;margin-bottom:8px';
      const sudahDikerjakan = a.nilai_saya !== null;
      li.innerHTML = `
        <b>${a.title}</b>
        <span style="font-size:.75rem;color:var(--muted)"> — ${a.total_soal} soal</span>
        ${sudahDikerjakan
          ? `<span style="float:right;color:#34d399;font-size:.75rem">✓ Nilai: ${a.nilai_saya}</span>`
          : `<span style="float:right;color:var(--accent);font-size:.75rem">Kerjakan →</span>`}
      `;
      if (!sudahDikerjakan) li.onclick = () => muatSoal(a.id, a.title);
      else li.style.opacity = '0.6';
      list.appendChild(li);
    });
  } catch(e) { console.error('Gagal muat assessment siswa:', e); }
}

async function muatSoal(assessmentId, assessmentTitle) {
  try {
    const res  = await fetch(`../backend/ambil_soal.php?assessment_id=${assessmentId}`);
    const data = await res.json();

    document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
    const vSoal = document.getElementById('viewSiswaSoal');
    if (vSoal) vSoal.classList.add('active');
    const titleEl = document.getElementById('pageTitle');
    if (titleEl) titleEl.textContent = assessmentTitle;

    const container = document.getElementById('containerSoal');
    if (!container) return;
    container.innerHTML = '';

    if (!data.length) {
      container.innerHTML = '<p style="color:var(--muted)">Belum ada soal untuk assessment ini.</p>';
      return;
    }

    window._currentAssessmentId = assessmentId;
    window._totalSoal = data.length;

    data.forEach((q, i) => {
      const div = document.createElement('div');
      div.style.cssText = 'margin-bottom:24px;padding:18px;background:var(--surface2);border-radius:10px;border:1px solid var(--border)';
      const opsi = [
        { key: 'a', text: q.option_a },
        { key: 'b', text: q.option_b },
        { key: 'c', text: q.option_c },
        { key: 'd', text: q.option_d },
      ].filter(o => o.text);

      div.innerHTML = `
        <p style="font-weight:600;margin-bottom:12px">${i+1}. ${q.question}</p>
        ${opsi.map(o => `
          <label style="display:block;margin-bottom:8px;cursor:pointer;font-size:.9rem">
            <input type="radio" name="soal_${q.id}" value="${o.key}" style="margin-right:8px">
            ${o.key.toUpperCase()}. ${o.text}
          </label>
        `).join('')}
      `;
      container.appendChild(div);
    });

    // Tombol submit
    const btnSubmit = document.getElementById('btnSubmitSoal');
    if (btnSubmit) {
      btnSubmit.style.display = 'block';
      btnSubmit.onclick = () => submitJawaban(data);
    }
  } catch(e) { console.error('Gagal muat soal:', e); }
}

async function submitJawaban(soalList) {
  const jawaban = {};
  let belumDiisi = false;

  soalList.forEach(q => {
    const selected = document.querySelector(`input[name="soal_${q.id}"]:checked`);
    if (!selected) { belumDiisi = true; }
    else jawaban[q.id] = selected.value;
  });

  if (belumDiisi) { alert('Jawab semua soal terlebih dahulu!'); return; }

  const btnSubmit = document.getElementById('btnSubmitSoal');
  if (btnSubmit) { btnSubmit.disabled = true; btnSubmit.textContent = 'Mengirim...'; }

  try {
    const data = await postJSON('../backend/simpan_jawaban.php', {
      assessment_id: window._currentAssessmentId,
      jawaban
    });
    if (data.success) {
      // Tampilkan hasil
      document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
      const vHasil = document.getElementById('viewSiswaHasil');
      if (vHasil) vHasil.classList.add('active');
      const titleEl = document.getElementById('pageTitle');
      if (titleEl) titleEl.textContent = 'Hasil Assessment';

      const nilaiEl = document.getElementById('hasilNilai');
      const pesanEl = document.getElementById('hasilPesan');
      if (nilaiEl) nilaiEl.textContent = data.score;
      if (pesanEl) {
        const sc = parseFloat(data.score) || 0;
        pesanEl.textContent = sc >= 85 ? '🎉 Luar biasa! Pertahankan prestasimu!'
          : sc >= 70 ? '👍 Bagus! Terus tingkatkan lagi.'
          : sc >= 55 ? '💪 Cukup. Pelajari lagi materi yang belum kamu kuasai.'
          : '📚 Perlu lebih banyak latihan. Jangan menyerah!';
      }
    } else alert(data.message || 'Gagal menyimpan jawaban!');
  } catch { alert('Terjadi kesalahan saat mengirim jawaban.'); }
  finally {
    if (btnSubmit) { btnSubmit.disabled = false; btnSubmit.textContent = 'Kumpulkan Jawaban'; }
  }
}

async function muatAnalisisSiswa() {
  try {
    const res  = await fetch('../backend/ambil_nilai_siswa.php?siswa=1');
    const data = await res.json();
    if (data.error) return;

    const nilaiEl = document.getElementById('nilaiSiswaRata');
    const rekEl   = document.getElementById('rekomendasiSiswa');
    if (nilaiEl) nilaiEl.textContent = data.rata_nilai ?? '—';
    if (rekEl)   rekEl.textContent   = data.recommendation ?? '—';
  } catch(e) { console.error('Gagal muat analisis siswa:', e); }
}

// ════════════════════════════════════════════════════════════════════════════
// GURU — JAWABAN SISWA & EDIT KUNCI + RECALCULATE
// ════════════════════════════════════════════════════════════════════════════

// State simpan data saat ini untuk render ulang setelah recalculate
let _jawabanData = null;

async function muatDropdownJawaban() {
  try {
    const res  = await fetch('../backend/ambil_assessment.php?guru=1');
    const data = await res.json();
    const sel  = document.getElementById('jawabanAssessmentSelect');
    if (!sel) return;
    sel.innerHTML = '<option value="">Pilih Assessment untuk diperiksa</option>';
    data.forEach(a => {
      const opt = document.createElement('option');
      opt.value       = a.id;
      opt.textContent = `${a.subject_name} — ${a.title} (${a.total_soal} soal)`;
      sel.appendChild(opt);
    });
  } catch(e) { console.error('Gagal muat dropdown jawaban:', e); }
}

async function muatJawabanSiswa() {
  const assessmentId = parseInt(document.getElementById('jawabanAssessmentSelect')?.value);
  const container    = document.getElementById('jawabanContainer');
  if (!container) return;
  if (!assessmentId) { container.style.display = 'none'; return; }

  container.style.display = 'none';
  try {
    const res  = await fetch(`../backend/ambil_jawaban_siswa.php?assessment_id=${assessmentId}`);
    const data = await res.json();
    if (data.error) { alert(data.error); return; }
    _jawabanData = data;
    renderJawabanView(data);
    container.style.display = 'block';
  } catch(e) { console.error('Gagal muat jawaban siswa:', e); }
}

function renderJawabanView(data) {
  const { soal, siswa } = data;

  // ── Render list soal + kunci ──────────────────────────────────────────
  const listKunci = document.getElementById('listSoalKunci');
  if (listKunci) {
    listKunci.innerHTML = '';
    soal.forEach((q, i) => {
      const opsiLabel = { a: q.option_a, b: q.option_b, c: q.option_c, d: q.option_d };
      const kunciLabel = q.correct_answer?.toUpperCase();
      const kunciTeks  = opsiLabel[q.correct_answer] || '—';
      const li = document.createElement('li');
      li.innerHTML = `
        <span class="item-name">
          <b>${i+1}.</b> ${q.question}
          <span style="margin-left:8px;color:var(--accent3);font-size:.75rem;font-weight:600">
            ✓ Kunci: ${kunciLabel} — ${kunciTeks}
          </span>
        </span>
        <button class="btn-icon" onclick="bukaEditKunci(${q.id}, \`${q.question.replace(/`/g,'\\`')}\`, '${q.correct_answer}')">
          🔑 Edit Kunci
        </button>`;
      listKunci.appendChild(li);
    });
  }

  // ── Render tabel jawaban siswa ────────────────────────────────────────
  const thead    = document.getElementById('tblJawabanHead');
  const tbody    = document.getElementById('tblJawabanBody');
  const emptyMsg = document.getElementById('jawabanEmptyMsg');
  if (!thead || !tbody) return;

  if (!siswa.length) {
    thead.innerHTML = ''; tbody.innerHTML = '';
    if (emptyMsg) emptyMsg.style.display = 'block';
    return;
  }
  if (emptyMsg) emptyMsg.style.display = 'none';

  // Header: Nama | Skor | Soal 1 | Soal 2 | ...
  thead.innerHTML = `<tr>
    <th>Nama Siswa</th>
    <th>Skor</th>
    ${soal.map((q, i) => `<th style="text-align:center">No.${i+1}</th>`).join('')}
  </tr>`;

  tbody.innerHTML = siswa.map(s => {
    const skor       = parseFloat(s.score) || 0;
    const warnaSkor  = skor>=85?'#34d399':skor>=70?'#38bdf8':skor>=55?'#facc15':'#f87171';
    const hasDetail  = Object.keys(s.jawaban).length > 0;

    const kolom = soal.map(q => {
      if (!hasDetail) {
        return `<td style="text-align:center;color:var(--muted);font-size:.7rem">—</td>`;
      }
      const jaw    = s.jawaban[q.id];
      const sel    = jaw?.selected?.toUpperCase() || '—';
      const benar  = jaw?.is_correct || false;
      const kunci  = q.correct_answer || 'a';
      const opts   = [
        q.option_a ? 'a' : null,
        q.option_b ? 'b' : null,
        q.option_c ? 'c' : null,
        q.option_d ? 'd' : null
      ].filter(Boolean).join(',');
      return `<td style="text-align:center">
        <span
          title="Klik untuk edit jawaban siswa ini"
          style="
            display:inline-block;padding:3px 9px;border-radius:99px;font-size:.75rem;font-weight:700;
            cursor:pointer;transition:opacity .15s;
            background:${benar?'rgba(52,211,153,.12)':'rgba(248,113,113,.12)'};
            color:${benar?'#34d399':'#f87171'}
          "
          onmouseenter="this.style.opacity='.7'"
          onmouseleave="this.style.opacity='1'"
          onclick="bukaEditJawabanSiswa(${s.id},'${s.name}',${q.id},'${sel.toLowerCase()}','${kunci}','${opts}',${data.assessment.id})"
        >${sel === '—' ? '＋' : sel} ✎</span>
      </td>`;
    }).join('');

    const skorBadge = `<b style="color:${warnaSkor}">${skor}</b>`;
    const dataLama  = !hasDetail
      ? `<span style="font-size:.65rem;color:var(--muted);display:block">data lama</span>` : '';

    return `<tr>
      <td><b>${s.name}</b></td>
      <td>${skorBadge}${dataLama}</td>
      ${kolom}
    </tr>`;
  }).join('');
}

function bukaEditKunci(soalId, pertanyaan, kunciSaatIni) {
  document.getElementById('editKunciSoalId').value        = soalId;
  document.getElementById('editKunciPertanyaan').textContent = pertanyaan;
  document.getElementById('editKunciJawaban').value       = kunciSaatIni || 'a';
  bukaModal('modalEditKunci');
}

async function simpanEditKunci() {
  const question_id    = parseInt(document.getElementById('editKunciSoalId').value);
  const correct_answer = document.getElementById('editKunciJawaban').value;
  const btn            = document.getElementById('btnSimpanKunci');

  btn.disabled = true; btn.textContent = 'Menyimpan...';

  try {
    const data = await postJSON('../backend/edit_kunci_recalculate.php', { question_id, correct_answer });
    if (data.success) {
      tutupModal('modalEditKunci');
      // Reload data terbaru dan render ulang
      const assessmentId = parseInt(document.getElementById('jawabanAssessmentSelect')?.value);
      if (assessmentId) {
        const res   = await fetch(`../backend/ambil_jawaban_siswa.php?assessment_id=${assessmentId}`);
        const fresh = await res.json();
        _jawabanData = fresh;
        renderJawabanView(fresh);
      }
      // Tampilkan notif sukses kecil
      const pesan = document.createElement('div');
      pesan.textContent = `✅ ${data.message}`;
      pesan.style.cssText = `position:fixed;bottom:24px;right:24px;background:#34d399;color:#0f172a;
        padding:12px 20px;border-radius:10px;font-size:.82rem;font-weight:600;z-index:9999;
        box-shadow:0 4px 20px rgba(0,0,0,.3)`;
      document.body.appendChild(pesan);
      setTimeout(() => pesan.remove(), 3500);
    } else {
      alert(data.message || 'Gagal menyimpan kunci!');
    }
  } catch { alert('Terjadi kesalahan.'); }
  finally { btn.disabled = false; btn.textContent = 'Simpan & Recalculate'; }
}

// ════════════════════════════════════════════════════════════════════════════
// GURU — EDIT JAWABAN SISWA
// ════════════════════════════════════════════════════════════════════════════

function bukaEditJawabanSiswa(studentId, studentName, questionId, selectedSaatIni, kunci, opsiTersedia, assessmentId) {
  document.getElementById('ejsStudentId').value    = studentId;
  document.getElementById('ejsQuestionId').value   = questionId;
  document.getElementById('ejsAssessmentId').value = assessmentId;
  document.getElementById('ejsStudentName').textContent = studentName;

  // Tampilkan hanya opsi yang tersedia (a,b,c,d sesuai soal)
  const opsiList = opsiTersedia.split(',');
  const sel      = document.getElementById('ejsJawaban');
  sel.innerHTML  = opsiList.map(o =>
    `<option value="${o}" ${o === selectedSaatIni ? 'selected' : ''}>${o.toUpperCase()}</option>`
  ).join('');

  // Info kunci jawaban benar
  document.getElementById('ejsKunciInfo').textContent = `Kunci jawaban benar: ${kunci.toUpperCase()}`;

  bukaModal('modalEditJawabanSiswa');
}

async function simpanEditJawabanSiswa() {
  const student_id    = parseInt(document.getElementById('ejsStudentId').value);
  const question_id   = parseInt(document.getElementById('ejsQuestionId').value);
  const assessment_id = parseInt(document.getElementById('ejsAssessmentId').value);
  const selected      = document.getElementById('ejsJawaban').value;
  const btn           = document.getElementById('btnSimpanJawabanSiswa');

  btn.disabled = true; btn.textContent = 'Menyimpan...';

  try {
    const data = await postJSON('../backend/edit_jawaban_siswa.php', {
      student_id, question_id, assessment_id, selected_answer: selected
    });
    if (data.success) {
      tutupModal('modalEditJawabanSiswa');
      // Reload dan render ulang
      const res   = await fetch(`../backend/ambil_jawaban_siswa.php?assessment_id=${assessment_id}`);
      const fresh = await res.json();
      _jawabanData = fresh;
      renderJawabanView(fresh);
      // Toast notif
      const toast = document.createElement('div');
      toast.textContent = `✅ ${data.message}`;
      toast.style.cssText = `position:fixed;bottom:24px;right:24px;background:#34d399;color:#0f172a;
        padding:12px 20px;border-radius:10px;font-size:.82rem;font-weight:600;z-index:9999;
        box-shadow:0 4px 20px rgba(0,0,0,.3)`;
      document.body.appendChild(toast);
      setTimeout(() => toast.remove(), 3000);
    } else {
      alert(data.message || 'Gagal menyimpan!');
    }
  } catch { alert('Terjadi kesalahan.'); }
  finally { btn.disabled = false; btn.textContent = 'Simpan'; }
}
