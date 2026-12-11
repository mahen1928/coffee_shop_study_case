<div id="modal-logout" class="fixed inset-0 z-50 hidden items-center justify-center bg-espresso/60 p-4 no-print">
  <div class="w-full max-w-sm bg-white rounded-3xl p-6 text-center space-y-4 shadow-xl border border-stone-200">
    <h3 class="font-extrabold text-lg text-espresso">Keluar dari Sistem?</h3>
    <p class="text-xs text-stone-500">Sesi login Anda akan diakhiri.</p>
    <div class="flex gap-3">
      <button type="button" onclick="toggleLogout(false)" class="flex-1 py-2.5 rounded-xl bg-cream text-espresso font-bold text-sm border border-stone-200">Batal</button>
      <a href="logout.php" class="flex-1 py-2.5 rounded-xl bg-red-600 text-white font-bold text-sm">Ya, Keluar</a>
    </div>
  </div>
</div>

<script>
  function toggleLogout(show) {
    const m = document.getElementById("modal-logout");
    m.classList.toggle("hidden", !show);
    m.classList.toggle("flex", show);
  }
</script>