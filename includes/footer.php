    </main>
  </div>
</div>

<!-- Modal Container for Studio Actions -->
<div id="studioModal" class="fixed inset-0 z-50 hidden bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
  <div id="studioModalContent" class="bg-[#0c1428] border border-[#1e2e54] rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto p-6 shadow-2xl">
    <!-- Dynamic Modal Body populated by JS -->
  </div>
</div>

<?php 
// Universal Modals for Project, Task and Details
include_once __DIR__ . '/modals.php'; 
?>

<script src="assets/js/main.js"></script>
<script>
  // Initialize all Lucide Icons on page load
  lucide.createIcons();
</script>
</body>
</html>
