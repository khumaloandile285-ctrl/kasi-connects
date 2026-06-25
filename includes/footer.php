<?php
/**
 * footer.php — closes every page
 */
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">

            <div class="footer-about">
                <h3>🏪 Kasi Connect</h3>
                <p>Empowering township traders through digital commerce.</p>
            </div>

            <div class="footer-links">
                <h4>Platform</h4>
                <ul>
                    <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/index.php#about">About Us</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/products.php">Browse Products</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/sell.php">Sell Something</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/register.php">Register</a></li>
                </ul>
            </div>

            <div class="footer-links">
                <h4>Support</h4>
                <ul>
                    <li><a href="<?php echo SITE_URL; ?>/pages/help.php">Help Centre</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/contact.php">Contact Us</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/terms.php">Terms &amp; Conditions</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/privacy.php">Privacy Policy</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/refund-policy.php">Refund Policy</a></li>
                </ul>
            </div>

            <div class="footer-links">
                <h4>Cities</h4>
                <ul>
                    <?php foreach (CITIES as $key => $city): ?>
                    <li>
                        <a href="#" onclick="setCity('<?php echo $key; ?>');return false;">
                            <?php echo $city['emoji'].' '.$city['name']; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>

        <div class="footer-bottom">
            <p>© <?php echo date('Y'); ?> Kasi Connect. Built for the SA Township Economy.</p>
            <p>
                <a href="<?php echo SITE_URL; ?>/pages/terms.php">Terms</a> |
                <a href="<?php echo SITE_URL; ?>/pages/privacy.php">Privacy</a> |
                <a href="<?php echo SITE_URL; ?>/pages/contact.php">Contact</a>
            </p>
        </div>
    </div>
</footer>

<script src="<?php echo SITE_URL; ?>/js/main.js"></script>
<script>
function showCityPicker(){ var b=document.getElementById('cityPickerBg'); if(b) b.style.display='flex'; }
function hideCityPicker(){ var b=document.getElementById('cityPickerBg'); if(b) b.style.display='none'; }
function setCity(k){
    fetch('<?php echo SITE_URL;?>/set_city.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({city:k})})
    .then(function(){ hideCityPicker(); location.reload(); });
}
function toggleUserMenu(){
    var dd=document.getElementById('userDropdown');
    if(dd) dd.classList.toggle('show');
}
function toggleMobileNav(){
    var nav=document.getElementById('mobileNav');
    var btn=document.getElementById('mobileToggle');
    if(!nav) return;
    nav.classList.toggle('open');
    if(btn) btn.innerHTML = nav.classList.contains('open') ? '✕' : '☰';
    document.body.style.overflow = nav.classList.contains('open') ? 'hidden' : '';
}

window.addEventListener('scroll', function(){
    var dd=document.getElementById('userDropdown');
    if(dd && dd.classList.contains('show')) dd.classList.remove('show');
    var nav=document.getElementById('mobileNav');
    if(nav && nav.classList.contains('open')){
        nav.classList.remove('open');
        var btn=document.getElementById('mobileToggle');
        if(btn) btn.innerHTML='☰';
        document.body.style.overflow='';
    }
},{passive:true});

document.addEventListener('click',function(e){
    var wrapper=document.querySelector('.user-menu-wrapper');
    var dd=document.getElementById('userDropdown');
    if(wrapper && dd && !wrapper.contains(e.target)) dd.classList.remove('show');
});

document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.page-banner').forEach(function(banner){
        if(banner.querySelector('[data-back-btn]')) return;
        var container=banner.querySelector('.container');
        if(!container) return;
        var btn=document.createElement('button');
        btn.setAttribute('data-back-btn','1');
        btn.innerHTML='← Back';
        btn.onclick=function(){ history.back(); };
        btn.style.cssText='background:none;border:none;color:rgba(255,255,255,.8);cursor:pointer;font-size:.875rem;font-family:inherit;padding:0;margin-bottom:8px;display:block;font-weight:500';
        container.insertBefore(btn, container.firstChild);
    });
});
</script>
</body>
</html>