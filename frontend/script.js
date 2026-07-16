// ─────────────────────────────────────────────────────────── DATA ──
let restaurants = [];

const categoryImages = {
  pizza: 'images(7).jpeg',
  burger: 'images(8).jpeg',
  pasta: 'images%20(6).jpeg',
  sushi: 'images%20(1).jpeg',
  tacos: 'images%20(2).jpeg',
  salad: 'images%20(4).jpeg',
  drinks: 'drinking.jpeg',
 
};

let menus = {};
let adminOrders = [];
let pastOrders = []; // This could be fetched from an API in the future

let dashboardStats = {
  revenueToday: 0,
  ordersToday: 0,
  activeOrders: 0,
  avgRating: 0,
  revenueChange: '↑ 0%',
  ordersChange: '0 more',
  ratingChange: '0'
};

let deliveryDrivers = [];

// ─────────────────────────────────────────────────────── STATE ──
let cart = [];
let currentRestaurant = null;
let currentUser = null;
let isAdmin = false;
let currentOrderNumber = null;
let trackerInterval = null;
let currentCategory = 'all';
let favorites = JSON.parse(localStorage.getItem('qb_favorites') || '[]');
let isFastestFilterActive = false;
let isRatingSortActive = false;
let currentPriceFilter = null;
let currentMenuSearch = '';
let selectedPaymentMethod = 'cash';
let currentPaymentDetails = null;
let currentOrderDriver = null;
let currentOrderEta = null;
let currentRouteSummary = null;
let authToken = localStorage.getItem('qb_token');
const API_BASE = '../backend/';

// World-class API wrapper
async function apiFetch(endpoint, options = {}) {
  const headers = options.headers || {};
  if (authToken) headers['Authorization'] = `Bearer ${authToken}`;
  
  const response = await fetch(API_BASE + endpoint, { ...options, headers });
  if (response.status === 401) { doLogout(); throw new Error('Unauthorized'); }
  return response;
}

// ─────────────────────────────────────────────────────── ROUTER ──
function showPage(name){
  // ── AUTH GUARD ──
  const protectedPages = ['checkout', 'orders'];
  if (protectedPages.includes(name) && !currentUser) {
    showToast('Please login to continue', 'info');
    name = 'login';
  }

  const dashboardRoutes = {
    'profile': 'customer_dashboard.php',
    'admin': 'admin_dashboard.php',
    'driver': 'driver_dashboard.php',
    'restaurant': 'restaurant_dashboard.php'
  };

  if (dashboardRoutes[name]) {
    window.location.href = dashboardRoutes[name];
    return;
  }

  // Stop polling if we leave the tracker page
  if (name !== 'tracker' && trackerInterval) {
    clearInterval(trackerInterval);
    trackerInterval = null;
  }
  const targetPage = document.getElementById('page-' + name);
  if (!targetPage) {
    console.error('Page not found:', name);
    return;
  }

  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  targetPage.classList.add('active');

  window.scrollTo(0,0);
  if(name==='register') resetPasswordStrengthMeter(); // Reset meter on register page load
  if(name==='home') renderHome();
  if(name==='restaurants') renderRestaurants();
  if(name==='cart') renderCartPage();
  if(name==='checkout') renderCheckout();
  if(name==='orders') renderOrders();
}

async function initCustomerDashboardPage() {
  await checkAuthStatus();
  if (!currentUser) {
    window.location.href = '../backend/login.php';
    return;
  }
  renderProfile();
}

async function initAdminDashboardPage() {
  await checkAuthStatus();
  if (!currentUser || !isAdmin) {
    window.location.href = 'index.php';
    return;
  }
  renderAdmin();
}

async function initDriverDashboardPage() {
  await checkAuthStatus();
  if (!currentUser || currentUser.role !== 'driver') {
    window.location.href = 'index.php';
    return;
  }
  renderDriver();
}

async function initRestaurantDashboardPage() {
  await checkAuthStatus();
  if (!currentUser || currentUser.role !== 'restaurant_owner') {
    window.location.href = 'index.php';
    return;
  }
  renderRestaurant();
}

async function fetchRestaurants() {
  try {
    renderRestaurantSkeletons();
    const response = await fetch(API_BASE + 'restaurants_api.php');
    restaurants = await response.json();
    renderHome(); // Render initial view once data is ready
  } catch (err) {
    console.error('Fetch error:', err);
    showToast('Failed to load restaurants from server', 'error');
  }
}

// ─────────────────────────────────────────────────── RENDER HOME ──
function renderHome(){
  const homeContent = document.getElementById('page-home');
  // Inject Glovo-style Service Selector at the top of the home page
  const serviceSelector = `
    <div class="service-grid">
      <div class="service-card" onclick="showPage('restaurants')"><span class="service-icon">🍔</span><span class="service-label">Food</span></div>
      <div class="service-card" onclick="showToast('Grocery delivery coming soon to Addis!', 'info')"><span class="service-icon">🛒</span><span class="service-label">Grocery</span></div>
      <div class="service-card" onclick="showToast('Courier service is being integrated', 'info')"><span class="service-icon">📦</span><span class="service-label">Courier</span></div>
    </div>
  `;
  
  const gridContainer = `<div id="home-main-grids"></div>`;
  // If we haven't already, clear and set up the home layout
  homeContent.innerHTML = `
    <div class="hero">
      <div class="hero-tag">✨ Faster than light delivery in Addis</div>
      <h1>Your favorite food, <em>delivered</em></h1>
      <div class="search-bar">
        <input type="text" placeholder="Search for restaurants or dishes..." onkeyup="if(event.key==='Enter') handleSearch(this.value)">
        <button class="btn btn-accent" onclick="handleSearch(this.previousElementSibling.value)">Search</button>
      </div>
    </div>
    <div class="section">${serviceSelector}</div>
    <div class="section">
      <div class="section-header"><h2 class="section-title">Featured Near You</h2></div>
      <div class="grid-3" id="featured-grid"></div>
    </div>
    <div class="section">
      <div class="section-header"><h2 class="section-title">Popular Choices</h2></div>
      <div class="grid-3" id="popular-grid"></div>
    </div>
    <div class="section">
      <div class="section-header"><h2 class="section-title">Trending Dishes</h2></div>
      <div class="grid-3" id="trending-grid"></div>
    </div>
  `;

  renderRestaurantGrid('featured-grid', restaurants.slice(0,3));
  renderRestaurantGrid('popular-grid', [...restaurants].sort((a,b)=>b.rating-a.rating).slice(0,3));
  renderTrendingDishes();
}

function renderRestaurantGrid(targetId, list){
  const el = document.getElementById(targetId);
  if (el) el.innerHTML = list.map(r => restCard(r)).join('');
}

function renderTrendingDishes() {
  const dishes = [
    { name: 'Double Smash Burger', restaurant: 'Burger House', price: 250, img: 'assets/images/images(8).jpeg' },
    { name: 'Pepperoni Pizza', restaurant: 'Pizza Palace', price: 420, img: 'assets/images/images(7).jpeg' },
    { name: 'Dragon Sushi Roll', restaurant: 'Sushi Zen', price: 580, img: 'assets/images/images%20(1).jpeg' }
  ];
  const grid = document.getElementById('trending-grid');
  if (!grid) return;
  grid.innerHTML = dishes.map(d => `
    <div class="rest-card" style="padding:12px; cursor:default">
      <img class="rest-img" src="${d.img}" style="height:140px; border-radius:12px; margin-bottom:12px">
      <div class="rest-name" style="font-size:15px; margin-bottom:2px">${d.name}</div>
      <div style="font-size:12px; color:var(--muted); margin-bottom:8px">${d.restaurant}</div>
      <div style="display:flex; justify-content:space-between; align-items:center">
        <span style="font-weight:700; color:var(--accent)">${d.price} ETB</span>
        <button class="food-add" style="width:28px; height:28px; font-size:14px" onclick="showToast('Available in restaurant menu','info')">+</button>
      </div>
    </div>
  `).join('');
}

function getCategoryImage(category){
    if (categoryImages[category]) {
        return 'assets/images/' + categoryImages[category];
    }
    return null;
}

function restCard(r){
  // Use database image if available, otherwise fall back to category mapping
  const imgSrc = r.image ? `images/${r.image}` : getCategoryImage(r.category);
  const isFav = favorites.includes(r.id);
  
  // Deliveroo/Chowdeck Style Priority Tags
  let priorityTag = '';
  if(r.delivery <= 25) priorityTag = `<div class="smart-badge badge-fast">⚡ Ultra Fast</div>`;
  else if(r.rating >= 4.8) priorityTag = `<div class="smart-badge badge-top">🔥 Top Choice</div>`;

  return `<div class="rest-card" onclick="openRestaurant(${r.id})" style="position:relative">
    <div class="heart-btn ${isFav ? 'active' : ''}" onclick="event.stopPropagation(); toggleFavorite(${r.id}, this)">
      ${isFav ? '❤️' : '🤍'}
    </div>
    ${priorityTag}
    ${imgSrc ? `<img class="rest-img" src="${imgSrc}" alt="${r.name}">` : `<div class="rest-img-placeholder">${r.emoji}</div>`}
    <div class="rest-body">
      <div class="rest-name">${r.name}</div>
      <div class="rest-meta">
        <span>⭐ ${r.rating}</span>
        <span>🕐 ${r.delivery} min</span>
        <span>Min. ${r.minOrder} ETB</span>
      </div>
      <div class="rest-tags" style="margin-top:10px">
        <span class="badge ${r.open?'badge-green':'badge-red'}">${r.open?'Open':'Closed'}</span>
        ${r.tags.map(t=>`<span class="tag">${t}</span>`).join('')}
      </div>
    </div>
  </div>`;
}

function toggleFavorite(id, el) {
  const idx = favorites.indexOf(id);
  if (idx === -1) {
    favorites.push(id);
    el.innerHTML = '❤️';
    el.classList.add('active');
  } else {
    favorites.splice(idx, 1);
    el.innerHTML = '🤍';
    el.classList.remove('active');
  }
  localStorage.setItem('qb_favorites', JSON.stringify(favorites));
  showToast(idx === -1 ? 'Added to favorites' : 'Removed from favorites', 'info');
}

// ─────────────────────────────────────────────── RENDER RESTAURANTS ──
function renderRestaurants(){
  let list = currentCategory === 'all' ? [...restaurants] : restaurants.filter(r => r.category === currentCategory);
  
  if (isFastestFilterActive) {
    // Filter for delivery <= 25 mins (matching 'Ultra Fast' badge) and sort by time
    list = list.filter(r => r.delivery <= 25).sort((a, b) => a.delivery - b.delivery);
  }

  if (currentPriceFilter) {
    list = list.filter(r => getPriceLevel(r) === currentPriceFilter);
  }

  if (isRatingSortActive) {
    // Sort by rating descending
    list = list.sort((a, b) => b.rating - a.rating);
  }

  const grid = document.getElementById('all-restaurants-grid');
  if (grid) {
    grid.innerHTML = list.length 
      ? list.map(r => restCard(r)).join('') 
      : `<div class="empty-state"><h3>No matching restaurants found</h3><p>Try clearing your filters or checking other categories.</p></div>`;
  }
  injectFastestToggle();
  injectRatingSort();
  injectPriceFilters();
}

