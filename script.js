// Simple Modal Functions
function showLoginForm() {
    document.getElementById('authModal').classList.add('show');
    document.getElementById('modalOverlay').classList.add('show');
    document.getElementById('loginForm').classList.add('active');
    document.getElementById('registerForm').classList.remove('active');
}

function showRegisterForm() {
    document.getElementById('authModal').classList.add('show');
    document.getElementById('modalOverlay').classList.add('show');
    document.getElementById('registerForm').classList.add('active');
    document.getElementById('loginForm').classList.remove('active');
}

function closeModal() {
    document.getElementById('authModal').classList.remove('show');
    document.getElementById('modalOverlay').classList.remove('show');
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Close modal functionality
    document.getElementById('closeModal').addEventListener('click', closeModal);
    document.getElementById('modalOverlay').addEventListener('click', closeModal);
    
    // Close with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
    
    // Mobile menu functionality
    const toggler = document.getElementById('toggler');
    const navbar = document.querySelector('.navbar ul');
    
    if (toggler && navbar) {
        toggler.addEventListener('change', function() {
            if (this.checked) {
                navbar.style.display = 'flex';
            } else {
                navbar.style.display = 'none';
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                navbar.style.display = 'flex';
            } else if (!toggler.checked) {
                navbar.style.display = 'none';
            }
        });
    }
    
    // Auto-hide success messages
    const successMessages = document.querySelectorAll('.success-message');
    successMessages.forEach(message => {
        setTimeout(() => {
            message.style.opacity = '0';
            setTimeout(() => {
                if (message.parentNode) {
                    message.parentNode.removeChild(message);
                }
            }, 500);
        }, 5000);
    });
    
    // Load products
    loadProducts();
});

// Load products function
async function loadProducts() {
    try {
        const response = await fetch('get_products.php');
        const products = await response.json();
        
        const container = document.getElementById('products-container');
        if (container && products.length > 0) {
            container.innerHTML = products.map(product => {
                const discount = product.original_price > product.price 
                    ? Math.round((1 - product.price/product.original_price) * 100)
                    : 0;
                    
                return `
                <div class="box">
                    ${discount > 0 ? `<span class="discount">-${discount}%</span>` : ''}
                    <div class="image">
                        <img src="${product.image_url || 'images/placeholder.jpg'}" alt="${product.name}">
                        <div class="icons">
                            <a href="#" class="fas fa-heart"></a>
                            <a href="#" class="cart-btn">add to cart</a>
                            <a href="#" class="fas fa-share"></a>
                        </div>
                    </div>
                    <div class="content">
                        <h3>${product.name}</h3>
                        <div class="price">$${parseFloat(product.price).toFixed(2)} ${product.original_price > product.price ? `<span>$${parseFloat(product.original_price).toFixed(2)}</span>` : ''}</div>
                    </div>
                </div>
                `;
            }).join('');
        }
    } catch (error) {
        console.error('Error loading products:', error);
    }
}