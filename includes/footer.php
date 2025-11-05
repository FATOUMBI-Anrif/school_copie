        </div> <!-- Fin content-wrapper -->

        <!-- Footer -->
        <footer class="bg-dark text-white py-3 mt-auto">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <strong>🏫 Plateforme Scolaire</strong>
                        <small class="d-block text-light opacity-75">Système de gestion scolaire - Bénin</small>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small class="text-light opacity-75">&copy; <?= date('Y') ?> Tous droits réservés</small>
                    </div>
                </div>
            </div>
        </footer>
    </div> <!-- Fin main-content -->

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar sur mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            
            if (sidebar.style.width === '250px' || sidebar.style.width === '') {
                sidebar.style.width = '70px';
                mainContent.style.marginLeft = '70px';
            } else {
                sidebar.style.width = '250px';
                mainContent.style.marginLeft = '250px';
            }
        });
    </script>
</body>
</html>