function filterRestaurants(cat, el){
  currentCategory = cat;
  document.querySelectorAll('#rest-categories .cat-chip').forEach(c=>c.classList.remove('active'));
  el.classList.add('active');
  renderRestaurants();
}

function filterCategory(cat, el){
  currentCategory = cat;
  document.querySelectorAll('#home-categories .cat-chip').forEach(c=>c.classList.remove('active'));
  el.classList.add('active');
  showPage('restaurants');
}

function toggleFastestFilter(el) {
  isFastestFilterActive = !isFastestFilterActive;
  el.classList.toggle('active');
  renderRestaurants();
}

function injectFastestToggle() {
  const container = document.getElementById('rest-categories');
  if (!container || document.getElementById('fastest-toggle-btn')) return;
  
  const btn = document.createElement('div');
  btn.id = 'fastest-toggle-btn';
  btn.className = 'cat-chip';
  btn.style.marginLeft = 'auto'; // Push to the right side of categories
  btn.innerHTML = `<span>⚡</span> Fastest Near Me`;
  btn.onclick = () => toggleFastestFilter(btn);
  container.appendChild(btn);
}

function toggleRatingSort(el) {
  isRatingSortActive = !isRatingSortActive;
  el.classList.toggle('active');
  renderRestaurants();
}

function injectRatingSort() {
  const container = document.getElementById('rest-categories');
  if (!container || document.getElementById('rating-sort-btn')) return;
  
  const btn = document.createElement('div');
  btn.id = 'rating-sort-btn';
  btn.className = 'cat-chip';
  btn.style.marginLeft = '8px';
  btn.innerHTML = `<span>⭐</span> Top Rated`;
  btn.onclick = () => toggleRatingSort(btn);
  
  const fastestBtn = document.getElementById('fastest-toggle-btn');
  if (fastestBtn) {
    container.appendChild(btn);
  } else {
    btn.style.marginLeft = 'auto';
    container.appendChild(btn);
  }
}

function getPriceLevel(r) {
  // Logic to determine price tier based on minimum order or explicit priceRange property
  if (r.priceRange) return r.priceRange;
  const mo = parseInt(r.minOrder) || 0;
  if (mo <= 200) return 1;
  if (mo <= 400) return 2;
  return 3;
}

function togglePriceFilter(level, el) {
  if (currentPriceFilter === level) {
    currentPriceFilter = null;
    el.classList.remove('active');
  } else {
    currentPriceFilter = level;
    document.querySelectorAll('.price-chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
  }
  renderRestaurants();
}

function injectPriceFilters() {
  const container = document.getElementById('rest-categories');
  if (!container || document.getElementById('price-filter-group')) return;

  const group = document.createElement('div');
  group.id = 'price-filter-group';
  group.style.display = 'flex';
  group.style.gap = '8px';
  group.style.marginLeft = '12px';

  [1, 2, 3].forEach(level => {
    const btn = document.createElement('div');
    btn.className = 'cat-chip price-chip';
    btn.innerHTML = '$'.repeat(level);
    btn.onclick = () => togglePriceFilter(level, btn);
    group.appendChild(btn);
  });

  // Position price chips after categories but before the right-aligned toggles
  const anchor = document.getElementById('fastest-toggle-btn') || document.getElementById('rating-sort-btn');
  if (anchor) container.insertBefore(group, anchor);
  else container.appendChild(group);
}

// ──────────────────────────────────────────────── OPEN RESTAURANT ──
async function openRestaurant(id){
  // Use loose equality (==) to match string IDs from backend with numeric IDs from frontend
  currentRestaurant = restaurants.find(r => r.id == id);
  currentMenuSearch = '';
  const r = currentRestaurant;
  const restaurantImage = getCategoryImage(r.category);
  document.getElementById('menu-hero-emoji').innerHTML = restaurantImage ? `<img src="${restaurantImage}" alt="${r.name}">` : r.emoji;
  document.getElementById('menu-hero-name').textContent = r.name;
  document.getElementById('menu-hero-meta').innerHTML = `
    <span>⭐ ${r.rating}</span>
    <span>🕐 ${r.delivery} min delivery</span>
    <span>Min. order: ${r.minOrder} ETB</span>
    <span>${r.desc}</span>
  `;
  document.getElementById('menu-hero-tags').innerHTML = r.tags.map(t=>`<span class="tag">${t}</span>`).join(' ');

  // Render Menu Skeletons while fetching
  document.getElementById('menu-items-section').innerHTML = `
    <div class="menu-search-bar"><input type="text" disabled placeholder="Loading menu..."></div>
    ${[1,2,3].map(() => `
      <div class="menu-category">
        <div class="skeleton" style="height:24px; width:150px; margin-bottom:15px"></div>
        <div class="food-item skeleton" style="height:100px; border:none"></div>
        <div class="food-item skeleton" style="height:100px; border:none"></div>
      </div>
    `).join('')}
  `;
  
  await fetchMenuData(id);
  
  // Uber Eats Category Navbar
  const categories = menus[id].map(m => m.cat);
  const tabsHtml = `
    <div class="menu-tabs-container">
      <div class="menu-tab active" onclick="scrollToCategory('all', this)">All</div>
      ${categories.map(cat => `
        <div class="menu-tab" onclick="scrollToCategory('cat-${cat.replace(/\s+/g, '-').toLowerCase()}', this)">${cat}</div>
      `).join('')}
    </div>
  `;

  // Setup persistent menu UI structure
  document.getElementById('menu-items-section').innerHTML = `
    ${tabsHtml}
    <div class="menu-search-bar">
      <i>🔍</i>
      <input type="text" id="menu-search-input" placeholder="Search in menu..." onkeyup="handleMenuSearch(this.value, ${id})">
    </div>
    <div id="menu-list-container"></div>
    <div id="menu-reviews-container"></div>
  `;

  renderMenuContent(id);
  renderCartSidebar();
  showPage('menu');
}

async function renderMenuContent(restaurantId) {
  const menuSections = menus[restaurantId] || [];
  const query = currentMenuSearch.toLowerCase();

  // Filter items across all categories
  const filteredSections = menuSections.map(sec => ({
    ...sec,
    items: sec.items.filter(item => 
      item.name.toLowerCase().includes(query) || 
      (item.desc && item.desc.toLowerCase().includes(query))
    )
  })).filter(sec => sec.items.length > 0);

  const menuItemsHtml = filteredSections.length > 0 
    ? filteredSections.map(sec => `
      <div class="menu-category" id="cat-${sec.cat.replace(/\s+/g, '-').toLowerCase()}">
        <div class="menu-cat-title">${sec.cat}</div>
        ${sec.items.map(item => {
        let itemImage = '';
        const name = item.name.toLowerCase();
        const cat = sec.cat.toLowerCase();
        
        // Smart Image Matching Logic
        if (name.includes('chicken')) itemImage = 'assets/images/image(3).jpeg';
        else if (name.includes('pizza') || cat.includes('pizza')) itemImage = 'assets/images/images(7).jpeg';
        else if (name.includes('burger') || cat.includes('burger')) itemImage = 'assets/images/images(8).jpeg';
        else if (name.includes('sushi') || cat.includes('sushi')) itemImage = 'assets/images/images%20(1).jpeg';
        else if (name.includes('taco') || cat.includes('taco')) itemImage = 'assets/images/images%20(2).jpeg';
        else if (name.includes('pasta') || cat.includes('pasta')) itemImage = 'assets/images/images%20(6).jpeg';
        else if (name.includes('salad') || cat.includes('salad')) itemImage = 'assets/images/images%20(4).jpeg';
        else if (cat.includes('drink') || cat.includes('beverage')) itemImage = 'assets/images/drinking.jpeg';

        const popularRibbon = item.rating > 4.5 ? `<div class="popular-ribbon">⭐ Most Popular</div>` : '';

        return `
        <div class="food-item" data-cat="${sec.cat.toLowerCase()}" onclick="viewItem(${item.id}, '${sec.cat}')">
          ${popularRibbon}
          <div class="food-info">
            <div class="food-name">${item.name}</div>
            <div class="food-desc">${item.desc || 'Prepared fresh with high quality ingredients.'}</div>
            <div class="food-price">${item.price} ETB</div>
          </div>
          <div class="food-visual-wrapper">
            <div class="food-emoji">
              ${itemImage ? `<img src="${itemImage}" alt="${item.name}">` : `<span class="placeholder-icon">${item.emoji}</span>`}
            </div>
            <button class="food-add" onclick="event.stopPropagation();addById(${item.id}, this)">+</button>
          </div>
        </div>
      `}).join('')}
      </div>
    `).join('')
    : `<div class="empty-state"><div class="empty-state-icon">🍽️</div><h3>No items match your search</h3><p>Try searching for something else!</p></div>`;

  document.getElementById('menu-list-container').innerHTML = menuItemsHtml;

  const reviews = await fetchReviews(restaurantId);
  const reviewsHtml = `
    <div class="reviews-section" style="margin-top:40px; padding-top:40px; border-top:1px solid var(--border)">
      <h3 style="margin-bottom:20px">Customer Reviews (${reviews.length})</h3>
      ${reviews.length === 0 ? '<p style="color:var(--muted)">No reviews yet. Be the first to rate!</p>' : reviews.map(rev => `
        <div class="review-item" style="margin-bottom:20px; border-bottom:1px dashed var(--border); padding-bottom:15px">
          <div style="display:flex; justify-content:space-between; margin-bottom:5px">
            <strong>${rev.customer_name}</strong>
            <span style="color:var(--muted); font-size:12px">${rev.date}</span>
          </div>
          <div style="color:var(--accent); margin-bottom:8px">${'⭐'.repeat(rev.rating)}</div>
          <p style="font-size:14px">${rev.comment}</p>
        </div>
      `).join('')}
    </div>
  `;
  document.getElementById('menu-items-section').innerHTML += reviewsHtml;

  renderCartSidebar();
  showPage('menu');
}

function scrollToCategory(id, el) {
  const target = document.getElementById(id);
  if (target) {
    target.scrollIntoView({ behavior: 'smooth' });
    document.querySelectorAll('.menu-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
  }
}

function getCartQty(itemId) {
  const item = cart.find(c => c.id === itemId);
  return item ? item.qty : 0;
}

// World-class practice: Use a lookup function instead of injecting JSON strings into HTML
function addById(itemId, sourceEl) {
    // Find the item within the currently loaded menu
    const restaurantMenu = menus[currentRestaurant.id];
    if (!restaurantMenu) return;

    for (const section of restaurantMenu) {
        const item = section.items.find(i => i.id == itemId);
        if (item) return addToCart(item, '', sourceEl);
    }
    showToast('Item not found', 'error');
}

// Helper to fetch and group menu data from PHP
async function fetchMenuData(restaurantId) {
  try {
    const response = await fetch(API_BASE + `menu_management.php?restaurant_id=${restaurantId}`);
    const flatItems = await response.json();
    
    // Group items by category to maintain UI compatibility
    const groups = {};
    flatItems.forEach(item => {
      if (!groups[item.category]) groups[item.category] = [];
      groups[item.category].push({
        id: item.id, name: item.name, emoji: item.emoji, 
        price: parseFloat(item.price), desc: item.description || '',
        rating: parseFloat(item.rating || 0)
      });
    });
    menus[restaurantId] = Object.keys(groups).map(cat => ({ cat, items: groups[cat] }));
    return menus[restaurantId];
  } catch (err) {
    showToast('Failed to load menu', 'error');
    return [];
  }
}

async function fetchReviews(restaurantId) {
  try {
    const response = await fetch(API_BASE + `reviews_api.php?restaurant_id=${restaurantId}`);
    return await response.json();
  } catch (err) {
    console.error('Failed to fetch reviews:', err);
    return [];
  }
}

async function fetchDashboardStats() {
  try {
    const response = await fetch(API_BASE + 'dashboard_stats_api.php');
    const data = await response.json();
    if (data.error) {
      showToast(data.error, 'error');
      return;
    }
    dashboardStats = data;
  } catch (err) {
    console.error('Failed to fetch dashboard stats:', err);
    showToast('Failed to load dashboard statistics', 'error');
  }
}
// ──────────────────────────────────────────────────── CART LOGIC ──
function addToCart(item, instructions = '', sourceEl = null){
  const finalInstructions = item.instructions || instructions;
  const existing = cart.find(c=>c.id===item.id && (c.instructions || '') === (finalInstructions || ''));
  
  // Trigger flying animation if a source element is provided
  if (sourceEl) animateFlyingPlus(sourceEl);

  if(existing) existing.qty++;
  else cart.push({...item, qty:1, instructions: finalInstructions});

  // Global Shake Effect for Cart Icon
  const cartBtn = document.getElementById('cart-nav-btn');
  if (cartBtn) {
    cartBtn.classList.remove('cart-shake');
    void cartBtn.offsetWidth; // Trigger reflow to restart animation
    cartBtn.classList.add('cart-shake');
  }

  updateCartBadge();
  renderCartSidebar();
  
  // Pulse animation for cart totals
  const totals = document.querySelectorAll('.cart-total-row.grand span:last-child');
  totals.forEach(t => {
    t.classList.remove('price-updated');
    void t.offsetWidth; // Reflow
    t.classList.add('price-updated');
  });

  if(document.getElementById('page-menu').classList.contains('active')) openRestaurant(currentRestaurant.id);
  updateMobileFab();
  showToast(`${item.name} added to cart ✓`,'success');
}

function animateFlyingPlus(sourceEl) {
  const target = document.getElementById('cart-nav-btn');
  if (!target || !sourceEl) return;

  const sourceRect = sourceEl.getBoundingClientRect();
  const targetRect = target.getBoundingClientRect();

  const flyer = document.createElement('div');
  flyer.className = 'flying-plus-one';
  flyer.textContent = '+1';
  
  // Set initial position relative to the clicked element
  flyer.style.left = `${sourceRect.left + sourceRect.width / 2}px`;
  flyer.style.top = `${sourceRect.top}px`;
  document.body.appendChild(flyer);

  // Force a reflow to ensure the transition starts
  void flyer.offsetWidth;

  // Calculate the distance to the cart icon
  const deltaX = (targetRect.left + targetRect.width / 2) - (sourceRect.left + sourceRect.width / 2);
  const deltaY = (targetRect.top + targetRect.height / 2) - sourceRect.top;

  flyer.style.transform = `translate(${deltaX}px, ${deltaY}px) scale(0.6)`;
  flyer.style.opacity = '0';

  setTimeout(() => flyer.remove(), 800);
}

function removeFromCart(id, instructions = ''){
  const idx = cart.findIndex(c => c.id == id && (c.instructions || '') === instructions);
  if(idx===-1) return;
  if(cart[idx].qty>1) cart[idx].qty--;
  else cart.splice(idx,1);
  updateCartBadge();
  renderCartSidebar();
  if(document.getElementById('page-menu').classList.contains('active')) openRestaurant(currentRestaurant.id);
  updateMobileFab();
  renderCartPage();
}

function updateCartBadge(){
  const total = cart.reduce((s,c)=>s+c.qty,0);
  const badge = document.getElementById('cart-badge');
  badge.textContent = total;
  badge.classList.toggle('show', total>0);
}

function updateMobileFab() {
  let fab = document.getElementById('mobile-cart-fab');
  if (!fab) {
    fab = document.createElement('button');
    fab.id = 'mobile-cart-fab';
    fab.className = 'btn btn-accent mobile-fab-cart';
    fab.onclick = () => showPage('cart');
    document.body.appendChild(fab);
  }
  const totalItems = cart.reduce((s,c)=>s+c.qty,0);
  fab.innerHTML = `View Cart (${totalItems}) • ${cartTotal() + (currentRestaurant ? currentRestaurant.delivery : 0)} ETB`;
  fab.classList.toggle('show', totalItems > 0);
}

function cartTotal(){
  return cart.reduce((s,c)=>s+c.price*c.qty,0);
}

function renderCartSidebar(){
  const el = document.getElementById('cart-sidebar-content');
  if(!el) return;
  if(cart.length===0){
    el.innerHTML=`<div class="cart-empty"><div class="cart-empty-icon">🛒</div>Your cart is empty</div>`;
    return;
  }
  el.innerHTML = `
    ${cart.map((c, i)=>`
      <div class="cart-item" style="animation-delay: ${i * 0.06}s" 
           ontouchstart="handleTouchStart(event)" ontouchmove="handleTouchMove(event)" ontouchend="handleTouchEnd(event, ${c.id})">
        <div class="cart-item-delete-bg">Remove</div>
        <div class="cart-item-inner">
          <span style="font-size:20px">${c.emoji}</span>
          <span class="cart-item-name">${c.name}</span>
          <span class="cart-item-price">${c.price*c.qty} ETB</span>
          ${c.instructions ? `<div style="font-size:11px; color:var(--muted); margin-top:2px; font-style:italic">"${c.instructions}"</div>` : ''}
          <div class="qty-ctrl">
            <button class="qty-btn" onclick="removeFromCart(${c.id}, '${(c.instructions || '').replace(/'/g, "\\'")}')">−</button>
            <span class="qty-num">${c.qty}</span>
            <button class="qty-btn" onclick="addToCart(${JSON.stringify(c).replace(/"/g,"'")})">+</button>
          </div>
        </div>
      </div>
    `).join('')}
    <div class="cart-total">
      <div class="cart-total-row"><span>Subtotal</span><span>${cartTotal()} ETB</span></div>
      <div class="cart-total-row"><span>Delivery</span><span>${currentRestaurant?currentRestaurant.delivery:30} ETB</span></div>
      <div class="cart-total-row grand"><span>Total</span><span>${cartTotal()+(currentRestaurant?currentRestaurant.delivery:30)} ETB</span></div>
    </div>
    <button class="btn btn-accent checkout-btn" onclick="showPage('checkout')">Checkout →</button>
  `;
}

