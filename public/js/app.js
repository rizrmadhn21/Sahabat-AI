(() => {
  const views = ['beranda', 'belajar', 'duta', 'lapor', 'care', 'hero', 'insight', 'kasus', 'kelola'];
  const labels = { beranda: 'Ringkasan', belajar: 'SAHABAT Learn', duta: 'SAHABAT Ambassador', lapor: 'SAHABAT Report', care: 'SAHABAT AI Care', hero: 'SAHABAT Hero', insight: 'SAHABAT Insight', kasus: 'Penanganan Kasus', kelola: 'Pengelolaan' };
  const apiBase = document.querySelector('meta[name="api-base"]')?.content || '/api';
  const loginUrl = document.querySelector('meta[name="login-url"]')?.content || '/login';
  const state = { csrf: document.querySelector('meta[name="csrf-token"]')?.content || '', user: null, permissions: {}, modules: [], missions: [], categories: [], ambassador: null, competencies: [], progress: {}, insights: null, caseStats: null, roleMetrics: {}, reports: [], notifications: [], unreadNotifications: 0 };
  let toastTimer;

  const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
  const toast = (message) => {
    const el = document.getElementById('toast');
    el.textContent = message;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
  };
  const initials = (name) => name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase() || 'SA';
  const roleLabel = (type) => ({ STUDENT: 'Peserta didik', TEACHER: 'Guru / Dosen', LECTURER: 'Guru / Dosen', PARENT: 'Orang tua / Wali', COUNSELOR: 'Konselor', CASE_OFFICER: 'Petugas kasus', INSTITUTION_ADMIN: 'Admin institusi', PLATFORM_ADMIN: 'Admin platform' }[type] || 'Peserta SAHABAT AI');
  const roleConfig = {
    STUDENT: { skin: 'student', greeting: 'Hari ini kesempatan baru untuk bertumbuh.', intro: 'Ruang belajarmu', description: 'Belajar, berani peduli, dan temukan dukungan yang terasa aman.', nav: ['beranda', 'belajar', 'duta', 'lapor', 'care', 'hero'], actions: [{ icon: 'book', title: 'Lanjutkan belajar', text: 'Tumbuhkan pemahaman dan empati.', view: 'belajar', tone: 'violet' }, { icon: 'award', title: 'Perjalanan duta', text: 'Latih cara membantu dengan aman.', view: 'duta', tone: 'mint' }, { icon: 'heart', title: 'Ruang aman', text: 'Bertanya atau minta bantuan.', view: 'care', tone: 'coral' }] },
    TEACHER: { skin: 'teacher', greeting: 'Dampingi kelas tumbuh lebih aman.', intro: 'Ruang pendidik', description: 'Lihat partisipasi belajar dan akses dukungan untuk warga kelas.', nav: ['beranda', 'belajar', 'lapor', 'insight'], actions: [{ icon: 'book', title: 'Materi belajar', text: 'Jelajahi materi yang sesuai jenjang.', view: 'belajar', tone: 'blue' }, { icon: 'report', title: 'Bantu siswa melapor', text: 'Akses jalur pelaporan yang aman.', view: 'lapor', tone: 'coral' }, { icon: 'chart', title: 'Pantau kelas', text: 'Tinjau indikator kelas yang kamu dampingi.', view: 'insight', tone: 'violet' }] },
    PARENT: { skin: 'parent', greeting: 'Dukunganmu membuat anak merasa didengar.', intro: 'Ruang keluarga', description: 'Temukan panduan, perkembangan belajar, dan jalur bantuan institusi.', nav: ['beranda', 'lapor'], actions: [{ icon: 'report', title: 'Hubungi sekolah', text: 'Sampaikan kekhawatiran dengan aman.', view: 'lapor', tone: 'coral' }] },
    COUNSELOR: { skin: 'counselor', greeting: 'Tinjau kebutuhan dukungan secara terarah.', intro: 'Ruang konselor', description: 'Prioritaskan keselamatan, koordinasi pendampingan, dan tindak lanjut.', nav: ['beranda', 'kasus', 'lapor', 'insight'], actions: [{ icon: 'report', title: 'Antrean laporan', text: 'Tinjau laporan yang ditugaskan kepadamu.', view: 'kasus', tone: 'coral' }, { icon: 'heart', title: 'Pendampingan', text: 'Catat sesi dukungan secara rahasia.', view: 'kasus', tone: 'mint' }, { icon: 'chart', title: 'Kasus dampingan', text: 'Baca agregat kasus dalam penugasanmu.', view: 'insight', tone: 'violet' }] },
    CASE_OFFICER: { skin: 'officer', greeting: 'Laporan aman dimulai dari tindak lanjut manusia.', intro: 'Meja penanganan', description: 'Tinjau antrean yang ditugaskan kepadamu dan catat langkah penanganan.', nav: ['beranda', 'kasus', 'insight'], actions: [{ icon: 'report', title: 'Buka antrean kasus', text: 'Tinjau prioritas dan perbarui tindak lanjut.', view: 'kasus', tone: 'coral' }, { icon: 'chart', title: 'Ringkasan institusi', text: 'Pantau agregat laporan dan penyelesaian.', view: 'insight', tone: 'violet' }] },
    INSTITUTION_ADMIN: { skin: 'admin', greeting: 'Satu ekosistem untuk belajar dan melindungi.', intro: 'Ruang pengelola institusi', description: 'Pantau partisipasi program, kesiapan operasional, dan kebutuhan tindak lanjut.', nav: ['beranda', 'insight', 'kelola', 'belajar', 'duta', 'hero'], actions: [{ icon: 'settings', title: 'Kelola operasional', text: 'Atur akun, kelas, materi, misi, dan kampanye.', view: 'kelola', tone: 'violet' }, { icon: 'chart', title: 'Insight institusi', text: 'Lihat indikator program secara agregat.', view: 'insight', tone: 'blue' }] },
    PLATFORM_ADMIN: { skin: 'platform', greeting: 'Ringkasan ekosistem SAHABAT AI.', intro: 'Konsol platform', description: 'Pantau pertumbuhan lintas institusi melalui indikator agregat.', nav: ['beranda', 'insight', 'kelola'], actions: [{ icon: 'settings', title: 'Konsol pengelolaan', text: 'Tinjau akun dan institusi lintas platform.', view: 'kelola', tone: 'violet' }, { icon: 'chart', title: 'Insight platform', text: 'Lihat indikator teragregasi lintas institusi.', view: 'insight', tone: 'blue' }] },
  };
  const api = async (action, data = null, method = 'GET') => {
    const actionPath = action.split('/').map((part) => encodeURIComponent(part)).join('/');
    const response = await fetch(`${apiBase}/${actionPath}`, {
      method,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(data && !(data instanceof FormData) ? { 'Content-Type': 'application/json' } : {}), ...(method !== 'GET' ? { 'X-CSRF-TOKEN': state.csrf } : {}) },
      body: data ? (data instanceof FormData ? data : JSON.stringify(data)) : undefined,
    });
    const result = await response.json().catch(() => ({}));
    if (response.status === 401) { window.location.href = loginUrl; throw new Error('Silakan masuk kembali.'); }
    if (!response.ok) throw new Error(result.error || result.message || 'Permintaan belum dapat diproses.');
    return result;
  };
  const go = (name) => {
    if (!views.includes(name)) return;
    const roleNav = state.user ? roleConfig[state.user.type]?.nav : null;
    if (roleNav && !roleNav.includes(name)) { toast('Fitur ini tidak tersedia untuk role akunmu.'); return; }
    if (name === 'insight' && !state.permissions.insight) { toast('Insight hanya tersedia bagi petugas dan pengelola berwenang.'); return; }
    if (name === 'lapor' && !state.permissions.report) { toast('Akun ini belum terhubung dengan institusi untuk membuat laporan.'); return; }
    if (name === 'kasus' && !state.permissions.case_management) { toast('Penanganan laporan hanya tersedia bagi petugas berwenang.'); return; }
    if (name === 'kelola' && !state.permissions.management) { toast('Pengelolaan hanya tersedia bagi admin berwenang.'); return; }
    document.querySelectorAll('.view').forEach((view) => view.classList.toggle('active', view.id === `view-${name}`));
    document.querySelectorAll('.nav-item').forEach((button) => button.classList.toggle('active', button.dataset.view === name));
    document.getElementById('crumbCurrent').textContent = labels[name];
    document.getElementById('sidebar').classList.remove('open');
    window.scrollTo({ top: 0, behavior: 'smooth' });
    if (name === 'kelola') loadManagement();
  };
  const openModal = (content) => {
    document.getElementById('modalContent').innerHTML = content;
    document.getElementById('modalBackdrop').classList.add('open');
  };
  const closeModal = () => document.getElementById('modalBackdrop').classList.remove('open');
  const setText = (id, value) => { const node = document.getElementById(id); if (node) node.textContent = value; };
  const clearDemoValues = () => {
    setText('heroPercent', '0'); setText('heroMissionStat', '0'); setText('missionCount', '0');
    setText('learningPercent', '0');
    const summary = document.querySelector('.learning-summary strong i'); if (summary) summary.textContent = '  0 modul';
    const learningProgress = document.getElementById('learningTrack'); if (learningProgress) learningProgress.style.width = '0%';
    const heroProgress = document.getElementById('heroProgress'); if (heroProgress) heroProgress.style.width = '0%';
    const missionFeature = document.querySelector('.mission-feature'); if (missionFeature) missionFeature.innerHTML = '<div class="mission-info"><h4>Memuat misi </h4><p>Mengambil misi aktif dari database.</p></div>';
    const missionGrid = document.querySelector('.hero-mission-grid'); if (missionGrid) missionGrid.innerHTML = '<div class="panel" style="padding:18px;font-size:10px;color:#87948d">Memuat misi </div>';
    document.querySelectorAll('.insight-stat strong').forEach((el) => { el.textContent = ' ”'; });
    document.querySelectorAll('.stat-change').forEach((el) => { el.textContent = 'Memuat data institusi'; });
    document.querySelectorAll('.competency-row').forEach((row) => { row.classList.remove('is-done'); const status = row.querySelector('.competency-state'); if (status) { status.textContent = 'Belum dievaluasi'; status.className = 'state-upcoming'; } });
  };

  const featureIcon = (name) => {
    const paths = {
      book: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22.5z"/><path d="M4 5.5v17M8 7h8M8 11h8"/>',
      home: '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
      menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
      school: '<path d="m3 9 9-5 9 5-9 5zM5 11v6c4 3 10 3 14 0v-6M21 9v7"/>',
      people: '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1zM17 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 5v1"/>',
      user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
      heart: '<path d="M20.8 8.6c0 5.2-8.8 10.4-8.8 10.4S3.2 13.8 3.2 8.6A4.4 4.4 0 0 1 12 6.8a4.4 4.4 0 0 1 8.8 1.8Z"/><path d="M8 11h2l1.4-2.4L14 14l1.2-2H17"/>',
      shield: '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
      award: '<circle cx="12" cy="8" r="6"/><path d="m8.5 13-1 8 4.5-2.5 4.5 2.5-1-8M9.5 8l1.7 1.7L14.5 6.5"/>',
      chart: '<path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 6-7"/><path d="M16 6h4v4"/>',
      report: '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="M12 8v5M12 17h.01"/>',
      clipboard: '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M8 9h8M8 13h8M8 17h5"/>',
      family: '<circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2.5 20a5.5 5.5 0 0 1 11 0M14 15a5 5 0 0 1 7.5 4.5"/>',
      calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h2M14 14h2M8 17h2"/>',
      clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
      lock: '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
      message: '<path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l-2 2v-9.5A7.5 7.5 0 0 1 10.5 4h2A7.5 7.5 0 0 1 20 11.5Z"/><path d="M8 11h8M8 14h5"/>',
      headset: '<path d="M4 13v-2a8 8 0 0 1 16 0v2M4 13H3v4a2 2 0 0 0 2 2h2v-6H4Zm16 0h1v4a2 2 0 0 1-2 2h-2v-6h3ZM15 20a4 4 0 0 1-3 1h-2"/>',
      alert: '<path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2h16a1.4 1.4 0 0 0 1.2-2L12 3Z"/><path d="M12 9v5M12 17h.01"/>',
      eye: '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
      check: '<path d="m5 12 4 4L19 6"/>',
      target: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
      info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
      edit: '<path d="m15 5 4 4M4 20l4-.8L19.2 8a2.8 2.8 0 0 0-4-4L4 15.2 4 20Z"/>',
      logout: '<path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
      refresh: '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9A7 7 0 0 1 18 6l2 2M4 16l2 2a7 7 0 0 0 12.4-3"/>',
      search: '<circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>',
      send: '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
      settings: '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z"/>',
    };
    return `<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${paths[name] || paths.shield}</svg>`;
  };

  const renderStaticIcons = () => document.querySelectorAll('[data-feature-icon]').forEach((node) => { node.innerHTML = featureIcon(node.dataset.featureIcon || 'info'); });

  const drawActivityPlot = (card, selectedKey = card.dataset.defaultSeries || 'total') => {
    const rows = JSON.parse(card.dataset.chartRows || '[]');
    const allSeries = [
      { key: 'total', label: 'Total aktivitas', className: 'total' },
      { key: 'learning', label: 'Belajar selesai', className: 'learning' },
      { key: 'missions', label: 'Misi diajukan', className: 'missions' },
      { key: 'reports', label: 'Laporan masuk', className: 'reports' },
    ];
    const series = allSeries.filter((item) => item.key === 'total' || rows.some((row) => row[item.key] !== null && row[item.key] !== undefined));
    const active = series.find((item) => item.key === selectedKey) || series[0];
    const valueFor = (row, key) => {
      const value = key === 'total'
        ? Number(row.learning || 0) + Number(row.missions || 0) + Number(row.reports || 0)
        : Number(row[key] || 0);
      return Number.isFinite(value) ? Math.max(0, value) : 0;
    };
    const values = rows.map((row) => valueFor(row, active.key));
    const dataMax = Math.max(0, ...values);
    const rawStep = dataMax > 4 ? dataMax / 4 : 1;
    const magnitude = 10 ** Math.floor(Math.log10(rawStep));
    const normalized = rawStep / magnitude;
    const step = dataMax <= 4 ? 1 : (normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 5 ? 5 : 10) * magnitude;
    const max = step * 4;
    const left = 58, top = 24, width = 670, height = 184;
    const x = (index) => left + (rows.length < 2 ? width / 2 : index * width / (rows.length - 1));
    const y = (value) => top + height - (value / max) * height;
    const dateLabel = (value) => {
      const parsed = new Date(`${value}T12:00:00`);
      return Number.isNaN(parsed.getTime()) ? String(value || '') : new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(parsed);
    };
    const grid = Array.from({ length: 5 }, (_, index) => {
      const amount = max - index * step;
      const yPos = y(amount);
      return `<line x1="${left}" y1="${yPos}" x2="${left + width}" y2="${yPos}" class="chart-grid-line"/><text x="${left - 13}" y="${yPos + 4}" text-anchor="end" class="chart-axis-label">${amount}</text>`;
    }).join('');
    const path = rows.map((row, index) => `${index ? 'L' : 'M'} ${x(index)} ${y(values[index])}`).join(' ');
    const dots = rows.map((row, index) => {
      const amount = values[index];
      const label = amount > 0 ? `<text x="${x(index)}" y="${y(amount) - 12}" text-anchor="middle" class="chart-value-label">${amount}</text>` : '';
      return `<circle cx="${x(index)}" cy="${y(amount)}" r="4.5" class="chart-dot chart-dot-${active.className}"><title>${escapeHTML(dateLabel(row.date))} · ${active.label}: ${amount}</title></circle>${label}`;
    }).join('');
    const dates = rows.map((row, index) => `<text x="${x(index)}" y="239" text-anchor="middle" class="chart-axis-label">${escapeHTML(dateLabel(row.date))}</text>`).join('');
    const svg = card.querySelector('.activity-chart');
    svg.setAttribute('class', `activity-chart series-${active.className}`);
    svg.setAttribute('aria-label', `${active.label} per hari selama tujuh hari terakhir`);
    svg.innerHTML = `${grid}${path ? `<path d="${path}" class="chart-series chart-series-${active.className}"/>` : ''}${dots}${dates}${dataMax === 0 ? '<text x="393" y="112" text-anchor="middle" class="chart-empty-label">Belum ada aktivitas jenis ini pada tujuh hari ini</text>' : ''}`;
    card.querySelectorAll('[data-activity-series]').forEach((button) => {
      const isActive = button.dataset.activitySeries === active.key;
      button.classList.toggle('is-active', isActive);
      button.setAttribute('aria-pressed', String(isActive));
    });
    const metric = card.querySelector('[data-chart-current]');
    if (metric) metric.textContent = `${values.reduce((sum, amount) => sum + amount, 0).toLocaleString('id-ID')} ${active.label.toLocaleLowerCase('id-ID')} selama 7 hari`;
  };

  const activityChart = (data, title = 'Aktivitas ekosistem') => {
    const rows = [...(data || [])].sort((a, b) => String(a.date).localeCompare(String(b.date)));
    const allSeries = [
      { key: 'learning', label: 'Belajar', className: 'learning' },
      { key: 'missions', label: 'Misi diajukan', className: 'missions' },
      { key: 'reports', label: 'Laporan', className: 'reports' },
    ];
    const series = allSeries.filter((item) => rows.some((row) => row[item.key] !== null && row[item.key] !== undefined));
    const totals = series.map(({ key, label, className }) => {
      const total = rows.reduce((sum, row) => sum + Math.max(0, Number(row[key] || 0) || 0), 0);
      return `<span class="activity-total ${className}"><i></i><span>${label}</span><strong>${total.toLocaleString('id-ID')}</strong></span>`;
    }).join('');
    const options = [...(series.length > 1 ? [{ key: 'total', label: 'Total aktivitas' }] : []), ...series.map(({ key, label }) => ({ key, label }))];
    const card = `<div class="activity-chart-card" data-default-series="${options[0]?.key || 'total'}" data-chart-rows="${escapeHTML(JSON.stringify(rows))}"><div class="activity-chart-head"><div><span class="workspace-kicker">7 HARI TERAKHIR</span><h2>${escapeHTML(title)}</h2></div><span class="chart-live"><i></i> DATA DATABASE</span></div><div class="activity-chart-controls" role="group" aria-label="Pilih aktivitas untuk grafik">${options.map(({ key, label }, index) => `<button type="button" data-activity-series="${key}" class="${index === 0 ? 'is-active' : ''}" aria-pressed="${index === 0}">${label}</button>`).join('')}</div><div class="activity-chart-current" data-chart-current></div><div class="activity-chart-scroll"><svg class="activity-chart" viewBox="0 0 750 260" role="img"></svg></div><div class="activity-chart-totals">${totals}</div></div>`;
    return card;
  };

  const renderStudentFeatureHeaders = () => {
    const studentView = state.user?.type === 'STUDENT';
    if (!studentView) {
      document.querySelectorAll('.student-feature-intro').forEach((node) => node.remove());
      ['belajar', 'duta', 'lapor', 'care', 'hero'].forEach((view) => {
        const host = document.getElementById(`view-${view}`);
        host?.classList.remove(`student-feature-${view}`);
        host?.querySelector('.page-title, .care-header')?.removeAttribute('hidden');
      });
      return;
    }
    const completed = state.modules.filter((module) => module.enrollment_status === 'COMPLETED').length;
    const competencyCount = (state.competencies || []).filter((item) => Number(item.score) >= 75).length;
    const headers = {
      belajar: ['JALUR BELAJAR   LANGKAH DEMI LANGKAH', 'Temukan hal baru,<br><em>tumbuh lebih kuat.</em>', 'Materi dipilih sesuai jenjangmu. Buka modul berikutnya dan lanjutkan dari progres terakhir.', 'book', `${completed}/${state.modules.length} modul tuntas`],
      duta: ['PERJALANAN DUTAMU   KOMPETENSI', 'Belajar peduli,<br><em>dengan cara aman.</em>', 'Kenali lima kemampuan untuk mendukung teman dan membangun lingkungan yang lebih ramah.', 'award', `${competencyCount}/5 kemampuan`],
      lapor: ['SAHABAT REPORT   RUANG TERLINDUNGI', 'Kamu boleh meminta<br><em>bantuan dengan aman.</em>', 'Ceritakan seperlunya. Petugas berwenang di institusimu akan meninjau laporan secara rahasia.', 'report', 'Privasi dijaga'],
      care: ['SAHABAT AI CARE   RUANG BICARA', 'Mulai dari yang<br><em>ingin kamu ceritakan.</em>', 'Tanya hal kecil, kenali perasaan, atau cari langkah berikutnya. Kamu tetap bisa menghubungi orang dewasa tepercaya.', 'heart', 'Ruang suportif'],
      hero: ['SAHABAT HERO   AKSI KEBAIKAN', 'Satu aksi kecil,<br><em>kebaikan terasa.</em>', 'Pilih misi sukarela yang nyaman untukmu. Tidak perlu menyelidiki atau membagikan cerita pribadi.', 'heart', `${state.missions.length} misi tersedia`],
    };
    Object.entries(headers).forEach(([view, [eyebrow, title, copy, icon, badge]]) => {
      const host = document.getElementById(`view-${view}`);
      if (!host) return;
      host.classList.add(`student-feature-${view}`);
      let intro = host.querySelector('.student-feature-intro');
      if (!intro) { intro = document.createElement('header'); intro.className = 'student-feature-intro'; host.prepend(intro); }
      intro.innerHTML = `<div class="student-feature-copy"><span class="role-eyebrow">${eyebrow}</span><h1>${title}</h1><p>${copy}</p></div><div class="student-feature-mark">${featureIcon(icon)}<span>${escapeHTML(badge)}</span></div>`;
      host.querySelector('.page-title, .care-header')?.setAttribute('hidden', '');
    });
  };

  const workspaceStat = (icon, number, label, tone) => `<article class="workspace-stat ${tone}"><span>${featureIcon(icon)}</span><div><small>${label}</small><strong>${Number(number || 0).toLocaleString('id-ID')}</strong></div></article>`;
  const roleOverview = () => {
    const type = state.user.type;
    const config = roleConfig[type] || roleConfig.STUDENT;
    const metrics = state.roleMetrics || {};
    const cases = state.caseStats || {};
    document.body.dataset.role = config.skin;
    let root = document.getElementById('roleOverview');
    if (!root) { root = document.createElement('section'); root.id = 'roleOverview'; root.className = 'role-overview'; document.getElementById('view-beranda').prepend(root); }
    [...document.getElementById('view-beranda').children].forEach((child) => { if (child.id !== 'roleOverview') child.hidden = true; });
    root.hidden = false;

    const greeting = (tag, heading, copy, action = '') => `<div class="role-masthead ${config.skin}"><div><span class="role-eyebrow">${tag}</span><h1>${heading}</h1><p>${copy}</p>${action}</div>${config.skin === 'student' ? '<img class="student-masthead-illustration" src="images/Cheerful%20Student%20Friendship%20Portrait.png" alt="Empat siswa tersenyum bersama di lingkungan sekolah yang aman" loading="eager" fetchpriority="high">' : `<div class="role-masthead-art">${featureIcon(({student:'heart',teacher:'people',parent:'family',counselor:'heart',officer:'shield',admin:'chart',platform:'chart'})[config.skin])}<span></span><i></i></div>`}</div>`;
    const action = (view, icon, title, copy, tone = '') => {
      const iconsByView = { beranda: 'home', belajar: 'book', duta: 'award', lapor: 'report', care: 'message', hero: 'heart', insight: 'chart', kasus: 'clipboard' };
      return `<button class="role-action ${tone}" data-view-go="${view}"><span class="role-action-icon">${featureIcon(iconsByView[view] || icon)}</span><span><strong>${title}</strong><small>${copy}</small></span><b aria-hidden="true">&rsaquo;</b></button>`;
    };
    const mainStats = (entries) => `<div class="workspace-stat-grid">${entries.join('')}</div>`;
    const student = () => {
      const next = state.modules.find((module) => module.enrollment_status !== 'COMPLETED');
      const mission = state.missions.find((item) => !item.submission_id);
      const completed = state.modules.filter((item) => item.enrollment_status === 'COMPLETED').length;
      const progress = state.modules.length ? Math.round(completed * 100 / state.modules.length) : 0;
      return `<div class="student-dashboard">${greeting('RUANG TUMBUH - HARI INI', `Hai, ${escapeHTML(state.user.name.split(/\s+/)[0])}.<br><em>Senang kamu di sini.</em>`, 'Langkah kecilmu bisa membuat seseorang merasa lebih diterima. Pilih satu hal yang ingin kamu lakukan hari ini.', `<button class="role-hero-button" data-view-go="belajar">Mulai belajar <span aria-hidden="true">&rarr;</span></button>`)}<div class="student-dashboard-grid"><section class="student-next-card"><div class="student-card-top"><span class="role-eyebrow">LANJUTKAN PERJALANAN</span><span class="student-progress-badge">${progress}%</span></div><div class="student-book-art">${featureIcon('book')}</div><h2>${escapeHTML(next?.module_title || 'Semua modul sudah selesai!')}</h2><p>${escapeHTML(next?.module_description || 'Kamu bisa mengulang materi atau mencoba misi kebaikan baru.')}</p><div class="student-progress-track"><i style="width:${progress}%"></i></div><button class="student-text-action" data-view-go="belajar">${next ? 'Lanjutkan modul' : 'Jelajahi materi'} <span aria-hidden="true">&rarr;</span></button></section><section class="student-kindness-card"><span class="student-orbit-icon">${featureIcon('heart')}</span><span class="role-eyebrow">AKSI KECIL, ARTI BESAR</span><h2>${escapeHTML(mission?.mission_title || 'Bagikan kebaikanmu')}</h2><p>${escapeHTML(mission?.mission_description || 'Pilih satu tindakan sederhana yang membuat ruang belajar lebih ramah.')}</p><button class="student-kindness-button" data-view-go="hero">Lihat misi <span> —</span></button></section></div><div class="student-quick-head"><div><span class="role-eyebrow">PILIH RUANGMU</span><h2>Hal yang bisa kamu lakukan</h2></div><span class="student-grade">${escapeHTML(state.user.education_level || 'Sahabat')}</span></div><div class="student-quick-grid">${action('duta','award','Belajar jadi duta','Kenali cara membantu teman dengan aman.','violet')}${action('care','heart','Bicara dengan Sahabat Care','Mulai dengan pertanyaan kecilmu.','mint')}${action('lapor','shield','Minta bantuan','Hubungi petugas dengan cara yang aman.','coral')}</div><div class="student-reassurance"><span>${featureIcon('heart')}</span><p><strong>Kamu tak harus menghadapi semuanya sendiri.</strong> Orang dewasa tepercaya dan petugas siap membantu.</p></div></div>`;
    };
    const teacher = () => {
      const trend = metrics.activity_trend || [];
      return `<div class="role-workspace teacher-workspace">${greeting(`RUANG PENDIDIK - ${escapeHTML(state.user.class || 'KELAS YANG KAMU DAMPINGI')}`, `Selamat datang,<br><em>${escapeHTML(state.user.name.split(/\s+/)[0])}.</em>`, 'Pantau partisipasi belajar dan bantu siswa menemukan dukungan yang tepat.')}${mainStats([workspaceStat('people',metrics.learners,'SISWA AKTIF','blue'),workspaceStat('book',metrics.completed_lessons,'MATERI TUNTAS','violet'),workspaceStat('calendar',metrics.class_count,'KELAS DAMPINGAN','mint')])}<div class="teacher-dashboard-grid"><section>${activityChart(trend,'Kegiatan belajar kelas')}</section><aside class="teacher-guide-panel"><span class="guide-panel-icon">${featureIcon('heart')}</span><span class="role-eyebrow">PANDUAN PENDIDIK</span><h2>Ruang aman dimulai dari mendengar.</h2><p>Berikan siswa jalur meminta bantuan, jaga kerahasiaan cerita, dan serahkan penanganan kasus kepada petugas berwenang.</p><button class="role-inline-link" data-view-go="lapor">Bantu siswa menghubungi petugas <b aria-hidden="true">&rsaquo;</b></button></aside></div><section class="teacher-tools"><div class="role-section-heading"><div><span class="role-eyebrow">AKSES CEPAT</span><h2>Untuk kegiatan hari ini</h2></div></div><div class="role-action-grid">${action('belajar','book','Materi pembelajaran','Lihat materi sesuai jenjang siswa.','blue')}${action('lapor','shield','Jalur pelaporan','Dampingi siswa mencari bantuan.','coral')}${action('insight','chart','Pantau iklim belajar','Lihat indikator agregat institusi.','violet')}</div></section></div>`;
    };
    const parent = () => {
      const children = metrics.children || [];
      const childrenMarkup = children.length ? children.map((child) => `<article class="family-progress-card"><div class="family-progress-head"><span class="family-avatar">${escapeHTML(initials(child.full_name))}</span><span><strong>${escapeHTML(child.full_name)}</strong><small>${escapeHTML(child.class_name || 'Peserta SAHABAT AI')}</small></span><b>${Number(child.progress_percent || 0)}%</b></div><div class="family-track"><i style="width:${Math.max(0, Math.min(100, Number(child.progress_percent || 0)))}%"></i></div><p>${Number(child.completed_lessons || 0)} dari ${Number(child.total_lessons || 0)} materi selesai</p></article>`).join('') : '<div class="family-empty">Akun anak belum terhubung. Hubungi sekolah untuk menautkan akun wali secara aman.</div>';
      return `<div class="role-workspace parent-workspace">${greeting('RUANG KELUARGA - DUKUNGAN YANG HANGAT', `Tumbuh bersama,<br><em>${escapeHTML(state.user.name.split(/\s+/)[0])}.</em>`, 'Kehadiranmu dapat membantu anak merasa didengar dan aman.') }<div class="family-layout"><section class="family-children-panel"><div class="role-section-heading"><div><span class="role-eyebrow">PERKEMBANGAN BELAJAR</span><h2>Perjalanan anak</h2></div><span class="family-privacy-pill">${featureIcon('shield')} Privat keluarga</span></div><div class="family-progress-list">${childrenMarkup}</div></section><aside class="family-support-panel"><span class="family-support-art">${featureIcon('heart')}</span><span class="role-eyebrow">DUKUNGAN UNTUKMU</span><h2>Mulai dari percakapan yang tenang.</h2><p>Tanyakan apa yang membuatnya merasa nyaman, dengarkan tanpa menyalahkan, dan hubungi sekolah bila membutuhkan dukungan.</p></aside></div><section class="family-help-strip"><div>${featureIcon('shield')}<span><strong>Perlu bicara dengan pihak sekolah?</strong><small>Gunakan jalur yang aman dan jaga privasi anak.</small></span></div><button class="role-hero-button" data-view-go="lapor">Hubungi petugas <span aria-hidden="true">&rarr;</span></button></section></div>`;
    };
    const counselor = () => {
      const urgent = Number(cases.safety_concerns || 0);
      const preview = state.reports.slice(0, 4).map((item) => `<button class="triage-row" data-case-id="${Number(item.report_id)}"><span class="triage-indicator ${Number(item.safety_concern) ? 'urgent' : ''}"></span><span><strong>${escapeHTML(item.category_name)}</strong><small>${escapeHTML(item.report_number)} - ${escapeHTML(statusLabels[item.report_status] || item.report_status)}</small></span><b aria-hidden="true">&rsaquo;</b></button>`).join('') || '<div class="triage-empty">Belum ada laporan aktif pada antrean institusi.</div>';
      return `<div class="role-workspace counselor-workspace">${greeting('RUANG KONSELING - DUKUNGAN MANUSIA', `Halo, ${escapeHTML(state.user.name.split(/\s+/)[0])}.<br><em>Mulai dari kebutuhan hari ini.</em>`, 'Tinjau laporan dengan empati, prioritaskan keselamatan, dan catat tindak lanjut sesuai prosedur.')}${urgent ? `<div class="urgent-attention">${featureIcon('report')}<span><strong>${urgent} laporan menandai kebutuhan keselamatan segera.</strong><small>Tinjau mengikuti prosedur perlindungan institusi.</small></span><button data-view-go="kasus">Tinjau antrean &rarr;</button></div>` : ''}${mainStats([workspaceStat('clipboard',cases.pending,'PERLU DITINJAU','coral'),workspaceStat('heart',cases.in_progress,'PENDAMPINGAN AKTIF','mint'),workspaceStat('shield',cases.safety_concerns,'PERHATIAN KESELAMATAN','sun')])}<div class="counselor-work-grid"><section class="triage-panel"><div class="role-section-heading"><div><span class="role-eyebrow">PRIORITAS ANTREAN</span><h2>Laporan terbaru</h2></div><button class="role-inline-link" data-view-go="kasus">Buka semua <b aria-hidden="true">&rsaquo;</b></button></div><div class="triage-list">${preview}</div></section><aside class="care-playbook"><span>${featureIcon('heart')}</span><span class="role-eyebrow">PANDUAN PENDAMPINGAN</span><h2>Amankan, dengarkan, hubungkan.</h2><p>Jaga privasi pelapor. Duta siswa tidak diminta menyelidiki atau menghadapi pihak lain.</p><button class="role-inline-link" data-view-go="kasus">Lihat kasus dampingan <b aria-hidden="true">&rsaquo;</b></button></aside></div></div>`;
    };
    const officer = () => {
      const preview = state.reports.slice(0, 5).map((item, index) => `<button class="officer-case-row" data-case-id="${Number(item.report_id)}"><span class="officer-case-index">${String(index + 1).padStart(2,'0')}</span><span class="officer-case-type"><strong>${escapeHTML(item.category_name)}</strong><small>${escapeHTML(item.report_number)}</small></span><span class="officer-case-status ${Number(item.safety_concern) ? 'urgent' : ''}">${Number(item.safety_concern) ? 'Perhatian' : escapeHTML(statusLabels[item.report_status] || item.report_status)}</span><b aria-hidden="true">&rsaquo;</b></button>`).join('') || '<div class="triage-empty">Belum ada kasus aktif untuk antreanmu.</div>';
      return `<div class="role-workspace officer-workspace">${greeting('MEJA PENANGANAN - AKSES TERBATAS', `Selamat bertugas,<br><em>${escapeHTML(state.user.name.split(/\s+/)[0])}.</em>`, 'Gunakan antrean ini untuk meninjau, menugaskan, dan mendokumentasikan tindak lanjut.')}${mainStats([workspaceStat('report',cases.pending,'KASUS MENUNGGU','coral'),workspaceStat('clipboard',cases.in_progress,'DALAM TINDAK LANJUT','blue'),workspaceStat('shield',cases.safety_concerns,'FLAG KESELAMATAN','sun')])}<section class="officer-queue-panel"><div class="officer-queue-heading"><div><span class="role-eyebrow">ANTREAN AKTIF - ${escapeHTML(state.user.institution || '')}</span><h2>Kasus untuk ditangani</h2><p>Daftar tanpa kronologi. Buka laporan hanya saat siap meninjaunya.</p></div><button class="role-hero-button" data-view-go="kasus">Buka meja kasus <span aria-hidden="true">&rarr;</span></button></div><div class="officer-case-list">${preview}</div></section><div class="officer-privacy-note">${featureIcon('shield')}<span><strong>Jaga data tetap pada tim penanganan.</strong> Jangan menyalin isi laporan ke kanal umum atau meminta siswa melakukan investigasi.</span></div></div>`;
    };
    const admin = (platform = false) => {
      const trend = metrics.activity_trend || [];
      const entries = platform
        ? [workspaceStat('family',metrics.institutions,'INSTITUSI TERDAFTAR','violet'),workspaceStat('people',metrics.active_users,'PENGGUNA AKTIF','blue'),workspaceStat('calendar',metrics.pending_institutions,'MENUNGGU AKTIVASI','sun')]
        : [workspaceStat('people',metrics.active_users,'AKUN AKTIF','blue'),workspaceStat('calendar',metrics.pending_users,'AKUN PERLU DITINJAU','sun'),workspaceStat('calendar',metrics.active_campaigns,'KAMPANYE BERJALAN','mint'),workspaceStat('report',metrics.open_reports,'LAPORAN TERBUKA','coral')];
      const side = platform
        ? `<aside class="admin-health-panel platform-health"><span class="health-orbit">${featureIcon('chart')}</span><span class="role-eyebrow">KONDISI JARINGAN</span><h2>Jaga ekosistem tetap sehat.</h2><p>${Number(metrics.pending_institutions || 0) ? `${Number(metrics.pending_institutions)} institusi menunggu aktivasi.` : 'Tidak ada institusi yang menunggu aktivasi.'}</p><button class="role-inline-link" data-view-go="insight">Buka ringkasan platform <b aria-hidden="true">&rsaquo;</b></button></aside>`
        : `<aside class="admin-health-panel"><span class="health-orbit">${featureIcon('chart')}</span><span class="role-eyebrow">STATUS PROGRAM</span><h2>Belajar, bergerak, mengevaluasi.</h2><p>Gunakan aktivitas mingguan untuk melihat partisipasi dan menentukan dukungan edukasi berikutnya.</p><div class="health-mini-row"><span>Materi aktif</span><strong>${state.modules.length}</strong></div><div class="health-mini-row"><span>Misi berjalan</span><strong>${state.missions.length}</strong></div><button class="role-inline-link" data-view-go="belajar">Kelola jalur edukasi <b aria-hidden="true">&rsaquo;</b></button></aside>`;
      return `<div class="role-workspace ${platform ? 'platform-workspace' : 'admin-workspace'}">${greeting(platform ? 'KONSOL JARINGAN - SAHABAT AI' : 'PUSAT KENDALI - INSTITUSI', `${platform ? 'Ekosistem yang' : 'Lingkungan yang'}<br><em>terus bertumbuh.</em>`, platform ? 'Pantau perkembangan dan aktivitas agregat seluruh institusi.' : `Pantau kesehatan program di ${escapeHTML(state.user.institution || 'institusimu')}.`)}${mainStats(entries)}<div class="admin-dashboard-grid"><section>${activityChart(trend,platform ? 'Aktivitas lintas institusi' : 'Aktivitas program institusi')}</section>${side}</div><section class="admin-workbench"><div class="role-section-heading"><div><span class="role-eyebrow">PENGELOLAAN</span><h2>${platform ? 'Operasi platform' : 'Program institusi'}</h2></div><span class="admin-date-label">7 hari aktivitas</span></div><div class="role-action-grid">${platform ? `${action('insight','chart','Tren jaringan','Pantau aktivitas agregat lintas institusi.','violet')}${action('insight','settings','Kesehatan sistem','Tinjau indikator layanan platform.','blue')}` : `${action('insight','chart','Insight institusi','Evaluasi literasi, aktivitas, dan tindak lanjut.','violet')}${action('belajar','book','Program belajar','Pastikan materi sesuai jenjang pendidikan.','blue')}${action('hero','heart','Gerakan duta','Pantau misi dan aktivitas kebaikan.','mint')}`}</div></section></div>`;
    };
    const templates = { STUDENT: student, TEACHER: teacher, PARENT: parent, COUNSELOR: counselor, CASE_OFFICER: officer, INSTITUTION_ADMIN: () => admin(false), PLATFORM_ADMIN: () => admin(true), LECTURER: teacher };
    root.innerHTML = (templates[type] || student)();
    if (type === 'COUNSELOR') {
      const escalationPanel = document.createElement('section');
      escalationPanel.className = 'panel ai-escalation-panel';
      escalationPanel.innerHTML = '<div class="role-section-heading"><div><span class="role-eyebrow">ESKALASI KE MANUSIA</span><h2>Permintaan dukungan yang perlu ditinjau</h2><p>Daftar ini hanya menampilkan alasan dan topik, bukan isi percakapan AI.</p></div></div><div id="aiEscalationsList"><p class="case-audit-note">Memuat eskalasi...</p></div>';
      root.querySelector('.counselor-workspace')?.append(escalationPanel);
      loadAiEscalations();
    }
    if (type === 'TEACHER' || type === 'LECTURER') {
      const rows = (metrics.class_students || []).map((person) => `<tr><td><strong>${escapeHTML(person.full_name)}</strong></td><td>${escapeHTML(person.class_name)}</td><td>${Number(person.completed_modules || 0)}</td><td>${person.average_quiz_score === null ? 'Belum ada' : `${Number(person.average_quiz_score).toLocaleString('id-ID')}%`}</td><td>${escapeHTML(person.ambassador_status || 'Belum bergabung')}</td></tr>`).join('');
      const roster = document.createElement('section');
      roster.className = 'panel management-table-panel teacher-roster-panel';
      roster.innerHTML = `<div class="role-section-heading"><div><span class="role-eyebrow">KELAS TANGGUNG JAWAB</span><h2>Pantau perjalanan belajar</h2></div><span>${(metrics.class_students || []).length} siswa</span></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Nama siswa</th><th>Kelas</th><th>Modul tuntas</th><th>Rata-rata kuis</th><th>Status duta</th></tr></thead><tbody>${rows || '<tr><td colspan="5">Belum ada siswa aktif di kelas tanggung jawabmu.</td></tr>'}</tbody></table></div><p class="case-audit-note">Tampilan hanya memuat siswa aktif pada kelas yang ditugaskan kepadamu. Percakapan pribadi dan catatan konseling tidak tersedia.</p>`;
      root.querySelector('.teacher-workspace')?.append(roster);
    }
    root.querySelectorAll('.activity-chart-card').forEach((card) => drawActivityPlot(card));
    if (['TEACHER', 'LECTURER', 'INSTITUTION_ADMIN'].includes(type)) {
      const workspace = root.querySelector('.role-workspace');
      if (workspace) workspace.insertAdjacentHTML('beforeend', `<section class="mission-review-dashboard"><div><span class="role-eyebrow">PENDAMPINGAN AKSI POSITIF</span><h2>Verifikasi misi siswa</h2><p>${Number(metrics.pending_missions || 0)} refleksi menunggu tinjauan. Periksa bahwa aksinya aman dan tidak membuka identitas orang lain.</p></div><button class="role-hero-button" data-action="review-missions">Tinjau refleksi <span aria-hidden="true">&rarr;</span></button></section>`);
    }
  };

  const renderNavigation = () => {
    const config = roleConfig[state.user.type] || roleConfig.STUDENT;
    const labelsByView = { beranda: ['home', 'Ringkasan'], belajar: ['book', 'SAHABAT Learn'], duta: ['award', 'SAHABAT Ambassador'], lapor: ['report', 'SAHABAT Report'], care: ['message', 'SAHABAT AI Care'], hero: ['heart', 'SAHABAT Hero'], insight: ['chart', 'SAHABAT Insight'], kasus: ['clipboard', 'Penanganan Kasus'], kelola: ['settings', 'Pengelolaan'] };
    document.querySelectorAll('.nav-item').forEach((item) => {
      const name = item.dataset.view;
      const allowed = config.nav.includes(name) && (name !== 'kasus' || state.permissions.case_management) && (name !== 'insight' || state.permissions.insight) && (name !== 'lapor' || state.permissions.report) && (name !== 'kelola' || state.permissions.management);
      item.hidden = !allowed;
      if (allowed) {
        const [icon, label] = labelsByView[name];
        item.innerHTML = `<span class="nav-icon">${featureIcon(icon)}</span><span class="nav-item-label">${label}</span>${name === 'kasus' && state.caseStats?.pending ? `<span class="nav-count">${state.caseStats.pending}</span>` : ''}`;
      }
    });
    const label = document.querySelector('.nav-label'); if (label) label.textContent = config.skin === 'student' ? 'RUANG BELAJAR' : 'MENU KERJA';
    const institutionCaption = document.querySelector('.institution-switch small');
    if (institutionCaption) institutionCaption.textContent = state.user.type === 'PLATFORM_ADMIN' ? 'EKOSISTEM' : 'RUANG INSTITUSI';
    setText('crumbSection', state.user.type === 'STUDENT' ? 'Ruang Belajar' : roleLabel(state.user.type));
    const help = document.querySelector('.help-card');
    if (help) help.hidden = !['STUDENT', 'PARENT', 'TEACHER'].includes(state.user.type);
    const badge = document.querySelector('.learn-card .module-bottom span:nth-child(2)');
    if (badge && state.modules.length) badge.textContent = `${state.modules.filter((item) => item.enrollment_status === 'COMPLETED').length}/${state.modules.length} modul`;
  };

  const renderNotifications = () => {
    const bell = document.querySelector('.notification');
    if (!bell) return;
    bell.setAttribute('aria-label', state.unreadNotifications ? `${state.unreadNotifications} notifikasi belum dibaca` : 'Notifikasi');
    let dot = bell.querySelector('i');
    if (state.unreadNotifications > 0 && !dot) { dot = document.createElement('i'); bell.append(dot); }
    if (state.unreadNotifications === 0 && dot) dot.remove();
    let panel = document.getElementById('notificationPanel');
    if (!panel) {
      panel = document.createElement('section'); panel.id = 'notificationPanel'; panel.className = 'notification-panel'; panel.hidden = true;
      document.querySelector('.top-actions').append(panel);
    }
    panel.innerHTML = `<div class="notification-panel-head"><div><span class="workspace-kicker">PEMBARUAN</span><strong>Notifikasi</strong></div>${state.unreadNotifications ? '<button data-notification-read>Tandai dibaca</button>' : ''}</div>${state.notifications.length ? state.notifications.map((notification) => `<article class="notification-item ${Number(notification.is_read) ? '' : 'unread'}"><span class="notification-type">${featureIcon(notification.notification_type === 'REPORT' ? 'report' : notification.notification_type === 'LEARNING' ? 'book' : notification.notification_type === 'AMBASSADOR' ? 'award' : 'info')}</span><div><strong>${escapeHTML(notification.notification_title)}</strong><p>${escapeHTML(notification.notification_message)}</p><small>${escapeHTML(notification.created_at)}</small></div></article>`).join('') : '<div class="notification-empty">Belum ada pembaruan. Jika ada aktivitas, notifikasi akan muncul di sini.</div>'}`;
  };

  const openProfileEditor = () => {
    const photoPreview = state.user.avatar_url
      ? `<img class="profile-edit-current" id="profilePreview" src="${escapeHTML(state.user.avatar_url)}" alt="Foto profil saat ini">`
      : `<span class="profile-edit-current profile-edit-initials" id="profilePreview">${escapeHTML(initials(state.user.name))}</span>`;
    openModal(`<div class="profile-edit-modal"><span class="role-eyebrow">PENGATURAN AKUN</span><h2>Profilmu, dengan caramu.</h2><p>Ubah nama tampilan dan foto profil. Foto hanya dapat dilihat saat kamu masuk ke akunmu.</p><form id="profileForm" enctype="multipart/form-data"><div class="profile-edit-photo">${photoPreview}<label class="profile-photo-picker" for="profilePhotoInput">${featureIcon('people')}<span>Pilih foto</span><input id="profilePhotoInput" name="photo" type="file" accept="image/png,image/jpeg,image/webp"></label></div><label class="profile-edit-label" for="profileNameInput">Nama tampilan<input id="profileNameInput" name="full_name" value="${escapeHTML(state.user.name)}" minlength="2" maxlength="120" required></label><p class="profile-file-hint">JPG, PNG, atau WebP - Maksimum 2 MB</p><div class="profile-edit-actions">${state.user.avatar_url ? '<button type="button" class="profile-remove-photo" id="removeProfilePhoto">Hapus foto</button>' : '<span></span>'}<button type="submit" class="button button-primary">Simpan profil <span aria-hidden="true">&rarr;</span></button></div></form></div>`);
    document.getElementById('profilePhotoInput').addEventListener('change', (event) => {
      const file = event.target.files?.[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) { toast('Ukuran foto maksimum 2 MB.'); event.target.value = ''; return; }
      const preview = document.getElementById('profilePreview');
      if (preview) { const image = document.createElement('img'); image.className = 'profile-edit-current'; image.id = 'profilePreview'; image.alt = 'Pratinjau foto profil'; image.src = URL.createObjectURL(file); preview.replaceWith(image); }
    });
    document.getElementById('removeProfilePhoto')?.addEventListener('click', () => {
      const fileInput = document.getElementById('profilePhotoInput');
      const form = document.getElementById('profileForm');
      form.dataset.removePhoto = '1';
      if (fileInput) fileInput.value = '';
      const preview = document.getElementById('profilePreview');
      if (preview) { const initialsEl = document.createElement('span'); initialsEl.className = 'profile-edit-current profile-edit-initials'; initialsEl.id = 'profilePreview'; initialsEl.textContent = initials(state.user.name); preview.replaceWith(initialsEl); }
      document.getElementById('removeProfilePhoto')?.remove();
    });
    document.getElementById('profileForm').addEventListener('submit', async (event) => {
      event.preventDefault();
      const form = event.currentTarget;
      const data = new FormData(form);
      if (form.dataset.removePhoto === '1' && !data.get('photo')?.size) data.set('remove_photo', '1');
      try {
        await api('profile', data, 'POST');
        closeModal();
        hydrate(await api('bootstrap'));
        toast('Profil berhasil diperbarui.');
      } catch (error) { toast(error.message); }
    });
  };

  const renderProfile = () => {
    const user = state.user;
    setText('welcomeName', user.name.split(/\s+/)[0]);
    const subtitle = [state.ambassador?.level_name || roleLabel(user.type), user.class, user.education_level].filter(Boolean).join(' - ');
    setText('topName', user.name.split(/\s+/)[0]);
    setText('dropdownName', user.name);
    setText('dropdownRole', `${roleLabel(user.type)}   ${user.institution || 'SAHABAT AI'}`);
    setText('topInitials', initials(user.name));
    setText('dropdownInitials', initials(user.name));
    const topAvatar = document.getElementById('topInitials');
    const dropdownInitial = document.getElementById('dropdownInitials');
    const dropdownPhotoFrame = document.getElementById('dropdownPhotoFrame');
    if (user.avatar_url) {
      if (topAvatar && !topAvatar.querySelector('img')) topAvatar.innerHTML = '<img alt="">';
      const topPhoto = topAvatar?.querySelector('img');
      if (topPhoto) { topPhoto.src = user.avatar_url; topPhoto.alt = `Foto ${user.name}`; }
      if (dropdownPhotoFrame) { dropdownPhotoFrame.hidden = false; document.getElementById('dropdownPhoto').src = user.avatar_url; }
      if (dropdownInitial) dropdownInitial.hidden = true;
    } else {
      if (topAvatar?.querySelector('img')) topAvatar.innerHTML = escapeHTML(initials(user.name));
      if (dropdownPhotoFrame) dropdownPhotoFrame.hidden = true;
      if (dropdownInitial) { dropdownInitial.hidden = false; dropdownInitial.textContent = initials(user.name); }
    }
    setText('institutionName', user.institution || 'Institusimu');
    document.querySelectorAll('[data-view="insight"]').forEach((el) => { el.hidden = !state.permissions.insight; });
    document.querySelectorAll('[data-action="report"]').forEach((el) => { el.hidden = !state.permissions.report; });
    const reportNav = document.querySelector('[data-view="lapor"]');
    if (reportNav) reportNav.hidden = !state.permissions.report;
    document.querySelectorAll('[data-view-go="lapor"]').forEach((el) => { el.hidden = !state.permissions.report; });
    if (!state.permissions.insight) document.querySelectorAll('[data-view-go="insight"]').forEach((el) => { el.hidden = true; });
    const seal = document.querySelector('.ambassador-seal');
    const bannerPill = document.querySelector('.ambassador-banner .pill');
    const action = document.querySelector('[data-action="join-ambassador"], [data-action="scenario"]');
    if (!state.ambassador) {
      if (seal) seal.innerHTML = 'SA<small>CALON<br>DUTA</small>';
      if (bannerPill) bannerPill.textContent = 'PROGRAM DUTA   BELUM DIMULAI';
      const competencyPill = document.querySelector('.competency-head .pill');
      if (competencyPill) competencyPill.textContent = 'MULAI DARI SINI';
      document.querySelectorAll('.competency-row').forEach((row) => row.classList.remove('is-done'));
      document.querySelectorAll('.competency-state').forEach((el) => { el.textContent = 'Belum dimulai'; el.classList.remove('competency-state'); el.classList.add('state-upcoming'); });
      if (action) { action.textContent = 'Mulai dengan komitmen'; action.dataset.action = 'join-ambassador'; }
    } else {
      const candidate = state.ambassador.ambassador_status === 'CANDIDATE';
      if (bannerPill) bannerPill.textContent = candidate ? 'CALON DUTA   SEDANG BELAJAR' : `${state.ambassador.level_name.toUpperCase()}   TERKUKUHKAN`;
      if (seal) seal.innerHTML = `${escapeHTML(state.ambassador.level_name)}<small>${Number(state.ambassador.overall_score || 0)}% KOMPETENSI</small>`;
      if (action) { action.textContent = candidate ? 'Lanjutkan Academy' : 'Tinjau progres Academy'; action.dataset.action = 'scenario'; }
    }
    const rows = document.querySelectorAll('.competency-row');
    const competencies = state.competencies || [];
    rows.forEach((row, index) => {
      const competency = competencies[index];
      const achieved = Number(competency?.score || 0) >= 75;
      row.classList.toggle('is-done', achieved);
      const oldState = row.querySelector('.competency-state,.state-upcoming');
      if (oldState) {
        oldState.className = achieved ? 'competency-state' : 'state-upcoming';
        oldState.textContent = achieved ? '  Tercapai' : (index === 3 && state.ambassador ? 'Belum dicapai' : 'SEGERA');
      }
    });
  };

  const renderLessons = () => {
    const host = document.getElementById('lessonList');
    const modules = state.modules;
    const completed = modules.filter((module) => module.enrollment_status === 'COMPLETED').length;
    const percent = modules.length ? Math.round(completed / modules.length * 100) : 0;
    setText('learningPercent', percent);
    const track = document.getElementById('learningTrack');
    if (track) track.style.width = `${percent}%`;
    const achievedCompetencies = (state.competencies || []).filter((item) => Number(item.score) >= 75).length;
    const heroPercent = Math.round(achievedCompetencies / 5 * 100);
    setText('heroPercent', heroPercent);
    const heroTrack = document.getElementById('heroProgress');
    if (heroTrack) heroTrack.style.width = `${heroPercent}%`;
    const summary = document.querySelector('.learning-summary strong i');
    if (summary) summary.textContent = `  ${completed} dari ${modules.length} modul`;
    const homeLearnProgress = document.querySelector('.learn-card .mini-progress i');
    if (homeLearnProgress) homeLearnProgress.style.width = `${percent}%`;
    const homeLearnCount = document.querySelector('.learn-card .module-bottom span:nth-child(2)');
    if (homeLearnCount) homeLearnCount.textContent = `${completed}/${modules.length} modul`;
    const homeAmbassador = document.querySelector('.ambassador-card .module-bottom span:nth-child(2)');
    if (homeAmbassador) homeAmbassador.textContent = state.ambassador?.level_name || 'Belum bergabung';
    const competencyPill = document.querySelector('.competency-head .pill');
    if (competencyPill && state.ambassador) competencyPill.textContent = `${achievedCompetencies} KOMPETENSI TERCAPAI`;
    const progressNote = document.querySelector('.hero-progress small');
    if (progressNote) progressNote.textContent = `${achievedCompetencies} dari 5 kompetensi tercapai`;
    if (!modules.length) {
      host.innerHTML = '<div class="panel" style="padding:18px;font-size:10px;color:#87948d">Materi untuk jenjang ini belum ditambahkan. Minta admin institusi mengisi katalog belajar.</div>';
      return;
    }
    host.innerHTML = modules.map((module, index) => {
      const done = module.enrollment_status === 'COMPLETED' && module.quiz_passed;
      const inProgress = module.enrollment_status === 'IN_PROGRESS';
      const next = !done && (inProgress || modules.slice(0, index).every((item) => item.enrollment_status === 'COMPLETED' && item.quiz_passed));
      const status = done ? 'Tuntas' : inProgress ? 'Lanjutkan' : next ? 'Mulai belajar' : 'Terkunci';
      const kind = done ? 'done' : next ? 'next' : 'locked';
      return `<button class="lesson-row" data-module-id="${Number(module.module_id)}" ${next ? '' : 'disabled'}><span class="lesson-number">${done ? featureIcon('check') : String(module.sequence_no).padStart(2, '0')}</span><span class="lesson-meta"><small>MODUL ${String(module.sequence_no).padStart(2, '0')} - SAHABAT LEARN</small><strong>${escapeHTML(module.module_title)}</strong><p>${escapeHTML(module.module_description)}</p></span><span class="lesson-status ${kind}">${status}</span><span class="lesson-arrow" aria-hidden="true">&rarr;</span></button>`;
    }).join('');
  };

  const renderCategories = () => {
    const select = document.getElementById('incidentType');
    if (!state.categories.length) {
      select.innerHTML = '<option value="">Pilihan kejadian belum tersedia. Hubungi pengelola sekolah.</option>';
      select.disabled = true;
      return;
    }
    select.innerHTML = '<option value="">Pilih jenis kejadian</option>' + state.categories.map((category) => `<option value="${Number(category.category_id)}">${escapeHTML(category.category_name)}</option>`).join('');
    select.disabled = false;
  };

  const renderMissions = () => {
    const missions = state.missions;
    const approved = Number(state.progress.approved_missions || 0);
    const pending = missions.filter((mission) => mission.verification_status === 'SUBMITTED').length;
    setText('missionCount', approved);
    setText('heroMissionStat', approved);
    const availableMissions = document.querySelector('.hero-card .module-bottom span:first-child');
    if (availableMissions) availableMissions.textContent = `${missions.length} misi aktif`;
    const submittedStat = document.getElementById('heroSubmittedStat');
    if (submittedStat) submittedStat.textContent = String(pending);
    document.querySelectorAll('.mini-dots i').forEach((dot, index) => dot.classList.toggle('done', state.missions[index]?.verification_status === 'APPROVED'));
    const competencyStat = document.getElementById('heroCompetencyStat');
    if (competencyStat) {
      const achieved = (state.competencies || []).filter((item) => Number(item.score) >= 75).length;
      competencyStat.innerHTML = `${achieved} <i>/ 5 tercapai</i>`;
    }
    const missionStatus = (mission) => ({ SUBMITTED: ['Menunggu verifikasi', 'next'], APPROVED: ['Terverifikasi', 'done'], REVISION_REQUIRED: ['Perlu perbaikan', 'revision'], REJECTED: ['Bisa dicoba lagi', 'revision'] }[mission.verification_status]);
    const missionAction = (mission, index, compact = false) => {
      const stateLabel = missionStatus(mission);
      if (stateLabel && mission.verification_status === 'SUBMITTED') return `<span class="lesson-status ${stateLabel[1]}">${stateLabel[0]}</span>`;
      if (stateLabel && mission.verification_status === 'APPROVED') return `<span class="lesson-status ${stateLabel[1]}">${stateLabel[0]}</span>`;
      return `<button class="button ${compact ? 'round-arrow' : (index % 2 ? 'button-soft' : 'button-primary')}" data-mission-id="${Number(mission.mission_id)}" ${compact ? 'aria-label="Tulis refleksi misi"' : ''}>${compact ? '&rarr;' : `${stateLabel ? 'Perbaiki refleksi' : 'Mulai misi'} <span aria-hidden="true">&rarr;</span>`}</button>`;
    };
    const feature = document.querySelector('.mission-feature');
    if (feature) {
      const mission = missions[0];
      feature.innerHTML = mission ? `<div class="mission-illustration"><span>${featureIcon('heart')}</span><i>${featureIcon('heart')}</i></div><div class="mission-info"><span class="pill pill-green">MISI SUKARELA</span><h4>${escapeHTML(mission.mission_title)}</h4><p>${escapeHTML(mission.mission_description)}</p><div class="mission-meta"><span>Tanpa bukti pribadi</span><span>Refleksi singkat</span></div></div>${missionAction(mission, 0, true)}` : '<div class="mission-info"><h4>Belum ada misi aktif</h4><p>Admin institusi dapat menambahkan misi sesuai jenjang.</p></div>';
    }
    const grid = document.querySelector('.hero-mission-grid');
    if (!grid) return;
    grid.innerHTML = missions.length ? missions.map((mission, index) => {
      const missionTitle = String(mission.mission_title || '').toLocaleLowerCase('id');
      const missionImage = /sapa|ajak teman|bergabung/.test(missionTitle)
        ? ['mission-sapa-ajak.jpeg', 'Ilustrasi siswa menyapa dan mengajak teman bergabung']
        : /kata baik|bagikan/.test(missionTitle)
          ? ['mission-kata-baik.jpeg', 'Ilustrasi siswa berbagi kata baik kepada teman']
          : null;
      const visual = missionImage
        ? `<div class="mission-visual mission-visual-image"><img src="images/${missionImage[0]}" alt="${missionImage[1]}" loading="lazy"></div>`
        : `<div class="mission-visual ${index % 2 ? 'visual-lilac' : 'visual-sun'}"><span>${featureIcon(mission.mission_type === 'CAMPAIGN' ? 'people' : 'heart')}</span></div>`;
      return `<article class="hero-mission-card">${visual}<div class="hero-mission-content"><span class="pill ${index % 2 ? 'pill-lilac' : 'pill-green'}">${escapeHTML(mission.mission_type || 'KINDNESS')} - SUKARELA</span><h3>${escapeHTML(mission.mission_title)}</h3><p>${escapeHTML(mission.mission_description)}</p>${missionAction(mission, index)}</div></article>`;
    }).join('') : '<div class="panel" style="padding:18px">Belum ada misi aktif untuk jenjang ini.</div>';
  };
  const renderCampaigns = () => {
    const section = document.getElementById('campaignSection');
    const grid = document.getElementById('campaignGrid');
    if (!section || !grid) return;
    const campaigns = state.campaigns || [];
    section.hidden = state.user?.type !== 'STUDENT' || !campaigns.length;
    grid.innerHTML = campaigns.map((campaign) => `<article class="campaign-card"><span class="role-eyebrow">KAMPANYE SEKOLAH</span><h3>${escapeHTML(campaign.campaign_title)}</h3><p>${escapeHTML(campaign.campaign_description || 'Ikut berpartisipasi dalam kegiatan sekolah.')}</p><small>${escapeHTML(campaign.start_date)} – ${escapeHTML(campaign.end_date)}</small><button class="button ${Number(campaign.joined) ? 'button-outline' : 'button-primary'}" data-campaign-join="${Number(campaign.campaign_id)}" ${Number(campaign.joined) ? 'disabled' : ''}>${Number(campaign.joined) ? 'Kamu sudah bergabung' : 'Ikut kampanye'}</button></article>`).join('');
  };
  const renderInsight = () => {
    const data = state.insights;
    if (!data) return;
    const type = state.user?.type;
    const caseRole = ['COUNSELOR', 'CASE_OFFICER'].includes(type);
    const activeUsers = Number(data.active_users || 0);
    const ambassadors = Number(data.active_ambassadors || 0);
    const completed = Number(data.completed_lessons || 0);
    const totalReports = Number(data.total_reports || 0);
    const resolved = Number(data.resolved_reports || 0);
    const percent = totalReports ? Math.round(resolved / totalReports * 100) : 0;
    const values = document.querySelectorAll('.insight-stat strong');
    if (values[0]) values[0].textContent = activeUsers.toLocaleString('id-ID');
    if (values[1]) values[1].textContent = ambassadors.toLocaleString('id-ID');
    if (values[2]) values[2].textContent = completed.toLocaleString('id-ID');
    if (values[3]) values[3].innerHTML = data.total_reports === null ? '&mdash;' : `${percent}<span class="stat-unit">%</span>`;
    const changes = document.querySelectorAll('.stat-change');
    const statLabels = document.querySelectorAll('.insight-stat small');
    const roleLabels = caseRole
      ? [['KASUS AKTIF', 'Belum ditutup dalam penugasanmu'], ['PERHATIAN KESELAMATAN', 'Kasus aktif bertanda prioritas keselamatan'], ['KASUS SELESAI', 'Kasus selesai dalam penugasanmu']]
      : type === 'TEACHER' || type === 'LECTURER'
        ? [['SISWA AKTIF', 'Di kelas yang kamu dampingi'], ['DUTA KELAS', 'Status duta aktif di kelasmu'], ['MATERI TUNTAS', 'Modul selesai di kelasmu']]
        : [['PESERTA AKTIF', 'Akun aktif dalam cakupan akses'], ['DUTA AKTIF', 'Status duta aktif'], ['MATERI SELESAI', 'Modul ditandai selesai']];
    roleLabels.forEach(([label, description], index) => { if (statLabels[index]) statLabels[index].textContent = label; if (changes[index]) changes[index].textContent = description; });
    if (changes[3]) changes[3].textContent = data.total_reports === null ? 'Data laporan tidak ditampilkan pada role ini' : `${resolved} dari ${totalReports} laporan selesai dalam cakupan akses`;
    const title = document.querySelector('#view-insight .page-title h1');
    const eyebrow = document.querySelector('#view-insight .page-title .eyebrow');
    const subtitle = document.querySelector('#view-insight .page-title .subtitle');
    if (caseRole) {
      if (title) title.innerHTML = 'Penanganan terarah,<br><em>terukur dan aman.</em>';
      if (eyebrow) eyebrow.textContent = 'SAHABAT INSIGHT · KASUS DALAM PENUGASAN';
      if (subtitle) subtitle.textContent = 'Angka hanya mencakup laporan yang sedang ditugaskan kepadamu.';
    } else if (type === 'TEACHER' || type === 'LECTURER') {
      if (title) title.innerHTML = 'Kelas yang kamu dampingi,<br><em>bertumbuh bersama.</em>';
      if (eyebrow) eyebrow.textContent = 'SAHABAT INSIGHT · ANALITIK KELAS';
      if (subtitle) subtitle.textContent = 'Ringkasan aktivitas belajar dibatasi pada kelas tanggung jawabmu.';
    } else if (type === 'PLATFORM_ADMIN') {
      if (title) title.innerHTML = 'Ekosistem yang aman,<br><em>terukur lintas institusi.</em>';
      if (eyebrow) eyebrow.textContent = 'SAHABAT INSIGHT · PLATFORM GLOBAL';
      if (subtitle) subtitle.textContent = 'Statistik agregat platform tanpa isi percakapan privat atau catatan konseling.';
    } else {
      if (title) title.innerHTML = 'Lingkungan aman<br><em>tumbuh bersama.</em>';
      if (eyebrow) eyebrow.textContent = 'SAHABAT INSIGHT · RINGKASAN INSTITUSI';
      if (subtitle) subtitle.textContent = 'Gambaran agregat program belajar, aktivitas duta, dan tindak lanjut institusi.';
    }
    const panel = document.querySelector('#view-insight .chart-panel');
    if (panel) {
      panel.innerHTML = activityChart(state.roleMetrics.activity_trend || [], 'Aktivitas dalam cakupan akses');
      const chart = panel.querySelector('.activity-chart-card');
      if (chart) drawActivityPlot(chart);
    }
  };

  const hydrate = (data) => {
    Object.assign(state, data);
    renderStaticIcons();
    state.caseStats = data.case_stats || null;
    state.roleMetrics = data.role_metrics || {};
    state.notifications = data.notifications || [];
    state.unreadNotifications = Number(data.unread_notifications || 0);
    renderProfile();
    renderLessons();
    renderCategories();
    renderMissions();
    renderCampaigns();
    renderInsight();
    renderNotifications();
    roleOverview();
    renderNavigation();
    renderStudentFeatureHeaders();
    if (state.permissions.case_management) loadCases();
  };

  const statusLabels = { SUBMITTED: 'Baru diterima', UNDER_REVIEW: 'Dalam peninjauan', NEED_INFORMATION: 'Perlu informasi', IN_PROGRESS: 'Sedang ditangani', REFERRED: 'Dirujuk', MONITORING: 'Pemantauan', RESOLVED: 'Selesai ditangani', CLOSED: 'Ditutup' };
  const renderCases = () => {
    const statusFilter = document.getElementById('caseStatusFilter')?.value || 'ALL';
    const search = (document.getElementById('caseSearch')?.value || '').trim().toUpperCase();
    const visible = state.reports.filter((report) => (statusFilter === 'ALL' || report.report_status === statusFilter) && (!search || report.report_number.includes(search)));
    const host = document.getElementById('caseRows');
    if (!host) return;
    if (!visible.length) {
      host.innerHTML = `<tr><td colspan="6" class="case-empty">${state.reports.length ? 'Tidak ada laporan yang cocok dengan filter.' : 'Belum ada laporan aktif pada antrean ini.'}</td></tr>`;
    } else {
      host.innerHTML = visible.map((report) => {
        const urgent = Number(report.safety_concern) === 1 || report.urgency === 'HIGH';
        const date = report.submitted_at ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(report.submitted_at.replace(' ', 'T'))) : 'Belum tersedia';
        return `<tr><td><span class="case-priority ${urgent ? 'urgent' : 'normal'}">${urgent ? ' —  Perlu perhatian' : ' —  Standar'}</span></td><td><strong class="case-code">${escapeHTML(report.report_number)}</strong><small>${report.reporter_mode === 'ANONYMOUS' ? 'Pelapor anonim' : 'Identitas dirahasiakan'}</small></td><td>${escapeHTML(report.category_name)}</td><td>${escapeHTML(date)}</td><td><span class="case-status status-${report.report_status.toLowerCase()}">${escapeHTML(statusLabels[report.report_status] || report.report_status)}</span></td><td><button class="case-open" data-case-id="${Number(report.report_id)}">Tinjau <span aria-hidden="true">&rarr;</span></button></td></tr>`;
      }).join('');
    }
    const foot = document.getElementById('caseFoot');
    if (foot) foot.textContent = `${visible.length} laporan ditampilkan   Isi kronologi hanya muncul setelah petugas berwenang membuka kasus.`;
  };

  const loadCases = async () => {
    try {
      const [queue, stats] = await Promise.all([api('cases'), api('case_summary')]);
      state.reports = queue.reports || [];
      state.caseStats = { ...stats, pending: Number(stats.new || 0) + Number(stats.review || 0), in_progress: Number(stats.active || 0), safety_concerns: Number(stats.safety || 0) };
      [['caseNewCount', 'new'], ['caseReviewCount', 'review'], ['caseActiveCount', 'active'], ['caseSafetyCount', 'safety']].forEach(([id, key]) => setText(id, Number(stats[key] || 0).toLocaleString('id-ID')));
      renderCases();
      renderNavigation();
      roleOverview();
    } catch (error) { toast(error.message); }
  };

  const loadAiEscalations = async () => {
    const host = document.getElementById('aiEscalationsList');
    if (!host || state.user?.type !== 'COUNSELOR') return;
    try {
      const result = await api('ai-escalations');
      const items = result.escalations || [];
      host.innerHTML = items.length ? items.map((item) => `<article class="ai-escalation-row"><span class="ai-escalation-priority ${escapeHTML(item.escalation_priority.toLowerCase())}">${escapeHTML(item.escalation_priority)}</span><div><strong>${escapeHTML(item.conversation_topic || 'Permintaan dukungan')}</strong><p>${escapeHTML(item.escalation_reason)}</p><small>${escapeHTML(item.created_at)} · ${item.assigned_to_me ? 'Ditugaskan kepadamu' : 'Belum ditugaskan'}</small></div>${item.assigned_to_me ? `<button data-ai-escalation-resolve="${Number(item.escalation_id)}">Tandai selesai</button>` : `<button data-ai-escalation-claim="${Number(item.escalation_id)}">Ambil tugas</button>`}</article>`).join('') : '<p class="case-audit-note">Tidak ada eskalasi aktif untuk institusimu.</p>';
    } catch (error) { host.innerHTML = `<p class="case-audit-note">${escapeHTML(error.message)}</p>`; }
  };

  const loadManagement = async () => {
    if (!state.permissions.management) return;
    const host = document.getElementById('managementWorkspace');
    host.innerHTML = '<div class="learning-loading"><span class="learning-loading-mark">SA</span><h2>Memuat data pengelolaan</h2><p>Data dibatasi ke cakupan kewenanganmu.</p></div>';
    try {
      const data = await api('management');
      const p = state.permissions;
      const levels = data.education_levels || [];
      const levelOptions = levels.map((level) => `<option value="${Number(level.education_level_id)}">${escapeHTML(level.level_name)}</option>`).join('');
      const institutions = data.institutions || [];
      const institutionOptions = institutions.map((institution) => `<option value="${Number(institution.institution_id)}">${escapeHTML(institution.institution_name)}</option>`).join('');
      const classOptions = (data.classes || []).map((item) => `<option value="${Number(item.class_id)}">${escapeHTML(item.class_name)}</option>`).join('');
      const moduleOptions = (data.modules || []).filter((module) => Number(module.institution_id) === Number(state.user.institution_id)).map((module) => `<option value="${Number(module.module_id)}">${escapeHTML(module.module_title)}</option>`).join('');
      const categoryOptions = (data.categories || []).map((category) => `<option value="${Number(category.category_id)}">${escapeHTML(category.category_name)}</option>`).join('');
      const surveyOptions = (data.surveys || []).map((survey) => `<option value="${Number(survey.survey_id)}">${escapeHTML(survey.survey_title)}</option>`).join('');
      const quizOptions = (data.quizzes || []).filter((quiz) => Number(quiz.institution_id) === Number(state.user.institution_id)).map((quiz) => `<option value="${Number(quiz.quiz_id)}">${escapeHTML(quiz.quiz_title)} · ${escapeHTML(quiz.module_title)}</option>`).join('');
      const questionOptions = (data.quiz_questions || []).filter((question) => Number(question.institution_id) === Number(state.user.institution_id)).map((question) => `<option value="${Number(question.question_id)}">${escapeHTML(question.quiz_title)} · ${escapeHTML(question.question_text.slice(0, 80))}</option>`).join('');
      const teachers = (data.users || []).filter((person) => ['TEACHER','LECTURER'].includes(person.user_type));
      const availableRoleCodes = (data.roles || []).map((role) => role.role_code).filter((role) => state.user.type === 'PLATFORM_ADMIN' || role !== 'PLATFORM_ADMIN');
      const roleOptions = availableRoleCodes.map((role) => `<option value="${role}">${escapeHTML((data.roles || []).find((item) => item.role_code === role)?.role_name || role.replaceAll('_',' '))}</option>`).join('');
      const form = (title, endpoint, fields, button = 'Simpan') => `<article class="management-card"><div class="management-card-heading"><span class="role-eyebrow">PENGELOLAAN</span><h3>${title}</h3></div><form class="management-form" data-management-form data-endpoint="${endpoint}">${fields}<button class="button button-primary" type="submit">${button} <span aria-hidden="true">&rarr;</span></button></form></article>`;
      const input = (label, name, type = 'text', options = {}) => `<label>${label}${options.select ? `<select name="${name}" ${options.required === false ? '' : 'required'}>${options.select}</select>` : type === 'textarea' ? `<textarea name="${name}" ${options.required === false ? '' : 'required'} maxlength="${options.max || 3000}"></textarea>` : `<input name="${name}" type="${type}" ${options.required === false ? '' : 'required'} ${options.min ? `min="${options.min}"` : ''} ${options.max ? `max="${options.max}"` : ''} maxlength="${options.maxlength || ''}">`}</label>`;
      const groups = [];
      if (state.user.type === 'PLATFORM_ADMIN' && p.role_manage) groups.push(`<article class="management-card"><div class="management-card-heading"><span class="role-eyebrow">AKSES PLATFORM</span><h3>Role dan izin</h3></div><form id="rolePermissionsForm"><label>Role<select id="managedRole">${(data.roles || []).map((role) => `<option value="${Number(role.role_id)}">${escapeHTML(role.role_name)} (${escapeHTML(role.role_code)})</option>`).join('')}</select></label><div class="role-permission-list" id="rolePermissionList"></div><button class="button button-primary" type="submit">Simpan matriks izin</button></form></article>`);
      if (p.user_manage && p.role_manage) {
        const userFields = `${input('Nama lengkap','full_name')}${input('Nama pengguna','username')}${input('Email','email','email',{required:false})}${input('Kata sandi awal (min. 10 karakter)','password','password',{min:10})}${input('Role','user_type','text',{select:roleOptions})}${state.user.type === 'PLATFORM_ADMIN' ? input('Institusi','institution_id','text',{required:false,select:`<option value="">Tidak terikat (akun platform)</option>${institutionOptions}`}) : ''}${input('Kelas','class_id','text',{required:false,select:`<option value="">Tidak ditautkan</option>${classOptions}`})}`;
        groups.push(form('Akun dan role','management/users',userFields,'Buat akun'));
      }
      if (state.user.type === 'PLATFORM_ADMIN') groups.push(form('Daftarkan institusi','management/institutions',`${input('Kode institusi','institution_code')}${input('Nama institusi','institution_name')}${input('Jenis institusi','institution_type','text',{select:['PAUD_TK','SD','SMP','SMA_SMK','PERGURUAN_TINGGI','LAINNYA'].map((x) => `<option value="${x}">${x.replaceAll('_',' ')}</option>`).join('')})}${input('Kota','city','text',{required:false})}${input('Email kontak','contact_email','email',{required:false})}`,'Daftarkan'));
      if (p.class_manage) groups.push(form('Kelas dan wali kelas','management/classes',`${input('Nama kelas','class_name')}${input('Tahun ajaran','academic_year')}${input('Jenjang','education_level_id','text',{select:levelOptions})}${input('Wali kelas','homeroom_teacher_id','text',{required:false,select:`<option value="">Belum ditentukan</option>${teachers.map((teacher) => `<option value="${Number(teacher.user_id)}">${escapeHTML(teacher.full_name)}</option>`).join('')}`})}`,'Buat kelas'));
      if (p.content_manage) groups.push(form('Modul pembelajaran','management/modules',`${input('Judul modul','module_title')}${input('Deskripsi','module_description','textarea',{required:false})}${input('Jenjang','education_level_id','text',{select:levelOptions})}${input('Urutan modul','sequence_no','number',{min:1,max:999})}${input('Modul wajib','is_mandatory','text',{select:'<option value="1">Ya</option><option value="0">Tidak</option>'})}`,'Buat modul'));
      if (p.content_manage) groups.push(form('Konten pembelajaran','management/contents',`${input('Modul institusi','module_id','text',{select:moduleOptions})}${input('Kategori','category_id','text',{select:categoryOptions})}${input('Judul konten','title')}${input('Jenis konten','content_type','text',{select:['ARTICLE','STORY','COMIC','VIDEO','ANIMATION','GAME','POSTER','MODULE'].map((x) => `<option value="${x}">${x}</option>`).join('')})}${input('Isi materi','content_body','textarea',{required:false,max:50000})}${input('Tautan media','media_url','url',{required:false,maxlength:500})}${input('Tingkat','difficulty','text',{select:'<option value="BASIC">Dasar</option><option value="INTERMEDIATE">Menengah</option><option value="ADVANCED">Lanjutan</option>'})}${input('Urutan konten','sequence_no','number',{min:1,max:999})}`,'Terbitkan konten'));
      if (p.content_manage) groups.push(form('Kuis modul','management/quizzes',`${input('Modul institusi','module_id','text',{select:moduleOptions})}${input('Judul kuis','quiz_title')}${input('Nilai kelulusan (%)','passing_score','number',{min:1,max:100})}`,'Buat kuis (draf)'));
      if (p.content_manage) groups.push(form('Pertanyaan kuis','management/quizzes-question',`${input('Kuis','quiz_id','text',{select:quizOptions})}${input('Pertanyaan','question_text','textarea')}${input('Jenis','question_type','text',{select:'<option value="SINGLE_CHOICE">Pilihan tunggal</option><option value="TRUE_FALSE">Benar / salah</option>'})}${input('Poin','points','number',{min:0.1,max:100})}${input('Urutan','sequence_no','number',{min:1,max:200})}`,'Tambah pertanyaan'));
      if (p.content_manage) groups.push(form('Opsi jawaban','management/quiz-options',`${input('Pertanyaan','question_id','text',{select:questionOptions})}${input('Teks opsi','option_text','textarea')}${input('Jawaban benar','is_correct','text',{select:'<option value="0">Tidak</option><option value="1">Ya</option>'})}${input('Umpan balik','feedback','textarea',{required:false,max:1000})}`,'Tambah opsi'));
      if (p.mission_manage) groups.push(form('Misi sosial','management/missions',`${input('Judul misi','mission_title')}${input('Deskripsi dan arahan aman','mission_description','textarea')}${input('Jenis','mission_type','text',{select:['KINDNESS','EDUCATION','CAMPAIGN','SIMULATION'].map((x) => `<option value="${x}">${x}</option>`).join('')})}${input('Jenjang','education_level_id','text',{required:false,select:`<option value="">Semua jenjang</option>${levelOptions}`})}${input('Poin','points_reward','number',{required:false,min:0,max:500})}${input('Mulai','start_date','date',{required:false})}${input('Selesai','end_date','date',{required:false})}`,'Buat misi'));
      if (p.campaign_manage) groups.push(form('Kampanye','management/campaigns',`${input('Nama kampanye','campaign_title')}${input('Deskripsi','campaign_description','textarea',{required:false})}${input('Tanggal mulai','start_date','date')}${input('Tanggal selesai','end_date','date')}${input('Status','campaign_status','text',{select:'<option value="DRAFT">Draf</option><option value="ACTIVE">Aktif</option>'})}`,'Buat kampanye'));
      if (p.survey_manage) groups.push(form('Survei institusi','management/surveys',`${input('Nama survei','survey_title')}${input('Tujuan','survey_purpose')}${input('Tahap','survey_phase','text',{select:'<option value="PRE_TEST">Pra-program</option><option value="POST_TEST">Pasca-program</option><option value="PERIODIC">Berkala</option>'})}${input('Mulai','start_date','date',{required:false})}${input('Selesai','end_date','date',{required:false})}${input('Status','status','text',{select:'<option value="DRAFT">Draf</option><option value="ACTIVE">Aktif</option><option value="CLOSED">Ditutup</option>'})}`,'Buat survei'));
      if (p.survey_manage) groups.push(form('Pertanyaan survei','management/surveys-question',`${input('Survei','survey_id','text',{select:surveyOptions})}${input('Pertanyaan','question_text','textarea')}${input('Jenis jawaban','question_type','text',{select:'<option value="LIKERT">Skala penilaian</option><option value="SINGLE_CHOICE">Pilihan tunggal</option><option value="TEXT">Jawaban teks</option>'})}${input('Urutan','sequence_no','number',{min:1,max:200})}`,'Tambah pertanyaan'));
      if (p.notification_manage) groups.push(form('Pengumuman','management/announcements',`${input('Judul','notification_title')}${input('Isi pengumuman','notification_message','textarea')}${input('Penerima','audience','text',{select:'<option value="ALL">Semua akun aktif</option><option value="STUDENT">Peserta didik</option><option value="TEACHER">Guru</option><option value="PARENT">Orang tua</option>'})}`,'Kirim pengumuman'));
      const classRows = (data.classes || []).map((item) => `<tr><td>${escapeHTML(item.class_name)}</td><td>${escapeHTML(item.academic_year)}</td><td>${escapeHTML(levels.find((level) => Number(level.education_level_id) === Number(item.education_level_id))?.level_name || '-')}</td><td>${escapeHTML(item.teacher_name || 'Belum ditentukan')}</td></tr>`).join('');
      const userRows = (data.users || []).slice(0, 80).map((person) => `<tr><td><strong>${escapeHTML(person.full_name)}</strong><small>${escapeHTML(person.username || '')}</small></td><td>${escapeHTML(person.user_type.replaceAll('_',' '))}</td><td>${escapeHTML(person.class_name || '-')}</td><td><form class="management-user-status" data-user-id="${Number(person.user_id)}"><select name="account_status"><option value="ACTIVE" ${person.account_status === 'ACTIVE' ? 'selected' : ''}>Aktif</option><option value="PENDING" ${person.account_status === 'PENDING' ? 'selected' : ''}>Menunggu</option><option value="SUSPENDED" ${person.account_status === 'SUSPENDED' ? 'selected' : ''}>Ditangguhkan</option><option value="INACTIVE" ${person.account_status === 'INACTIVE' ? 'selected' : ''}>Nonaktif</option></select>${person.user_type === 'STUDENT' ? `<select name="consent_status"><option value="PENDING" ${person.consent_status === 'PENDING' ? 'selected' : ''}>Persetujuan belum</option><option value="GRANTED" ${person.consent_status === 'GRANTED' ? 'selected' : ''}>Persetujuan wali diverifikasi</option><option value="REVOKED" ${person.consent_status === 'REVOKED' ? 'selected' : ''}>Persetujuan dicabut</option></select>` : ''}${p.role_manage ? `<select name="user_type">${roleOptions.replace(`value="${person.user_type}"`, `value="${person.user_type}" selected`)}</select>` : ''}<button type="submit">Simpan</button></form></td></tr>`).join('');
      const auditRows = (data.audit_logs || []).map((entry) => `<tr><td>${escapeHTML(entry.created_at)}</td><td>${escapeHTML(entry.actor_name || 'Sistem')}</td><td>${escapeHTML(entry.action_name)}</td><td>${escapeHTML(entry.entity_name)} ${entry.entity_id ? `#${Number(entry.entity_id)}` : ''}</td></tr>`).join('');
      const accessRows = (data.sensitive_access_logs || []).map((entry) => `<tr><td>${escapeHTML(entry.created_at)}</td><td>${escapeHTML(entry.actor_name || 'Akun dinonaktifkan')}</td><td>${escapeHTML(entry.event_name)}</td><td>${escapeHTML(entry.entity_name)} ${entry.entity_id ? `#${Number(entry.entity_id)}` : ''}</td><td>${escapeHTML(entry.ip_address || '-')}</td></tr>`).join('');
      const institutionRows = institutions.map((institution) => `<tr><td>${escapeHTML(institution.institution_name)}</td><td>${escapeHTML(institution.institution_code)}</td><td><form class="management-institution-status" data-institution-id="${Number(institution.institution_id)}"><select name="status"><option value="PENDING" ${institution.status === 'PENDING' ? 'selected' : ''}>Menunggu</option><option value="ACTIVE" ${institution.status === 'ACTIVE' ? 'selected' : ''}>Aktif</option><option value="INACTIVE" ${institution.status === 'INACTIVE' ? 'selected' : ''}>Nonaktif</option></select><button type="submit">Simpan</button></form></td></tr>`).join('');
      host.innerHTML = `<div class="page-title"><div class="eyebrow"><span class="eyebrow-dot"></span>${state.user.type === 'PLATFORM_ADMIN' ? 'KONSOL PLATFORM' : 'OPERASIONAL INSTITUSI'}</div><h1>Pengelolaan<br><em>yang terukur.</em></h1><p class="subtitle">Perubahan penting dicatat di audit log. Data yang tampil mengikuti cakupan institusi dan izin akunmu.</p></div><div class="management-grid">${groups.join('') || '<div class="management-empty">Tidak ada modul pengelolaan yang diberikan untuk akun ini.</div>'}</div>${p.user_manage ? `<section class="panel management-table-panel"><div class="role-section-heading"><div><span class="role-eyebrow">AKSES AKUN</span><h2>Pengguna</h2></div><span>${(data.users || []).length} akun</span></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Nama</th><th>Role</th><th>Kelas</th><th>Status / role</th></tr></thead><tbody>${userRows || '<tr><td colspan="4">Belum ada akun.</td></tr>'}</tbody></table></div></section>` : ''}${p.class_manage ? `<section class="panel management-table-panel"><div class="role-section-heading"><div><span class="role-eyebrow">STRUKTUR BELAJAR</span><h2>Daftar kelas</h2></div><span>${(data.classes || []).length} kelas</span></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Kelas</th><th>Tahun ajaran</th><th>Jenjang</th><th>Wali kelas</th></tr></thead><tbody>${classRows || '<tr><td colspan="4">Belum ada kelas.</td></tr>'}</tbody></table></div></section>` : ''}${state.user.type === 'PLATFORM_ADMIN' ? `<section class="panel management-table-panel"><div class="role-section-heading"><div><span class="role-eyebrow">JARINGAN</span><h2>Institusi</h2></div><span>${institutions.length} institusi</span></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Nama</th><th>Kode</th><th>Status</th></tr></thead><tbody>${institutionRows || '<tr><td colspan="3">Belum ada institusi.</td></tr>'}</tbody></table></div></section>` : ''}${p.audit_view ? `<section class="panel management-table-panel"><div class="role-section-heading"><div><span class="role-eyebrow">JEJAK AKTIVITAS</span><h2>Audit log (hanya baca)</h2></div></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Objek</th></tr></thead><tbody>${auditRows || '<tr><td colspan="4">Belum ada aktivitas.</td></tr>'}</tbody></table></div></section>` : ''}${state.permissions.security_monitor ? `<section class="panel management-table-panel"><div class="role-section-heading"><div><span class="role-eyebrow">AKSES DATA SENSITIF</span><h2>Jejak akses terbatas</h2></div></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Objek</th><th>IP</th></tr></thead><tbody>${accessRows || '<tr><td colspan="5">Belum ada akses sensitif tercatat.</td></tr>'}</tbody></table></div></section>` : ''}`;
      if (p.content_manage) {
        const quizSection = document.createElement('section');
        quizSection.className = 'panel management-table-panel';
        const quizRows = (data.quizzes || []).filter((quiz) => Number(quiz.institution_id) === Number(state.user.institution_id)).map((quiz) => `<tr><td>${escapeHTML(quiz.quiz_title)}</td><td>${escapeHTML(quiz.module_title)}</td><td>${escapeHTML(quiz.status)}</td><td>${Number(quiz.passing_score)}%</td><td><button class="management-user-status" type="button" data-quiz-activate="${Number(quiz.quiz_id)}" ${quiz.status === 'ACTIVE' ? 'disabled' : ''}>${quiz.status === 'ACTIVE' ? 'Aktif' : 'Validasi & aktifkan'}</button></td></tr>`).join('');
        quizSection.innerHTML = `<div class="role-section-heading"><div><span class="role-eyebrow">KONTEN EVALUASI</span><h2>Kuis dan kesiapan modul</h2></div></div><div class="case-table-wrap"><table class="case-table"><thead><tr><th>Kuis</th><th>Modul</th><th>Status</th><th>Nilai lulus</th><th>Aksi</th></tr></thead><tbody>${quizRows || '<tr><td colspan="5">Belum ada kuis dalam cakupanmu.</td></tr>'}</tbody></table></div><p class="case-audit-note">Kuis hanya bisa diaktifkan setelah modul memiliki konten terbit, pertanyaan, dan opsi dengan jawaban benar.</p>`;
        host.append(quizSection);
      }
      const roleSelect = host.querySelector('#managedRole');
      const permissionList = host.querySelector('#rolePermissionList');
      if (roleSelect && permissionList) {
        const renderPermissionChecks = () => {
          const assigned = new Set((data.role_permission_map?.[roleSelect.value] || []).map(Number));
          permissionList.innerHTML = (data.permissions || []).map((permission) => `<label class="role-permission-option"><input type="checkbox" name="permission_ids" value="${Number(permission.permission_id)}" ${assigned.has(Number(permission.permission_id)) ? 'checked' : ''}><span><strong>${escapeHTML(permission.permission_name)}</strong><small>${escapeHTML(permission.module_name)} · ${escapeHTML(permission.permission_code)}</small></span></label>`).join('');
        };
        roleSelect.addEventListener('change', renderPermissionChecks);
        renderPermissionChecks();
      }
    } catch (error) { host.innerHTML = `<div class="management-empty">${escapeHTML(error.message)}</div>`; }
  };

  const openCase = async (reportId) => {
    try {
      const result = await api(`cases/${Number(reportId)}`);
      const item = result.report;
      const staffResult = state.permissions.case_assignment ? await api('case-staff') : { staff: [] };
      const staff = staffResult.staff || [];
      const counselorMode = state.user.type === 'COUNSELOR';
      const caseTeam = ['COUNSELOR', 'CASE_OFFICER'].includes(state.user.type);
      const support = counselorMode ? await api(`cases/${Number(item.report_id)}/support-sessions`) : { sessions: [] };
      const safety = counselorMode ? await api(`cases/${Number(item.report_id)}/safety-assessments`) : { assessments: [] };
      const referrals = caseTeam ? await api(`cases/${Number(item.report_id)}/referrals`) : { referrals: [] };
      const assignmentUI = state.permissions.case_assignment
        ? `<form id="caseAssignmentForm" data-case-id="${Number(item.report_id)}" class="case-assignment-form"><div><strong>Penugasan petugas</strong><small>Saat ini: ${escapeHTML(item.assigned_officer_name || 'Belum ditugaskan')}</small></div><label>Petugas penanggung jawab<select name="officer_id" required><option value="">Pilih petugas</option>${staff.map((person) => `<option value="${Number(person.user_id)}" ${Number(person.user_id) === Number(item.assigned_officer_id) ? 'selected' : ''}>${escapeHTML(person.full_name)} - ${person.user_type === 'COUNSELOR' ? 'Konselor' : 'Officer'}</option>`).join('')}</select></label><label>Alasan / catatan penugasan<textarea name="note" minlength="5" maxlength="1000" required placeholder="Tulis alasan singkat dan relevan."></textarea></label><button class="button button-outline" type="submit" ${staff.length ? '' : 'disabled'}>Simpan penugasan</button></form>`
        : '';
      const actions = (result.actions || []).map((action) => `<div class="case-history-row"><span>${escapeHTML(action.actor_name)}</span><strong>${escapeHTML(action.action_description)}</strong><small>${escapeHTML(action.action_date)}</small></div>`).join('');
      const evidenceUI = (result.evidence || []).length ? `<section class="case-history"><strong>Bukti terbatas · hanya Officer</strong>${result.evidence.map((evidence) => `<div class="case-history-row"><span>${escapeHTML(evidence.evidence_type)}</span><strong>${escapeHTML(evidence.original_filename || 'Bukti laporan')}</strong><small>${escapeHTML(evidence.uploaded_at || '')}</small><a class="role-inline-link" href="${apiBase}/cases/${Number(item.report_id)}/evidence/${Number(evidence.evidence_id)}">Unduh bukti</a></div>`).join('')}</section>` : '';
      const statusForm = counselorMode ? '' : `<form id="caseUpdateForm" data-case-id="${Number(item.report_id)}"><label>Status tindak lanjut<select name="status" required>${['UNDER_REVIEW','NEED_INFORMATION','IN_PROGRESS','REFERRED','MONITORING','RESOLVED','CLOSED'].map((status) => `<option value="${status}" ${status === item.report_status ? 'selected' : ''}>${escapeHTML(statusLabels[status])}</option>`).join('')}</select></label><label>Catatan tindakan <textarea name="note" minlength="5" maxlength="2000" required placeholder="Catat langkah yang dilakukan untuk tim penanganan "></textarea></label><p class="case-audit-note">Perubahan status dicatat pada riwayat penanganan.</p><button class="button button-primary" type="submit">Simpan tindak lanjut <span aria-hidden="true">&rarr;</span></button></form>`;
      const supportUI = counselorMode ? `<section class="case-history"><strong>Catatan pendampingan rahasia</strong>${(support.sessions || []).map((session) => `<div class="case-history-row"><span>${escapeHTML(session.session_type.replaceAll('_',' '))}</span><strong>${escapeHTML(session.summary)}</strong><small>${escapeHTML(session.session_date)}${session.next_action ? ` · Langkah berikutnya: ${escapeHTML(session.next_action)}` : ''}</small></div>`).join('') || '<p class="case-audit-note">Belum ada sesi pendampingan tercatat.</p>'}<form id="supportSessionForm" data-case-id="${Number(item.report_id)}"><label>Jenis sesi<select name="session_type"><option value="INITIAL_SUPPORT">Dukungan awal</option><option value="COUNSELING">Konseling</option><option value="FOLLOW_UP">Tindak lanjut</option><option value="REFERRAL">Persiapan rujukan</option></select></label><label>Waktu sesi<input name="session_date" type="datetime-local" required></label><label>Catatan sesi pribadi<textarea name="summary" minlength="5" maxlength="5000" required></textarea></label><label>Langkah berikutnya<textarea name="next_action" maxlength="2000"></textarea></label><label>Status<select name="session_status"><option value="COMPLETED">Selesai</option><option value="SCHEDULED">Terjadwal</option></select></label><button class="button button-primary" type="submit">Simpan catatan rahasia</button></form></section>` : '';
      const safetyUI = counselorMode ? `<section class="case-history"><strong>Asesmen keselamatan · rahasia konselor</strong>${(safety.assessments || []).map((assessment) => `<div class="case-history-row"><span>${escapeHTML(assessment.risk_level)}</span><strong>${escapeHTML(assessment.assessment_notes)}</strong><small>${escapeHTML(assessment.assessed_at)}${assessment.protection_actions ? ` · Langkah perlindungan: ${escapeHTML(assessment.protection_actions)}` : ''}</small></div>`).join('') || '<p class="case-audit-note">Belum ada asesmen tercatat.</p>'}<form id="safetyAssessmentForm" data-case-id="${Number(item.report_id)}"><label>Tingkat risiko<select name="risk_level"><option value="LOW">Rendah</option><option value="MODERATE">Sedang</option><option value="HIGH">Tinggi</option><option value="IMMEDIATE">Butuh respons segera</option></select></label><label>Temuan asesmen<textarea name="assessment_notes" minlength="5" maxlength="5000" required></textarea></label><label>Langkah perlindungan<textarea name="protection_actions" maxlength="3000"></textarea></label><button class="button button-primary" type="submit">Simpan asesmen rahasia</button></form></section>` : '';
      const referralUI = caseTeam ? `<section class="case-history"><strong>Rujukan</strong>${(referrals.referrals || []).map((referral) => `<div class="case-history-row"><span>${escapeHTML(referral.destination_name)}</span><strong>${escapeHTML(referral.referral_reason)}</strong><small>${escapeHTML(referral.referral_date)} · ${escapeHTML(referral.referral_status)}</small></div>`).join('') || '<p class="case-audit-note">Belum ada rujukan tercatat.</p>'}<form id="caseReferralForm" data-case-id="${Number(item.report_id)}"><label>Tujuan rujukan<input name="destination_name" maxlength="180" required></label><label>Alasan<textarea name="referral_reason" minlength="5" maxlength="3000" required></textarea></label><button class="button button-outline" type="submit">Catat rujukan</button></form></section>` : '';
      const reporterModeLabel = { ANONYMOUS: 'Pelapor anonim', CONFIDENTIAL: 'Identitas dirahasiakan', IDENTIFIED: 'Identitas diketahui petugas' }[item.reporter_mode] || 'Mode pelapor terbatas';
      const reporterName = item.reporter_identity ? `<p class="case-detail-subtitle">Identitas pelapor: ${escapeHTML(item.reporter_identity)}</p>` : '';
      openModal(`<div class="case-detail-head"><span class="workspace-kicker">RUANG PENANGANAN - TERBATAS</span><span class="case-status status-${item.report_status.toLowerCase()}">${escapeHTML(statusLabels[item.report_status] || item.report_status)}</span></div><h2>${escapeHTML(item.report_number)}</h2><p class="case-detail-subtitle">${escapeHTML(item.category_name)} - ${reporterModeLabel} - Diterima ${escapeHTML(item.submitted_at)}</p>${reporterName}${assignmentUI}${Number(item.safety_concern) ? '<div class="case-detail-alert">Perhatian: laporan menandai potensi bahaya langsung. Ikuti prosedur keselamatan institusi.</div>' : ''}<div class="case-narrative"><small>KRONOLOGI - INFORMASI SENSITIF</small><p>${escapeHTML(item.narrative)}</p>${item.incident_date ? `<span>Waktu: ${escapeHTML(item.incident_date)}</span>` : ''}${item.incident_location ? `<span>Lokasi: ${escapeHTML(item.incident_location)}</span>` : ''}</div>${evidenceUI}${safetyUI}${supportUI}${referralUI}${statusForm}${actions ? `<div class="case-history"><strong>Riwayat tim</strong>${actions}</div>` : ''}`);
    } catch (error) { toast(error.message); }
  };

  const submitMission = async (missionId, reflection) => {
    try {
      await api('submit_mission', { mission_id: Number(missionId), reflection }, 'POST');
      closeModal();
      hydrate(await api('bootstrap'));
      toast('Refleksi terkirim dan menunggu verifikasi pendamping.');
    } catch (error) { toast(error.message); }
  };
  const openMission = (missionId) => {
    const mission = state.missions.find((item) => Number(item.mission_id) === Number(missionId));
    if (!mission) return;
    const revise = mission.verification_status === 'REVISION_REQUIRED' || mission.verification_status === 'REJECTED';
    const previousReflection = escapeHTML(mission.submission_note || '');
    const reviewNote = escapeHTML(mission.review_note || '');
    openModal(`<div class="modal-eyebrow">SAHABAT HERO - MISI SUKARELA</div><h2>${escapeHTML(mission.mission_title)}</h2><p>${escapeHTML(mission.mission_description)}</p><div class="scenario-question">Lakukan hanya jika terasa aman dan nyaman. Tidak perlu menyebut nama, menyelidiki, menghadapi siapa pun, atau mengunggah foto/bukti pribadi.</div>${revise ? `<p class="mission-review-message"><strong>Arahan pendamping:</strong> ${reviewNote || 'Pendamping meminta misi ini dicoba kembali dengan cara yang aman.'}</p>` : ''}<form id="missionReflectionForm" data-mission-id="${Number(missionId)}"><label class="learning-form-label">${revise ? 'Perbaiki refleksi misi' : 'Refleksi singkat'}<textarea name="reflection" minlength="10" maxlength="1000" required placeholder="Apa aksi positif yang kamu lakukan? Apa yang membuatnya terasa aman? Jangan tuliskan nama atau cerita sensitif.">${previousReflection}</textarea></label><p class="mission-privacy-note">Jangan sertakan identitas, kronologi kasus, atau bukti yang menampilkan orang lain.</p><div class="learning-form-actions"><button class="button button-outline" type="button" data-close-modal>Nanti saja</button><button class="button button-primary" type="submit">${revise ? 'Kirim perbaikan' : 'Kirim untuk verifikasi'} <span aria-hidden="true">&rarr;</span></button></div></form>`);
  };
  const openLesson = async (moduleId) => {
    const module = state.modules.find((item) => Number(item.module_id) === Number(moduleId));
    if (!module) return;
    openModal('<div class="learning-loading"><span class="learning-loading-mark">SA</span><h2>Membuka materi </h2><p>Menyiapkan bahan belajar dan kuis dari kurikulum jenjangmu.</p></div>');
    try {
      const lesson = await api(`modules/${Number(moduleId)}`);
      await api(`modules/${Number(moduleId)}/start`, {}, 'POST');
      const contentCards = lesson.contents.map((content, index) => `<article class="learning-content-card"><div class="learning-content-meta"><span>${featureIcon(content.content_type === 'STORY' || content.content_type === 'COMIC' ? 'book' : content.content_type === 'GAME' ? 'target' : 'shield')}</span><small>${escapeHTML(content.category_name || 'SAHABAT LEARN')} - BAGIAN ${index + 1}</small></div><h3>${escapeHTML(content.title)}</h3><div class="learning-content-body">${escapeHTML(content.content_body || '').replace(/\r?\n/g, '<br>')}</div></article>`).join('');
      const quiz = lesson.quiz;
      const questions = quiz.questions.map((question, index) => `<fieldset class="learning-question"><legend><span>${String(index + 1).padStart(2, '0')}</span>${escapeHTML(question.question_text)}</legend><div>${question.options.map((option) => `<label class="learning-option"><input type="radio" name="question_${Number(question.question_id)}" value="${Number(option.option_id)}"><span>${escapeHTML(option.option_text)}</span></label>`).join('')}</div></fieldset>`).join('');
      openModal(`<div class="learning-modal"><div class="learning-modal-head"><span class="learning-modal-icon">${featureIcon('book')}</span><div><div class="modal-eyebrow">SAHABAT LEARN - MODUL ${String(module.sequence_no).padStart(2, '0')}</div><h2>${escapeHTML(module.module_title)}</h2><p>${escapeHTML(module.module_description)}</p></div></div><div class="learning-content-stack">${contentCards}</div><div class="learning-quiz-heading"><span class="role-eyebrow">CEK PEMAHAMAN</span><h3>${escapeHTML(quiz.title)}</h3><p>Jawab semua soal. Nilai kelulusan modul ini ${Number(quiz.passing_score)}%. Kamu bisa mencoba lagi bila belum lulus.</p></div><form id="learningQuizForm" data-module-id="${Number(moduleId)}" data-quiz-id="${Number(quiz.quiz_id)}">${questions}<div class="learning-form-actions"><span class="learning-attempt-note">${Number(lesson.attempt_count)} percobaan - nilai terbaik ${Number(lesson.best_score)}%</span><button class="button button-primary" type="submit">Periksa jawabanku <span aria-hidden="true">&rarr;</span></button></div></form></div>`);
      hydrate(await api('bootstrap'));
    } catch (error) { closeModal(); toast(error.message); }
  };

  const loadMissionReviews = async () => {
    openModal('<div class="learning-loading"><span class="learning-loading-mark">SA</span><h2>Memuat refleksi </h2><p>Memeriksa pengajuan siswa dalam cakupan institusimu.</p></div>');
    try {
      const result = await api('mission-submissions');
      const submissions = result.submissions || [];
      const cards = submissions.map((submission) => `<article class="mission-review-card" data-review-card="${Number(submission.submission_id)}"><div class="mission-review-card-head"><div><h3>${escapeHTML(submission.mission_title)}</h3><small>${escapeHTML(submission.full_name)} - ${escapeHTML(submission.class_name)}</small></div><span class="role-eyebrow">REFLEKSI SISWA</span></div><p>${escapeHTML(submission.submission_note || '')}</p><label class="learning-form-label">Catatan pendamping (wajib untuk revisi)<textarea class="mission-review-note" maxlength="1000" placeholder="Tulis arahan yang spesifik, suportif, dan aman."></textarea></label><div class="mission-review-actions"><button data-review-submission="${Number(submission.submission_id)}" data-decision="REJECTED">Tolak</button><button data-review-submission="${Number(submission.submission_id)}" data-decision="REVISION_REQUIRED">Minta perbaikan</button><button data-review-submission="${Number(submission.submission_id)}" data-decision="APPROVED">Setujui misi</button></div></article>`).join('');
      openModal(`<div class="modal-eyebrow">VERIFIKASI - AKSES PENDAMPING</div><h2>Tinjau refleksi misi</h2><p>Nilai aksi positif dan keselamatannya. Jangan meminta nama korban, kronologi, foto, atau siswa menghadapi pihak lain.</p><div class="mission-review-list">${cards || '<div class="mission-review-empty">Belum ada refleksi misi yang menunggu verifikasi.</div>'}</div>`);
    } catch (error) { closeModal(); toast(error.message); }
  };
  const reviewMission = async (button) => {
    const card = button.closest('[data-review-card]');
    const note = card?.querySelector('.mission-review-note')?.value.trim() || '';
    const decision = button.dataset.decision;
    if (decision !== 'APPROVED' && note.length < 5) { toast('Tuliskan arahan singkat dan suportif sebelum meminta perbaikan atau menolak.'); return; }
    button.disabled = true;
    try {
      await api(`mission-submissions/${Number(button.dataset.reviewSubmission)}`, { decision, note }, 'PATCH');
      hydrate(await api('bootstrap'));
      toast(decision === 'APPROVED' ? 'Misi diverifikasi.' : 'Umpan balik tersimpan.');
      await loadMissionReviews();
    } catch (error) { button.disabled = false; toast(error.message); }
  };

  document.getElementById('todayDate').textContent = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }).format(new Date());
  document.getElementById('welcomeDate').textContent = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()).toLocaleUpperCase('id-ID');
  document.querySelectorAll('.nav-item').forEach((el) => el.addEventListener('click', () => go(el.dataset.view)));
  document.querySelectorAll('[data-view-go]').forEach((el) => el.addEventListener('click', () => go(el.dataset.viewGo)));
  document.addEventListener('click', (event) => {
    const target = event.target.closest('[data-view-go]');
    if (target) go(target.dataset.viewGo);
  });
  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-activity-series]');
    if (!button) return;
    const card = button.closest('.activity-chart-card');
    if (card) drawActivityPlot(card, button.dataset.activitySeries);
  });
  document.querySelectorAll('[data-action="report"]').forEach((el) => el.addEventListener('click', () => go('lapor')));
  document.getElementById('mobileMenu').addEventListener('click', () => document.getElementById('sidebar').classList.toggle('open'));
  document.querySelector('.notification')?.addEventListener('click', (event) => {
    event.stopPropagation();
    const panel = document.getElementById('notificationPanel');
    if (panel) panel.hidden = !panel.hidden;
  });
  const profileTrigger = document.getElementById('profileTrigger');
  const profileDropdown = document.getElementById('profileDropdown');
  profileTrigger?.addEventListener('click', (event) => {
    event.stopPropagation();
    profileDropdown.hidden = !profileDropdown.hidden;
    profileTrigger.setAttribute('aria-expanded', String(!profileDropdown.hidden));
  });
  document.getElementById('editProfileButton')?.addEventListener('click', () => {
    profileDropdown.hidden = true;
    profileTrigger?.setAttribute('aria-expanded', 'false');
    openProfileEditor();
  });
  document.addEventListener('click', (event) => {
    if (!event.target.closest('.profile-anchor') && profileDropdown && !profileDropdown.hidden) {
      profileDropdown.hidden = true;
      profileTrigger?.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('click', async (event) => {
    if (!event.target.closest('.notification-panel') && !event.target.closest('.notification')) {
      const panel = document.getElementById('notificationPanel'); if (panel) panel.hidden = true;
    }
    if (event.target.closest('[data-notification-read]')) {
      try {
        await api('notifications/read', {}, 'POST');
        const data = await api('bootstrap'); hydrate(data);
        document.getElementById('notificationPanel').hidden = false;
      } catch (error) { toast(error.message); }
    }
  });
  document.getElementById('modalClose').addEventListener('click', closeModal);
  document.getElementById('modalBackdrop').addEventListener('click', (event) => { if (event.target.id === 'modalBackdrop') closeModal(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeModal(); });
  document.getElementById('caseRows')?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-case-id]');
    if (button) openCase(button.dataset.caseId);
  });
  document.getElementById('caseStatusFilter')?.addEventListener('change', renderCases);
  document.getElementById('caseSearch')?.addEventListener('input', renderCases);
  document.getElementById('refreshCases')?.addEventListener('click', loadCases);
  document.addEventListener('submit', async (event) => {
    const roleForm = event.target.closest('#rolePermissionsForm');
    if (roleForm) {
      event.preventDefault();
      const roleId = Number(roleForm.querySelector('#managedRole')?.value);
      const permission_ids = [...roleForm.querySelectorAll('input[name="permission_ids"]:checked')].map((input) => Number(input.value));
      try {
        await api(`management/roles/${roleId}/permissions`, { permission_ids }, 'PUT');
        toast('Matriks izin tersimpan dan tercatat.');
        await loadManagement();
      } catch (error) { toast(error.message); }
      return;
    }
    const managementForm = event.target.closest('[data-management-form]');
    if (managementForm) {
      event.preventDefault();
      const data = Object.fromEntries(new FormData(managementForm).entries());
      try {
        if (managementForm.dataset.endpoint === 'management/surveys-question') {
          const surveyId = Number(data.survey_id);
          delete data.survey_id;
          await api(`management/surveys/${surveyId}/questions`, data, 'POST');
        } else if (managementForm.dataset.endpoint === 'management/quizzes-question') {
          const quizId = Number(data.quiz_id);
          delete data.quiz_id;
          await api(`management/quizzes/${quizId}/questions`, data, 'POST');
        } else if (managementForm.dataset.endpoint === 'management/quiz-options') {
          const questionId = Number(data.question_id);
          delete data.question_id;
          await api(`management/quiz-questions/${questionId}/options`, data, 'POST');
        } else await api(managementForm.dataset.endpoint, data, 'POST');
        toast('Data pengelolaan tersimpan dan tercatat.');
        await loadManagement();
        await api('bootstrap').then(hydrate);
      } catch (error) { toast(error.message); }
      return;
    }
    const institutionForm = event.target.closest('.management-institution-status');
    if (institutionForm) {
      event.preventDefault();
      const data = new FormData(institutionForm);
      try {
        await api(`management/institutions/${Number(institutionForm.dataset.institutionId)}`, { status: data.get('status') }, 'PATCH');
        toast('Status institusi diperbarui dan tercatat.');
        await loadManagement();
      } catch (error) { toast(error.message); }
      return;
    }
    const userStatusForm = event.target.closest('.management-user-status');
    if (userStatusForm) {
      event.preventDefault();
      const data = new FormData(userStatusForm);
      const payload = { account_status: data.get('account_status') };
      if (data.has('user_type')) payload.user_type = data.get('user_type');
      if (data.has('consent_status')) payload.consent_status = data.get('consent_status');
      try {
        await api(`management/users/${Number(userStatusForm.dataset.userId)}`, payload, 'PATCH');
        toast('Status dan penempatan role tersimpan.');
        await loadManagement();
      } catch (error) { toast(error.message); }
      return;
    }
    const assignmentForm = event.target.closest('#caseAssignmentForm');
    if (assignmentForm) {
      event.preventDefault();
      const data = new FormData(assignmentForm);
      try {
        await api(`cases/${Number(assignmentForm.dataset.caseId)}/assignment`, { officer_id: Number(data.get('officer_id')), note: data.get('note') }, 'POST');
        closeModal();
        toast('Penugasan kasus tersimpan dan tercatat pada riwayat.');
        await loadCases();
      } catch (error) { toast(error.message); }
      return;
    }
    const supportForm = event.target.closest('#supportSessionForm');
    if (supportForm) {
      event.preventDefault();
      const data = new FormData(supportForm);
      try {
        await api(`cases/${Number(supportForm.dataset.caseId)}/support-sessions`, Object.fromEntries(data.entries()), 'POST');
        toast('Catatan pendampingan rahasia tersimpan.');
        await openCase(supportForm.dataset.caseId);
      } catch (error) { toast(error.message); }
      return;
    }
    const safetyForm = event.target.closest('#safetyAssessmentForm');
    if (safetyForm) {
      event.preventDefault();
      const data = Object.fromEntries(new FormData(safetyForm).entries());
      try {
        await api(`cases/${Number(safetyForm.dataset.caseId)}/safety-assessments`, data, 'POST');
        toast('Asesmen keselamatan rahasia tersimpan.');
        await openCase(safetyForm.dataset.caseId);
      } catch (error) { toast(error.message); }
      return;
    }
    const referralForm = event.target.closest('#caseReferralForm');
    if (referralForm) {
      event.preventDefault();
      const data = new FormData(referralForm);
      try {
        await api(`cases/${Number(referralForm.dataset.caseId)}/referrals`, Object.fromEntries(data.entries()), 'POST');
        toast('Rujukan tersimpan dan tercatat.');
        await openCase(referralForm.dataset.caseId);
      } catch (error) { toast(error.message); }
      return;
    }
    const form = event.target.closest('#caseUpdateForm');
    if (!form) return;
    event.preventDefault();
    const data = new FormData(form);
    try {
      await api(`cases/${Number(form.dataset.caseId)}`, { status: data.get('status'), note: data.get('note') }, 'PATCH');
      closeModal();
      toast('Catatan penanganan tersimpan dan masuk ke riwayat tim.');
      await loadCases();
    } catch (error) { toast(error.message); }
  });

  document.querySelectorAll('[data-action="card"]').forEach((el) => el.addEventListener('click', () => {
    if (!state.ambassador) {
      openModal('<div class="modal-eyebrow">SAHABAT AMBASSADOR - DEKLARASI</div><h2>Mulai perjalanan duta</h2><p>Setelah menyelesaikan modul pengenalan, nyatakan komitmen untuk tidak merundung, menghargai perbedaan, mendukung teman dengan aman, dan mencari bantuan orang dewasa tepercaya.</p><div class="scenario-question">Untuk peserta anak, ajak guru atau wali mendampingi deklarasi dan seluruh kegiatan. Duta tidak bertugas menyelidiki atau menghadapi siapa pun.</div><div class="modal-choices"><label class="modal-choice"><input type="checkbox" id="ambassadorAgreement"> Saya sudah membaca dan ingin menyatakan komitmen</label></div><button class="button button-primary" data-join-ambassador>Nyatakan komitmen <span aria-hidden="true">&rarr;</span></button>');
      return;
    }
    const credentials = (state.ambassador_credentials || []).map((credential) => `<div class="credential-row"><span>${credential.credential_type === 'CERTIFICATE' ? 'Sertifikat digital' : 'Kartu Duta digital'}</span><strong>${escapeHTML(credential.credential_number)}</strong></div>`).join('');
    openModal(`<div class="modal-eyebrow">PROFIL DUTA ANTI-PERUNDUNGAN</div><h2>Perjalanan Duta Sahabat</h2><p>Status ini mencerminkan capaian edukasi, bukan jaminan perilaku seseorang selalu sempurna.</p><div class="card-preview"><small>SAHABAT AI - KARTU DUTA</small><strong>${escapeHTML(state.user.name)}</strong><span>${escapeHTML(state.ambassador.level_name)} - ${escapeHTML(state.user.institution || 'SAHABAT AI')}</span><span>Nomor ${escapeHTML(state.ambassador.ambassador_number)}</span><div>${Number(state.ambassador.overall_score || 0)}%</div></div><div class="credential-list">${credentials || '<p class="credential-pending">Kartu dan sertifikat terbit setelah seluruh modul wajib selesai dan skor kompetensi gabungan mencapai minimal 75.</p>'}</div><button class="button button-primary credential-print-button" type="button" data-action="print-credential" ${credentials ? "" : "disabled"}>Cetak / simpan kartu &amp; sertifikat</button><div class="ambassador-commitment-note"><strong>Komitmen tercatat</strong><span>${escapeHTML(state.ambassador_commitment?.commitment_text || 'Terus belajar, menghargai sesama, dan mencari bantuan yang aman.')}</span></div>`);
  }));
  document.addEventListener('click', async (event) => {
    const activateQuiz = event.target.closest('[data-quiz-activate]');
    if (activateQuiz) {
      try {
        await api(`management/quizzes/${Number(activateQuiz.dataset.quizActivate)}/activate`, {}, 'POST');
        toast('Kuis aktif. Kuis lain pada modul yang sama dinonaktifkan.');
        await loadManagement();
      } catch (error) { toast(error.message); }
    }
    const claimEscalation = event.target.closest('[data-ai-escalation-claim]');
    const resolveEscalation = event.target.closest('[data-ai-escalation-resolve]');
    if (claimEscalation || resolveEscalation) {
      const button = claimEscalation || resolveEscalation;
      const escalationId = Number(button.dataset.aiEscalationClaim || button.dataset.aiEscalationResolve);
      try {
        await api(`ai-escalations/${escalationId}/${claimEscalation ? 'claim' : 'resolve'}`, {}, 'POST');
        toast(claimEscalation ? 'Eskalasi ditugaskan kepadamu.' : 'Eskalasi ditandai selesai.');
        await loadAiEscalations();
      } catch (error) { toast(error.message); }
    }
    const campaignButton = event.target.closest('[data-campaign-join]');
    if (campaignButton) {
      try {
        await api(`campaigns/${Number(campaignButton.dataset.campaignJoin)}/join`, {}, 'POST');
        hydrate(await api('bootstrap'));
        toast('Kamu sudah terdaftar sebagai peserta kampanye.');
      } catch (error) { toast(error.message); }
    }
    if (event.target.closest('[data-action="review-missions"]')) await loadMissionReviews();
    if (event.target.closest('[data-action="print-credential"]')) { document.body.classList.add('printing-credential'); window.print(); setTimeout(() => document.body.classList.remove('printing-credential'), 800); }
    const reviewButton = event.target.closest('[data-review-submission]');
    if (reviewButton) await reviewMission(reviewButton);
    const mission = event.target.closest('[data-mission-id]');
    if (mission) openMission(mission.dataset.missionId);
    if (event.target.closest('[data-join-ambassador]')) {
      if (!document.getElementById('ambassadorAgreement')?.checked) { toast('Centang komitmen sebelum melanjutkan.'); return; }
      try {
        await api('join_ambassador', {}, 'POST');
        closeModal();
        hydrate(await api('bootstrap'));
        toast('Komitmen tercatat. Lanjutkan pembelajaran dan evaluasi bersama pendamping.');
      } catch (error) { toast(error.message); }
    }
    const competencyAction = event.target.closest('[data-competency-index]');
    if (competencyAction) {
      const modulesByCompetency = [[1], [2, 3], [4], [5], [6]];
      const sequenceNumbers = modulesByCompetency[Number(competencyAction.dataset.competencyIndex)] || [];
      const next = state.modules.find((module) => sequenceNumbers.includes(Number(module.sequence_no)) && (module.enrollment_status !== 'COMPLETED' || !module.quiz_passed));
      if (next) { go('belajar'); openLesson(next.module_id); }
      else toast('Belum ada modul untuk kompetensi ini. Kamu tetap bisa belajar dari jalur SAHABAT Learn.');
    }
    if (event.target.closest('[data-action="scenario"]')) {
      const next = state.modules.find((item) => item.enrollment_status !== 'COMPLETED' || !item.quiz_passed);
      if (next) { go('belajar'); openLesson(next.module_id); }
      else { go('belajar'); toast('Kurikulum wajib selesai. Tinjau progres kompetensi dan tanyakan langkah pengukuhan kepada pendamping.'); }
    }
    if (event.target.closest('[data-close-modal]')) closeModal();
  });

  document.addEventListener('submit', async (event) => {
    const missionForm = event.target.closest('#missionReflectionForm');
    if (missionForm) {
      event.preventDefault();
      const reflection = new FormData(missionForm).get('reflection')?.toString().trim() || '';
      if (reflection.length < 10) { toast('Tulis refleksi singkat minimal 10 karakter.'); return; }
      await submitMission(missionForm.dataset.missionId, reflection);
      return;
    }
    const quizForm = event.target.closest('#learningQuizForm');
    if (!quizForm) return;
    event.preventDefault();
    const fieldsets = [...quizForm.querySelectorAll('.learning-question')];
    const answers = fieldsets.map((fieldset) => {
      const selected = fieldset.querySelector('input[type="radio"]:checked');
      return selected ? { question_id: Number(selected.name.replace('question_', '')), option_id: Number(selected.value) } : null;
    });
    if (answers.some((answer) => !answer)) { toast('Jawab semua pertanyaan sebelum mengirim kuis.'); return; }
    const submitButton = quizForm.querySelector('button[type="submit"]');
    if (submitButton) { submitButton.disabled = true; submitButton.textContent = 'Memeriksa jawaban '; }
    try {
      const result = await api(`modules/${Number(quizForm.dataset.moduleId)}/attempts`, { quiz_id: Number(quizForm.dataset.quizId), answers }, 'POST');
      const data = await api('bootstrap');
      hydrate(data);
      const next = state.modules.find((item) => item.enrollment_status !== 'COMPLETED' || !item.quiz_passed);
      const competencyFeedback = (result.feedback || []).map((item, index) => `<div class="learning-result-row ${item.correct ? 'correct' : 'incorrect'}"><span>${featureIcon(item.correct ? 'check' : 'info')}</span><p><strong>Soal ${index + 1}</strong><small>${escapeHTML(item.message || '')}</small></p></div>`).join('');
      const credentials = result.ambassador?.qualified ? '<div class="learning-qualification"><strong>Kriteria Duta Sahabat terpenuhi.</strong><span>Kamu telah menyelesaikan modul wajib dan memenuhi nilai kompetensi gabungan minimal 75. Kartu digital dan sertifikat tersedia di profil Duta.</span></div>' : '';
      const title = result.passed ? 'Bagus, modul ini tuntas.' : 'Belum mencapai nilai kelulusan.';
      const action = next && result.passed ? `<button class="button button-primary" data-open-next-module="${Number(next.module_id)}">Lanjut ke modul berikutnya <span aria-hidden="true">&rarr;</span></button>` : '<button class="button button-primary" data-close-modal>Tutup</button>';
      openModal(`<div class="learning-result"><span class="learning-result-score ${result.passed ? 'passed' : 'retry'}">${Number(result.score)}%</span><div class="modal-eyebrow">HASIL KUIS - ${Number(result.correct_count)}/${Number(result.question_count)} BENAR</div><h2>${title}</h2><p>${result.passed ? `Nilai terbaikmu untuk modul ini ${Number(state.modules.find((item) => Number(item.module_id) === Number(quizForm.dataset.moduleId))?.best_quiz_score || result.score)}%.` : `Kamu perlu ${Number(result.passing_score)}% untuk menuntaskan modul. Materi tetap terbuka untuk dipelajari ulang.`}</p><div class="learning-result-list">${competencyFeedback}</div>${credentials}${action}</div>`);
    } catch (error) {
      if (submitButton) { submitButton.disabled = false; submitButton.textContent = 'Periksa jawabanku'; }
      toast(error.message);
    }
  });

  document.addEventListener('click', (event) => {
    const nextModule = event.target.closest('[data-open-next-module]');
    if (!nextModule) return;
    const moduleId = Number(nextModule.dataset.openNextModule);
    go('belajar');
    openLesson(moduleId);
  });
  document.getElementById('lessonList').addEventListener('click', async (event) => {
    const row = event.target.closest('[data-module-id]');
    if (!row) return;
    openLesson(row.dataset.moduleId);
  });

  document.querySelectorAll('.radio-card input').forEach((input) => input.addEventListener('change', () => {
    document.querySelectorAll('.radio-card').forEach((card) => card.classList.toggle('selected', card.contains(input) && input.checked));
  }));
  document.querySelectorAll('input[name="privacy"]').forEach((input) => input.addEventListener('change', () => {
    document.querySelectorAll('.privacy-choice label').forEach((label) => label.style.borderColor = label.contains(input) && input.checked ? '#b8cdb9' : '');
  }));

  document.getElementById('reportForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const categoryId = Number(document.getElementById('incidentType').value);
    const narrative = document.getElementById('incidentStory').value.trim();
    if (!categoryId || narrative.length < 5) { toast('Pilih jenis kejadian dan ceritakan seperlunya.'); return; }
    const modeValue = document.querySelector('input[name="privacy"]:checked').value;
    const safetyConcern = document.querySelector('input[name="safety"]:checked').value === 'yes';
    try {
      const reportData = new FormData();
      reportData.set('category_id', String(categoryId));
      reportData.set('narrative', narrative);
      reportData.set('mode', modeValue);
      reportData.set('reporter_type', document.querySelector('input[name="reporter"]:checked').value);
      reportData.set('incident_date', document.getElementById('incidentDate').value);
      reportData.set('location', document.getElementById('incidentLocation').value.trim());
      reportData.set('safety_concern', safetyConcern ? '1' : '0');
      const evidence = document.getElementById('reportEvidence').files[0];
      if (evidence) reportData.set('evidence', evidence);
      const result = await api('submit_report', reportData, 'POST');
      document.getElementById('incidentStory').value = '';
      document.getElementById('incidentDate').value = '';
      document.getElementById('incidentLocation').value = '';
      document.getElementById('reportEvidence').value = '';
      const urgentReminder = safetyConcern ? 'Karena kamu menyatakan ada bahaya langsung, cari orang dewasa tepercaya di dekatmu sekarang. Jangan menunggu proses aplikasi.' : 'Jika keselamatanmu terancam, segera cari orang dewasa tepercaya di dekatmu.';
      const privacyLabel = { ANONYMOUS: 'Anonim', CONFIDENTIAL: 'Rahasia', IDENTIFIED: 'Dengan identitas' }[modeValue];
      openModal(`<div class="report-success"><span class="success-icon">${featureIcon('check')}</span><div class="modal-eyebrow">LAPORAN DITERIMA</div><h2>Terima kasih sudah bercerita.</h2><p>Petugas berwenang di institusimu akan meninjau laporan. AI tidak menetapkan kesimpulan atau kesalahan seseorang.</p><div class="tracking-status"><strong>Kode laporan: ${escapeHTML(result.report_number)}</strong><span>Mode identitas: ${privacyLabel} - Status: Diterima</span></div><p style="font-size:8px;margin-top:11px">Simpan kode rahasia ini. Siapa pun yang memiliki kode dapat melihat status laporan.</p><p style="font-size:9px;color:#9d5f50">${urgentReminder}</p><button class="button button-primary" data-close-modal>Baik, terima kasih</button></div>`);
    } catch (error) { toast(error.message); }
  });

  renderStaticIcons();
  document.getElementById('trackingForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const result = await api('track_report', { report_number: document.getElementById('trackingCode').value.trim() }, 'POST');
      const status = String(result.status || 'SUBMITTED').toUpperCase();
      const stage = status === 'RESOLVED' || status === 'CLOSED' ? 3 : ['IN_PROGRESS', 'REFERRED', 'MONITORING'].includes(status) ? 2 : ['UNDER_REVIEW', 'NEED_INFORMATION'].includes(status) ? 1 : 0;
      const statusNames = { SUBMITTED: 'Laporan diterima', UNDER_REVIEW: 'Sedang ditinjau', NEED_INFORMATION: 'Petugas memerlukan informasi', IN_PROGRESS: 'Tindak lanjut berjalan', REFERRED: 'Dirujuk ke pendamping', MONITORING: 'Dalam pemantauan', RESOLVED: 'Selesai ditangani', CLOSED: 'Laporan ditutup' };
      const steps = ['Diterima', 'Peninjauan petugas', 'Tindak lanjut', 'Selesai'];
      const timeline = steps.map((label, index) => `<li class="${index < stage ? 'complete' : index === stage ? 'current' : ''}"><span>${index < stage ? featureIcon('check') : String(index + 1).padStart(2, '0')}</span><div><strong>${label}</strong>${index === stage ? '<small>Tahap saat ini</small>' : ''}</div></li>`).join('');
      openModal(`<div class="modal-eyebrow">SAHABAT REPORT - STATUS</div><h2>Status laporan</h2><div class="tracking-status"><strong>${escapeHTML(statusNames[status] || 'Status diperbarui')}</strong><span>Diterima ${escapeHTML(result.submitted_at)}</span></div><ol class="tracking-timeline" aria-label="Tahap penanganan laporan">${timeline}</ol><p style="margin-top:12px">Detail kejadian hanya tersedia bagi petugas yang berwenang.</p><button class="button button-primary" data-close-modal>Tutup</button>`);
    } catch (error) { toast(error.message); }
  });

  const chatForm = document.getElementById('chatForm');
  const sendChat = (message) => {
    const text = message.trim();
    if (!text) return;
    const messages = document.getElementById('chatMessages');
    const user = document.createElement('div'); user.className = 'chat-message user-message';
    const bubble = document.createElement('div');
    const p = document.createElement('p'); p.textContent = text;
    const time = document.createElement('small'); time.textContent = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(new Date());
    bubble.append(p, time); user.append(bubble); messages.append(user);
    messages.querySelector('.suggestion-label')?.remove(); messages.querySelector('.suggestions')?.remove();
    const reply = document.createElement('div'); reply.className = 'chat-message bot-message';
    const icon = document.createElement('span'); icon.className = 'bot-avatar'; icon.innerHTML = featureIcon('message');
    const replyBubble = document.createElement('div'); const response = document.createElement('p');
    response.textContent = /darurat|bahaya|takut|disakiti|dipukul|terancam|melukai/i.test(text)
      ? 'Jika ada bahaya sekarang, segera cari orang dewasa tepercaya di dekatmu. Kamu bisa bicara kepada guru, keluarga, atau petugas sekolah. Jangan menunggu aplikasi jika keselamatanmu terancam.'
      : /bantu|teman|dikucil|saksi/i.test(text)
        ? 'Dengarkan dan tunjukkan bahwa temanmu tidak sendirian. Jangan menyebarkan cerita atau bukti. Jika aman, ajak teman bicara kepada orang dewasa tepercaya seperti guru BK atau wali kelas.'
        : 'Terima kasih sudah bercerita. Respons di prototipe ini adalah contoh panduan, bukan jawaban dari AI atau psikolog. Untuk situasi nyata, bicaralah dengan orang dewasa tepercaya atau petugas.';
    const replyTime = document.createElement('small'); replyTime.textContent = 'Contoh respons   bukan layanan AI';
    replyBubble.append(response, replyTime); reply.append(icon, replyBubble); messages.append(reply); messages.scrollTop = messages.scrollHeight;
  };
  chatForm.addEventListener('submit', (event) => { event.preventDefault(); const input = document.getElementById('chatInput'); sendChat(input.value); input.value = ''; });
  document.querySelectorAll('[data-prompt]').forEach((button) => button.addEventListener('click', () => sendChat(button.dataset.prompt)));

  clearDemoValues();
  if (location.protocol === 'file:') return;
  api('bootstrap').then(hydrate).catch((error) => {
    if (error.message !== 'Silakan masuk kembali.') toast(`${error.message} Buka situs melalui Laragon dan pastikan MySQL aktif.`);
  });
})();
