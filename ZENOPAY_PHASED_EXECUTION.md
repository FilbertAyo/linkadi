# ZenoPay Implementation – Phased Execution Plan

Execute each phase in order. After completing a phase, test or verify before moving to the next. You can say "do phase N" to run that phase only.

---

## Phase 1: Config and environment

**Goal:** ZenoPay API key and URL are configurable; app can read them.

**Steps:**
1. Create `config/zenopay.php` with:
   - `api_key` from env `ZENOPAY_API_KEY`
   - `api_url` from env `ZENOPAY_API_URL` (default: `https://zenoapi.com/api/payments/mobile_money_tanzania`)
   - `webhook_path` = `'/webhooks/zenopay'` (for building full webhook URL)
2. Add to `.env`: `ZENOPAY_API_KEY=` and optionally `ZENOPAY_API_URL=`
3. Add same variables to `.env.example` with placeholder values and short comments

**Deliverables:** `config/zenopay.php`; `.env` and `.env.example` updated. No code should hardcode the API key.

**Verify:** `php artisan tinker` → `config('zenopay.api_key')` and `config('zenopay.api_url')` return expected values (after you set the key in `.env`).

---

## Phase 2: Database – link order to ZenoPay

**Goal:** Each order can store the ZenoPay `order_id` (UUID) so the webhook can find the order.

**Steps:**
1. Create migration: add to `orders` table:
   - `zenopay_order_id` (nullable string, unique, indexed)
2. Run migration: `php artisan migrate`
3. Add `zenopay_order_id` to `Order` model `$fillable`

**Deliverables:** New migration file; `Order` model updated.

**Verify:** Migration runs without error; in tinker, `Order::first()` has attribute `zenopay_order_id`.

---

## Phase 3: ZenoPay API service

**Goal:** One place that talks to ZenoPay: initiate payment and optionally check status.

**Steps:**
1. Create `app/Services/ZenoPayService.php` with:
   - **initiatePayment(Order $order, string $phone, string $email, string $name): array**
     - Generate UUID (`Str::uuid()->toString()`)
     - Save `zenopay_order_id` on the order
     - POST to ZenoPay API (config URL) with headers `Content-Type: application/json`, `x-api-key`, body: `order_id`, `buyer_email`, `buyer_name`, `buyer_phone`, `amount` (int TZS), `webhook_url` (e.g. `config('app.url') . config('zenopay.webhook_path')`)
     - Timeout 15 seconds
     - Return `['success' => true, 'message' => '...', 'order_id' => $uuid]` or `['success' => false, 'message' => '...']` based on response (e.g. `resultcode === '000'` or `status === 'success'`)
   - **Optional for later:** `checkStatus(string $zenopayOrderId): array` – GET ZenoPay order-status and return parsed status

**Deliverables:** `app/Services/ZenoPayService.php`.

**Verify:** Unit test or manual test: call `initiatePayment` with a test order and valid phone; expect ZenoPay to respond (or a clear error if key/URL wrong). Do not mark order as paid in this phase.

---

## Phase 4: Webhook route and CSRF

**Goal:** ZenoPay can POST to our app; Laravel accepts the request.

**Steps:**
1. In `routes/web.php`, inside the existing `webhooks` group, add:
   - `Route::post('/zenopay', [PaymentWebhookController::class, 'zenopay'])->name('zenopay');`
2. In `bootstrap/app.php`, exclude webhooks from CSRF (e.g. add to `validateCsrfTokens(except: [...])` the path(s) like `webhooks/*` or `webhooks/zenopay` so ZenoPay’s POST is not blocked)

**Deliverables:** New webhook route; CSRF exception for webhooks.

**Verify:** Route exists: `php artisan route:list --path=webhooks`. CSRF: in a separate request (e.g. Postman) POST to `/webhooks/zenopay` with wrong body – you should get 401 or 404, not 419 CSRF.

---

## Phase 5: Webhook handler (ZenoPay)

**Goal:** When ZenoPay sends “payment completed”, we find the order and mark it paid.

**Steps:**
1. In `app/Http/Controllers/Webhook/PaymentWebhookController.php`, add method **zenopay(Request $request)**:
   - Check `x-api-key` header === `config('zenopay.api_key')`; if not, return 401 JSON
   - Parse JSON: `order_id`, `payment_status`, `reference`
   - Find `Order` by `zenopay_order_id` = `order_id`; if not found, return 404
   - If `payment_status !== 'COMPLETED'`, return 200 (no error)
   - If order already `payment_status === 'paid'`, return 200 (idempotent)
   - Call `PaymentService::processPayment($order, ['method' => 'zenopay', 'reference' => $reference])`
   - Return 200 JSON with short success message
