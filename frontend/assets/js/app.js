const cartSidebar = document.getElementById('cartSidebar');
const openCartButton = document.getElementById('openCartButton');
const closeCartButton = document.getElementById('closeCartButton');

if (openCartButton && closeCartButton && cartSidebar) {
    openCartButton.addEventListener('click', () => {
        cartSidebar.classList.add('active');
    });

    closeCartButton.addEventListener('click', () => {
        cartSidebar.classList.remove('active');
    });

    cartSidebar.addEventListener('click', (event) => {
        if (event.target === cartSidebar) {
            cartSidebar.classList.remove('active');
        }
    });
}

window.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.button');
    buttons.forEach((button) => {
        button.addEventListener('mouseenter', () => button.style.opacity = '0.92');
        button.addEventListener('mouseleave', () => button.style.opacity = '1');
    });
});