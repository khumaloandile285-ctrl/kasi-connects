/**
 * main.js — Kasi Connect
 */

var KC_LOGGED_IN = (function(){
    return document.cookie.split(';').some(function(c){
        return c.trim() === 'kc_logged_in=1';
    });
})();

function requireLogin(callback){
    if(KC_LOGGED_IN){
        if(typeof callback==='function') callback();
    } else {
        if(confirm('You need to be logged in to do that.\n\nClick OK to go to the login page.')){
            window.location.href='login.php?redirect='+encodeURIComponent(window.location.href);
        }
    }
}
window.requireLogin=requireLogin;

var Cart={
    key:'kc_cart',

    get items(){
        if(!KC_LOGGED_IN) return [];
        return JSON.parse(localStorage.getItem(this.key)||'[]');
    },
    set items(v){
        if(!KC_LOGGED_IN) return;
        localStorage.setItem(this.key, JSON.stringify(v));
    },

    init:function(){
        this.updateBadge();
        this.bindButtons();
        this.renderCartPage();
    },

    bindButtons:function(){
        var self=this;
        document.querySelectorAll('.btn-add-cart').forEach(function(btn){
            if(btn.dataset.bound) return;
            btn.dataset.bound='1';
            btn.addEventListener('click',function(e){
                e.preventDefault();
                requireLogin(function(){
                    var id     = btn.dataset.id    || '';
                    var title  = btn.dataset.title  || 'Product';
                    var price  = parseFloat(btn.dataset.price)  || 0;
                    var seller = btn.dataset.seller || 'Seller';
                    var image  = btn.dataset.image  || 'assets/images/placeholder.jpg';
                    var city   = btn.dataset.city   || '';
                    var stock  = parseInt(btn.dataset.stock||'99');

                    if(!id || stock===0) return;

                    self.add({
                        id:id, title:title, price:price,
                        seller:seller, image:image, city:city,
                        quantity:1
                    }, btn);
                });
            });
        });
    },

    add:function(product, btn){
        if(!KC_LOGGED_IN){ requireLogin(function(){}); return; }

        var items=this.items;
        var idx=items.findIndex(function(i){ return i.id===product.id; });
        if(idx>-1){
            items[idx].quantity+=1;
            showToast('Quantity updated','success');
        } else {
            product.quantity=product.quantity||1;
            items.push(product);
            showToast((product.title||'Item')+' added to cart!','success');
        }
        this.items=items;
        this.updateBadge();

        if(btn){
            var orig=btn.textContent;
            btn.textContent='✓ Added';
            btn.style.background='#16C172';
            btn.disabled=true;
            setTimeout(function(){
                btn.textContent=orig;
                btn.style.background='';
                btn.disabled=false;
            },1400);
        }
    },

    remove:function(id){
        this.items=this.items.filter(function(i){ return i.id!==id; });
        this.updateBadge();
        this.renderCartPage();
        showToast('Removed from cart','info');
    },

    updateQty:function(id,qty){
        if(qty<1){ this.remove(id); return; }
        var items=this.items;
        var idx=items.findIndex(function(i){ return i.id===id; });
        if(idx>-1){ items[idx].quantity=qty; this.items=items; }
        this.updateBadge();
        this.renderCartPage();
    },

    getTotal:function(){
        return this.items.reduce(function(t,i){ return t+(parseFloat(i.price)||0)*(parseInt(i.quantity)||1); },0);
    },

    getCount:function(){
        return this.items.reduce(function(t,i){ return t+(parseInt(i.quantity)||0); },0);
    },

    updateBadge:function(){
        var badge=document.querySelector('.cart-badge');
        var count=this.getCount();
        if(badge){
            badge.textContent=count;
            badge.style.display=count>0?'flex':'none';
        }
    },

    renderCartPage:function(){
        var wrap=document.getElementById('cartItemsWrap');
        if(!wrap) return;

        if(!KC_LOGGED_IN){
            wrap.innerHTML='<div class="empty-cart"><span class="empty-icon">🔒</span><h3>Please log in</h3><p>You need to be logged in to view your cart.</p><a href="login.php" class="btn btn-primary" style="margin-top:16px">Login</a></div>';
            this.updateSummary(0);
            return;
        }

        var items=this.items;
        if(!items.length){
            wrap.innerHTML='<div class="empty-cart"><span class="empty-icon">🛒</span><h3>Your cart is empty</h3><p>Add some products to get started!</p><a href="products.php" class="btn btn-primary" style="margin-top:16px">Browse Products</a></div>';
            this.updateSummary(0);
            return;
        }

        wrap.innerHTML=items.map(function(item){
            var price  = parseFloat(item.price)||0;
            var qty    = parseInt(item.quantity)||1;
            var img    = item.image||'assets/images/placeholder.jpg';
            var title  = item.title||'Product';
            var seller = item.seller||'Seller';
            return '<div class="cart-item">'+
                '<img src="'+img+'" alt="'+title+'" class="cart-item-img" onerror="this.src=\'assets/images/placeholder.jpg\'">'+
                '<div class="cart-item-info">'+
                '<p class="cart-item-name">'+title+'</p>'+
                '<p class="cart-item-price">R '+price.toFixed(2)+'</p>'+
                '<p class="cart-item-seller">Sold by: '+seller+'</p>'+
                '<div class="qty-controls">'+
                '<button class="qty-btn" onclick="Cart.updateQty(\''+item.id+'\','+(qty-1)+')">−</button>'+
                '<span class="qty-num">'+qty+'</span>'+
                '<button class="qty-btn" onclick="Cart.updateQty(\''+item.id+'\','+(qty+1)+')">+</button>'+
                '<button class="btn-remove" onclick="Cart.remove(\''+item.id+'\')">Remove</button>'+
                '</div></div></div>';
        }).join('');

        this.updateSummary(this.getTotal());
    },

    updateSummary:function(total){
        var sub  =document.getElementById('cartSubtotal');
        var tot  =document.getElementById('cartTotal');
        var count=document.getElementById('cartItemCount');
        if(sub)   sub.textContent  ='R '+total.toFixed(2);
        if(tot)   tot.textContent  ='R '+total.toFixed(2);
        if(count) count.textContent=this.getCount()+' item(s)';
    },

    clear:function(){
        localStorage.removeItem(this.key);
        this.updateBadge();
        this.renderCartPage();
    }
};
window.Cart=Cart;

