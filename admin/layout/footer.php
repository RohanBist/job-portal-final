</main>
</div> <!-- .ad-main -->
</div> <!-- .ad-app -->

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    $('#sidebarToggle').on('click', function () { $('#sidebar').toggleClass('open'); });

    $(document).ready(function () {
        $('table').not('.no-dt').DataTable({
            responsive: true,
            pageLength: 10,
            language: { search: "_INPUT_", searchPlaceholder: "Search..." }
        });
    });
</script>
</body>
</html>