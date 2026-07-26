</main>

<footer style="background:#080A0D; border-top:1px solid #1E2538;" class="mt-20">
  <div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-14">
    <div class="grid grid-cols-2 md:grid-cols-5 gap-8">
      <div class="col-span-2">
        <div class="flex items-center gap-2.5 mb-4">
          <div class="w-8 h-8 rounded-xl flex items-center justify-center" style="background:linear-gradient(135deg,#4D82F0,#2DD4BF);">
            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 2a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H9.414a1 1 0 00-.707.293L5.293 8.707A1 1 0 005 9.414V19z"/>
            </svg>
          </div>
          <span class="text-[18px] font-bold" style="color:#DDE4F0;">Grand<span style="color:#4D82F0;">RX</span></span>
        </div>
        <p class="text-sm leading-relaxed max-w-xs" style="color:#6B7A99;">Your trusted online pharmacy. Quality medicines, vitamins and health products delivered with care.</p>
        <div class="mt-5 flex flex-wrap gap-3 text-xs" style="color:#3D4A65;">
          <span class="flex items-center gap-1.5"><span style="color:#34D399;">✓</span> GPhC Registered</span>
          <span class="flex items-center gap-1.5"><span style="color:#4D82F0;">🔒</span> SSL Secured</span>
          <span class="flex items-center gap-1.5"><span style="color:#34D399;">🚚</span> Fast Dispatch</span>
        </div>
      </div>

      <div>
        <h4 class="text-xs font-semibold uppercase tracking-widest mb-4" style="color:#3D4A65;">Shop</h4>
        <ul class="space-y-2.5 text-sm" style="color:#6B7A99;">
          <li><a href="/products" class="hover:text-rx-text transition-colors" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">All Products</a></li>
          <li><a href="/products?cat=otc" class="hover:text-rx-text transition-colors" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Over-the-Counter</a></li>
          <li><a href="/products?cat=vitamins" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Vitamins & Supplements</a></li>
          <li><a href="/products?cat=prescription" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Prescriptions</a></li>
          <li><a href="/products?cat=weight" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Weight Management</a></li>
        </ul>
      </div>

      <div>
        <h4 class="text-xs font-semibold uppercase tracking-widest mb-4" style="color:#3D4A65;">Account</h4>
        <ul class="space-y-2.5 text-sm" style="color:#6B7A99;">
          <li><a href="/register" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Create Account</a></li>
          <li><a href="/login" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Sign In</a></li>
          <li><a href="/account" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">My Orders</a></li>
          <li><a href="/cart" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">My Cart</a></li>
        </ul>
      </div>

      <div>
        <h4 class="text-xs font-semibold uppercase tracking-widest mb-4" style="color:#3D4A65;">Support</h4>
        <ul class="space-y-2.5 text-sm" style="color:#6B7A99;">
          <li><span style="color:#3D4A65;">Mon–Fri 9am–6pm</span></li>
          <li><a href="mailto:support@grandrx.com" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">support@grandrx.com</a></li>
          <li><a href="#" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Delivery Information</a></li>
          <li><a href="#" style="color:inherit;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Returns Policy</a></li>
        </ul>
      </div>
    </div>

    <div class="mt-12 pt-6 flex flex-col sm:flex-row justify-between items-center gap-4" style="border-top:1px solid #1E2538;">
      <p class="text-xs" style="color:#3D4A65;">© <?= date('Y') ?> GrandRX Pharmacy Ltd. All rights reserved.</p>
      <p class="text-xs" style="color:#3D4A65;">Always read the label. Use only as directed. If symptoms persist, consult your healthcare professional.</p>
    </div>
  </div>
</footer>
</body>
</html>
