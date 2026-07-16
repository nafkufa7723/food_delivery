# FreshTable Delivery Roadmap

## Current state
- Project has been split into `backend/` and `frontend/`.
- Frontend already includes a payment selection UI for:
  - Cash on Delivery
  - Credit / Debit Card
  - TeleBirr
  - CBE Birr
- Backend currently supports PHP-based order, restaurant, driver, review, and auth routes.
- `frontend/script.js` already uses `API_BASE = '../backend/'` for backend requests.

## Phase 1 — Basic MVP
### User app
- Restaurant list and search
- Menu browsing
- Cart and order placement
- Basic order status tracking

### Order system
- `place_order_api.php`
- `order_status_api.php`
- `restaurants_api.php`
- `menu_management.php`
- `reviews_api.php`

## Phase 2 — Driver app + live tracking
### Driver features
- Driver management CRUD in `backend/driver_management.php`
- Admin panel driver list in `frontend/food.html`
- Driver status flow: Available / On Delivery / Offline

### Live tracking
- Simulated tracker UI already exists in frontend
- Next step: connect driver locations via backend and map service

## Phase 3 — Payments
### Ethiopia payment options
- TeleBirr
- CBE Birr
- Cash on Delivery

### Global payment option
- Stripe

### Implementation notes
- Add backend payment route(s) to validate/record chosen payment method
- Create separate flows for:
  - card payments via Stripe
  - mobile money via TeleBirr / CBE
  - cash on delivery as default fallback
- Persist payment method per order in the database

## Phase 4 — Advanced smart features
### AI predictions
- Predict delivery time using:
  - restaurant prep time
  - current order volume
  - traffic/rush hour patterns
  - driver distance
- Display ETA before order confirmation

### Smart pricing
- Add surge/rush pricing rules based on:
  - order volume
  - delivery demand
  - time of day (lunch/dinner peaks)

### Smart matching
- Auto-assign the nearest available driver
- Use driver status and location to choose best match

### Route optimization
- Integrate with Google Maps API or similar
- Optimize delivery routes and ETAs

## Suggested implementation order for STEP 8
1. Add driver location and availability data to backend.
2. Implement nearest-driver selection in `backend/place_order_api.php` or a dedicated assignment route.
3. Add a simple ETA model using current delivery time, distance, and order load.
4. Expand order summary UI to show predicted delivery time.
5. Add smart pricing flags to the order total before checkout.
6. Add Google Maps route optimization as an optional enhancement.

## Notes
- `frontend/food.html` already contains the UI for payment selection and order tracking.
- The main work for advanced features is backend logic and dataset support.
- If you want, I can next add a `backend/ai_prediction.php` stub and a `backend/payment_method.php` route.
