<div class="modal fade" id="modal-candidate" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="form-candidate">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un candidat</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><input class="form-control" id="cand-name" placeholder="Nom complet" required></div>
                <div class="col-md-6"><input type="file" class="form-control" id="cand-photo" accept="image/*"></div>
                <div class="col-12"><textarea class="form-control" id="cand-bio" rows="3" placeholder="Biographie"></textarea></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
            </div>
        </form>
    </div>
</div>
