// ===================== Preview Avatar =====================
function previewImg(fileInput, showImg){
  if(fileInput.files && fileInput.files[0]){
    const reader = new FileReader();
    reader.onload = (e) => {
      document.getElementById(showImg).setAttribute('src', e.target.result)
    }
    reader.readAsDataURL(fileInput.files[0]);
  }
}

// ===================== Swiper: Best Seller =================
var swiperProduct = new Swiper(".product-swiper", {
  slidesPerView: 5,
  spaceBetween: 30,
  freeMode: true,
  navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
  loop: true,
});

// ===================== Swiper: Blog ========================
var swiperBlog = new Swiper(".blog-swiper", {
  slidesPerView: 4,
  spaceBetween: 30,
  freeMode: true,
  navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
  loop: true,
});

// ===================== Sidebar category toggler ============
const toggler = document.querySelectorAll(".widget-categories-menu-label");
var check = -1;
toggler.forEach((item, index) => {
  item.onclick = function () {

    if (document.querySelector(".widget-categories-menu-list.active") != null) {
      document.querySelector(".widget-categories-menu-list.active").classList.remove("active");
    }
    if (document.querySelector(".widget-categories-sub-menu.d-block") != null) {
      document.querySelector(".widget-categories-sub-menu.d-block").classList.remove("d-block");
    }

    if (check !== index || check === -1) {
      this.parentElement.classList.add("active");
      this.parentElement.querySelector(".widget-categories-sub-menu").classList.add("d-block");
      check = index;
    } else {
      this.parentElement.classList.remove("active");
      this.parentElement.querySelector(".widget-categories-sub-menu").classList.remove("d-block");
      check = -1;
    }
  };
});

// ===================== Pagination highlight ================
const elements = document.querySelectorAll(".pagination-item");
elements.forEach((item) => {
  item.onclick = function () {
    const current = document.querySelector(".pagination-item.pagination-item-current");
    if (current) current.classList.remove("pagination-item-current");
    this.classList.add("pagination-item-current");
  };
});

// ===================== Product preview Swiper ===============
var swiperPMNav = new Swiper(".product-media-nav", {
  loop: true,
  spaceBetween: 10,
  slidesPerView: 5,
  freeMode: true,
  watchSlidesProgress: true
});
var swiperPMPreview = new Swiper(".product-media-preview", {
  loop: true,
  spaceBetween: 10,
  navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
  thumbs: { swiper: swiperPMNav }
});

// ===================== Related products Swiper ==============
var swiperProduct2 = new Swiper(".product-swiper2", {
  slidesPerView: 4,
  spaceBetween: 30,
  freeMode: true,
  navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
  loop: true,
});

// ===================== Qty increase/decrease (detail) =======
const increase = document.querySelectorAll(".increase"),
      decrease = document.querySelectorAll(".decrease");

increase.forEach((item) => {
  item.onclick = function(){
    const input = this.parentNode.children[1];
    var num = parseInt(input.value || "1", 10) + 1;
    input.value = num;
  };
});
decrease.forEach((item) => {
  item.onclick = function(){
    const input = this.parentNode.children[1];
    var current = parseInt(input.value || "1", 10);
    input.value = current > 1 ? current - 1 : 1;
  };
});

// ===================== Qty increase/decrease (cart) =========
const decreaseCart = document.querySelectorAll(".decrease.cart"),
      increaseCart = document.querySelectorAll(".increase.cart");

increaseCart.forEach((item) => {
  item.onclick = function(){
    const input = this.parentNode.children[1];
    var num = parseInt(input.value || "1", 10) + 1;
    input.value = num;
    var newVal = input.value;
    var cartItem_id = $(this).attr('data-id')
    updateCart(cartItem_id, newVal)
  }
});
decreaseCart.forEach((item) => {
  item.onclick = function(){
    const input = this.parentNode.children[1];
    var current = parseInt(input.value || "1", 10);
    input.value = current > 1 ? current - 1 : 0;
    var newVal = input.value;
    var cartItem_id = $(this).attr('data-id')
    updateCart(cartItem_id, newVal)
  };
});

