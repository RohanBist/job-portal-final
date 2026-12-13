</main> <!-- /.sk-content -->
  </div> <!-- /.sk-main -->
</div> <!-- /.sk-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require_once ROOT_PATH . 'chatbot/widget.php'; ?>
<script>
    window.CHATBOT_API_URL = "<?php echo HTTP; ?>chatbot/api/chat.php";
    window.CHATBOT_HISTORY_URL = "<?php echo HTTP; ?>chatbot/api/history.php";
</script>
<script src="<?php echo HTTP; ?>assets/js/chatbot.js"></script>
</body>
</html>