function renderCartPage(){
  const el = document.getElementById('cart-page-content');
  if(cart.length===0){
    el.innerHTML=`<div class="empty-state"><div class="empty-state-icon">🛒</div><h3>Your cart is empty</h3><p>Add some delicious food!</p><button class="btn btn-accent" onclick="showPage('restaurants')" style="margin-top:20px">Browse Restaurants</button></div>`;
    return;
  }
  const delivery = currentRestaurant?currentRestaurant.delivery:30;
  el.innerHTML=`
    <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">
      <div>
        <div style="background:var(--card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden">
          ${cart.map((c, i)=>`
            <div class="cart-item" style="animation-delay: ${i * 0.05}s"
                 ontouchstart="handleTouchStart(event)" ontouchmove="handleTouchMove(event)" ontouchend="handleTouchEnd(event, ${c.id})">
              <div class="cart-item-delete-bg">Remove</div>
              <div class="cart-item-inner" style="padding:16px 20px">
                <span style="font-size:28px">${c.emoji}</span>
                <span class="cart-item-name" style="font-size:15px">${c.name}</span>
                <span class="cart-item-price">${c.price} ETB each</span>
                ${c.instructions ? `<div style="font-size:12px; color:var(--muted); font-style:italic; margin-top:4px">Note: ${c.instructions}</div>` : ''}
                <div class="qty-ctrl">
                  <button class="qty-btn" onclick="removeFromCart(${c.id}, '${(c.instructions || '').replace(/'/g, "\\'") }');renderCartPage()">−</button>
                  <span class="qty-num">${c.qty}</span>
                  <button class="qty-btn" onclick="addToCart(${JSON.stringify(c).replace(/"/g,"'")});renderCartPage()">+</button>
                </div>
                <span style="font-weight:700;min-width:80px;text-align:right">${c.price*c.qty} ETB</span>
              </div>
            </div>
          `).join('')}
        </div>
      </div>
      <div class="cart-sidebar">
        <div class="cart-title">Order Summary</div>
        <div class="cart-total">
          <div class="cart-total-row"><span>Subtotal</span><span>${cartTotal()} ETB</span></div>
          <div class="cart-total-row"><span>Delivery fee</span><span>${delivery} ETB</span></div>
          <div class="cart-total-row"><span>Service fee</span><span>15 ETB</span></div>
          <div class="cart-total-row grand"><span>Total</span><span>${cartTotal()+delivery+15} ETB</span></div>
        </div>
        <button class="btn btn-accent checkout-btn" onclick="showPage('checkout')">Proceed to Checkout →</button>
        <button class="btn btn-ghost checkout-btn" onclick="showPage('restaurants')" style="margin-top:8px">Add more items</button>
      </div>
    </div>
  `;
}

let touchStartX = 0;
let touchCurrentX = 0;

function handleTouchStart(e) {
  touchStartX = e.touches[0].clientX;
  touchCurrentX = touchStartX;
  const inner = e.currentTarget.querySelector('.cart-item-inner');
  if (inner) inner.style.transition = 'none';
}

function handleTouchMove(e) {
  touchCurrentX = e.touches[0].clientX;
  const diff = touchCurrentX - touchStartX;
  if (diff < 0) {
    const inner = e.currentTarget.querySelector('.cart-item-inner');
    if (inner) inner.style.transform = `translateX(${Math.max(diff, -100)}px)`;
  }
}