// ===================== Counter (About us) ===================
let valueDisplays = document.querySelectorAll(".js-counter");
let time = 4000;
valueDisplays.forEach((valueDisplay) => {
  let startValue = 0;
  let endValue = parseInt(valueDisplay.getAttribute("data-count"));
  let duration = Math.floor(time / endValue);
  let counter = setInterval(function () {
    startValue += 1;
    valueDisplay.textContent = startValue;
    if (startValue === endValue){ clearInterval(counter); }
  }, duration);
});

// ===================== Ajax setup CSRF ======================
$.ajaxSetup({
  headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});

// ===================== Inline error helpers =================
function showInlineVariantError(field, message) {
  if (field === 'color') {
    $('#color-error').text(message).removeClass('d-none');
    $('#color-fieldset').addClass('is-invalid');
  } else if (field === 'size') {
    $('#size-error').text(message).removeClass('d-none');
    $('#test').addClass('is-invalid');
  }
}
function clearInlineVariantError(field) {
  if (!field || field === 'color') {
    $('#color-error').addClass('d-none').text('');
    $('#color-fieldset').removeClass('is-invalid');
  }
  if (!field || field === 'size') {
    $('#size-error').addClass('d-none').text('');
    $('#test').removeClass('is-invalid');
  }
}

// ===================== Document ready =======================
$(document).ready(function(){

  // Load tier theo color + clear lỗi
  $('.getColor').change(function () {
    clearInlineVariantError('color');

    var color = $(this).val();
    var product_id = $('.product_id').val();

    $.ajax({
      url: '/get-size',
      data: { color: color, product_id: product_id },
      type: 'POST',
      success: function (result) {
        // result: [{size:'Signature'}, ...]
        var available = [];
        result.forEach(function (item) { available.push(item.size); });

        var label = (window.SHOP_SIZE_LABEL || 'Tier');
        // tuỳ cấu hình của bạn, có thể có cả '500g','1000g'
        var options = (window.SHOP_DEFAULT_SIZES || ['Signature', 'High-Class', 'Limited','500g','1000g']);

        var html = `<legend class="product-variant-title mb-8">Select ${label} :</legend>`;
        for (var i = 0; i < options.length; i++) {
          var val = options[i];
          var id = `opt-${i}`;

          if ($.inArray(val, available) !== -1) {
            html += `<input class="visually-hidden product-size" value="${val}" type="radio" name="size" id="${id}">
                     <label class="variant-size-value" for="${id}">${val}</label>`;
          } else {
            html += `<input class="visually-hidden product-size" value="${val}" type="radio" name="size" id="${id}" disabled>
                     <label class="variant-size-value disable-m" for="${id}">${val}</label>`;
          }
        }
        $('#test').html(html);
        clearInlineVariantError('size');
      },
      error: function () {
        alert('ERROR');
      }
    });
  });

  // Clear lỗi Tier khi chọn 1 option
  $(document).on('change', '.product-size', function(){
    clearInlineVariantError('size');
  });

  // ============ Add to cart (hiện lỗi inline nếu thiếu) =====
$('.quickview-cart-btn').off('click').on('click', function(e){
  e.preventDefault();

  clearInlineVariantError();

  var product_id = $('.product_id').val();
  var size       = $('.product-size:checked').val();
  var color      = $('.getColor:checked').val();
  var quantity   = parseInt($('.quantity-number').val() || "1", 10);

  // ❗ Hiện đồng thời cả hai lỗi (nếu có)
  var hasError = false;
  if (!color) { showInlineVariantError('color', 'Please choose a color'); hasError = true; }
  if (!size)  { showInlineVariantError('size',  'Please choose a tier');  hasError = true; }
  if (hasError) return;

  $.ajax({
    url: '/add-to-cart',
    type: 'POST',
    data: { product_id, size, color, quantity },
    success: function(result){
      if(result === false){ window.location.href = "/login"; }
      else if(result === 'error'){ createNotify('error','Exceeded the number of products!'); }
      else { $('.mycart').text(result); createNotify('success','Product added to cart'); }
    },
    error: function(){ createNotify('error','Add to cart failed'); }
  });
});

  // ============ Get link reset password =====================
  $(".getlink-btn").click(function(e){
    e.preventDefault();

    const email = $('input[name=email]').val()
    const token = $('meta[name="csrf-token"]').attr('content')

    $.ajax({
      type: 'POST',
      url: '/forgot-password',
      data: { token:token, email: email},
      success:function(result){
        const element = $('.account-login-inner')
        if(result == true){
          element.find('input').hide()
          $('.account-login-header p').text('An email has been sent to your email address. Follow the instructions in the email to reset your password.')
          element.html('<a href="/login" style="width: 100%; border-radius: 5px;" class="primary-btn text-center">Back To Login</a>')
        }
        else{
          element.find('input').css('border','1px solid red')
          element.find('p').removeAttr('hidden')
        }
      },
      error:function(){
        createNotify('error','ERROR!')
      }
    })
  });

}); // end document.ready

