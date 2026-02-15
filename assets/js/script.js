/*-----------------------------------------------------------
 |  voter script — 3 étapes + envoi vote
 *-----------------------------------------------------------*/
document.addEventListener('DOMContentLoaded', () => {
    const basePath = (window.APP_BASE_PATH || '').replace(/\/$/, '');
    const apiBase = `${basePath}/api`;
    const apiUrl = (path) => `${apiBase}/${String(path).replace(/^\/+/, '')}`;

    const steps = ['step1', 'step2', 'step3'];
    const goToStep = (id) => {
        steps.forEach(s => document.getElementById(s)?.classList.toggle('d-none', s !== id));
    };

    const getSelectedCandidateCard = () => document.querySelector('#step2 .candidate-card.selected');

    const fillSummary = () => {
        const candCard = getSelectedCandidateCard();
        if (!candCard) throw new Error('Choisis un candidat');

        const voter = {
            first: document.getElementById('firstName').value.trim(),
            last: document.getElementById('lastName').value.trim(),
            mail: document.getElementById('email').value.trim(),
            dept: document.getElementById('department').value,
        };

        document.getElementById('voteSummary').innerHTML = `
            <ul class="list-group">
                <li class="list-group-item"><strong>Nom :</strong> ${voter.first} ${voter.last}</li>
                <li class="list-group-item"><strong>Email :</strong> ${voter.mail}</li>
                <li class="list-group-item"><strong>Département :</strong> ${voter.dept}</li>
                <li class="list-group-item"><strong>Candidat :</strong> ${candCard.querySelector('.card-title').textContent}</li>
            </ul>`;
    };

    const fetchJson = async (path, opt = {}) => {
        const res = await fetch(apiUrl(path), opt);
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.error) throw new Error(data.error || `HTTP ${res.status}`);
        return data;
    };

    /* ---------- charger candidats depuis API ------------ */
    fetchJson('candidates')
        .then(list => {
            const zone = document.getElementById('candidatesList');
            zone.innerHTML = list.map(c => `
                <div class="col-md-6 col-lg-4">
                    <div class="card candidate-card h-100" data-id="${c.id}">
                        <img src="${c.photo_path || 'https://via.placeholder.com/300x200'}" class="card-img-top" alt="">
                        <div class="card-body">
                            <h5 class="card-title">${c.full_name}</h5>
                            <p class="card-text small text-muted">${(c.biography || '').slice(0, 80)}</p>
                        </div>
                    </div>
                </div>`).join('');

            document.querySelectorAll('.candidate-card').forEach(card => {
                card.addEventListener('click', () => {
                    document.querySelectorAll('.candidate-card').forEach(c => c.classList.remove('selected'));
                    card.classList.add('selected');
                });
            });
        })
        .catch(e => alert(e.message));

    /* ---------- navigation étapes ----------------------- */
    document.querySelectorAll('.next-step').forEach(btn => {
        btn.addEventListener('click', () => {
            const next = btn.dataset.next;
            goToStep(next);
            if (next === 'step3') {
                try {
                    fillSummary();
                } catch (e) {
                    alert(e.message);
                    goToStep('step2');
                }
            }
        });
    });

    document.querySelectorAll('.prev-step').forEach(btn => {
        btn.addEventListener('click', () => goToStep(btn.dataset.prev));
    });

    /* ---------- soumettre vote -------------------------- */
    document.getElementById('voteForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        const cand = getSelectedCandidateCard();
        if (!cand) return alert('Choisis un candidat');

        const voterData = {
            first_name: document.getElementById('firstName').value.trim(),
            last_name: document.getElementById('lastName').value.trim(),
            email: document.getElementById('email').value.trim(),
            department: document.getElementById('department').value,
        };

        try {
            await fetchJson('voters', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(voterData),
            });

            const voter = await fetchJson(`voters?email=${encodeURIComponent(voterData.email)}`);

            await fetchJson('votes', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ voter_id: voter.id, candidate_id: cand.dataset.id }),
            });

            document.getElementById('voteResult').classList.remove('d-none');
            document.getElementById('voteForm').classList.add('d-none');
            document.getElementById('voteReceipt').innerHTML = `<p>Reçu : ${new Date().toLocaleString()}</p>`;
        } catch (err) {
            alert(err.message || String(err));
        }
    });

    document.getElementById('newVoteBtn').addEventListener('click', () => location.reload());
});

