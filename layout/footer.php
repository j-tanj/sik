<script src="assets/js/main.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    
    <div id="shareLinkModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Bagikan Link Cepat</h2>
                <button id="shareModalClose" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                
                <div id="shareModalLoading" style="text-align: center; padding: 20px;">
                    <p>Membuat link...</p>
                </div>
                
                <div id="shareModalContent" style="display: none;">
                    <p id="shareModalWarning" class="modal-warning">
                        Link aman ini hanya berlaku selama 24 jam.
                    </p>
                    <div class="share-input-group">
                        <input type="text" id="shareLinkInput" readonly>
                        <button id="shareCopyBtn" class="btn btn-primary btn-sm">Salin Link</button>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
    <div id="sidebar-overlay"></div>


    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Tentukan batas upload kita (sesuai .htaccess)
        const MAX_UPLOAD_SIZE = 20 * 1024 * 1024; // 20 MB
        const MAX_UPLOAD_SIZE_MB = 20;

        // Validasi Ukuran File Upload
        var forms = document.querySelectorAll('.validate-file-size');
        forms.forEach(function(form) {
            form.addEventListener('submit', function(event) {
                var fileInput = form.querySelector('input[type="file"]');
                if (fileInput && fileInput.files.length > 0) {
                    var file = fileInput.files[0];
                    if (file.size > MAX_UPLOAD_SIZE) {
                        var fileSizeMB = (file.size / 1024 / 1024).toFixed(1);
                        alert('Error: Ukuran file Anda (' + fileSizeMB + 'MB) melebihi batas upload ' + MAX_UPLOAD_SIZE_MB + 'MB.');
                        event.preventDefault(); 
                    }
                }
            });
        });

        // Logika Dropdown Notifikasi
        var notifWrapper = document.getElementById('notif-wrapper');
        var notifBell = document.getElementById('notif-bell');
        var notifDropdown = document.getElementById('notif-dropdown');
        if (notifBell) {
            notifBell.addEventListener('click', function(event) {
                event.stopPropagation();
                notifWrapper.classList.toggle('open');
            });
        }
        window.addEventListener('click', function() {
            if (notifWrapper && notifWrapper.classList.contains('open')) {
                notifWrapper.classList.remove('open');
            }
        });
        if (notifDropdown) {
            notifDropdown.addEventListener('click', function(event) {
                event.stopPropagation();
            });
        }

        // --- (PERBAIKAN) Logika Modal Share Link ---
        // Variabel-variabel ini sekarang akan menemukan HTML-nya
        var shareModal = document.getElementById('shareLinkModal');
        var shareModalClose = document.getElementById('shareModalClose');
        var shareLinkInput = document.getElementById('shareLinkInput');
        var shareCopyBtn = document.getElementById('shareCopyBtn');
        var shareModalWarning = document.getElementById('shareModalWarning');
        var shareModalLoading = document.getElementById('shareModalLoading');
        var shareModalContent = document.getElementById('shareModalContent');

        // Buka Modal saat tombol .btn-share diklik
        document.querySelectorAll('.btn-share').forEach(function(button) {
            button.addEventListener('click', function() {
                var idSurat = this.dataset.idSurat;
                var tipeSurat = this.dataset.tipeSurat;
                
                shareModal.style.display = 'flex';
                shareModalLoading.style.display = 'block';
                shareModalContent.style.display = 'none';
                shareCopyBtn.textContent = 'Salin Link'; 
                
                var formData = new FormData();
                formData.append('id_surat', idSurat);
                formData.append('tipe_surat', tipeSurat);

                fetch('proses_share_link.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    shareModalLoading.style.display = 'none';
                    shareModalContent.style.display = 'block';
                    if (data.success) {
                        shareLinkInput.value = data.link;
                        shareModalWarning.textContent = data.message;
                    } else {
                        shareLinkInput.value = 'Gagal membuat link.';
                        shareModalWarning.textContent = data.message;
                    }
                })
                .catch(error => {
                    shareModalLoading.style.display = 'none';
                    shareModalContent.style.display = 'block';
                    shareLinkInput.value = 'Error koneksi.';
                    shareModalWarning.textContent = 'Gagal terhubung ke server.';
                });
            });
        });

        // Tombol Close Modal
        if(shareModalClose) { 
            shareModalClose.addEventListener('click', function() {
                shareModal.style.display = 'none';
            });
        }
        
        // Tombol Copy Link
        if(shareCopyBtn) {
            shareCopyBtn.addEventListener('click', function() {
                shareLinkInput.select();
                shareLinkInput.setSelectionRange(0, 99999);
                try {
                    document.execCommand('copy');
                    shareCopyBtn.textContent = 'Berhasil Disalin!';
                } catch (err) {
                    alert('Gagal menyalin link. Mohon salin manual.');
                }
            });
        }

        // Klik di luar area modal akan menutupnya
        window.addEventListener('click', function(event) {
            if (event.target == shareModal) {
                shareModal.style.display = 'none';
            }
        });
        
        // --- Logika Navigasi Seluler ---
        var body = document.body;
        var hamburgerBtn = document.getElementById('hamburger-btn');
        var sidebarCloseBtn = document.getElementById('sidebar-close-btn');
        var sidebarOverlay = document.getElementById('sidebar-overlay');
        
        var mobileSearchBtn = document.getElementById('mobile-search-btn');
        var searchContainer = document.getElementById('header-search-container');
        var searchCloseBtn = document.getElementById('search-close-btn');
        
        if (hamburgerBtn) {
            hamburgerBtn.addEventListener('click', function() {
                body.classList.add('sidebar-mobile-open');
            });
        }
        if (sidebarCloseBtn) {
            sidebarCloseBtn.addEventListener('click', function() {
                body.classList.remove('sidebar-mobile-open');
            });
        }
        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                body.classList.remove('sidebar-mobile-open');
            });
        }
        if (mobileSearchBtn) {
            mobileSearchBtn.addEventListener('click', function() {
                body.classList.add('search-mobile-open');
                if(searchContainer) {
                    searchContainer.querySelector('.search-input').focus();
                }
            });
        }
        if (searchCloseBtn) {
            searchCloseBtn.addEventListener('click', function() {
                body.classList.remove('search-mobile-open');
            });
        }
    });
    </script>
    
</body>
</html>