function viewItem(itemId, category) {
  const restaurantMenu = menus[currentRestaurant.id];
  if (!restaurantMenu) return;

  let item = null;
  for (const section of restaurantMenu) {
    item = section.items.find(i => i.id == itemId);
    if (item) break;
  }
  if (!item) return;

  // Mock nutritional data if not present in item object
  const nutri = item.nutritional || {
    calories: Math.floor(Math.random() * 450) + 150,
    protein: Math.floor(Math.random() * 25) + 5 + 'g',
    carbs: Math.floor(Math.random() * 50) + 15 + 'g',
    fat: Math.floor(Math.random() * 20) + 2 + 'g'
  };

  let itemImage = '';
  if (item.name.toLowerCase().includes('chicken')) itemImage = 'assets/images/image(3).jpeg';
  else if (category === 'Drinks') itemImage = 'drinking.jpeg';

  document.getElementById('item-modal-image').innerHTML = `
    <button onclick="closeItemModal()" style="position:absolute; top:15px; right:15px; background:rgba(0,0,0,0.5); border:none; color:#fff; width:32px; height:32px; border-radius:50%; cursor:pointer; font-size:18px; z-index:10">✕</button>
    ${itemImage ? `<img src="${itemImage}" style="width:100%; height:100%; object-fit:cover">` : `<span>${item.emoji}</span>`}
  `;

  document.getElementById('item-modal-name').textContent = item.name;
  document.getElementById('item-modal-desc').textContent = item.desc || "Our chef's special recipe, prepared fresh with local ingredients and authentic spices.";
  document.getElementById('item-modal-price').textContent = `${item.price} ETB`;
  
  document.getElementById('item-modal-instructions').value = '';
  const counter = document.getElementById('instructions-counter');
  if (counter) counter.textContent = `0 / 200`;

  document.getElementById('nutri-cal').textContent = nutri.calories;
  document.getElementById('nutri-pro').textContent = nutri.protein;
  document.getElementById('nutri-carb').textContent = nutri.carbs;
  document.getElementById('nutri-fat').textContent = nutri.fat;

  const addBtn = document.getElementById('item-modal-add-btn');
  addBtn.onclick = () => { 
    const instructions = document.getElementById('item-modal-instructions').value;
    addToCart(item, instructions, addBtn); 
    closeItemModal(); 
  };

  document.getElementById('item-modal').style.display = 'flex';
}

function updateInstructionsCounter(el) {
  const counter = document.getElementById('instructions-counter');
  if (counter) {
    counter.textContent = `${el.value.length} / ${el.maxLength}`;
  }
}

function closeItemModal() { document.getElementById('item-modal').style.display = 'none'; }

function handleTouchEnd(e, id) {
  const itemEl = e.currentTarget;
  const inner = itemEl.querySelector('.cart-item-inner');
  if (!inner) return;
  inner.style.transition = 'transform 0.3s cubic-bezier(0.16, 1, 0.3, 1)';
  const diff = touchCurrentX - touchStartX;
  if (diff < -70) {
    inner.style.transform = 'translateX(-100%)';

    // Smoothly fade out and collapse the item container
    itemEl.style.transition = 'all 0.3s ease';
    itemEl.style.opacity = '0';
    itemEl.style.maxHeight = '0';
    itemEl.style.border = 'none';
    itemEl.style.pointerEvents = 'none';

    setTimeout(() => {
      cart = cart.filter(c => c.id != id);
      updateCartBadge(); renderCartSidebar(); updateMobileFab(); renderCartPage();
      showToast('Item removed from cart', 'info');
    }, 300);
  } else {
    inner.style.transform = 'translateX(0)';
  }
  touchStartX = 0; touchCurrentX = 0;
}

// ─────────────────────────────────────────────────── CHECKOUT ──
function renderCheckout(){
  const delivery = currentRestaurant?currentRestaurant.delivery:30;
  const serviceFee = 15;
  const subtotal = cartTotal();
  const surgeRate = isRushHour() ? 0.10 : 0;
  const surgeFee = Math.round((subtotal + delivery + serviceFee) * surgeRate);
  const total = subtotal + delivery + serviceFee + surgeFee;
  const eta = calculateEstimatedDelivery();

  document.getElementById('checkout-summary').innerHTML = cart.map(c=>`
    <div class="cart-item">
      <span>${c.emoji}</span>
      <span class="cart-item-name">${c.name} x${c.qty}</span>
      <span class="cart-item-price">${c.price*c.qty} ETB</span>
    </div>
  `).join('');
  document.getElementById('checkout-total').innerHTML=`
    <div class="cart-total-row"><span>Subtotal</span><span>${formatMoney(subtotal)}</span></div>
    <div class="cart-total-row"><span>Delivery</span><span>${formatMoney(delivery)}</span></div>
    <div class="cart-total-row"><span>Service fee</span><span>${formatMoney(serviceFee)}</span></div>
    ${surgeFee > 0 ? `<div class="cart-total-row"><span>Rush hour surcharge</span><span>${formatMoney(surgeFee)}</span></div>` : ''}
    <div class="cart-total-row"><span>Payment method</span><span>${paymentMethodLabel(selectedPaymentMethod)}</span></div>
    <div class="cart-total-row"><span>Estimated Arrival</span><span>${eta} min</span></div>
    <div class="cart-total-row grand"><span>Total</span><span>${formatMoney(total)}</span></div>
  `;
}

function selectPayment(el, payment){
  document.querySelectorAll('.payment-option').forEach(o=>{
    o.classList.remove('selected');
    o.querySelector('input').checked=false;
  });
  el.classList.add('selected');
  el.querySelector('input').checked=true;
  selectedPaymentMethod = payment;
}

function isRushHour() {
  const hour = new Date().getHours();
  return (hour >= 11 && hour < 14) || (hour >= 18 && hour < 21);
}

function calculateEstimatedDelivery() {
  const baseDelivery = currentRestaurant ? currentRestaurant.delivery : 30;
  return Math.max(15, Math.round(baseDelivery + (isRushHour() ? 12 : 6)));
}

function formatMoney(amount) {
  return `${amount.toFixed(2)} ETB`;
}

async function placeOrder(){
  if (!currentUser) {
    showToast('You must be signed in to place an order', 'error');
    showPage('login');
    return;
  }

  const name=document.getElementById('co-name').value.trim();
  const phone=document.getElementById('co-phone').value.trim();
  const address=document.getElementById('co-address').value.trim();

  if(!name||!phone||!address){
    showToast('Please fill in all required fields','error');
    return;
  }

  if (cart.length === 0) {
    showToast('Your cart is empty','error');
    return;
  }

  const itemsSummary = cart.map(c => `${c.name} x${c.qty}`).join(', ');
  const delivery = currentRestaurant ? currentRestaurant.delivery : 30;
  const serviceFee = 15;
  const subtotal = cartTotal();
  const surgeRate = isRushHour() ? 0.10 : 0;
  const surgeFee = Math.round((subtotal + delivery + serviceFee) * surgeRate);
  const total = subtotal + delivery + serviceFee + surgeFee;
  const etaMinutes = calculateEstimatedDelivery();

  const fd = new FormData();
  fd.append('name', name);
  fd.append('phone', phone);
  fd.append('address', address);
  fd.append('items', itemsSummary);
  fd.append('total', total);
  fd.append('payment_method', selectedPaymentMethod);
  fd.append('eta_minutes', etaMinutes);
  fd.append('restaurant_id', currentRestaurant ? currentRestaurant.id : 1);
  fd.append('cart_items', JSON.stringify(cart.map(c => ({ id: c.id, qty: c.qty, price: c.price }))));

  try {
    const res = await fetch(API_BASE + 'place_order_api.php', { method: 'POST', body: fd });
    const result = await res.json();

    if (result.success) {
      currentOrderNumber = result.order_number;
      document.getElementById('tracker-order-id').textContent = 'Order #' + result.order_number;
      if (selectedPaymentMethod !== 'cash') {
        await processPayment(result.order_number, total);
      } else {
        currentPaymentDetails = { payment_method: 'cash', payment_status: 'cash_on_delivery' };
        renderTrackerPaymentInfo();
      }
      renderTracker();
      cart = [];
      updateCartBadge();
      updateMobileFab();
      showToast('🎉 Order placed successfully!', 'success');
      triggerConfetti();
      showPage('tracker');
    } else {
      showToast(result.error || 'Failed to place order', 'error');
    }
  } catch (err) {
    console.error('Order error:', err);
    showToast('Failed to connect to the server', 'error');
  }
}

function triggerConfetti() {
  const colors = ['#ff6b35', '#ffb347', '#4ade80', '#f5f0eb', '#ffffff'];
  for (let i = 0; i < 100; i++) {
    const div = document.createElement('div');
    div.className = 'confetti';
    div.style.left = Math.random() * 100 + 'vw';
    div.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
    div.style.animationDuration = (Math.random() * 2 + 3) + 's';
    div.style.opacity = Math.random();
    div.style.width = Math.random() * 10 + 5 + 'px';
    div.style.height = div.style.width;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 5000);
  }
}

function renderTrackerPaymentInfo() {
  const container = document.getElementById('tracker-payment-info');
  const routeContainer = document.getElementById('tracker-route-info');
  if (!container) return;
  if (!currentPaymentDetails) {
    container.innerHTML = '';
    if (routeContainer) {
      routeContainer.innerHTML = currentRouteSummary ? `<div class="tracker-route-summary"><strong>Route plan:</strong> ${currentRouteSummary}</div>` : '';
    }
    return;
  }

  const method = paymentMethodLabel(currentPaymentDetails.payment_method || selectedPaymentMethod);
  const status = currentPaymentDetails.payment_status ? currentPaymentDetails.payment_status.replace(/_/g, ' ') : 'Pending';
  let html = `<div class="tracker-payment-row"><strong>Payment:</strong> ${method} — ${status}</div>`;
  if (currentPaymentDetails.instructions) {
    html += `<div class="tracker-payment-instructions">${currentPaymentDetails.instructions}</div>`;
  }
  if (currentPaymentDetails.payment_url) {
    html += `<div class="tracker-payment-link"><a href="${currentPaymentDetails.payment_url}" target="_blank">Complete your payment</a></div>`;
  }
  if (currentPaymentDetails.payment_status && !['paid','cash_on_delivery'].includes(currentPaymentDetails.payment_status)) {
    html += `<button class="btn btn-outline" onclick="confirmPayment('${currentOrderNumber}')">I've completed payment</button>`;
  }
  if (currentOrderEta) {
    html += `<div class="tracker-payment-row"><strong>ETA:</strong> ${currentOrderEta} min</div>`;
  }
  if (currentOrderDriver) {
    html += `<div class="tracker-payment-row"><strong>Driver:</strong> ${currentOrderDriver.name || 'Assigned driver'}${currentOrderDriver.phone ? ` • ${currentOrderDriver.phone}` : ''}</div>`;
  }

  container.innerHTML = html;

  if (routeContainer) {
    routeContainer.innerHTML = currentRouteSummary ? `<div class="tracker-route-summary"><strong>Route plan:</strong> ${currentRouteSummary}</div>` : '';
  }
}

function paymentMethodLabel(method) {
  switch (method) {
    case 'card': return 'Card';
    case 'telebirr': return 'TeleBirr';
    case 'cbe': return 'CBE Birr';
    default: return 'Cash on Delivery';
  }
}

async function processPayment(orderNumber, amount) {
  try {
    const fd = new FormData();
    fd.append('order_number', orderNumber);
    fd.append('payment_method', selectedPaymentMethod);
    fd.append('amount', amount);

    const res = await fetch(API_BASE + 'payment_api.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (!data.success) {
      showToast(data.error || 'Payment processing failed', 'error');
      return null;
    }

    currentPaymentDetails = data;
    renderTrackerPaymentInfo();

    if (data.payment_url) {
      window.open(data.payment_url, '_blank');
      showToast('Payment page opened in a new tab.', 'info');
    }

    return data;
  } catch (err) {
    console.error('Payment error:', err);
    showToast('Payment processing failed', 'error');
    return null;
  }
}