var Wishlist={
    key:'kc_wishlist',
    get items(){ return KC_LOGGED_IN ? JSON.parse(localStorage.getItem(this.key)||'[]') : []; },
    set items(v){ if(KC_LOGGED_IN) localStorage.setItem(this.key,JSON.stringify(v)); },

    toggle:function(id,btn){
        requireLogin(function(){
            var items=Wishlist.items;
            var idx=items.indexOf(id);
            if(idx>-1){
                items.splice(idx,1);
                if(btn){ btn.textContent='🤍'; btn.classList.remove('active'); }
                showToast('Removed from wishlist');
            } else {
                items.push(id);
                if(btn){ btn.textContent='❤️'; btn.classList.add('active'); }
                showToast('Added to wishlist ❤️','success');
            }
            Wishlist.items=items;
        });
    },

    init:function(){
        var self=this;
        document.querySelectorAll('.wishlist-btn').forEach(function(btn){
            var id=btn.dataset.id;
            if(self.items.includes(id)){ btn.textContent='❤️'; btn.classList.add('active'); }
            btn.addEventListener('click',function(e){
                e.preventDefault(); e.stopPropagation();
                self.toggle(id,btn);
            });
        });
    }
};
window.Wishlist=Wishlist;

function showToast(msg,type){
    type=type||'success';
    var old=document.querySelector('.toast'); if(old) old.remove();
    var icons={success:'✅',error:'❌',warning:'⚠️',info:'ℹ️'};
    var t=document.createElement('div');
    t.className='toast'+(type==='error'?' toast-error':'');
    t.innerHTML='<span>'+(icons[type]||'✅')+'</span><span>'+msg+'</span>';
    document.body.appendChild(t);
    requestAnimationFrame(function(){ requestAnimationFrame(function(){ t.classList.add('show'); }); });
    setTimeout(function(){ t.classList.remove('show'); setTimeout(function(){ if(t.parentNode) t.remove(); },300); },3000);
}
window.showToast=showToast;

