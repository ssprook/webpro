// JavaScript principal pour la plateforme de partage de cours

document.addEventListener('DOMContentLoaded', function() {
    
    // Validation du formulaire d'upload
    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function(e) {
            const titre = document.getElementById('titre').value.trim();
            const fichier = document.getElementById('fichier').files[0];
            
            // Réinitialiser les erreurs
            clearValidationErrors();
            
            let isValid = true;
            
            // Validation du titre
            if (titre === '') {
                showFieldError('titre', 'Le titre est obligatoire');
                isValid = false;
            }
            
            // Validation du fichier
            if (!fichier) {
                showFieldError('fichier', 'Veuillez sélectionner un fichier');
                isValid = false;
            } else {
                // Vérification de l'extension
                const extension = fichier.name.split('.').pop().toLowerCase();
                if (extension !== 'pdf') {
                    showFieldError('fichier', 'Seuls les fichiers PDF sont autorisés');
                    isValid = false;
                }
                
                // Vérification de la taille (5MB)
                if (fichier.size > 5 * 1024 * 1024) {
                    showFieldError('fichier', 'Le fichier ne doit pas dépasser 5MB');
                    isValid = false;
                }
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Validation du formulaire de login
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const login = document.getElementById('login').value.trim();
            const password = document.getElementById('password').value;
            
            clearValidationErrors();
            
            let isValid = true;
            
            if (login === '') {
                showFieldError('login', 'Le login est obligatoire');
                isValid = false;
            }
            
            if (password === '') {
                showFieldError('password', 'Le mot de passe est obligatoire');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    }
    
    // Gestion de la suppression via AJAX
    const deleteModal = document.getElementById('deleteModal');
    let documentToDelete = null;
    
    // Boutons de suppression
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function() {
            documentToDelete = {
                id: this.dataset.id,
                titre: this.dataset.titre
            };
            
            // Afficher le titre dans la modal
            document.getElementById('docTitle').textContent = documentToDelete.titre;
            
            // Ouvrir la modal
            const modal = new bootstrap.Modal(deleteModal);
            modal.show();
        });
    });
    
    // Confirmation de suppression
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', function() {
            if (documentToDelete) {
                deleteDocument(documentToDelete.id);
            }
        });
    }
    
    // Fonctions utilitaires
    function showFieldError(fieldId, message) {
        const field = document.getElementById(fieldId);
        field.classList.add('is-invalid');
        
        // Créer ou mettre à jour le message d'erreur
        let feedback = field.parentNode.querySelector('.invalid-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            field.parentNode.appendChild(feedback);
        }
        feedback.textContent = message;
    }
    
    function clearValidationErrors() {
        document.querySelectorAll('.is-invalid').forEach(field => {
            field.classList.remove('is-invalid');
        });
        document.querySelectorAll('.invalid-feedback').forEach(feedback => {
            feedback.remove();
        });
    }
    
    function deleteDocument(docId) {
        // Afficher un indicateur de chargement
        const confirmBtn = document.getElementById('confirmDelete');
        const originalText = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Suppression...';
        confirmBtn.disabled = true;
        
        // Requête AJAX
        fetch('pages/delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id=' + encodeURIComponent(docId)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Fermer la modal
                const modal = bootstrap.Modal.getInstance(deleteModal);
                modal.hide();
                
                // Supprimer la carte du document
                const card = document.querySelector(`[data-id="${docId}"]`).closest('.col-md-6');
                if (card) {
                    card.style.transition = 'opacity 0.3s, transform 0.3s';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8)';
                    
                    setTimeout(() => {
                        card.remove();
                        
                        // Vérifier s'il reste des documents
                        const remainingCards = document.querySelectorAll('.document-card');
                        if (remainingCards.length === 0) {
                            const container = document.querySelector('.row.mb-4').nextElementSibling;
                            container.innerHTML = `
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Aucun document disponible pour le moment.
                                </div>
                            `;
                        }
                    }, 300);
                }
                
                // Afficher un message de succès
                showMessage('Document supprimé avec succès', 'success');
            } else {
                showMessage(data.message || 'Erreur lors de la suppression', 'danger');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            showMessage('Erreur réseau lors de la suppression', 'danger');
        })
        .finally(() => {
            // Restaurer le bouton
            confirmBtn.innerHTML = originalText;
            confirmBtn.disabled = false;
            documentToDelete = null;
        });
    }
    
    function showMessage(message, type) {
        // Créer une alerte
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Insérer au début du container principal
        const container = document.querySelector('.container');
        container.insertBefore(alert, container.firstChild);
        
        // Auto-suppression après 5 secondes
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }
    
    // Animation des cartes au chargement
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'opacity 0.5s, transform 0.5s';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
});
