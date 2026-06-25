<?php
require_once 'includes/config.php';

$pageTitle = 'My Wishlist';

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>❤️ My Wishlist</h1>
    </div>
</div>

<div class="container" style="padding:32px 20px">

    <div id="wishlistContent">
        <div class="empty-state">
            <span class="empty-icon">❤️</span>
            <h3>Loading wishlist...</h3>
        </div>
    </div>

</div>

<script>
// Render wishlist from localStorage
document.addEventListener('DOMContentLoaded', () => {
    const wishlistIds = JSON.parse(localStorage.getItem('kc_wishlist') || '[]');
    const container = document.getElementById('wishlistContent');

    if (wishlistIds.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <span class="empty-icon">🤍</span>
                <h3>Your wishlist is empty</h3>
                <p>Browse products and click the heart icon to save items here.</p>
                <a href="products.php" class="btn btn-primary" style="margin-top:16px">Browse Products</a>
            </div>`;
        return;
    }

    // Fetch product details for each saved ID via AJAX
    fetch('get_wishlist_products.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ids: wishlistIds})
    })
    .then(r => r.json())
    .then(products => {
        if (!products.length) {
            container.innerHTML = '<div class="empty-state"><p>Could not load wishlist items.</p><a href="products.php">Browse Products</a></div>';
            return;
        }

        let html = '<div class="products-grid">';
        products.forEach(p => {
            const img = p.image || 'assets/images/placeholder.jpg';
            html += `
                <div class="product-card">
                    <div class="product-img-wrap">
                        <a href="product.php?id=${p.id}">
                            <img src="${img}" alt="${p.title}" loading="lazy" onerror="this.src='assets/images/placeholder.jpg'">
                        </a>
                        <button class="wishlist-btn active" data-id="${p.id}" onclick="Wishlist.toggle('${p.id}', this); if(!this.classList.contains('active')) this.closest('.product-card').remove()">❤️</button>
                    </div>
                    <div class="product-info">
                        <p class="product-category">${p.category}</p>
                        <a href="product.php?id=${p.id}" style="text-decoration:none">
                            <p class="product-name">${p.title}</p>
                        </a>
                        <p class="product-seller">By ${p.seller}</p>
                        <div class="product-footer">
                            <span class="product-price">R ${parseFloat(p.price).toFixed(2)}</span>
                            <a href="product.php?id=${p.id}" class="btn-add-cart" style="text-decoration:none">View</a>
                        </div>
                    </div>
                </div>`;
        });
        html += '</div>';
        container.innerHTML = html;
    })
    .catch(() => {
        container.innerHTML = '<div class="empty-state"><p>Could not load wishlist. <a href="products.php">Browse Products</a></p></div>';
    });
});
</script>

<?php include 'includes/footer.php'; ?>