async function confirmPayment(orderNumber) {
  if (!orderNumber) return;
  try {
    const fd = new FormData();
    fd.append('action', 'confirm');
    fd.append('order_number', orderNumber);

    const res = await fetch(API_BASE + 'payment_api.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (!data.success) {
      showToast(data.error || 'Payment confirmation failed', 'error');
      return;
    }

    currentPaymentDetails = data;
    renderTrackerPaymentInfo();
    showToast('Payment confirmed successfully!', 'success');
  } catch (err) {
    console.error('Confirm payment error:', err);
    showToast('Failed to confirm payment', 'error');
  }
}

// ─────────────────────────────────────────────────── TRACKER ──
async function renderTracker() {
  if (trackerInterval) clearInterval(trackerInterval);

  const fetchStatus = async () => {
    if (!currentOrderNumber) return;
    try {
      const res = await fetch(API_BASE + `order_status_api.php?order_number=${currentOrderNumber}`);
      const data = await res.json();
      if (data.status) {
        updateTrackerUI(data.status);
      }
      if (data.payment_method || data.payment_status) {
        currentPaymentDetails = {
          payment_method: data.payment_method || selectedPaymentMethod,
          payment_status: data.payment_status || 'pending',
          instructions: data.payment_instructions || data.instructions,
          payment_url: data.payment_url
        };
      }
      currentOrderEta = data.eta_minutes || null;
      currentRouteSummary = data.route_summary || null;
      currentOrderDriver = data.driver || null;
      renderTrackerPaymentInfo();
    } catch (err) {
      console.error('Failed to fetch order status');
    }
  };

  fetchStatus(); // Initial fetch
  trackerInterval = setInterval(fetchStatus, 5000); // Poll every 5 seconds
}

function updateTrackerUI(status) {
  const statusMap = ['Pending', 'Preparing', 'Out for delivery', 'Delivered'];
  const currentIdx = statusMap.indexOf(status);
  
  // Uber Eats-style Progress Bar Calculation
  const progressPercent = status === 'Delivered' ? 100 : ((currentIdx + 1) / statusMap.length) * 100;
  const progressBar = `<div class="tracker-progress-container"><div class="tracker-progress-bar" style="width: ${progressPercent}%"></div></div>`;

  const steps = [
    { label: 'Order Confirmed', desc: 'Your order has been received.' },
    { label: 'Preparing Your Food', desc: 'The restaurant is cooking your meal!' },
    { label: 'Out for Delivery', desc: 'Your driver is on the way to you.' },
    { label: 'Delivered!', desc: 'Enjoy your meal 🎉' }
  ];

  document.getElementById('tracker-steps').innerHTML = steps.map((s, idx) => {
    // If the database status is further in the map, previous steps are 'done'
    const isDone = (currentIdx > idx) || (status === 'Delivered');
    const isActive = (currentIdx === idx) && (status !== 'Delivered');

    return `
      <div class="tracker-step ${isDone ? 'done' : ''} ${isActive ? 'active' : ''}">
        <div class="tracker-step-dot">${isDone ? '✓' : isActive ? '●' : '○'}</div>
        <div class="tracker-step-label">${s.label}</div>
        <div class="tracker-step-desc">${s.desc}</div>
      </div>
    `;
  }).join('');

  if (status === 'Delivered' && trackerInterval) {
    clearInterval(trackerInterval);
    trackerInterval = null;
  }
}

// ─────────────────────────────────────────────────── AUTH ──
async function doLogin(){
  const email=document.getElementById('login-email').value;
  const pass=document.getElementById('login-pass').value;
  const remember=document.getElementById('login-remember') ? document.getElementById('login-remember').checked : false;
  if(!email||!pass){showToast('Please enter email and password','error');return;}

  const fd = new FormData();
  fd.append('email', email);
  fd.append('password', pass);
  fd.append('remember', remember ? '1' : '0');

  try {
    const res = await apiFetch('login.php', {
      method: 'POST',
      body: fd,
    });
    const result = await res.json();

    if(result.success && result.token) {
      authToken = result.token;
      localStorage.setItem('qb_token', authToken);
      currentUser = result.user;
      isAdmin = (currentUser.role === 'admin');
      updateNavForUser();
      showToast(`Welcome back, ${currentUser.name.split(' ')[0]}! 👋`, 'success');
      if(isAdmin) { showPage('admin'); renderAdmin(); } 
      else showPage('home');
    } else {
      showToast(result.message || 'Login failed', 'error');
    }
  } catch (e) { showToast('Server connection error', 'error'); }
}

async function handleGoogleLogin(response) {
  const fd = new FormData();
  // Google returns a JWT credential that your backend must verify
  fd.append('credential', response.credential);

  try {
    const res = await fetch(API_BASE + 'google_login_api.php', {
      method: 'POST',
      body: fd,
      headers: { 'Accept': 'application/json' }
    });
    const result = await res.json();

    if(result.success) {
      currentUser = result.user;
      isAdmin = (currentUser.role === 'admin');
      updateNavForUser();
      showToast(`Welcome back, ${currentUser.name.split(' ')[0]}! 🚀`, 'success');
      
      if (document.getElementById('page-profile').classList.contains('active')) {
        const socialTab = document.querySelector('.profile-menu-item[onclick*="social"]');
        if (socialTab) showProfileTab('social', socialTab);
      } else {
        showPage('home');
      }
    } else {
      showToast(result.message || 'Google login failed', 'error');
    }
  } catch (e) { showToast('Server connection error', 'error'); }
}

async function unlinkSocial(provider) {
  if(!confirm(`Are you sure you want to disconnect your ${provider} account?`)) return;
  
  const fd = new FormData();
  fd.append('provider', provider);
  
  try {
    const res = await fetch(API_BASE + 'unlink_social_api.php', { method: 'POST', body: fd });
    const result = await res.json();
    if(result.success) {
      currentUser.google_id = null;
      showProfileTab('social', document.querySelector('.profile-menu-item.active'));
      showToast(`${provider.charAt(0).toUpperCase() + provider.slice(1)} account disconnected`, 'success');
    } else {
      showToast(result.message || 'Failed to disconnect account', 'error');
    }
  } catch(e) { showToast('Server connection error', 'error'); }
}

function doAdminLogin(){
  document.getElementById('login-email').value = 'admin@quickbite.com';
  document.getElementById('login-pass').value = 'admin123';
  if(document.getElementById('login-remember')) document.getElementById('login-remember').checked = false;
  doLogin();
}

async function doRegister(){
  const first=document.getElementById('reg-first').value;
  const last=document.getElementById('reg-last').value;
  const email=document.getElementById('reg-email').value;
  const pass=document.getElementById('reg-pass').value;
  if(!first||!last||!email||!pass){showToast('Please fill all fields','error');return;}

  const fd = new FormData();
  fd.append('name', `${first} ${last}`);
  fd.append('email', email);
  fd.append('password', pass);

  try {
    const res = await fetch(API_BASE + 'register.php', {
      method: 'POST',
      body: fd,
      headers: { 'Accept': 'application/json' }
    });
    const result = await res.json();

    if(result.success) {
      currentUser = result.user;
      isAdmin = false;
      updateNavForUser();
      showToast(`Welcome to QuickBite, ${first}! 🎉`, 'success');
      showPage('home');
    } else {
      showToast(result.message || 'Registration failed', 'error');
    }
  } catch (e) { showToast('Server connection error', 'error'); }
}

async function doLogout(){
  try {
    await fetch(API_BASE + 'login.php?logout=1');
    currentUser = null;
    isAdmin = false;
    updateNavForUser();
    showToast('Logged out successfully','success');
    showPage('home');
  } catch (e) { showToast('Logout failed', 'error'); }
}

function updateNavForUser(){
  const loggedIn=!!currentUser;
  document.getElementById('nav-login-btn').style.display=loggedIn?'none':'';
  document.getElementById('nav-profile-btn').style.display=loggedIn?'':'none';
  document.getElementById('nav-orders-btn').style.display=(loggedIn&&!isAdmin)?'':'none';
  document.getElementById('nav-admin-btn').style.display=(loggedIn&&isAdmin)?'':'none';
  if(loggedIn) document.getElementById('nav-profile-btn').textContent=`👤 ${currentUser.name.split(' ')[0]}`;
}

async function checkAuthStatus() {
  try {
    const res = await fetch(API_BASE + 'auth_status.php');
    const result = await res.json();
    if (result.loggedIn) {
      currentUser = result.user;
      isAdmin = (currentUser.role === 'admin');
      updateNavForUser();
    }
  } catch (e) { console.error('Auth check failed'); }
}

// ─────────────────────────────────────────────────── PROFILE ──
function renderProfile(){
  if(!currentUser){showPage('login');return;}
  document.getElementById('profile-avatar').textContent=currentUser.name.charAt(0).toUpperCase();
  document.getElementById('profile-name').textContent=currentUser.name;
  document.getElementById('profile-email').textContent=currentUser.email;
  showProfileTab('orders',document.querySelector('.profile-menu-item'));
}