// ===================== Notify helper =======================
function createNotify(status,title){
  new Notify({
    status: status,
    title: title,
    effect: 'fade',
    speed: 300,
    showIcon: true,
    showCloseButton: true,
    autoclose: true,
    autotimeout: 3000,
    gap: 20,
    distance: 20,
    type: 1,
    position: 'right top'
  })
}

// ===================== Cart helpers ========================
function removeCart(cartItem_id){
  $.ajax({
    type: 'POST',
    url: '/remove-cart',
    data: {cartItem_id:cartItem_id},
    success:function(result){
      $('.mycart').text(result['count'])
      $('.subTotal').text('$' + result['subTotal'].toFixed(2))
      $('.grandTotal').text('$' + result['subTotal'].toFixed(2))
      var cart_tbody = $('.cart-table-inner tbody')
      var cart_exist = cart_tbody.find(".cartItem_id-" + cartItem_id)
      cart_exist.remove();
      createNotify('success','Cart deleted successfully')
    }, error:function(){
      createNotify('error','Delete cart failed');
    }
  })
}

function updateCart(cartItem_id, quantity){
  $.ajax({
    type: 'POST',
    url: '/update-cart',
    data: {cartItem_id:cartItem_id, quantity:quantity},
    success:function(result){

      const cart_tbody = $('.cart-table-inner tbody')
      const cart_exist = cart_tbody.find(".cartItem_id-" + cartItem_id)
      
      if(result == false){
        $('.quantity-number').val(quantity-1);
        createNotify('error','Exceeded the number of products!')
      }
      else{
        if(quantity == 0){
          cart_exist.remove();
        }
        else{
          cart_exist.find('.cart-price.end').text('$' + (result['price'] * quantity).toFixed(2))
        }
        $('.mycart').text(result['count'])
        $('.cart-summary-footer-btn.checkout').attr('data-qty', result['count']) 
        $('.subTotal').text('$' + result['subTotal'].toFixed(2))
        $('.grandTotal').text('$' + result['subTotal'].toFixed(2))
        createNotify('success','Cart updated successfully')
      }
    }, error:function(){
      createNotify('error','Update cart failed');
    }
  })
}

function clearCart(){
  $.ajax({
    type: 'POST',
    url: '/clear-cart',
    data: {},
    success:function(result){
      var cart_tbody = $('.cart-table-inner tbody')
      cart_tbody.children().remove()
      $('.mycart').text(0)
      $('.subTotal').text('$0.00');
      $('.grandTotal').text('$0.00');
      $('.cart-summary-footer-btn.checkout').attr('data-qty', 0)
      createNotify('success','Cart deleted successfully')
    }, error:function(){
      createNotify('error','Clear cart failed');
    }
  })
}

// ===================== Wishlist ============================
function addWishList(product_id){
  $.ajax({
    url: '/add-to-wishlist',
    data: { product_id:product_id },
    type: 'POST',
    success:function(result){

      $('.wish-list').text(result)

      // Button add WishList on Product Item
      var btnAdd = $('.add-to-wishlist.' + product_id);
      btnAdd.attr('onclick','removeWishList(' + product_id + ')');
      btnAdd.addClass('added');
      btnAdd.children('span').text('Added to wishlist');

      // Button add WishList on Product Detail
      var btnAdd_PD = $('.variant-wishlist-btn.' + product_id);
      btnAdd_PD.attr('onclick','removeWishList(' + product_id + ')');
      btnAdd_PD.addClass('added');
      btnAdd_PD.children('span').text('Added to wishlist');

      createNotify('success','Product added to wishlist');
      
    }, error:function(){
      window.location.href = '/login' 
    }
  })
}