2. Inject or resolve `PaymentService` in the controller if not already

**Deliverables:** `PaymentWebhookController::zenopay` implemented.

**Verify:** Simulate webhook (Postman/curl): POST to `/webhooks/zenopay` with valid `x-api-key` and body `{ "order_id": "<uuid-from-phase-3-test>", "payment_status": "COMPLETED", "reference": "TEST123" }`. Order should become paid and profiles/cards activated (or log errors if something is missing).

---

## Phase 6: Payment initiation in OrderController

**Goal:** User can start a ZenoPay payment from the payment page.

**Steps:**
1. In `app/Http/Controllers/Client/OrderController.php`, in **processPayment**:
   - Extend validation: allow `payment_method` = `zenopay` (in addition to existing mpesa, tigo_pesa, etc.)
   - When `payment_method === 'zenopay'`:
     - Require `phone_number`; optionally require or default `buyer_email`, `buyer_name` from request or `Auth::user()`
     - Call `ZenoPayService::initiatePayment($order, $phone, $email, $name)`
     - If success: redirect back to `route('dashboard.orders.payment', $order)` with success flash: e.g. "Payment initiated. Check your phone for the USSD prompt."
     - If failure: redirect back with error flash and input old
   - Keep existing behavior for other payment methods (e.g. mock or manual)

**Deliverables:** OrderController updated so form can submit with `payment_method=zenopay` and trigger ZenoPay.

**Verify:** From payment page, submit with ZenoPay + phone; you should be redirected back with “Check your phone” and the order should have `zenopay_order_id` set.

---

## Phase 7: Payment page UI – Online Payment form

**Goal:** User sees “Online Payment” as an option and can enter phone and submit.

**Steps:**
1. In `resources/views/client/orders/payment.blade.php`:
   - Replace the “Coming Soon” Online Payment block with an active form
   - Form action: `route('dashboard.orders.process-payment', $order)`, method POST, CSRF
   - Fields: hidden `payment_method` = `zenopay`; `phone_number` (required, placeholder e.g. 07XXXXXXXX); optionally `buyer_email`, `buyer_name` (pre-fill from `Auth::user()` if available)
   - Submit button: e.g. “Pay with M-Pesa / Tigo Pesa / Airtel Money”
2. Ensure only one payment method is “selected” at a time if you have radio-style choice (e.g. Online vs Manual)

**Deliverables:** Payment view shows working Online Payment form.

**Verify:** Open payment page for a pending order; submit Online Payment with a valid phone; Phase 6 behavior: redirect and “Check your phone” message.

---

## Phase 8: Payment status polling (optional)

**Goal:** After initiating, the page can poll and redirect when payment is paid.

**Steps:**
1. Add route: e.g. `GET dashboard/orders/{order}/payment-status` → `OrderController::paymentStatus` (or similar), returning JSON `{ "status": "pending"|"paid"|"failed" }` from `$order->payment_status`
2. In payment view, when we have just initiated ZenoPay (e.g. success flash “Check your phone”):
   - Show “Waiting for payment…” message
   - Optional: poll `GET payment-status` every 2–3 seconds; when `status === 'paid'`, redirect to `route('dashboard.orders.show', $order)` or reload with success message

**Deliverables:** Optional status endpoint and polling UI.

**Verify:** Initiate payment, then complete it on phone (or trigger webhook manually); payment page should eventually show paid and redirect or refresh.

---

## Summary table

| Phase | Name                         | Depends on |
|-------|------------------------------|------------|
| 1     | Config and environment       | —          |
| 2     | Database (zenopay_order_id)  | —          |
| 3     | ZenoPayService               | 1, 2       |
| 4     | Webhook route + CSRF         | —          |
| 5     | Webhook handler              | 1, 2, 4    |
| 6     | OrderController initiation   | 3          |
| 7     | Payment page form            | 6          |
| 8     | Status polling (optional)    | 6, 7       |

You can run **Phase 1 and 2** in parallel, then **4** anytime. **Phase 3** needs 1 and 2. **Phase 5** needs 1, 2, 4. **Phase 6** needs 3. **Phase 7** needs 6. **Phase 8** is optional and needs 6 (and 7 for full UX).

When you’re ready, say which phase to execute next (e.g. “Do phase 1” or “Start with phase 1 and 2”).
