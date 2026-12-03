<?php
// includes/footer.php
$waDigits = preg_replace('/\D/', '', $settings['whatsapp'] ?? '');
$waConfigured = $waDigits !== '' && $waDigits !== '233551234567';
?>
<footer style="background:#0B3D2E;color:#fff;" class="mt-16">
  <div class="max-w-7xl mx-auto px-4 py-12">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-10">
      <div class="col-span-2 md:col-span-1">
        <div class="logo-sq mb-3">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
          PKAY<span>SALES</span>
        </div>
        <p class="text-green-200 text-sm leading-relaxed mb-3">One trusted seller in Kumasi, Ghana. Retail and wholesale, checked quality, fast delivery.</p>
        <p class="text-green-300 text-xs">📍 Kumasi, Ashanti Region, Ghana</p>
        <?php if ($waConfigured): ?>
        <a href="https://wa.me/<?= $waDigits ?>" target="_blank" rel="noopener"
           class="mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold"
           style="background:#25D366;color:#fff;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.999 2C6.477 2 2 6.477 2 12c0 1.774.46 3.439 1.264 4.888L2 22l5.236-1.246A9.954 9.954 0 0011.999 22c5.522 0 10-4.477 10-10S17.521 2 11.999 2z"/></svg>
          WhatsApp Us
        </a>
        <?php else: ?>
        <a href="?page=help"
           class="mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold"
           style="background:#25D366;color:#fff;">
          Contact Us
        </a>
        <?php endif; ?>
      </div>
      <div>
        <h4 class="font-bold mb-3 text-green-100">Shop</h4>
        <ul class="space-y-2 text-sm text-green-300">
          <li><a href="?page=shop&category=Electrical+%26+Lighting" class="hover:text-white transition-colors">Electrical & Lighting</a></li>
          <li><a href="?page=wholesale" class="hover:text-white transition-colors">Wholesale Catalogue</a></li>
          <li><a href="?page=shop&category=Heavy+Duty+Electrical+Materials" class="hover:text-white transition-colors">Heavy Duty Electrical</a></li>
          <li><a href="?page=shop" class="hover:text-white transition-colors">All Products</a></li>
          <li><a href="?page=shop&bulk_only=1" class="hover:text-white transition-colors">Bulk / MOQ Deals</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-bold mb-3 text-green-100">Customer Service</h4>
        <ul class="space-y-2 text-sm text-green-300">
          <li><a href="?page=help" class="hover:text-white transition-colors">Help & FAQ</a></li>
          <li><a href="?page=orders" class="hover:text-white transition-colors">Track Order</a></li>
          <li><a href="?page=wholesale" class="hover:text-white transition-colors">Bulk / Wholesale</a></li>
          <li><a href="?page=wishlist" class="hover:text-white transition-colors">My Wishlist</a></li>
          <li><a href="?page=cart" class="hover:text-white transition-colors">My Cart</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-bold mb-3 text-green-100">We Accept</h4>
        <div class="flex flex-wrap gap-2 mb-4">
          <?php foreach (['MTN MoMo','Telecel Cash','AirtelTigo','Visa/MC','Bank Transfer','Cash on Delivery'] as $pm): ?>
          <span class="text-xs bg-white bg-opacity-10 rounded px-2 py-1 text-green-200"><?= esc($pm) ?></span>
          <?php endforeach; ?>
        </div>
        <div class="flex gap-3 mt-4">
          <div class="w-10 h-10 rounded-lg flex items-center justify-center text-xl" style="background:rgba(255,255,255,0.1)">📦</div>
          <div class="w-10 h-10 rounded-lg flex items-center justify-center text-xl" style="background:rgba(255,255,255,0.1)">🔒</div>
          <div class="w-10 h-10 rounded-lg flex items-center justify-center text-xl" style="background:rgba(255,255,255,0.1)">✅</div>
        </div>
      </div>
    </div>
    <div class="border-t border-green-800 pt-6 flex flex-col md:flex-row justify-between items-center gap-3">
      <p class="text-green-400 text-sm">© 2026 PKAY Sales • Kumasi, Ghana • All prices in GH₵</p>
      <p class="text-green-500 text-xs">Supplier: SHI FANG Lighting & Electricals, Tema, Ghana. Price-list: 21/05/2026.</p>
    </div>
  </div>
</footer>
</body>
</html>
