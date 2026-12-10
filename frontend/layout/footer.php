</main> <!-- Close main content -->

<footer class="bg-dark text-white pt-5 pb-4 mt-auto">
  <div class="container">
    
    <hr class="my-4 bg-secondary">
    <div class="row">
      
     
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 800,
    offset: 120,
    easing: 'ease-in-out',
    once: true,
    mirror: false
  });
  
  // Add hover effect to footer links
  document.querySelectorAll('.hover-text-white').forEach(link => {
    link.addEventListener('mouseover', () => {
      link.classList.remove('text-white-50');
      link.classList.add('text-white');
    });
    link.addEventListener('mouseout', () => {
      link.classList.remove('text-white');
      link.classList.add('text-white-50');
    });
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