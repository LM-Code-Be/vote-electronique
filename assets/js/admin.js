/*-----------------------------------------------------------
 |  admin.js — Back-office (multi-pages)
 *-----------------------------------------------------------*/
(() => {
    const basePath = (window.APP_BASE_PATH || '').replace(/\/$/, '');
    const apiBase = `${basePath}/api`;
    const apiUrl = (path) => `${apiBase}/${String(path).replace(/^\/+/, '')}`;
    const csrfToken = window.CSRF_TOKEN || '';

    const toast = (msg, type = 'info') => {
        const icon = type === 'success' ? 'check-circle' :
            type === 'error' ? 'x-circle' :
                'info';
        const tpl = `
        <div class="toast align-items-center text-bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-${icon} me-2"></i>${msg}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>`;
        const zone = document.getElementById('toast-zone');
        if (!zone || !window.bootstrap?.Toast) {
            alert(msg);
            return;
        }
        zone.insertAdjacentHTML('beforeend', tpl);
        const el = zone.lastElementChild;
        if (!el) return;
        new bootstrap.Toast(el, { delay: 3000 }).show();
    };

    const fetchJson = async (path, opt = {}) => {
        opt.headers = opt.headers || {};
        if (opt.method && opt.method !== 'GET') {
            opt.headers['X-CSRF-Token'] = csrfToken;
        }
        const res = await fetch(apiUrl(path), opt);
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.error) {
            throw new Error(data.error || `HTTP ${res.status}`);
        }
        return data;
    };

    /* ---------- DASHBOARD --------- */
    if ($('#chart-results').length) {
        let chart;
        const loadDash = async () => {
            const d = await fetchJson('votes?stats=1');
            $('#stat-total-votes').text(d.totalVotes);
            $('#stat-participation').text(`${d.participationRate}%`);
            $('#stat-candidates').text(d.totalCandidates);

            chart?.destroy();
            chart = new Chart(document.getElementById('chart-results'), {
                type: 'bar',
                data: {
                    labels: d.chart.map(e => e.label),
                    datasets: [{ data: d.chart.map(e => e.count) }],
                },
                options: { plugins: { legend: { display: false } } },
            });

            $('#table-recent-votes').html(d.recentVotes.map(r => `
                <tr><td>${new Date(r.voted_at).toLocaleString()}</td><td>${r.first_name} ${r.last_name}</td><td>${r.full_name}</td></tr>`).join(''));
        };

        loadDash().catch(e => toast(e.message, 'error'));
        setInterval(() => loadDash().catch(() => { }), 15000);
    }

    /* ---------- CANDIDATS --------- */
    if ($('#dt-candidates').length) {
        let dtC;
        const listC = async () => {
            const list = await fetchJson('candidates');
            const rows = list.map(c => `
                <tr>
                    <td><img src="${c.photo_path || 'https://via.placeholder.com/60'}" class="rounded" width="60"></td>
                    <td>${c.full_name}</td>
                    <td>${(c.biography || '').slice(0, 100)}</td>
                    <td>${c.vote_count || 0}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-danger btn-del" data-id="${c.id}"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`).join('');

            dtC?.destroy();
            $('#dt-candidates tbody').html(rows);
            dtC = $('#dt-candidates').DataTable({ order: [[1, 'asc']] });
        };

        listC().catch(e => toast(e.message, 'error'));

        $('#form-candidate').on('submit', async (e) => {
            e.preventDefault();

            const name = $('#cand-name').val().trim();
            if (!name) return toast('Nom requis', 'error');

            const file = $('#cand-photo')[0].files[0];
            let photoPath = '';

            try {
                if (file) {
                    const fd = new FormData();
                    fd.append('file', file);
                    const res = await fetchJson('upload', { method: 'POST', body: fd });
                    photoPath = res.path || '';
                }

                await fetchJson('candidates', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ full_name: name, biography: $('#cand-bio').val(), photo_path: photoPath }),
                });

                await listC();
                toast('Candidat ajouté', 'success');
                const modalEl = document.getElementById('modal-candidate');
                if (modalEl && window.bootstrap?.Modal) {
                    (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).hide();
                }
                e.target.reset();
            } catch (err) {
                toast(err.message || String(err), 'error');
            }
        });

        $(document).on('click', '.btn-del', async function () {
            const id = $(this).data('id');
            if (!confirm('Supprimer ?')) return;
            try {
                await fetchJson(`candidates?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
                await listC();
                toast('Supprimé', 'success');
            } catch (err) {
                toast(err.message || String(err), 'error');
            }
        });
    }

    /* ---------- ÉLECTEURS --------- */
    if ($('#dt-voters').length) {
        let dtV;
        const listV = async () => {
            const list = await fetchJson('voters');
            const rows = list.map(v => `
                <tr><td>${v.first_name}</td><td>${v.last_name}</td><td>${v.email}</td><td>${v.department}</td><td>${v.has_voted ? 'Oui' : 'Non'}</td></tr>`).join('');
            dtV?.destroy();
            $('#dt-voters tbody').html(rows);
            dtV = $('#dt-voters').DataTable({ order: [[1, 'asc']] });
        };

        listV().catch(e => toast(e.message, 'error'));

        $('#btn-import-voters').on('click', () => $('#file-voters').click());
        $('#file-voters').on('change', async function () {
            const f = this.files[0];
            if (!f) return;
            const fd = new FormData();
            fd.append('file', f);
            try {
                await fetchJson('voters', { method: 'POST', body: fd });
                await listV();
                toast('Import OK', 'success');
            } catch (err) {
                toast(err.message || String(err), 'error');
            } finally {
                this.value = '';
            }
        });
    }

    /* ---------- SETTINGS ---------- */
    if ($('#form-settings').length) {
        $('#form-settings').on('submit', async (e) => {
            e.preventDefault();
            const data = Object.fromEntries(new FormData(e.target).entries());
            data.allow_vote_change = !!data.allow_vote_change;
            try {
                await fetchJson('settings', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data),
                });
                toast('Enregistré', 'success');
            } catch (err) {
                toast(err.message || String(err), 'error');
            }
        });
    }

    /* ---------- LOGS -------------- */
    if ($('#dt-logs').length) {
        fetchJson('logs').then(list => {
            const rows = list.map(l => `
                <tr><td>${new Date(l.created_at).toLocaleString()}</td><td>${l.action_type}</td><td>${l.email || ''}</td><td>${l.details || ''}</td></tr>`).join('');
            $('#dt-logs').DataTable({ data: [], order: [[0, 'desc']] }).destroy();
            $('#dt-logs tbody').html(rows);
            $('#dt-logs').DataTable({ order: [[0, 'desc']] });
        }).catch(e => toast(e.message, 'error'));
    }

    /* ---------- ADMINS ------------ */
    if ($('#dt-admin-users').length) {
        let dtA;
        let cache = [];

        const resetForm = () => {
            $('#admin-id').val('');
            $('#admin-username').val('');
            $('#admin-role').val('admin');
            $('#admin-active').prop('checked', true);
            $('#admin-password').val('');
        };

        const openForCreate = () => {
            resetForm();
            $('#modal-admin-user .modal-title').text('Nouvel admin');
        };

        const openForEdit = (id) => {
            const u = cache.find(x => String(x.id) === String(id));
            if (!u) return toast('Admin introuvable', 'error');
            $('#admin-id').val(u.id);
            $('#admin-username').val(u.username);
            $('#admin-role').val(u.role);
            $('#admin-active').prop('checked', !!u.is_active);
            $('#admin-password').val('');
            $('#modal-admin-user .modal-title').text(`Modifier: ${u.username}`);
            const modalEl = document.getElementById('modal-admin-user');
            if (modalEl && window.bootstrap?.Modal) {
                (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
            }
        };

        const listA = async () => {
            cache = await fetchJson('admin-users');
            const rows = cache.map(u => `
                <tr>
                    <td>${u.username}</td>
                    <td><span class="badge text-bg-${u.role === 'superadmin' ? 'primary' : 'secondary'}">${u.role}</span></td>
                    <td>${u.is_active ? 'Oui' : 'Non'}</td>
                    <td>${u.created_at ? new Date(u.created_at).toLocaleString() : ''}</td>
                    <td>${u.last_login_at ? new Date(u.last_login_at).toLocaleString() : ''}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btn-edit-admin" data-id="${u.id}" title="Modifier"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-del-admin" data-id="${u.id}" title="Supprimer"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`).join('');

            dtA?.destroy();
            $('#dt-admin-users tbody').html(rows);
            dtA = $('#dt-admin-users').DataTable({ order: [[0, 'asc']] });
        };

        openForCreate();
        listA().catch(e => toast(e.message, 'error'));

        $('#modal-admin-user').on('show.bs.modal', () => {
            if (!$('#admin-id').val()) openForCreate();
        });

        $(document).on('click', '.btn-edit-admin', function () {
            openForEdit($(this).data('id'));
        });

        $(document).on('click', '.btn-del-admin', async function () {
            const id = $(this).data('id');
            const u = cache.find(x => String(x.id) === String(id));
            if (!u) return toast('Admin introuvable', 'error');
            if (!confirm(`Supprimer ${u.username} ?`)) return;
            try {
                await fetchJson(`admin-users?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
                await listA();
                toast('Admin supprimé', 'success');
            } catch (err) {
                toast(err.message || String(err), 'error');
            }
        });

        $('#form-admin-user').on('submit', async (e) => {
            e.preventDefault();
            const id = $('#admin-id').val();
            const payload = {
                username: $('#admin-username').val().trim(),
                role: $('#admin-role').val(),
                is_active: $('#admin-active').is(':checked'),
            };
            const pwd = $('#admin-password').val();
            if (pwd) payload.password = pwd;

            try {
                if (!id) {
                    if (!payload.password) return toast('Mot de passe requis pour créer', 'error');
                    await fetchJson('admin-users', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    toast('Admin créé', 'success');
                } else {
                    await fetchJson(`admin-users?id=${encodeURIComponent(id)}`, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    toast('Admin mis à jour', 'success');
                }

                const modalEl = document.getElementById('modal-admin-user');
                if (modalEl && window.bootstrap?.Modal) {
                    (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).hide();
                }
                await listA();
                resetForm();
            } catch (err) {
                toast(err.message || String(err), 'error');
            }
        });
    }

    /* ===== ENTERPRISE (enterprise/admin/*) ===== */

    if ($('#ent-stat-elections').length) {
        let votesChart = null;
        const load = async () => {
            const d = await fetchJson('ent-dashboard');
            $('#ent-stat-elections').text(d.stats.elections);
            $('#ent-stat-voters').text(d.stats.voters);
            $('#ent-stat-votes-today').text(d.stats.votesToday);
            $('#ent-stat-open').text(d.stats.open);

            // Chart (optional)
            const ctx = document.getElementById('ent-chart-votes')?.getContext?.('2d');
            if (ctx && window.Chart && Array.isArray(d.votesSeries)) {
                const labels = d.votesSeries.map(x => x.date);
                const values = d.votesSeries.map(x => x.count);
                if (!votesChart) {
                    votesChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Votes',
                                data: values,
                                borderColor: (window.theme?.primary || '#3b7ddd'),
                                backgroundColor: 'rgba(59, 125, 221, 0.15)',
                                fill: true,
                                tension: 0.35,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { ticks: { maxRotation: 0, autoSkip: true } },
                                y: { beginAtZero: true, ticks: { precision: 0 } },
                            },
                        },
                    });
                } else {
                    votesChart.data.labels = labels;
                    votesChart.data.datasets[0].data = values;
                    votesChart.update();
                }
            }

            $('#ent-table-elections').html((d.recentElections || []).map(e => `
                <tr>
                    <td>${e.title}</td>
                    <td><span class="badge text-bg-${e.status === 'PUBLISHED' ? 'success' : e.status === 'CLOSED' ? 'secondary' : 'warning'}">${e.status}</span></td>
                    <td>${new Date(e.start_at).toLocaleString()}</td>
                    <td>${new Date(e.end_at).toLocaleString()}</td>
                </tr>`).join(''));

            $('#ent-table-audit').html((d.recentAudit || []).map(a => `
                <tr>
                    <td>${new Date(a.created_at).toLocaleString()}</td>
                    <td>${a.action}</td>
                    <td>${a.entity_type || ''} ${a.entity_id || ''}</td>
                </tr>`).join(''));
        };
        load().catch(e => toast(e.message, 'error'));
        setInterval(() => load().catch(() => {}), 15000);
    }

    if ($('#dt-ent-roles').length) {
        fetchJson('ent-roles').then(list => {
            const rows = list.map(r => `<tr><td>${r.code}</td><td>${r.label}</td><td>${new Date(r.created_at).toLocaleString()}</td></tr>`).join('');
            $('#dt-ent-roles tbody').html(rows);
            $('#dt-ent-roles').DataTable({ order: [[0, 'asc']] });
        }).catch(e => toast(e.message, 'error'));
    }

    if ($('#dt-ent-groups').length) {
        let dtG;
        let cacheG = [];
        const list = async () => {
            cacheG = await fetchJson('ent-groups');
            const rows = cacheG.map(g => `
                <tr>
                    <td>${g.name}</td>
                    <td>${g.type}</td>
                    <td>${new Date(g.created_at).toLocaleString()}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btn-ent-group-edit" data-id="${g.id}"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-ent-group-del" data-id="${g.id}"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`).join('');
            dtG?.destroy();
            $('#dt-ent-groups tbody').html(rows);
            dtG = $('#dt-ent-groups').DataTable({ order: [[1, 'asc'], [0, 'asc']] });
        };
        list().catch(e => toast(e.message, 'error'));

        const open = (g) => {
            $('#ent-group-id').val(g?.id || '');
            $('#ent-group-name').val(g?.name || '');
            $('#ent-group-type').val(g?.type || 'DEPT');
            $('#modal-group .modal-title').text(g ? `Modifier: ${g.name}` : 'Nouveau groupe');
        };

        $(document).on('click', '.btn-ent-group-edit', function () {
            const id = $(this).data('id');
            const g = cacheG.find(x => String(x.id) === String(id));
            open(g);
            const modalEl = document.getElementById('modal-group');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
        });

        $(document).on('click', '.btn-ent-group-del', async function () {
            const id = $(this).data('id');
            const g = cacheG.find(x => String(x.id) === String(id));
            if (!g) return;
            if (!confirm(`Supprimer ${g.name} ?`)) return;
            try {
                await fetchJson(`ent-groups?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
                toast('Supprimé', 'success');
                await list();
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        $('#form-group').on('submit', async (e) => {
            e.preventDefault();
            const id = $('#ent-group-id').val();
            const payload = { name: $('#ent-group-name').val().trim(), type: $('#ent-group-type').val().trim() };
            try {
                if (!id) {
                    await fetchJson('ent-groups', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Créé', 'success');
                } else {
                    await fetchJson(`ent-groups?id=${encodeURIComponent(id)}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Mis à jour', 'success');
                }
                (bootstrap.Modal.getInstance(document.getElementById('modal-group')) || new bootstrap.Modal(document.getElementById('modal-group'))).hide();
                await list();
            } catch (err) {
                toast(err.message, 'error');
            }
        });
    }

    if ($('#dt-ent-users').length) {
        let dtU;
        let cacheU = [];
        let roles = [];
        let groups = [];

        const loadMeta = async () => {
            const [r, g] = await Promise.all([fetchJson('ent-roles'), fetchJson('ent-groups')]);
            roles = r || [];
            groups = g || [];
            $('#ent-user-roles').html(roles.map(x => `<option value="${x.code}">${x.code}</option>`).join(''));
            $('#ent-user-groups').html(groups.map(x => `<option value="${x.id}">${x.type}: ${x.name}</option>`).join(''));
        };

        const list = async () => {
            cacheU = await fetchJson('ent-users');
            const rows = cacheU.map(u => `
                <tr>
                    <td>${u.username}</td>
                    <td>${u.full_name}</td>
                    <td>${u.email || ''}</td>
                    <td>${u.service || ''}</td>
                    <td><span class="badge text-bg-${(u.user_type || 'INTERNAL') === 'EXTERNAL' ? 'warning' : 'primary'}">${u.user_type || 'INTERNAL'}</span></td>
                    <td>
                        <span class="badge text-bg-${u.status === 'ACTIVE' ? 'success' : u.status === 'SUSPENDED' ? 'warning' : 'secondary'}">${u.status}</span>
                        ${u.must_reset_password ? '<span class="badge text-bg-warning ms-1">RESET</span>' : ''}
                    </td>
                    <td>${(u.roles || []).map(r => `<span class="badge text-bg-${r === 'SUPERADMIN' ? 'primary' : r === 'ADMIN' ? 'info' : r === 'SCRUTATEUR' ? 'secondary' : 'light'} me-1">${r}</span>`).join('')}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btn-ent-user-edit" data-id="${u.id}"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-secondary btn-ent-user-reset" data-id="${u.id}" title="Réinitialiser"><i class="bi bi-key"></i></button>
                        <button class="btn btn-sm btn-outline-secondary btn-ent-user-revoke" data-id="${u.id}" title="Déconnexion globale"><i class="bi bi-box-arrow-right"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-ent-user-del" data-id="${u.id}"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`).join('');
            dtU?.destroy();
            $('#dt-ent-users tbody').html(rows);
            dtU = $('#dt-ent-users').DataTable({ order: [[0, 'asc']] });
        };

        const open = (u) => {
            $('#ent-user-id').val(u?.id || '');
            $('#ent-user-username').val(u?.username || '');
            $('#ent-user-email').val(u?.email || '');
            $('#ent-user-employee-id').val(u?.employee_id || '');
            $('#ent-user-full-name').val(u?.full_name || '');
            $('#ent-user-phone').val(u?.phone || '');
            $('#ent-user-service').val(u?.service || '');
            $('#ent-user-password').val('');
            $('#ent-user-type').val((u?.user_type || 'INTERNAL').toUpperCase());
            $('#ent-user-status').val(u?.status || 'ACTIVE');
            const r = (u?.roles || []);
            $('#ent-user-roles option').prop('selected', false);
            r.forEach(code => $(`#ent-user-roles option[value="${code}"]`).prop('selected', true));
            const g = (u?.groups || []).map(x => String(x.id));
            $('#ent-user-groups option').prop('selected', false);
            g.forEach(id => $(`#ent-user-groups option[value="${id}"]`).prop('selected', true));
            $('#modal-user .modal-title').text(u ? `Modifier: ${u.username}` : 'Nouvel utilisateur');
        };

        loadMeta()
            .then(list)
            .catch(e => toast(e.message, 'error'));

        $(document).on('click', '.btn-ent-user-edit', function () {
            const id = $(this).data('id');
            const u = cacheU.find(x => String(x.id) === String(id));
            if (!u) return;
            open(u);
            const modalEl = document.getElementById('modal-user');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
        });

        $(document).on('click', '.btn-ent-user-del', async function () {
            const id = $(this).data('id');
            const u = cacheU.find(x => String(x.id) === String(id));
            if (!u) return;
            if (!confirm(`Supprimer (soft) ${u.username} ?`)) return;
            try {
                await fetchJson(`ent-users?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
                toast('Supprimé', 'success');
                await list();
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        $(document).on('click', '.btn-ent-user-reset', async function () {
            const id = $(this).data('id');
            const u = cacheU.find(x => String(x.id) === String(id));
            if (!u) return;
            if (!confirm(`Générer un lien de réinitialisation pour ${u.username} ?`)) return;
            try {
                const res = await fetchJson(`ent-users?op=reset_password&id=${encodeURIComponent(id)}`, { method: 'POST' });
                const url = res.reset_url || '';
                if (!url) return toast('Lien indisponible', 'error');
                try {
                    await navigator.clipboard.writeText(url);
                    toast('Lien copié dans le presse-papiers', 'success');
                } catch (_) {
                    // ignore
                }
                window.prompt('Lien de réinitialisation (copie/colle) :', url);
                await list();
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        $(document).on('click', '.btn-ent-user-revoke', async function () {
            const id = $(this).data('id');
            const u = cacheU.find(x => String(x.id) === String(id));
            if (!u) return;
            if (!confirm(`Déconnecter toutes les sessions de ${u.username} ?`)) return;
            try {
                const res = await fetchJson(`ent-users?op=revoke_sessions&id=${encodeURIComponent(id)}`, { method: 'POST' });
                toast(`Sessions révoquées: ${res.revoked ?? 0}`, 'success');
                await list();
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        $('#form-user').on('submit', async (e) => {
            e.preventDefault();
            const id = $('#ent-user-id').val();
            const payload = {
                username: $('#ent-user-username').val().trim(),
                email: $('#ent-user-email').val().trim(),
                employee_id: $('#ent-user-employee-id').val().trim(),
                full_name: $('#ent-user-full-name').val().trim(),
                phone: $('#ent-user-phone').val().trim(),
                service: $('#ent-user-service').val().trim(),
                user_type: $('#ent-user-type').val(),
                status: $('#ent-user-status').val(),
                roles: $('#ent-user-roles').val() || [],
                groups: $('#ent-user-groups').val() || [],
            };
            const pwd = $('#ent-user-password').val();
            if (pwd) payload.password = pwd;
            try {
                if (!id) {
                    if (!payload.password) return toast('Mot de passe requis', 'error');
                    await fetchJson('ent-users', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Créé', 'success');
                } else {
                    await fetchJson(`ent-users?id=${encodeURIComponent(id)}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Mis à jour', 'success');
                }
                (bootstrap.Modal.getInstance(document.getElementById('modal-user')) || new bootstrap.Modal(document.getElementById('modal-user'))).hide();
                await list();
            } catch (err) {
                toast(err.message, 'error');
            }
        });

        $('#ent-btn-import-users').on('click', () => $('#ent-file-users').click());
        $('#ent-btn-export-users').on('click', () => {
            window.location = `${apiBase}/ent-users?format=csv`;
        });
        $('#ent-file-users').on('change', async function () {
            const f = this.files[0];
            if (!f) return;
            const fd = new FormData();
            fd.append('file', f);
            try {
                const res = await fetchJson('ent-users', { method: 'POST', body: fd });
                toast(`Import OK (imported=${res.imported} updated=${res.updated} skipped=${res.skipped})`, 'success');
                await list();
            } catch (err) {
                toast(err.message, 'error');
            } finally {
                this.value = '';
            }
        });
    }

    if ($('#dt-ent-voter-roll').length) {
        let dtVR;
        let electionId = null;
        let cacheVR = [];

        const loadElections = async () => {
            const elections = await fetchJson('ent-elections');
            const opts = (elections || []).map(e => `<option value="${e.id}">${e.id} • ${e.title} (${e.status})</option>`).join('');
            $('#ent-vr-election').html(opts);
            electionId = $('#ent-vr-election').val() || null;
        };

        const renderBanner = (hasSnapshot) => {
            const el = document.getElementById('ent-vr-banner');
            const txt = document.getElementById('ent-vr-banner-text');
            if (!el || !txt) return;
            el.style.display = 'flex';
            txt.textContent = hasSnapshot
                ? 'Snapshot actif : l’éligibilité est figée pour ce scrutin (modifiable ici).'
                : 'Aucun snapshot : l’éligibilité est calculée dynamiquement (groupes + statut).';
        };

        const list = async () => {
            if (!electionId) return;
            const res = await fetchJson(`ent-voter-roll?election_id=${encodeURIComponent(electionId)}`);
            cacheVR = res.rows || [];
            renderBanner(!!res.has_snapshot);

            const rows = cacheVR.map(u => `
                <tr>
                    <td>${u.username}</td>
                    <td>${u.full_name}</td>
                    <td>${u.email || ''}</td>
                    <td>${u.service || ''}</td>
                    <td><span class="badge text-bg-${u.status === 'ACTIVE' ? 'success' : u.status === 'SUSPENDED' ? 'warning' : 'secondary'}">${u.status}</span></td>
                    <td class="text-center">
                        <div class="form-check form-switch d-inline-flex align-items-center m-0">
                            <input class="form-check-input ent-vr-toggle" type="checkbox" data-user-id="${u.id}" ${u.eligible ? 'checked' : ''}>
                        </div>
                    </td>
                </tr>`).join('');

            dtVR?.destroy();
            $('#dt-ent-voter-roll tbody').html(rows);
            dtVR = $('#dt-ent-voter-roll').DataTable({ order: [[0, 'asc']] });
        };

        loadElections()
            .then(list)
            .catch(e => toast(e.message, 'error'));

        $('#ent-vr-election').on('change', async function () {
            electionId = $(this).val() || null;
            await list();
        });

        $('#ent-vr-refresh').on('click', async () => {
            await list();
        });

        $('#ent-vr-export').on('click', () => {
            if (!electionId) return;
            window.location = `${apiBase}/ent-voter-roll?election_id=${encodeURIComponent(electionId)}&format=csv`;
        });

        $('#ent-vr-clear').on('click', async () => {
            if (!electionId) return;
            if (!confirm('Effacer le snapshot ? (l’éligibilité redeviendra dynamique)')) return;
            try {
                const res = await fetchJson(`ent-voter-roll?election_id=${encodeURIComponent(electionId)}&op=clear`, { method: 'POST' });
                toast(`Snapshot effacé (${res.deleted ?? 0})`, 'success');
                await list();
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        $('#ent-vr-generate').on('click', async () => {
            if (!electionId) return;
            if (!confirm('Générer le snapshot ? (fige l’éligibilité actuelle)')) return;
            try {
                const res = await fetchJson(`ent-voter-roll?election_id=${encodeURIComponent(electionId)}&op=generate`, { method: 'POST' });
                toast(`Snapshot généré (inserted=${res.inserted ?? 0})`, 'success');
                await list();
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        $(document).on('change', '.ent-vr-toggle', async function () {
            if (!electionId) return;
            const userId = $(this).data('user-id');
            const eligible = $(this).is(':checked');
            try {
                await fetchJson(`ent-voter-roll?election_id=${encodeURIComponent(electionId)}&user_id=${encodeURIComponent(userId)}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ eligible: eligible ? 1 : 0 }),
                });
                toast('Mis à jour', 'success');
            } catch (e) {
                toast(e.message, 'error');
                await list();
            }
        });
    }

    if ($('#dt-ent-participation').length) {
        let dtP;
        let electionId = null;
        let cacheP = [];

        const loadElections = async () => {
            const elections = await fetchJson('ent-elections');
            const opts = (elections || []).map(e => `<option value="${e.id}">${e.id} • ${e.title} (${e.status})</option>`).join('');
            $('#ent-part-election').html(opts);
            electionId = $('#ent-part-election').val() || null;
        };

        const list = async () => {
            if (!electionId) return;
            const onlyMissing = $('#ent-part-missing').is(':checked') ? 1 : 0;
            const res = await fetchJson(`ent-participation?election_id=${encodeURIComponent(electionId)}&only_missing=${onlyMissing}`);
            cacheP = res.rows || [];

            $('#ent-part-eligible').text(res.eligible ?? cacheP.length);
            $('#ent-part-voted').text(res.voted ?? '-');
            $('#ent-part-rate').text(`${res.rate ?? 0}%`);

            const rows = cacheP.map(u => `
                <tr>
                    <td>${u.username}</td>
                    <td>${u.full_name}</td>
                    <td>${u.email || ''}</td>
                    <td>${u.service || ''}</td>
                    <td>${u.groups || ''}</td>
                    <td>${u.voted_at ? `<span class="badge text-bg-success">${u.voted_at}</span>` : '<span class="badge text-bg-secondary">Non</span>'}</td>
                </tr>`).join('');

            dtP?.destroy();
            $('#dt-ent-participation tbody').html(rows);
            dtP = $('#dt-ent-participation').DataTable({ order: [[0, 'asc']] });
        };

        loadElections()
            .then(list)
            .catch(e => toast(e.message, 'error'));

        $('#ent-part-election').on('change', async function () {
            electionId = $(this).val() || null;
            await list();
        });
        $('#ent-part-missing').on('change', list);
        $('#ent-part-refresh').on('click', list);
        $('#ent-part-export').on('click', () => {
            if (!electionId) return;
            const onlyMissing = $('#ent-part-missing').is(':checked') ? 1 : 0;
            window.location = `${apiBase}/ent-participation?election_id=${encodeURIComponent(electionId)}&only_missing=${onlyMissing}&format=csv`;
        });
    }

    if ($('#dt-ent-elections').length) {
        let dtE;
        let cacheE = [];
        let groups = [];
        let wizStep = 1;

        const loadGroups = async () => {
            groups = await fetchJson('ent-groups');
            $('#ent-election-groups').html(groups.map(g => `<option value="${g.id}">${g.type}: ${g.name}</option>`).join(''));
        };

        const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        const collectPayload = () => ({
            title: $('#ent-election-title').val().trim(),
            organizer: $('#ent-election-organizer').val().trim(),
            description: $('#ent-election-description').val(),
            type: $('#ent-election-type').val(),
            audience_mode: $('#ent-election-audience').val(),
            results_visibility: $('#ent-election-results-vis').val(),
            timezone: $('#ent-election-timezone').val().trim(),
            max_choices: $('#ent-election-max-choices').val(),
            start_at: $('#ent-election-start').val(),
            end_at: $('#ent-election-end').val(),
            is_anonymous: $('#ent-election-anon').is(':checked'),
            is_mandatory: $('#ent-election-mandatory').is(':checked'),
            allow_vote_change: $('#ent-election-allow-change').is(':checked'),
            display_order_mode: $('#ent-election-random-order').is(':checked') ? 'RANDOM' : 'MANUAL',
            group_ids: $('#ent-election-groups').val() || [],
        });

        const wizShow = (step) => {
            wizStep = Math.max(1, Math.min(4, step));
            document.querySelectorAll('.wizard-steps .nav-link').forEach(btn => {
                const s = parseInt(btn.getAttribute('data-step') || '0', 10);
                btn.classList.toggle('active', s === wizStep);
            });
            document.querySelectorAll('.ent-wizard-step').forEach(el => {
                const s = parseInt(el.getAttribute('data-step') || '0', 10);
                el.classList.toggle('d-none', s !== wizStep);
            });

            const prev = document.getElementById('ent-wiz-prev');
            const next = document.getElementById('ent-wiz-next');
            const submit = document.getElementById('ent-wiz-submit');
            if (prev) prev.disabled = wizStep <= 1;
            if (next) next.classList.toggle('d-none', wizStep >= 4);
            if (submit) submit.classList.toggle('d-none', wizStep < 4);

            if (wizStep === 4) {
                const payload = collectPayload();
                const groupsSel = (payload.group_ids || []).map(id => groups.find(g => String(g.id) === String(id))?.name || `#${id}`);
                const summary = document.getElementById('ent-election-summary');
                if (summary) {
                    summary.innerHTML = `
                        <div class="row g-2">
                            <div class="col-md-6"><div class="p-3 bg-light rounded"><div class="text-muted small">Titre</div><div class="fw-semibold">${escapeHtml(payload.title || '')}</div></div></div>
                            <div class="col-md-6"><div class="p-3 bg-light rounded"><div class="text-muted small">Type</div><div class="fw-semibold">${escapeHtml(payload.type || '')} ${payload.is_anonymous ? '• Anonyme' : '• Nominatif'}</div></div></div>
                            <div class="col-md-6"><div class="p-3 bg-light rounded"><div class="text-muted small">Audience</div><div class="fw-semibold">${escapeHtml(payload.audience_mode || 'INTERNAL')}</div></div></div>
                            <div class="col-md-6"><div class="p-3 bg-light rounded"><div class="text-muted small">Résultats votants</div><div class="fw-semibold">Après clôture uniquement</div></div></div>
                            <div class="col-md-6"><div class="p-3 bg-light rounded"><div class="text-muted small">Début</div><div class="fw-semibold">${escapeHtml(payload.start_at || '')}</div></div></div>
                            <div class="col-md-6"><div class="p-3 bg-light rounded"><div class="text-muted small">Fin</div><div class="fw-semibold">${escapeHtml(payload.end_at || '')}</div></div></div>
                            <div class="col-12"><div class="p-3 bg-light rounded"><div class="text-muted small">Groupes</div><div class="fw-semibold">${groupsSel.length ? escapeHtml(groupsSel.join(', ')) : 'Tous les votants actifs de l’audience sélectionnée'}</div></div></div>
                        </div>
                    `;
                }
            }
        };

        const wizValidateForStep = (step) => {
            const payload = collectPayload();
            if (step >= 1) {
                if (!payload.title) throw new Error('Titre requis');
            }
            if (step >= 2) {
                if (!payload.type) throw new Error('Type requis');
                if (!payload.audience_mode) throw new Error('Audience requise');
                if (!payload.results_visibility) throw new Error('Visibilité des résultats requise');
                if (!payload.timezone) throw new Error('Fuseau horaire requis');
                if (!payload.start_at || !payload.end_at) throw new Error('Dates requises');
            }
        };

        const list = async () => {
            cacheE = await fetchJson('ent-elections');
            const rows = cacheE.map(e => `
                <tr>
                    <td>${e.title}</td>
                    <td>${e.type}</td>
                    <td><span class="badge text-bg-${(e.audience_mode || 'INTERNAL') === 'EXTERNAL' ? 'warning' : (e.audience_mode || 'INTERNAL') === 'HYBRID' ? 'info' : 'primary'}">${e.audience_mode || 'INTERNAL'}</span></td>
                    <td>${e.is_anonymous ? 'Oui' : 'Non'}</td>
                    <td><span class="badge text-bg-${e.status === 'PUBLISHED' ? 'success' : e.status === 'CLOSED' ? 'secondary' : e.status === 'ARCHIVED' ? 'dark' : 'warning'}">${e.status}</span></td>
                    <td>${new Date(e.start_at).toLocaleString()}</td>
                    <td>${new Date(e.end_at).toLocaleString()}</td>
                    <td class="text-center">
                        <a class="btn btn-sm btn-outline-secondary" href="${basePath}/enterprise/admin/candidates.php?election_id=${encodeURIComponent(e.id)}" title="Candidats"><i class="bi bi-people"></i></a>
                        <a class="btn btn-sm btn-outline-secondary" href="${basePath}/enterprise/preview.php?id=${encodeURIComponent(e.id)}" target="_blank" rel="noopener" title="Aperçu"><i class="bi bi-eye"></i></a>
                        <button class="btn btn-sm btn-outline-primary btn-ent-election-edit" data-id="${e.id}" title="Modifier"><i class="bi bi-pencil"></i></button>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-success btn-ent-election-publish" data-id="${e.id}" title="Publier"><i class="bi bi-broadcast"></i></button>
                            <button class="btn btn-sm btn-outline-secondary btn-ent-election-close" data-id="${e.id}" title="Clôturer"><i class="bi bi-lock"></i></button>
                        </div>
                    </td>
                </tr>`).join('');
            dtE?.destroy();
            $('#dt-ent-elections tbody').html(rows);
            dtE = $('#dt-ent-elections').DataTable({ order: [[5, 'desc']] });
        };

        const open = (e) => {
            $('#ent-election-id').val(e?.id || '');
            $('#ent-election-title').val(e?.title || '');
            $('#ent-election-organizer').val(e?.organizer || '');
            $('#ent-election-description').val(e?.description || '');
            $('#ent-election-type').val(e?.type || 'SINGLE');
            $('#ent-election-audience').val(e?.audience_mode || 'INTERNAL');
            $('#ent-election-results-vis').val(e?.results_visibility || 'AFTER_CLOSE');
            $('#ent-election-timezone').val(e?.timezone || 'Europe/Paris');
            $('#ent-election-max-choices').val(e?.max_choices || '');
            $('#ent-election-start').val((e?.start_at || '').replace(' ', 'T'));
            $('#ent-election-end').val((e?.end_at || '').replace(' ', 'T'));
            $('#ent-election-anon').prop('checked', !!e?.is_anonymous);
            $('#ent-election-mandatory').prop('checked', !!e?.is_mandatory);
            $('#ent-election-allow-change').prop('checked', !!e?.allow_vote_change);
            $('#ent-election-random-order').prop('checked', (e?.display_order_mode || 'MANUAL') === 'RANDOM');
            $('#ent-election-groups option').prop('selected', false);
            (e?.group_ids || []).forEach(id => $(`#ent-election-groups option[value="${id}"]`).prop('selected', true));
            $('#modal-election .modal-title').text(e ? `Modifier: ${e.title}` : 'Nouvelle élection');

            const status = e?.status || 'DRAFT';
            const locked = e && status !== 'DRAFT';
            const allowEnd = status === 'PUBLISHED';
            $('#ent-election-type').prop('disabled', !!locked);
            $('#ent-election-audience').prop('disabled', !!locked);
            $('#ent-election-results-vis').prop('disabled', !!locked);
            $('#ent-election-timezone').prop('disabled', !!locked);
            $('#ent-election-start').prop('disabled', !!locked);
            $('#ent-election-anon').prop('disabled', !!locked);
            $('#ent-election-mandatory').prop('disabled', !!locked);
            $('#ent-election-allow-change').prop('disabled', !!locked);
            $('#ent-election-max-choices').prop('disabled', !!locked);
            $('#ent-election-random-order').prop('disabled', !!locked);
            $('#ent-election-groups').prop('disabled', !!locked);
            $('#ent-election-end').prop('disabled', e ? !allowEnd && locked : false);

            wizShow(1);
        };

        loadGroups().then(list).catch(e => toast(e.message, 'error'));

        // Status filter (DataTables)
        $('#ent-filter-status').on('change', function () {
            const v = $(this).val();
            if (!dtE) return;
            dtE.column(4).search(v ? String(v) : '', true, false).draw();
        });

        // Wizard navigation
        $(document).on('click', '.wizard-steps .nav-link', function () {
            const step = parseInt($(this).attr('data-step') || '1', 10);
            wizShow(step);
        });
        $('#ent-wiz-prev').on('click', () => wizShow(wizStep - 1));
        $('#ent-wiz-next').on('click', () => {
            try {
                wizValidateForStep(wizStep);
                wizShow(wizStep + 1);
            } catch (err) {
                toast(err.message || 'Erreur', 'error');
            }
        });

        // Default modal behavior for "create"
        $('#modal-election').on('show.bs.modal', () => {
            const id = $('#ent-election-id').val();
            if (!id) open(null);
        });
        $('#modal-election').on('hidden.bs.modal', () => {
            $('#ent-election-id').val('');
            wizShow(1);
        });

        $(document).on('click', '.btn-ent-election-edit', function () {
            const id = $(this).data('id');
            const e = cacheE.find(x => String(x.id) === String(id));
            if (!e) return;
            open(e);
            const modalEl = document.getElementById('modal-election');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
        });

        $(document).on('click', '.btn-ent-election-publish', async function () {
            const id = $(this).data('id');
            try {
                await fetchJson(`ent-elections?id=${encodeURIComponent(id)}&action=publish`, { method: 'POST' });
                toast('Publiée', 'success');
                await list();
            } catch (e) { toast(e.message, 'error'); }
        });

        $(document).on('click', '.btn-ent-election-close', async function () {
            const id = $(this).data('id');
            if (!confirm('Clôturer ?')) return;
            try {
                await fetchJson(`ent-elections?id=${encodeURIComponent(id)}&action=close`, { method: 'POST' });
                toast('Clôturée', 'success');
                await list();
            } catch (e) { toast(e.message, 'error'); }
        });

        $('#form-election').on('submit', async (e) => {
            e.preventDefault();
            const id = $('#ent-election-id').val();
            const payload = collectPayload();
            try {
                wizValidateForStep(2);
                wizShow(4);
                if (!id) {
                    await fetchJson('ent-elections', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Créée', 'success');
                } else {
                    await fetchJson(`ent-elections?id=${encodeURIComponent(id)}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Mise à jour', 'success');
                }
                (bootstrap.Modal.getInstance(document.getElementById('modal-election')) || new bootstrap.Modal(document.getElementById('modal-election'))).hide();
                await list();
            } catch (err) { toast(err.message, 'error'); }
        });
    }

    if ($('#dt-ent-cands').length) {
        let dtC;
        let cacheC = [];
        let elections = [];
        let currentElectionId = null;
        const $emptyState = $('#ent-cands-empty-state');

        const setCandidatesUiState = (hasElection) => {
            $('#ent-btn-import-cands').prop('disabled', !hasElection);
            $('#ent-btn-random-order').prop('disabled', !hasElection);
            $('[data-bs-target="#modal-cand"]').prop('disabled', !hasElection);
            $emptyState.toggleClass('d-none', hasElection);
        };

        const renderRows = (rows) => {
            dtC?.destroy();
            $('#dt-ent-cands tbody').html(rows);
            dtC = $('#dt-ent-cands').DataTable({ order: [[0, 'asc']] });
        };

        const loadElections = async () => {
            elections = await fetchJson('ent-elections');
            if (!Array.isArray(elections) || elections.length === 0) {
                // Keep the page usable even before the first election exists.
                $('#ent-cand-election').html('<option value="">Aucune élection disponible</option>');
                currentElectionId = null;
                setCandidatesUiState(false);
                renderRows('');
                return;
            }

            $('#ent-cand-election').html(elections.map(e => `<option value="${e.id}">${e.title} (${e.status})</option>`).join(''));
            const qs = new URLSearchParams(window.location.search);
            const wanted = parseInt(qs.get('election_id') || '', 10);
            currentElectionId = (wanted && elections.some(e => String(e.id) === String(wanted))) ? wanted : (elections[0]?.id || null);
            if (currentElectionId) {
                $('#ent-cand-election').val(String(currentElectionId));
                setCandidatesUiState(true);
                return;
            }
            setCandidatesUiState(false);
        };

        const list = async () => {
            currentElectionId = parseInt($('#ent-cand-election').val(), 10);
            if (!Number.isInteger(currentElectionId) || currentElectionId <= 0) {
                cacheC = [];
                renderRows('');
                setCandidatesUiState(false);
                return;
            }
            cacheC = await fetchJson(`ent-candidates?election_id=${encodeURIComponent(currentElectionId)}`);
            const rows = cacheC.map(c => `
                <tr>
                    <td>${c.display_order}</td>
                    <td>${c.full_name}</td>
                    <td>${c.category || ''}</td>
                    <td>${c.is_validated ? 'Oui' : 'Non'}</td>
                    <td>${c.is_active ? 'Oui' : 'Non'}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btn-ent-cand-edit" data-id="${c.id}"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-ent-cand-del" data-id="${c.id}"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`).join('');
            renderRows(rows);
            setCandidatesUiState(true);
        };

        const open = (c) => {
            $('#ent-cand-id').val(c?.id || '');
            $('#ent-cand-name').val(c?.full_name || '');
            $('#ent-cand-category').val(c?.category || '');
            $('#ent-cand-order').val(c?.display_order ?? 0);
            $('#ent-cand-bio').val(c?.biography || '');
            $('#ent-cand-photo').val('');
            $('#ent-cand-validated').prop('checked', !!c?.is_validated);
            $('#ent-cand-active').prop('checked', !!c?.is_active);
            $('#modal-cand .modal-title').text(c ? `Modifier: ${c.full_name}` : 'Nouveau candidat');
        };

        loadElections().then(list).catch(e => toast(e.message, 'error'));

        $('#ent-cand-election').on('change', () => list().catch(e => toast(e.message, 'error')));

        $(document).on('click', '.btn-ent-cand-edit', function () {
            const id = $(this).data('id');
            const c = cacheC.find(x => String(x.id) === String(id));
            if (!c) return;
            open(c);
            const modalEl = document.getElementById('modal-cand');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
        });

        $(document).on('click', '.btn-ent-cand-del', async function () {
            const id = $(this).data('id');
            if (!confirm('Supprimer ?')) return;
            try {
                await fetchJson(`ent-candidates?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
                toast('Supprimé', 'success');
                await list();
            } catch (e) { toast(e.message, 'error'); }
        });

        $('#form-cand').on('submit', async (e) => {
            e.preventDefault();
            const id = $('#ent-cand-id').val();
            const file = $('#ent-cand-photo')[0].files[0];
            let photo = null;
            try {
                const electionId = parseInt($('#ent-cand-election').val(), 10);
                if (!Number.isInteger(electionId) || electionId <= 0) {
                    return toast('Aucune élection sélectionnée', 'error');
                }
                if (file) {
                    const fd = new FormData();
                    fd.append('file', file);
                    const res = await fetchJson('ent-upload', { method: 'POST', body: fd });
                    photo = res.path;
                }
                const payload = {
                    election_id: electionId,
                    full_name: $('#ent-cand-name').val().trim(),
                    category: $('#ent-cand-category').val().trim(),
                    biography: $('#ent-cand-bio').val(),
                    display_order: parseInt($('#ent-cand-order').val(), 10) || 0,
                    is_validated: $('#ent-cand-validated').is(':checked'),
                    is_active: $('#ent-cand-active').is(':checked'),
                };
                if (photo) payload.photo_path = photo;
                if (!id) {
                    await fetchJson('ent-candidates', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Créé', 'success');
                } else {
                    await fetchJson(`ent-candidates?id=${encodeURIComponent(id)}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Mis à jour', 'success');
                }
                (bootstrap.Modal.getInstance(document.getElementById('modal-cand')) || new bootstrap.Modal(document.getElementById('modal-cand'))).hide();
                await list();
            } catch (err) { toast(err.message, 'error'); }
        });

        $('#ent-btn-import-cands').on('click', () => $('#ent-file-cands').click());
        $('#ent-file-cands').on('change', async function () {
            const f = this.files[0];
            if (!f) return;
            const fd = new FormData();
            fd.append('file', f);
            const eid = parseInt($('#ent-cand-election').val(), 10);
            if (!Number.isInteger(eid) || eid <= 0) {
                toast('Aucune élection sélectionnée', 'error');
                this.value = '';
                return;
            }
            try {
                const res = await fetchJson(`ent-candidates?election_id=${encodeURIComponent(eid)}`, { method: 'POST', body: fd });
                toast(`Import OK (imported=${res.imported} skipped=${res.skipped})`, 'success');
                await list();
            } catch (err) { toast(err.message, 'error'); }
            this.value = '';
        });

        $('#ent-btn-random-order').on('click', async () => {
            const eid = parseInt($('#ent-cand-election').val(), 10);
            if (!Number.isInteger(eid) || eid <= 0) {
                return toast('Aucune élection sélectionnée', 'error');
            }
            try {
                await fetchJson(`ent-candidates?election_id=${encodeURIComponent(eid)}&action=randomize`, { method: 'POST' });
                toast('Ordre modifié', 'success');
                await list();
            } catch (err) { toast(err.message, 'error'); }
        });
    }

    if ($('#ent-results-election').length) {
        let resultsChart = null;
        const loadElections = async () => {
            const elections = await fetchJson('ent-elections');
            $('#ent-results-election').html(elections.map(e => `<option value="${e.id}">${e.title} (${e.status})</option>`).join(''));
        };

        const render = async () => {
            const id = $('#ent-results-election').val();
            if (!id) return;
            const d = await fetchJson(`ent-results?election_id=${encodeURIComponent(id)}`);
            $('#ent-stat-eligible').text(d.eligible);
            $('#ent-stat-voted').text(d.voted);
            $('#ent-stat-rate').text(`${d.rate}%`);

            const rows = (d.results || []).map(r => `<tr><td>${r.label}</td><td class="text-end">${r.count}</td></tr>`).join('');
            $('#ent-results-table').html(`
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Option</th><th class="text-end">Votes</th></tr></thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            `);

            const canvas = document.getElementById('ent-results-chart');
            const ctx = canvas?.getContext?.('2d');
            if (ctx && window.Chart) {
                const labels = (d.results || []).map(r => r.label);
                const values = (d.results || []).map(r => Number(r.count || 0));
                const type = (d.election?.type || '').toUpperCase() === 'YESNO' ? 'doughnut' : 'bar';

                if (resultsChart) {
                    resultsChart.destroy();
                    resultsChart = null;
                }

                resultsChart = new Chart(ctx, {
                    type,
                    data: {
                        labels,
                        datasets: [{
                            label: 'Votes',
                            data: values,
                            backgroundColor: type === 'bar'
                                ? 'rgba(59, 125, 221, 0.35)'
                                : ['rgba(28,187,140,0.6)', 'rgba(220,53,69,0.6)'],
                            borderColor: type === 'bar' ? (window.theme?.primary || '#3b7ddd') : '#ffffff',
                            borderWidth: 1,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: type !== 'bar' } },
                        scales: type === 'bar'
                            ? { y: { beginAtZero: true, ticks: { precision: 0 } } }
                            : {},
                    },
                });
            }
        };

        loadElections().then(render).catch(e => toast(e.message, 'error'));
        $('#ent-results-election').on('change', () => render().catch(e => toast(e.message, 'error')));
        $('#ent-btn-export-results').on('click', () => {
            const id = $('#ent-results-election').val();
            if (!id) return;
            window.location.href = apiUrl(`ent-results?election_id=${encodeURIComponent(id)}&format=csv`);
        });
        $('#ent-btn-print-report').on('click', () => window.print());
    }

    if ($('#dt-ent-audit').length) {
        fetchJson('ent-audit').then(list => {
            const rows = list.map(a => `
                <tr>
                    <td>${new Date(a.created_at).toLocaleString()}</td>
                    <td>${a.actor || ''}</td>
                    <td>${a.action}</td>
                    <td>${a.entity_type || ''} ${a.entity_id || ''}</td>
                    <td><code class="small">${(a.metadata_json || '').toString().slice(0, 180)}</code></td>
                </tr>`).join('');
            $('#dt-ent-audit tbody').html(rows);
            $('#dt-ent-audit').DataTable({ order: [[0, 'desc']] });
        }).catch(e => toast(e.message, 'error'));
    }

    if ($('#dt-ent-notifs').length) {
        let dtN;
        let cacheN = [];
        const list = async () => {
            cacheN = await fetchJson('ent-notifications');
            const rows = cacheN.map(n => `
                <tr>
                    <td>${n.title}</td>
                    <td>${n.level}</td>
                    <td>${n.is_active ? 'Oui' : 'Non'}</td>
                    <td>${n.starts_at ? new Date(n.starts_at).toLocaleString() : ''}</td>
                    <td>${n.ends_at ? new Date(n.ends_at).toLocaleString() : ''}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btn-ent-notif-edit" data-id="${n.id}"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger btn-ent-notif-del" data-id="${n.id}"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>`).join('');
            dtN?.destroy();
            $('#dt-ent-notifs tbody').html(rows);
            dtN = $('#dt-ent-notifs').DataTable({ order: [[0, 'desc']] });
        };
        list().catch(e => toast(e.message, 'error'));

        const open = (n) => {
            $('#ent-notif-id').val(n?.id || '');
            $('#ent-notif-title').val(n?.title || '');
            $('#ent-notif-body').val(n?.body || '');
            $('#ent-notif-level').val(n?.level || 'INFO');
            $('#ent-notif-active').prop('checked', !!n?.is_active);
            $('#ent-notif-starts').val((n?.starts_at || '').replace(' ', 'T'));
            $('#ent-notif-ends').val((n?.ends_at || '').replace(' ', 'T'));
            $('#modal-notif .modal-title').text(n ? `Modifier: ${n.title}` : 'Nouvelle notification');
        };

        $(document).on('click', '.btn-ent-notif-edit', function () {
            const id = $(this).data('id');
            const n = cacheN.find(x => String(x.id) === String(id));
            if (!n) return;
            open(n);
            const modalEl = document.getElementById('modal-notif');
            (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
        });

        $(document).on('click', '.btn-ent-notif-del', async function () {
            const id = $(this).data('id');
            if (!confirm('Supprimer ?')) return;
            try {
                await fetchJson(`ent-notifications?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
                toast('Supprimée', 'success');
                await list();
            } catch (e) { toast(e.message, 'error'); }
        });

        $('#form-notif').on('submit', async (e) => {
            e.preventDefault();
            const id = $('#ent-notif-id').val();
            const payload = {
                title: $('#ent-notif-title').val().trim(),
                body: $('#ent-notif-body').val(),
                level: $('#ent-notif-level').val(),
                is_active: $('#ent-notif-active').is(':checked'),
                starts_at: $('#ent-notif-starts').val(),
                ends_at: $('#ent-notif-ends').val(),
            };
            try {
                if (!id) {
                    await fetchJson('ent-notifications', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Créée', 'success');
                } else {
                    await fetchJson(`ent-notifications?id=${encodeURIComponent(id)}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    toast('Mise à jour', 'success');
                }
                (bootstrap.Modal.getInstance(document.getElementById('modal-notif')) || new bootstrap.Modal(document.getElementById('modal-notif'))).hide();
                await list();
            } catch (err) { toast(err.message, 'error'); }
        });
    }
})();
