      </div>
    </main>
  </div>
</div>
<div class="toast-wrap" id="toastWrap"></div>
<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php if (!empty($extra_scripts)) echo $extra_scripts; ?>
<script>
  lucide.createIcons();
  <?php if (!empty($_SESSION['flash'])): ?>
    (function(){
      var d=document.createElement('div');d.className='toast';
      d.innerHTML='<strong><?= e($_SESSION['flash']['title']) ?></strong><small><?= e($_SESSION['flash']['desc']) ?></small>';
      document.getElementById('toastWrap').appendChild(d);
      setTimeout(function(){d.style.transition='.3s';d.style.opacity='0';d.style.transform='translateY(8px)';},3200);
      setTimeout(function(){d.remove();},3600);
    })();
    <?php unset($_SESSION['flash']); ?>
  <?php endif; ?>
</script>
</body>
</html>