async function showProfileTab(tab, el){
  document.querySelectorAll('.profile-menu-item').forEach(i=>i.classList.remove('active'));
  if(el) el.classList.add('active');
  const content=document.getElementById('profile-content');
  if(tab==='orders'){
    await fetchCustomerOrders();
    if (pastOrders.length === 0) {
        content.innerHTML = `<div class="empty-state"><h3>No orders yet</h3><p>Your order history will appear here.</p></div>`;
        return;
    }
    content.innerHTML=pastOrders.map(o=>`
      <div class="order-card">
        <div class="order-card-header">
          <div><div class="order-card-id">${o.id} · ${o.time}</div></div>
          <span class="badge badge-green">${o.status}</span>
        </div>
        <div class="order-card-items-list">
          ${o.items_list.map(item => `
            <div class="order-item-row">
              <span>${item.emoji} ${item.name} x${item.quantity}</span>
              <span>${item.price * item.quantity} ETB</span>
            </div>
          `).join('')}
        </div>
        <div class="order-card-footer">
          <span class="order-card-total">${o.total} ETB</span>
          <div style="display:flex; gap:8px">
            <button class="btn btn-ghost" onclick="reorder('${o.id}')">Reorder</button>
            ${o.status === 'Delivered' ? `<button class="btn btn-ghost" onclick="openReviewModal('${o.id}')">Rate Order</button>` : ''}
            <button class="btn btn-outline" onclick="trackExistingOrder('${o.id}')">Track</button>
          </div>
        </div>
      </div>
    `).join('');
  } else if(tab==='details'){
    content.innerHTML=`
      <div class="form-section">
        <div class="form-section-title">Account Details</div>` +
        `<div class="form-group"><label class="form-label">Full Name</label><input class="form-input" value="${currentUser.name}" id="profile-name-input"></div>` +
        `<div class="form-group"><label class="form-label">Email</label><input class="form-input" value="${currentUser.email}" id="profile-email-input"></div>` +
        `<div class="form-group"><label class="form-label">Phone</label><input class="form-input" placeholder="+251 9XX XXX XXX" id="profile-phone-input"></div>` +
        `<div class="form-group"><label class="form-label">New Password (leave blank to keep current)</label><input class="form-input" type="password" placeholder="••••••••" id="profile-password-input"></div>` +
        `<div class="form-group" style="display:flex; justify-content:space-between; align-items:center; background:var(--bg3); padding:16px; border-radius:var(--radius-sm); margin:20px 0">
           <div>
             <div style="font-weight:600; margin-bottom:4px">Two-Factor Authentication</div>
             <div style="font-size:12px; color:var(--muted)">Add an extra layer of security to your account.</div>
           </div>
           <label class="switch">
             <input type="checkbox" id="profile-2fa-input" ${currentUser.two_factor_enabled ? 'checked' : ''}>
             <span class="slider"></span>
           </label>
         </div>` +
        `<button class="btn btn-accent" onclick="updateProfile()">Save Changes</button>
      </div>
    `;
  } else if(tab==='addresses'){
    content.innerHTML=`
      <div class="form-section">
        <div class="form-section-title">Saved Addresses</div>
        <div class="order-card" style="margin-bottom:12px"><b>🏠 Home</b><p style="color:var(--muted);font-size:14px;margin-top:4px">Bole Road, House 45, Addis Ababa</p></div>
        <div class="order-card" style="margin-bottom:12px"><b>💼 Work</b><p style="color:var(--muted);font-size:14px;margin-top:4px">Kazanchis, Office Building B, Addis Ababa</p></div>
        <button class="btn btn-outline">+ Add New Address</button>
      </div>
    `;
  } else if(tab==='social'){
    const isGoogleLinked = !!currentUser.google_id;
    content.innerHTML=`
      <div class="form-section">
        <div class="form-section-title">Linked Social Accounts</div>
        <p style="font-size:14px; color:var(--muted); margin-bottom:24px">Manage your connected social profiles to simplify your login experience and sync your account across devices.</p>
        
        <div class="order-card" style="display:flex; justify-content:space-between; align-items:center; border:1px solid ${isGoogleLinked ? 'rgba(74,222,128,0.2)' : 'var(--border)'}">
          <div style="display:flex; align-items:center; gap:16px">
            <div style="width:44px; height:44px; background:var(--bg3); border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:22px">🌐</div>
            <div>
              <div style="font-weight:700">Google Account</div>
              <div style="font-size:13px; color:${isGoogleLinked ? 'var(--green)' : 'var(--muted)'}">
                ${isGoogleLinked ? 'Connected' : 'Not connected'}
              </div>
            </div>
          </div>
          <div>
            ${isGoogleLinked ? 
              `<button class="btn btn-ghost" style="color:var(--red); border-color:rgba(248,113,113,0.3)" onclick="unlinkSocial('google')">Disconnect</button>` :
              `<div id="g_id_signin_profile"></div>`
            }
          </div>
        </div>
      </div>
    `;
    
    if (!isGoogleLinked && window.google) {
      google.accounts.id.renderButton(
        document.getElementById("g_id_signin_profile"),
        { theme: "outline", size: "medium", text: "continue_with" }
      );
    }
  } else if(tab==='security'){
    const logs = await fetchSecurityLogs();
    content.innerHTML=`
      <div class="form-section">
        <div class="form-section-title">Security Log</div>
        <p style="font-size:14px; color:var(--muted); margin-bottom:24px">Review your recent activity to ensure your account remains secure.</p>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Event</th><th>IP Address</th><th>Browser / Device</th><th>Time</th><th>Action</th></tr></thead>
            <tbody>
              ${logs.map(log => `
                <tr>
                  <td><span class="badge ${log.status === 'success' ? 'badge-green' : 'badge-red'}">${log.status === 'success' ? 'Login' : 'Failed Attempt'}</span></td>
                  <td style="color:var(--muted)">${log.ip_address}</td>
                  <td style="font-size:12px; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap" title="${log.user_agent}">${log.user_agent}</td>
                  <td style="color:var(--muted)">${log.time}</td>
                  <td>
                    ${log.is_trusted > 0 
                      ? `<button class="btn btn-ghost" style="padding:4px 8px; font-size:11px; color:var(--red)" onclick="toggleTrustDevice('${log.ip_address}', false)">Untrust</button>` 
                      : `<button class="btn btn-ghost" style="padding:4px 8px; font-size:11px" onclick="toggleTrustDevice('${log.ip_address}', true)">Trust Device</button>`
                    }
                  </td>
                </tr>
              `).join('')}
              ${logs.length === 0 ? '<tr><td colspan="4" style="text-align:center; padding:20px">No activity recorded yet.</td></tr>' : ''}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }
}

async function toggleTrustDevice(ip, trust) {
  const fd = new FormData();
  fd.append('ip_address', ip);
  fd.append('trust', trust);

  try {
    const res = await fetch(API_BASE + 'trust_device_api.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(trust ? 'Device trusted successfully' : 'Device removed from trusted list', 'success');
      showProfileTab('security', document.querySelector('.profile-menu-item.active'));
    }
  } catch (err) {
    showToast('Failed to update trusted devices', 'error');
  }
}

async function fetchSecurityLogs() {
  try {
    const res = await fetch(API_BASE + 'security_logs_api.php');
    return await res.json();
  } catch (err) {
    return [];
  }
}

let selectedRating = 0;
let reviewOrderId = '';

function openReviewModal(orderId) {
  reviewOrderId = orderId;
  selectedRating = 0;
  document.getElementById('review-modal').style.display = 'flex';
  document.getElementById('review-comment').value = '';
  updateStarUI();
}

function closeReviewModal() {
  document.getElementById('review-modal').style.display = 'none';
}

function setRating(r) {
  selectedRating = r;
  updateStarUI();
}

function updateStarUI() {
  const stars = document.querySelectorAll('.rating-input span');
  stars.forEach((s, idx) => s.style.opacity = idx < selectedRating ? '1' : '0.3');
}

async function submitReview() {
  if (selectedRating === 0) return showToast('Please select a rating', 'error');
  const comment = document.getElementById('review-comment').value;
  const fd = new FormData();
  fd.append('order_id', reviewOrderId);
  fd.append('restaurant_id', currentRestaurant ? currentRestaurant.id : 1);
  fd.append('rating', selectedRating);
  fd.append('comment', comment);

  try {
    const res = await fetch(API_BASE + 'reviews_api.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'success');
      closeReviewModal();
      showProfileTab('orders');
    } else { showToast(result.error, 'error'); }
  } catch (err) { showToast('Submission failed', 'error'); }
}

async function updateProfile() {
  const name = document.getElementById('profile-name-input').value.trim();
  const email = document.getElementById('profile-email-input').value.trim();
  const password = document.getElementById('profile-password-input').value.trim();
  const twoFactor = document.getElementById('profile-2fa-input').checked ? 1 : 0;
  
  if (!name || !email) { showToast('Name and Email are required.', 'error'); return; }

  const fd = new FormData();
  fd.append('name', name);
  fd.append('email', email);
  fd.append('two_factor', twoFactor);
  if(password) fd.append('password', password);

  try {
    const res = await fetch(API_BASE + 'profile_update_api.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      currentUser.name = name;
      currentUser.email = email;
      currentUser.two_factor_enabled = !!twoFactor;
      updateNavForUser();
      renderProfile();
      showToast(result.message, 'success');
    } else {
      showToast(result.message, 'error');
    }
  } catch (e) { showToast('Update failed', 'error'); }
}

async function fetchCustomerOrders() {
  try {
    const response = await fetch(API_BASE + 'order_management.php?my_orders=1');
    pastOrders = await response.json();
  } catch (err) { console.error('Failed to fetch orders'); }
}

function trackExistingOrder(orderId) {
  currentOrderNumber = orderId;
  document.getElementById('tracker-order-id').textContent = 'Order #' + orderId;
  showPage('tracker');
  renderTracker();
}

async function renderOrders(){
  await fetchCustomerOrders();
  document.getElementById('orders-list').innerHTML=pastOrders.map(o=>`
    <div class="order-card">
      <div class="order-card-header">
        <div><div class="order-card-id">${o.id} · ${o.time}</div></div>
          <span class="badge badge-green">${o.status}</span>
        </div>
        <div class="order-card-items">${o.items}</div>
        <div class="order-card-footer">
          <span class="order-card-total">${o.total} ETB</span>
        <div style="display:flex;gap:8px">
          <button class="btn btn-ghost" onclick="reorder('${o.id}')">Reorder</button>
          <button class="btn btn-outline" onclick="trackExistingOrder('${o.id}')">Track</button>
        </div>
      </div>
    </div>
  `).join('');
}

function reorder(orderId){
  const order = pastOrders.find(o => o.id === orderId);
  if (!order) {
    showToast('Order not found', 'error');
    return;
  }
  
  order.items_list.forEach(item => {
    const itemObj = {
      id: item.id,
      name: item.name,
      emoji: item.emoji,
      price: parseFloat(item.price)
    };
    
    // Add to cart based on previous quantity
    for (let i = 0; i < item.quantity; i++) {
        addToCart(itemObj);
    }
  });
  
  showToast('Items from previous order added to cart!', 'success');
  showPage('cart');
}

// ─────────────────────────────────────────────────── ADMIN ──
let adminTab='dashboard';

async function renderAdmin(){
  await fetchAdminOrders();
  await fetchDashboardStats(); // Fetch dashboard stats
  await fetchDrivers(); // Fetch delivery drivers
  showAdminTab(adminTab);
}

async function showAdminTab(tab, el){
  adminTab=tab;
  document.querySelectorAll('.admin-nav-item').forEach(i=>i.classList.remove('active'));
  if(el) el.classList.add('active');
  const content=document.getElementById('admin-content');

  if(tab==='dashboard'){
    content.innerHTML=`
      <h2 style="margin-bottom:24px;letter-spacing:-.5px">Dashboard</h2>
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Today's Revenue</div><div class="stat-value" style="color:var(--accent)">${dashboardStats.revenueToday}<small style="font-size:14px"> ETB</small></div><div class="stat-change up">${dashboardStats.revenueChange} vs yesterday</div></div>
        <div class="stat-card"><div class="stat-label">Orders Today</div><div class="stat-value">${dashboardStats.ordersToday}</div><div class="stat-change up">${dashboardStats.ordersChange} than usual</div></div>
        <div class="stat-card"><div class="stat-label">Active Orders</div><div class="stat-value" style="color:var(--accent2)">${dashboardStats.activeOrders}</div><div class="stat-change">Currently processing</div></div>
        <div class="stat-card"><div class="stat-label">Avg Rating</div><div class="stat-value" style="color:var(--green)">${dashboardStats.avgRating} ⭐</div><div class="stat-change up">${dashboardStats.ratingChange} this week</div></div>
      </div>
      <div style="margin-bottom:16px;font-weight:700;font-size:16px">Recent Orders</div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Order ID</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Time</th><th>Action</th></tr></thead>
          <tbody>${adminOrders.map(o=>`
            <tr>
              <td style="font-weight:600">${o.id}</td>
              <td>${o.customer}</td>
              <td style="color:var(--muted)">${o.items}</td>
              <td style="font-weight:600">${o.total} ETB</td>
              <td><span class="badge ${o.status==='Delivered'?'badge-green':o.status==='Pending'?'badge-yellow':'badge-green'}">${o.status}</span></td>
              <td style="color:var(--muted)">${o.time}</td>
              <td><button class="btn btn-ghost" style="padding:6px 14px;font-size:13px" onclick="updateOrderStatus('${o.id}')">Update</button></td>
            </tr>
          `).join('')}</tbody>
        </table>
      </div>
    `;
  } else if(tab==='orders'){
    content.innerHTML=`
      <h2 style="margin-bottom:24px">All Orders</h2>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Order ID</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Time</th><th>Action</th></tr></thead>
          <tbody>${adminOrders.map(o=>`
            <tr>
              <td style="font-weight:600">${o.id}</td>
              <td>${o.customer}</td>
              <td style="color:var(--muted)">${o.items}</td>
              <td style="font-weight:600">${o.total} ETB</td>
              <td><span class="badge ${o.status==='Delivered'?'badge-green':o.status==='Pending'?'badge-yellow':'badge-green'}">${o.status}</span></td>
              <td style="color:var(--muted)">${o.time}</td>
              <td><button class="btn btn-ghost" style="padding:6px 14px;font-size:13px" onclick="updateOrderStatus('${o.id}')">Update Status</button></td>
            </tr>
          `).join('')}</tbody>
        </table>
      </div>
    `;
  } else if(tab==='menu'){
    content.innerHTML=`
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
        <h2>Menu Inventory</h2>
        <button class="btn btn-accent" onclick="showToast('Global menu editor coming soon', 'info')">+ Add Item</button>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Item</th><th>Restaurant</th><th>Price</th><th>Rating</th><th>Status</th></tr></thead>
          <tbody id="admin-menu-list"><tr><td colspan="5">Loading platform menu...</td></tr></tbody>
        </table>
      </div>
    `;
    fetchGlobalMenu();
  } else if(tab==='drivers'){
    content.innerHTML=`
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
        <h2>Delivery Drivers</h2>
        <button class="btn btn-accent" onclick="addDriver()">+ Add Driver</button>
      </div>
      <div class="stats-grid" style="margin-bottom:24px">
        <div class="stat-card"><div class="stat-label">Active Drivers</div><div class="stat-value" style="color:var(--green)">${deliveryDrivers.filter(d => d.status !== 'Available').length}</div></div>
        <div class="stat-card"><div class="stat-label">On Delivery</div><div class="stat-value" style="color:var(--accent)">${deliveryDrivers.filter(d => d.status === 'On Delivery').length}</div></div>
        <div class="stat-card"><div class="stat-label">Available</div><div class="stat-value">${deliveryDrivers.filter(d => d.status === 'Available').length}</div></div>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>Driver</th><th>Phone</th><th>Status</th><th>Location</th><th>Deliveries Today</th><th>Rating</th><th>Actions</th></tr></thead>
          <tbody>
            ${deliveryDrivers.map(d=>`
            <tr>
              <td style="font-weight:600">${d.name}</td>
              <td style="color:var(--muted)">${d.phone}</td>
              <td><span class="badge ${d.status==='Available'?'badge-green':'badge-yellow'}">${d.status}</span></td>
              <td style="color:var(--muted)">${d.latitude && d.longitude ? `${parseFloat(d.latitude).toFixed(4)}, ${parseFloat(d.longitude).toFixed(4)}` : 'Unknown'}</td>
              <td>${d.deliveriesToday} orders</td>
              <td>⭐ ${d.rating}</td>
              <td>
                <button class="btn btn-ghost" style="padding:6px 12px;font-size:12px" onclick="editDriver(${d.id})">Edit</button>
                <button class="btn btn-ghost" style="padding:6px 12px;font-size:12px;color:var(--red)" onclick="deleteDriver(${d.id})">Delete</button>
              </td>
            </tr>
          `).join('')}
          </tbody>
        </table>
      </div>
    `;
  } else if(tab==='admins'){
    content.innerHTML = `
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px">
        <h2>Administrator Management</h2>
        <button class="btn btn-accent" onclick="openAddAdminModal()">+ Add New Admin</button>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Created At</th></tr></thead>
          <tbody id="admin-users-list"><tr><td colspan="4">Loading admins...</td></tr></tbody>
        </table>
      </div>
    `;
    fetchAdminUsers();
  } else if(tab==='analytics'){
    content.innerHTML=`
      <h2 style="margin-bottom:24px">Analytics</h2>
      <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">This Week Revenue</div><div class="stat-value" style="color:var(--accent)">84,200 <small style="font-size:14px">ETB</small></div><div class="stat-change up">↑ 22% vs last week</div></div>
        <div class="stat-card"><div class="stat-label">Total Orders</div><div class="stat-value">312</div><div class="stat-change up">↑ 45 vs last week</div></div>
        <div class="stat-card"><div class="stat-label">New Customers</div><div class="stat-value">28</div><div class="stat-change up">↑ 8 vs last week</div></div>
        <div class="stat-card"><div class="stat-label">Avg Order Value</div><div class="stat-value">270 <small style="font-size:14px">ETB</small></div><div class="stat-change">Stable</div></div>
      </div>
      <div style="background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:24px;margin-top:8px">
        <div style="font-weight:700;margin-bottom:16px">Top Selling Items</div>
        ${[{n:'Margherita Pizza',sold:48,rev:8640},{n:'Classic Smash Burger',sold:41,rev:6560},{n:'Dragon Roll',sold:28,rev:7840},{n:'BBQ Chicken Pizza',sold:35,rev:8400},{n:'Spicy Tuna Roll',sold:24,rev:5760}].map((i,idx)=>`
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
            <span style="color:var(--muted);font-size:13px;width:20px">${idx+1}</span>
            <span style="flex:1;font-size:14px;font-weight:500">${i.n}</span>
            <span style="color:var(--muted);font-size:13px">${i.sold} sold</span>
            <span style="font-weight:700;color:var(--accent);min-width:80px;text-align:right">${i.rev} ETB</span>
          </div>
        `).join('')}
      </div>
    `;
  }
}

async function fetchAdminOrders() {
  try {
    const response = await apiFetch('order_management.php');
    adminOrders = await response.json();
  } catch (err) {
    console.error('Failed to fetch admin orders:', err);
  }
}

async function updateOrderStatus(id) {
  const newStatus = prompt("Enter new status (Pending, Preparing, Out for delivery, Delivered):", "Preparing");
  if (!newStatus) return;

  const fd = new FormData();
  fd.append('order_id', id);
  fd.append('status', newStatus);

  try {
    const res = await apiFetch('order_management.php', {
      method: 'POST',
      body: fd
    });
    const result = await res.json();
    
    if (result.success) {
      showToast(result.message, 'success');
      await renderAdmin(); // Refresh the data and UI
    } else {
      showToast(result.error || 'Update failed', 'error');
    }
  } catch (err) {
    showToast('Failed to connect to the server', 'error');
  }
}

// ────────────────────────────────────────────────── ADMIN DRIVER LOGIC ──
async function fetchDrivers() {
  try {
    const response = await apiFetch('driver_management.php');
    deliveryDrivers = await response.json();
  } catch (err) {
    console.error('Failed to fetch drivers:', err);
  }
}

async function addDriver() {
  const name = prompt("Driver Full Name:");
  const phone = prompt("Phone Number:");
  const latitude = prompt("Latitude (optional, e.g. 8.9806):");
  const longitude = prompt("Longitude (optional, e.g. 38.7578):");
  if (!name || !phone) return;

  const fd = new FormData();
  fd.append('action', 'add');
  fd.append('name', name);
  fd.append('phone', phone);
  if (latitude) fd.append('latitude', latitude);
  if (longitude) fd.append('longitude', longitude);

  try {
    const res = await fetch(API_BASE + 'driver_management.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'success');
      await renderAdmin();
    }
  } catch (err) { showToast('Error adding driver', 'error'); }
}

async function editDriver(id) {
  const d = deliveryDrivers.find(drv => drv.id == id);
  const newName = prompt("Edit Name:", d.name);
  const newPhone = prompt("Edit Phone:", d.phone);
  const newStatus = prompt("Edit Status (Available, On Delivery, Offline):", d.status);
  const newLatitude = prompt("Edit Latitude:", d.latitude || '');
  const newLongitude = prompt("Edit Longitude:", d.longitude || '');
  if (!newName || !newPhone) return;

  const fd = new FormData();
  fd.append('action', 'edit');
  fd.append('id', id);
  fd.append('name', newName);
  fd.append('phone', newPhone);
  fd.append('status', newStatus);
  if (newLatitude) fd.append('latitude', newLatitude);
  if (newLongitude) fd.append('longitude', newLongitude);

  try {
    const res = await fetch(API_BASE + 'driver_management.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'success');
      await renderAdmin();
    }
  } catch (err) { showToast('Error updating driver', 'error'); }
}

async function deleteDriver(id) {
  if (!confirm('Are you sure you want to remove this driver?')) return;
  try {
    const res = await fetch(API_BASE + `driver_management.php?action=delete&id=${id}`);
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'error');
      await renderAdmin();
    }
  } catch (err) { showToast('Error deleting driver', 'error'); }
}

// ─────────────────────────────────────────────────── SEARCH ──
function handleSearch(q){
  if(!q) return;
  showPage('restaurants');
  const filtered=restaurants.filter(r=>r.name.toLowerCase().includes(q.toLowerCase())||r.tags.some(t=>t.includes(q.toLowerCase())));
  document.getElementById('all-restaurants-grid').innerHTML=filtered.length?filtered.map(r=>restCard(r)).join(''):`<div class="empty-state"><div class="empty-state-icon">🔍</div><h3>No results for "${q}"</h3></div>`;
}

// ─────────────────────────────────────────────────── TOAST ──
function showToast(msg, type='success'){
  const c=document.getElementById('toasts');
  const t=document.createElement('div');
  t.className=`toast ${type}`;
  t.innerHTML=`<span>${type==='success'?'✅':'❌'}</span> ${msg}`;
  c.appendChild(t);
  setTimeout(()=>{t.style.opacity='0';t.style.transform='translateX(50px)';t.style.transition='.3s';setTimeout(()=>t.remove(),300);},3000);
}

// ────────────────────────────────────────────────── VOICE SEARCH ──
function startVoiceSearch() {
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (!SpeechRecognition) {
    showToast('Voice search not supported in this browser', 'error');
    return;
  }
  const recognition = new SpeechRecognition();
  const input = document.getElementById('nav-search-input');
  
  recognition.onstart = () => {
    input.classList.add('voice-active');
    input.placeholder = "Listening...";
  };
  recognition.onresult = (event) => {
    const query = event.results[0][0].transcript;
    input.value = query;
    handleSearch(query);
  };
  recognition.onend = () => {
    input.classList.remove('voice-active');
    input.placeholder = "Search restaurants or dishes…";
  };
  recognition.start();
}

// ────────────────────────────────────────────── MISSING UTILS ──
function renderRestaurantSkeletons() {
  const skeletons = [1, 2, 3].map(() => `
    <div class="rest-card skeleton-card">
      <div class="skeleton rest-img" style="height:180px; background:#eee; border-radius:12px"></div>
      <div class="rest-body">
        <div class="skeleton" style="height:20px; width:70%; background:#eee; margin-bottom:10px"></div>
        <div class="skeleton" style="height:15px; width:40%; background:#eee"></div>
      </div>
    </div>
  `).join('');
  
  ['featured-grid', 'popular-grid', 'all-restaurants-grid'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.innerHTML = skeletons;
  });
}

function handleMenuSearch(query, restaurantId) {
  currentMenuSearch = query;
  renderMenuContent(restaurantId);
}

function updatePasswordStrengthMeter(pass) {
  const bar = document.getElementById('password-strength-bar');
  const text = document.getElementById('password-strength-text');
  if (!bar || !text) return;

  let strength = 0;
  if (pass.length > 5) strength++;
  if (pass.length > 8) strength++;
  if (/[A-Z]/.test(pass)) strength++;
  if (/[0-9]/.test(pass)) strength++;
  if (/[^A-Za-z0-9]/.test(pass)) strength++;

  const levels = [
    { color: '#eee', text: '', width: '0%' },
    { color: '#ff4d4d', text: 'Weak', width: '20%' },
    { color: '#ffa64d', text: 'Fair', width: '40%' },
    { color: '#ffff4d', text: 'Good', width: '60%' },
    { color: '#99ff33', text: 'Strong', width: '80%' },
    { color: '#33cc33', text: 'Very Strong', width: '100%' }
  ];

  const level = levels[strength];
  bar.style.width = level.width;
  bar.style.backgroundColor = level.color;
  text.textContent = level.text;
  text.style.color = level.color;
}

function resetPasswordStrengthMeter() {
  updatePasswordStrengthMeter('');
}

function updateInstructionsCounter(el) {
  const counter = document.getElementById('instructions-counter');
  if (counter) {
    counter.textContent = `${el.value.length} / ${el.maxLength}`;
  }
}

function setRating(r) {
  selectedRating = r;
  const stars = document.querySelectorAll('.rating-input span');
  stars.forEach((s, idx) => s.style.opacity = idx < r ? '1' : '0.3');
}


// ────────────────────────────────────────────────── DRIVER PANEL ──
async function renderDriver() {
  showDriverTab('tasks');
}

async function showDriverTab(tab, el) {
  if (el) {
    document.querySelectorAll('.admin-nav-item').forEach(i => i.classList.remove('active'));
    el.classList.add('active');
  }
  const content = document.getElementById('driver-content');
  if (!content) return;

  if (tab === 'tasks') {
    content.innerHTML = `<div class="skeleton" style="height:300px; width:100%"></div>`;
    try {
      const res = await apiFetch('order_management.php');
      const orders = await res.json();
      
      if (!Array.isArray(orders) || orders.length === 0) {
        content.innerHTML = `<h2>🛵 My Delivery Tasks</h2><div class="empty-state"><h3>No active tasks</h3><p>You have no orders assigned to you at the moment.</p></div>`;
        return;
      }

      content.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px">
          <h2>🛵 My Delivery Tasks</h2>
          <button class="btn btn-ghost" onclick="showDriverTab('tasks')">🔄 Refresh</button>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Order ID</th><th>Customer & Address</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>${orders.map(o => `
              <tr>
                <td style="font-weight:600">${o.id}</td>
                <td><b>${o.customer}</b><br><small style="color:var(--muted)">📍 ${o.address || 'Standard Delivery'}</small></td>
                <td style="color:var(--muted)">${o.items}</td>
                <td style="font-weight:600">${o.total} ETB</td>
                <td><span class="badge ${o.status === 'delivered' ? 'badge-green' : 'badge-yellow'}">${o.status}</span></td>
                <td>
                   <select class="form-input" style="padding:6px; font-size:12px; width:auto" onchange="updateDriverOrderStatus('${o.id}', this.value)">
                      <option value="">Update Status...</option>
                      <option value="out_for_delivery" ${o.status === 'out_for_delivery' ? 'selected' : ''}>Picked up / En Route</option>
                      <option value="delivered" ${o.status === 'delivered' ? 'selected' : ''}>Mark Delivered</option>
                   </select>
                </td>
              </tr>
            `).join('')}</tbody>
          </table>
        </div>
      `;
    } catch (e) {
      content.innerHTML = `<div class="alert alert-error">Failed to connect to order management system.</div>`;
    }
  } else if (tab === 'earnings') {
    const res = await apiFetch('driver_earnings_api.php');
    const data = await res.json();
    content.innerHTML = `
      <h2>💰 My Earnings</h2>
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Total Payout</div>
          <div class="stat-value" style="color:var(--green)">${parseFloat(data.total_earnings || 0).toFixed(2)} <small>ETB</small></div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Completed Trips</div>
          <div class="stat-value">${data.total_trips || 0}</div>
        </div>
      </div>
      <p style="color:var(--muted); font-size:14px">Payouts are processed every Monday morning to your linked account.</p>
    `;
  } else {
    content.innerHTML = `<h2 style="text-transform: capitalize">${tab.replace('-', ' ')}</h2><p style="color:var(--muted)">The ${tab} module is currently being updated.</p>`;
  }
}