function removeWishList(product_id){
  $.ajax({
    url: '/remove-wishlist',
    data: { product_id:product_id },
    type: 'POST',
    success:function(result){
      
      $('.wish-list').text(result)

      //Button add WishList on Product Item
      btnAdd = $('.add-to-wishlist.' + product_id)
      btnAdd.attr('onclick','addWishList(' + product_id + ')')
      btnAdd.removeClass('added');
      btnAdd.children('span').text('Add to wishlist');

      // Button add WishList on Product Detail
      var btnAdd_PD = $('.variant-wishlist-btn.' + product_id);
      btnAdd_PD.attr('onclick','addWishList(' + product_id + ')');
      btnAdd_PD.removeClass('added');
      btnAdd_PD.children('span').text('Add to wishlist');

      // Remove row in table
      var wishList_tbody = $('.cart-table-inner tbody')
      var wish_list = wishList_tbody.find('.prodId-' + product_id)
      wish_list.remove();

      createNotify('success','Product removed from wishlist');
      
    }, error:function(){
      createNotify('error','Remove product failed!');
    }
  })
}

// ===================== Notify Cart: go checkout =============
var checkoutBtn = $('.cart-summary-footer-btn.checkout')
checkoutBtn.click(function(){
  var count_cart = $(this).attr('data-qty')
  if(count_cart == 0){
    createNotify('error', 'Your shopping cart must have least one product!' )
  }
  else{
    window.location.href = '/checkout'
  }
})

// ===================== Update Order Status ==================
function updateStatus(order_id, status){
  $.ajax({
    type: 'POST',
    url: '/my-account/order/updateOrderStatus',
    data: {order_id:order_id, status:status},
    success:function(result){
      const orderRow = $('#ord-'+ order_id)
      const statusCol = orderRow.children('td:nth-child(4)')
      if(status == 4){
        statusCol.html('<span class="status cancel">Cancel</span>')
        orderRow.find('.btn.cancel').hide();
        createNotify('success', 'Order has been cancelled!' )
      }
      else if(status == 2){
        statusCol.html('<span class="status delivered">Delivered</span>')
        orderRow.find('.btn.return').hide();
        orderRow.find('.btn.received').hide();
        createNotify('success', 'Order has been received!' )
        orderRow.children('td:nth-child(3)').text('Paid')
      }
      else{
        statusCol.html('<span class="status return">Return</span>')
        orderRow.find('.btn.return').hide();
        orderRow.find('.btn.received').hide();
        createNotify('success', 'Order has been returned!' )
      }
    },
    error:function(){
      createNotify('error', 'Update order failed!' )
    }
  });
}

// ===================== BUY NOW: add & go Cart ===============
$(document).off('click', '#btn-buy-now').on('click', '#btn-buy-now', function (e) {
  e.preventDefault();

  clearInlineVariantError();

  var product_id = $('.product_id').val();
  var size       = $('.product-size:checked').val();
  var color      = $('.getColor:checked').val();
  var quantity   = parseInt($('.quantity-number').val() || "1", 10);

  // ❗ Hiện đồng thời cả hai lỗi (nếu có)
  var hasError = false;
  if (!color) { showInlineVariantError('color', 'Please choose a color'); hasError = true; }
  if (!size)  { showInlineVariantError('size',  'Please choose a tier');  hasError = true; }
  if (hasError) return;

  $.ajax({
    url: '/add-to-cart',
    type: 'POST',
    data: { product_id, size, color, quantity },
    success: function (result) {
      if (result === false) { window.location.href = '/login'; }
      else if (result === 'error') { createNotify('error', 'Exceeded the number of products!'); }
      else { $('.mycart').text(result); window.location.href = '/cart'; }
    },
    error: function () { createNotify('error', 'Add to cart failed'); }
  });
});
