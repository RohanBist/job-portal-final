  </div> <!-- Close container from header -->

  <!-- Success Toast Notification -->
  <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="successToast" class="toast hide" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="toast-header bg-success text-white">
        <strong class="me-auto"><i class="bi bi-check-circle"></i> Success</strong>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body" id="toastMessage"></div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="deleteModalLabel"><i class="bi bi-exclamation-triangle"></i> Confirm Delete</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to delete the job: <strong id="deleteJobTitle"></strong>?</p>
          <p class="text-danger"><small>This action cannot be undone. All applications for this job will also be deleted.</small></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <a href="#" class="btn btn-danger" id="confirmDelete">Delete Job</a>
        </div>
      </div>
    </div>
  </div>

  <script>
  $(document).ready(function() {
      // Show success toast if there's a success message
      <?php if (isset($_SESSION['success'])): ?>
          showToast('<?= addslashes($_SESSION['success']) ?>');
          <?php unset($_SESSION['success']); ?>
      <?php endif; ?>

      // Show error toast if there's an error message
      <?php if (isset($_SESSION['error'])): ?>
          showErrorToast('<?= addslashes($_SESSION['error']) ?>');
          <?php unset($_SESSION['error']); ?>
      <?php endif; ?>

      // Store initial values for status dropdowns
      $('.status-dropdown').each(function() {
          $(this).data('prev-value', $(this).val());
      });

      // Delete job confirmation modal
      $('.delete-job').click(function() {
          const jobId = $(this).data('job-id');
          const jobTitle = $(this).data('job-title');
          
          $('#deleteJobTitle').text(jobTitle);
          $('#confirmDelete').attr('href', 'main.php?page=delete-job&id=' + jobId);
          $('#deleteModal').modal('show');
      });

      // Handle status dropdown with SweetAlert
      $('.status-dropdown').change(function() {
          const jobId = $(this).data('job-id');
          const newStatus = $(this).val();
          const oldStatus = $(this).data('prev-value');
          
          // Show confirmation for closing a job
          if (newStatus === 'Closed') {
              Swal.fire({
                  title: 'Close Job?',
                  text: 'Are you sure you want to close this job? New applicants won\'t be able to apply.',
                  icon: 'warning',
                  showCancelButton: true,
                  confirmButtonColor: '#3085d6',
                  cancelButtonColor: '#d33',
                  confirmButtonText: 'Yes, close it!'
              }).then((result) => {
                  if (result.isConfirmed) {
                      updateJobStatus(jobId, newStatus, $(this));
                  } else {
                      $(this).val(oldStatus); // Revert to old value
                  }
              });
          } else {
              updateJobStatus(jobId, newStatus, $(this));
          }
      });

function updateJobStatus(jobId, newStatus, dropdownElement) {
    const oldStatus = dropdownElement.data('prev-value');
    
    console.log("Sending update request for job:", jobId, "to status:", newStatus);
    
    // Use the correct path - adjust based on your actual file location
    $.post('/job_portal_final/frontend/update-job-status.php', { 
        id: jobId, 
        status: newStatus 
    }, 'json')
    .done(function(response) {
        console.log("Server response:", response);
        if (response.success) {
            showToast('Job status updated to ' + newStatus);
            dropdownElement.data('prev-value', newStatus);
        } else {
            // Show specific error message from server
            showErrorToast('Error: ' + (response.error || 'Unknown error occurred'));
            dropdownElement.val(oldStatus);
        }
    })
    .fail(function(xhr, status, error) {
        console.error("AJAX error:", status, error, xhr.responseText);
        showErrorToast('Request failed: ' + status + ' - ' + error);
        dropdownElement.val(oldStatus);
    });
}


      function showToast(message) {
          $('#toastMessage').text(message);
          const toast = new bootstrap.Toast(document.getElementById('successToast'));
          toast.show();
      }

      function showErrorToast(message) {
          Swal.fire({
              icon: 'error',
              title: 'Error',
              text: message,
              timer: 3000
          });
      }
  });
  </script>
  <?php require_once ROOT_PATH . 'chatbot/widget.php'; ?>
  <script>
    window.CHATBOT_API_URL = "<?php echo HTTP; ?>chatbot/api/chat.php";
    window.CHATBOT_HISTORY_URL = "<?php echo HTTP; ?>chatbot/api/history.php";
</script>
  <script src="<?php echo HTTP; ?>assets/js/chatbot.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>