async function updateDriverOrderStatus(orderId, status) {
  if (!status) return;
  const fd = new FormData();
  fd.append('order_id', orderId);
  fd.append('status', status);
  try {
    const res = await fetch(API_BASE + 'order_management.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'success');
      showDriverTab('tasks');
    } else {
      showToast(result.error || 'Failed to update order', 'error');
    }
  } catch (e) {
    showToast('Server error during status update', 'error');
  }
}

// ──────────────────────────────────────────────── RESTAURANT PANEL ──
async function renderRestaurant() {
  showRestTab('live-orders');
}

async function showRestTab(tab, el) {
  if (el) {
    document.querySelectorAll('.admin-nav-item').forEach(i => i.classList.remove('active'));
    el.classList.add('active');
  }
  const content = document.getElementById('restaurant-content');
  
  if (tab === 'live-orders') {
    content.innerHTML = `<div class="skeleton" style="height:300px; width:100%"></div>`;
    try {
      const res = await fetch(API_BASE + 'order_management.php');
      const orders = await res.json();
      
      if (orders.length === 0) {
        content.innerHTML = `<h2>🔥 Live Orders</h2><div class="empty-state"><h3>No active orders</h3><p>New orders will appear here as soon as customers place them.</p></div>`;
        return;
      }

      content.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px">
          <h2>🔥 Live Orders</h2>
          <button class="btn btn-ghost" onclick="showRestTab('live-orders')">🔄 Refresh List</button>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Order ID</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Time</th><th>Action</th></tr></thead>
            <tbody>${orders.map(o => `
              <tr>
                <td style="font-weight:600">${o.id}</td>
                <td>${o.customer}</td>
                <td style="color:var(--muted)">${o.items}</td>
                <td style="font-weight:600">${o.total} ETB</td>
                <td><span class="badge ${o.status === 'delivered' ? 'badge-green' : 'badge-yellow'}">${o.status}</span></td>
                <td style="color:var(--muted)">${o.time}</td>
                <td>
                   <select class="form-input" style="padding:6px; font-size:12px; width:auto" onchange="updateRestOrderStatus('${o.id}', this.value)">
                      <option value="">Update Status...</option>
                      <option value="preparing" ${o.status === 'preparing' ? 'selected' : ''}>Preparing</option>
                      <option value="out_for_delivery" ${o.status === 'out_for_delivery' ? 'selected' : ''}>Ready for Pick-up</option>
                      <option value="delivered" ${o.status === 'delivered' ? 'selected' : ''}>Mark Delivered</option>
                   </select>
                </td>
              </tr>
            `).join('')}</tbody>
          </table>
        </div>
      `;
    } catch (e) {
      content.innerHTML = `<div class="alert alert-error">Failed to connect to order management system.</div>`;
    }
  } else {
    content.innerHTML = `<h2 style="text-transform: capitalize">${tab.replace('-', ' ')}</h2><p style="color:var(--muted)">Management module for ${tab} is currently being updated.</p>`;
  }
}

async function updateRestOrderStatus(orderId, status) {
  if (!status) return;
  const fd = new FormData();
  fd.append('order_id', orderId);
  fd.append('status', status);
  try {
    const res = await fetch(API_BASE + 'order_management.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'success');
      showRestTab('live-orders');
    } else {
      showToast(result.error || 'Failed to update order', 'error');
    }
  } catch (e) {
    showToast('Server error during status update', 'error');
  }
}

// ─────────────────────────────────────────────────── INIT ──
fetchRestaurants();
checkAuthStatus();

async function fetchAdminUsers() {
  try {
    const res = await apiFetch('admin_management_api.php');
    const admins = await res.json();
    const tbody = document.getElementById('admin-users-list');
    if (!tbody) return;
    
    tbody.innerHTML = admins.map(a => `
      <tr>
        <td>#${a.id}</td>
        <td style="font-weight:600">${a.name}</td>
        <td>${a.email}</td>
        <td style="color:var(--muted)">${a.created_at}</td>
      </tr>
    `).join('');
  } catch (e) {
    console.error('Failed to fetch admins');
  }
}

async function openAddAdminModal() {
  const name = prompt("Enter New Admin Name:");
  if (name === null) return;
  const email = prompt("Enter New Admin Email:");
  if (email === null) return;
  const password = prompt("Enter New Admin Password:");
  if (password === null) return;
  const confirmPassword = prompt("Confirm New Admin Password:");
  if (confirmPassword === null) return;
  
  if (password !== confirmPassword) {
    showToast('Passwords do not match', 'error');
    return;
  }

  const fd = new FormData();
  fd.append('name', name);
  fd.append('email', email);
  fd.append('password', password);
  fd.append('password_confirm', confirmPassword);

  try {
    const res = await apiFetch('admin_management_api.php', { method: 'POST', body: fd });
    const result = await res.json();
    if (result.success) {
      showToast(result.message, 'success');
      showAdminTab('admins');
    } else {
      showToast(result.error, 'error');
    }
  } catch (e) {
    showToast('Failed to add admin', 'error');
  }
}

async function fetchGlobalMenu() {
    const tbody = document.getElementById('admin-menu-list');
    if (!tbody) return;
    try {
        const res = await fetch(API_BASE + 'menu_management.php');
        const items = await res.json();
        tbody.innerHTML = items.map(i => `
            <tr>
                <td style="display:flex;align-items:center;gap:10px">${i.emoji} <b>${i.name}</b></td>
                <td>ID: ${i.restaurant_id}</td>
                <td style="font-weight:600;color:var(--accent)">${i.price} ETB</td>
                <td>⭐ ${i.rating || '4.0'}</td>
                <td><span class="badge badge-green">${i.availability ? 'Active' : 'Hidden'}</span></td>
            </tr>
        `).join('');
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="5">Failed to load menu data</td></tr>';
    }
}