var StarRating={
    init:function(){
        document.querySelectorAll('.star-select').forEach(function(container){
            var stars=container.querySelectorAll('span');
            var input=container.parentElement.querySelector('input[name="rating"]');
            stars.forEach(function(star,i){
                star.addEventListener('click',function(){
                    stars.forEach(function(s,j){ s.classList.toggle('active',j<=i); });
                    if(input) input.value=i+1;
                });
                star.addEventListener('mouseenter',function(){
                    stars.forEach(function(s,j){ s.style.opacity=j<=i?'1':'0.3'; });
                });
            });
            container.addEventListener('mouseleave',function(){
                stars.forEach(function(s){
                    s.style.opacity=s.classList.contains('active')?'1':'0.3';
                });
            });
        });
    }
};

var ImagePreview={
    init:function(){
        var input=document.getElementById('productImages');
        var preview=document.getElementById('imagePreview');
        if(!input||!preview) return;
        input.addEventListener('change',function(){
            preview.innerHTML='';
            Array.from(input.files).slice(0,5).forEach(function(file){
                var reader=new FileReader();
                reader.onload=function(e){
                    var img=document.createElement('img');
                    img.src=e.target.result;
                    img.style.cssText='width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid var(--primary)';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }
};

var Animations={
    init:function(){
        var obs=new IntersectionObserver(function(entries){
            entries.forEach(function(e){
                if(e.isIntersecting){
                    e.target.style.opacity='1';
                    e.target.style.transform='translateY(0)';
                    obs.unobserve(e.target);
                }
            });
        },{threshold:0.08});
        document.querySelectorAll('.product-card,.cat-card,.feature-card,.admin-stat-card,.vstat-card')
            .forEach(function(el,i){
                el.style.cssText='opacity:0;transform:translateY(24px);transition:opacity .4s ease '+(i%4*60)+'ms,transform .4s ease '+(i%4*60)+'ms';
                obs.observe(el);
            });
    }
};

function initProductGallery(){
    var mainImg=document.getElementById('mainProductImg');
    document.querySelectorAll('.thumb-img').forEach(function(thumb){
        thumb.addEventListener('click',function(){
            if(mainImg){
                mainImg.style.opacity='0';
                setTimeout(function(){ mainImg.src=thumb.dataset.full||thumb.src; mainImg.style.opacity='1'; },180);
            }
            document.querySelectorAll('.thumb-img').forEach(function(t){ t.classList.remove('active'); });
            thumb.classList.add('active');
        });
    });
}

function initRegisterTypeSelector(){
    document.querySelectorAll('.type-option').forEach(function(option){
        option.addEventListener('click',function(){
            document.querySelectorAll('.type-option').forEach(function(o){ o.classList.remove('selected'); });
            option.classList.add('selected');
            var radio=option.querySelector('input[type=radio]');
            if(radio) radio.checked=true;
            var vf=document.getElementById('vendorFields');
            if(vf) vf.style.display=radio&&radio.value==='vendor'?'block':'none';
        });
    });
}

function initDeliveryOptions(){
    document.querySelectorAll('.delivery-opt').forEach(function(opt){
        opt.addEventListener('click',function(){
            document.querySelectorAll('.delivery-opt').forEach(function(o){ o.classList.remove('active'); });
            opt.classList.add('active');
            var r=opt.querySelector('input[type=radio]');
            if(r) r.checked=true;
            var addr=document.getElementById('addressSection');
            if(addr) addr.style.display=r&&r.value==='delivery'?'block':'none';
        });
    });
}

function initPaymentMethodSelector(){
    document.querySelectorAll('.pay-method').forEach(function(method){
        method.addEventListener('click',function(){
            document.querySelectorAll('.pay-method').forEach(function(m){ m.classList.remove('active'); });
            method.classList.add('active');
            var r=method.querySelector('input[type=radio]');
            if(r) r.checked=true;
        });
    });
}

document.addEventListener('DOMContentLoaded',function(){
    Cart.init();
    Wishlist.init();
    StarRating.init();
    ImagePreview.init();
    Animations.init();
    initProductGallery();
    initRegisterTypeSelector();
    initDeliveryOptions();
    initPaymentMethodSelector();
});