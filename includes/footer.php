</div><!-- /.page-body -->

<!-- ═══════════════════════════════════════════════
     DANGER CONFIRMATION MODAL (Remplace confirm())
═══════════════════════════════════════════════ -->
<div id="dangerModal" class="dg-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="dgModalTitle" aria-hidden="true">
    <div class="dg-modal-box">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
        </div>
        <div class="dg-modal-body">
            <h3 id="dgModalTitle" class="dg-modal-title">Confirmer la Suppression</h3>
            <p id="dgModalMessage" class="dg-modal-message">Cette action est irréversible. Voulez-vous vraiment continuer ?</p>
        </div>
        <div class="dg-modal-actions">
            <button id="dgCancelBtn" class="dg-btn dg-btn-cancel" onclick="closeDangerModal()">
                <i class="fas fa-times"></i> Annuler
            </button>
            <a id="dgConfirmBtn" href="#" class="dg-btn dg-btn-confirm">
                <i class="fas fa-trash-alt"></i> Oui, Supprimer
            </a>
        </div>
    </div>
</div>

<style>
/* ── Overlay ── */
.dg-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.22s ease, visibility 0.22s ease;
}

.dg-modal-overlay.is-open {
    opacity: 1;
    visibility: visible;
}

/* ── Box ── */
.dg-modal-box {
    background: #ffffff;
    border-radius: 24px;
    width: 100%;
    max-width: 420px;
    padding: 32px 28px 28px;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.2);
    transform: translateY(16px) scale(0.97);
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.22s ease;
    opacity: 0;
}

.dg-modal-overlay.is-open .dg-modal-box {
    transform: translateY(0) scale(1);
    opacity: 1;
}

/* ── Icon ── */
.dg-modal-icon-wrapper {
    display: flex;
    justify-content: center;
    margin-bottom: 18px;
}

.dg-modal-icon {
    width: 68px;
    height: 68px;
    border-radius: 20px;
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    display: grid;
    place-items: center;
    font-size: 1.6rem;
    color: #dc2626;
    box-shadow: 0 6px 18px rgba(220, 38, 38, 0.2);
}

/* ── Text ── */
.dg-modal-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 10px;
}

.dg-modal-message {
    font-size: 0.9rem;
    color: #64748b;
    line-height: 1.6;
    margin: 0 0 24px;
    max-width: 340px;
    margin-left: auto;
    margin-right: auto;
}

/* ── Actions ── */
.dg-modal-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.dg-btn {
    padding: 0.75rem 1rem;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    text-decoration: none;
}

.dg-btn:hover {
    transform: translateY(-2px);
}

.dg-btn-cancel {
    background: #f1f5f9;
    color: #475569;
    border: 1.5px solid #e2e8f0;
}

.dg-btn-cancel:hover {
    background: #e2e8f0;
}

.dg-btn-confirm {
    background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
    color: #ffffff;
    box-shadow: 0 6px 18px rgba(220, 38, 38, 0.3);
}

.dg-btn-confirm:hover {
    box-shadow: 0 8px 24px rgba(220, 38, 38, 0.4);
}
</style>

<script>
function openDangerModal(href, title, message) {
    const modal = document.getElementById('dangerModal');
    document.getElementById('dgModalTitle').innerText = title || 'Confirmer la Suppression';
    document.getElementById('dgModalMessage').innerText = message || 'Cette action est irréversible. Voulez-vous vraiment continuer ?';
    document.getElementById('dgConfirmBtn').href = href;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeDangerModal() {
    const modal = document.getElementById('dangerModal');
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}

// Fermer si on clique sur l'overlay
document.getElementById('dangerModal').addEventListener('click', function(e) {
    if (e.target === this) closeDangerModal();
});

// Fermer avec Échap
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDangerModal();
});
</script>

<script src="js/script.js"></script>
</body>
</html>
