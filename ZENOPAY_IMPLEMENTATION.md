# ZenoPay API Implementation Documentation

## Overview

This document provides comprehensive documentation of the ZenoPay API integration in the NasiAcademy platform. The implementation enables secure mobile money payments for Tanzania, supporting course and product purchases through M-Pesa and other mobile money providers.

## Architecture Overview

The ZenoPay integration follows a multi-layered architecture:

- **API Layer**: Next.js API routes for payment initiation, status checking, and webhooks
- **Business Logic**: Payment processing, validation, and enrollment management
- **Data Layer**: Prisma ORM for payment and enrollment tracking
- **Security**: API key authentication and webhook verification

## Core Components

### 1. Environment Configuration

**File**: `lib/env.ts`

```typescript
// Required environment variables
ZENOPAY_API_KEY: z.string().min(1),
ZENOPAY_API_URL: z.string().min(1),
ZENOPAY_WEBHOOK_URL: z.string().optional(),
```

**Environment Variables**:
- `ZENOPAY_API_KEY`: Your ZenoPay API authentication key
- `ZENOPAY_API_URL`: ZenoPay API endpoint (https://zenoapi.com/api/payments/mobile_money_tanzania)
- `ZENOPAY_WEBHOOK_URL`: Dynamically constructed webhook URL

### 2. Payment Provider Configuration

**File**: `lib/paymentProviders.ts`

```typescript
export const PAYMENT_PROVIDERS = ["ZENOPAY", "SNIPPE"] as const;
export type PaymentProvider = (typeof PAYMENT_PROVIDERS)[number];
export const DEFAULT_PAYMENT_PROVIDER: PaymentProvider = "ZENOPAY";
```

The system supports multiple payment providers with ZenoPay as the default.

## API Endpoints

### 1. Payment Initiation

**Endpoint**: `POST /api/payments/initiate`

**Purpose**: Initiates a new payment transaction through ZenoPay

**Request Body**:
```json
{
  "buyer_email": "customer@example.com",
  "buyer_name": "John Doe", 
  "buyer_phone": "0744963858",
  "amount": 1000
}
```

**Query Parameters**:
- `course_id`: Course ID (for course purchases)
- `product_id`: Product ID (for product purchases)

**Implementation Details**:

1. **Authentication**: Validates user session using `getServerSessionCached()`
2. **Input Validation**: Validates email format, phone number, and amount
3. **Duplicate Prevention**: Checks for existing COMPLETED payments
4. **Provider Selection**: Uses `getActivePaymentProvider()` to determine payment provider
5. **Database Transaction**: Creates payment record with PENDING status
6. **API Integration**: Calls ZenoPay API with proper headers and payload

**ZenoPay API Call**:
```typescript
const res = await fetch(env.ZENOPAY_API_URL!, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'x-api-key': env.ZENOPAY_API_KEY!,
  },
  body: JSON.stringify({
    order_id,
    buyer_email,
    buyer_name,
    buyer_phone,
    amount: amountInt,
    webhook_url: zenopayWebhookUrl,
  }),
  signal: controller.signal,
});
```

**Success Response**:
```json
{
  "success": true,
  "message": "Payment initiated successfully. Check your phone for USSD prompt.",
  "order_id": "uuid-string",
  "data": {
    "status": "success",
    "resultcode": "000",
    "message": "Request in progress. You will receive a callback shortly"
  }
}
```

### 2. Payment Status Check

**Endpoint**: `GET /api/payments/status?order_id={ORDER_ID}`

**Purpose**: Checks the status of a payment transaction

**Features**:
- **Intelligent Caching**: Different TTL based on payment status
  - PENDING: 2 seconds
  - COMPLETED: 30 seconds
  - FAILED/CANCELLED: 1 minute
- **Provider Integration**: Calls ZenoPay status API for pending payments
- **Automatic Updates**: Updates database when status changes
- **Enrollment Management**: Automatically enrolls users upon successful payment

**ZenoPay Status API Call**:
```typescript
const zenoResponse = await fetch(
  `https://zenoapi.com/api/payments/order-status?order_id=${order_id}`,
  {
    method: 'GET',
    headers: {
      'x-api-key': env.ZENOPAY_API_KEY,
      'Content-Type': 'application/json',
    },
    signal: controller.signal,
  }
);
```

**Response Format**:
```json
{
  "status": "success",
  "message": "Payment status retrieved",
  "data": {
    "id": "payment-id",
    "orderId": "order-id",
    "status": "COMPLETED",
    "amount": "1000.00",
    "currency": "TZS",
    "reference": "0936183435",
    "transactionId": "CEJ3I3SETSN",
    "paidAt": "2025-05-19T08:45:00.000Z"
  }
}
```

### 3. Webhook Handler

**Endpoint**: `POST /api/webhooks/zenopay`

**Purpose**: Receives payment status updates from ZenoPay

**Security Features**:
- **API Key Verification**: Validates `x-api-key` header
- **Duplicate Prevention**: Ignores unchanged status updates
- **Error Handling**: Comprehensive logging and error responses

**Webhook Payload**:
```json
{
  "order_id": "uuid-string",
  "payment_status": "COMPLETED",
  "reference": "0936183435",
  "metadata": {
    "product": "..."
  }
}
```

**Processing Flow**:
1. Verify API key
2. Find payment record by order_id
3. Process only COMPLETED status changes
4. Call `completePaymentAndEnroll()` utility
5. Update payment status and create enrollments

## Database Schema

### Payment Model

**Table**: `Payment`

```typescript
interface Payment {
  id: string;
  orderId: string;           // UUID for ZenoPay order
  amount: string;            // Payment amount in TZS
  status: PaymentStatus;     // PENDING | COMPLETED | FAILED | CANCELLED
  userId: string;            // User who made the payment
  courseId?: string;         // Course ID (if applicable)
  productId?: string;        // Product ID (if applicable)
  instructorShare: string;   // Instructor's share percentage
  platformFee: string;      // Platform fee percentage
  currency: string;          // TZS
  paymentMethod: string;     // MOBILE_MONEY
  provider: PaymentProvider; // ZENOPAY | SNIPPE
  reference?: string;        // ZenoPay transaction reference
  transactionId?: string;    // ZenoPay transaction ID
  paidAt?: Date;            // Payment completion timestamp
  createdAt: Date;
  updatedAt: Date;
}
```

## Utility Functions

### 1. Payment Finalization

**File**: `lib/utils/paymentFinalize.ts`

**Function**: `completePaymentAndEnroll(paymentId, reference)`

**Purpose**: Completes payment processing and handles enrollments

**Features**:
- Updates payment status to COMPLETED
- Creates/updates course enrollments
- Updates course/product revenue
- Invalidates relevant cache paths

### 2. Payment Provider Selection

**File**: `app/data/admin/get-payment-settings.ts`

**Function**: `getActivePaymentProvider()`

**Purpose**: Determines the active payment provider from database settings

**Logic**:
1. Fetches provider from `payoutSetting` table
2. Falls back to ZENOPAY as default
3. Validates provider type

## Error Handling

### 1. API Level Errors

**Payment Initiation Errors**:
- `401 Unauthorized`: Invalid user session
- `400 Bad Request`: Missing required fields or invalid data
- `404 Not Found`: Course/product not found
- `409 Conflict`: Duplicate payment attempt
- `500 Internal Server Error`: Database or API errors

**Status Check Errors**:
- `400 Bad Request`: Missing order_id
- `404 Not Found`: Payment not found
- `500 Internal Server Error`: Provider API failures

### 2. ZenoPay API Errors

**Error Response Format**:
```json
{
  "status": "error",
  "message": "Invalid API Key or request payload"
}
```

**Common Error Cases**:
- Invalid API Key (401)
- Rate limit exceeded (429)
- Service unavailable (500+)
- Request timeout (handled with AbortController)

### 3. Timeout Handling

**Implementation**: 15-second timeout for all ZenoPay API calls

```typescript
const controller = new AbortController();
const timeout = setTimeout(() => controller.abort(), 15000);

const res = await fetch(url, {
  signal: controller.signal,
}).finally(() => clearTimeout(timeout));
```

## Security Measures

### 1. API Authentication

- **Session Validation**: All endpoints require authenticated user sessions
- **API Key Security**: ZenoPay API key stored in environment variables
- **Webhook Verification**: Webhook endpoints validate API key headers

### 2. Data Validation

- **Input Sanitization**: All user inputs validated before processing
- **Amount Validation**: Positive number validation for payment amounts
- **Phone Number Format**: Tanzanian mobile number format validation
- **Email Format**: Standard email format validation

### 3. Duplicate Prevention

- **Existing Payment Check**: Prevents duplicate purchases
- **Idempotent Webhooks**: Ignores duplicate status updates
- **Database Constraints**: Unique constraints on order IDs

## Payment Flow Diagram

```
1. User Initiates Payment
   ↓
2. POST /api/payments/initiate
   ↓
3. Validate User & Input
   ↓
4. Check for Existing Payment
   ↓
5. Create Database Record (PENDING)
   ↓
6. Call ZenoPay API
   ↓
7. Return Response to User
   ↓
8. User Completes Payment (Mobile Money)
   ↓
9. ZenoPay Sends Webhook
   ↓
10. POST /api/webhooks/zenopay
   ↓
11. Update Payment Status
   ↓
12. Create Enrollment
   ↓
13. Update Revenue
```

## Configuration Steps

### 1. Environment Setup

Add these variables to your `.env` file:

```env
ZENOPAY_API_KEY=your_zenopay_api_key
ZENOPAY_API_URL=https://zenoapi.com/api/payments/mobile_money_tanzania
NEXT_PUBLIC_BASE_URL=https://your-domain.com
```

### 2. Database Setup

Ensure your Prisma schema includes the Payment model with required fields:

```prisma
model Payment {
  id              String   @id @default(cuid())
  orderId         String   @unique
  amount          String
  status          PaymentStatus @default(PENDING)
  userId          String
  courseId        String?
  productId       String?
  instructorShare String
  platformFee     String
  currency        String   @default("TZS")
  paymentMethod   String   @default("MOBILE_MONEY")
  provider        PaymentProvider @default(ZENOPAY)
  reference       String?
  transactionId   String?
  paidAt          DateTime?
  createdAt       DateTime @default(now())
  updatedAt       DateTime @updatedAt
  
  user            User     @relation(fields: [userId], references: [id])
  course          Course?  @relation(fields: [courseId], references: [id])
  product         Product? @relation(fields: [productId], references: [id])
}
```

### 3. Webhook Configuration

Set your webhook URL in ZenoPay dashboard to:
```
https://your-domain.com/api/webhooks/zenopay
```

## Testing

### 1. Development Testing

Use small amounts (100 TZS) for testing:
- Test successful payments
- Test failed payments
- Test webhook delivery
- Test duplicate prevention

### 2. API Testing Examples

**Initiate Payment**:
```bash
curl -X POST "http://localhost:3000/api/payments/initiate?course_id=course-id" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer your-session-token" \
  -d '{
    "buyer_email": "test@example.com",
    "buyer_name": "Test User",
    "buyer_phone": "0744963858",
    "amount": 100
  }'
```

**Check Status**:
```bash
curl -X GET "http://localhost:3000/api/payments/status?order_id=your-order-id" \
  -H "Authorization: Bearer your-session-token"
```

## Monitoring and Logging

### 1. Logging Strategy

All payment operations include comprehensive logging:
- Payment initiation requests/responses
- API call details and responses
- Database operations
- Error details with stack traces
- Webhook processing

### 2. Key Metrics to Monitor

- Payment success rate
- API response times
- Webhook delivery success
- Error rates by type
- Transaction volumes

## Best Practices

### 1. Performance

- **Caching**: Intelligent caching for status checks
- **Timeouts**: 15-second timeouts for external API calls
- **Database Indexing**: Proper indexes on order_id and user_id

### 2. Reliability

- **Retry Logic**: Graceful handling of API failures
- **Fallback Behavior**: Return cached data when API is unavailable
- **Error Recovery**: Comprehensive error handling and logging

### 3. Security

- **Environment Variables**: Never expose API keys in client code
- **HTTPS**: Always use HTTPS for webhook URLs
- **Validation**: Validate all inputs and API responses

## Troubleshooting

### Common Issues

1. **API Key Errors**
   - Verify ZENOPAY_API_KEY is correct
   - Check environment variable loading

2. **Webhook Failures**
   - Verify webhook URL is accessible
   - Check API key header in webhook requests

3. **Payment Status Issues**
   - Check ZenoPay API status
   - Verify order_id format (UUID)

4. **Database Errors**
   - Check database connection
   - Verify Prisma schema matches

### Debug Mode

Enable debug logging by setting:
```env
NODE_ENV=development
```

This will include detailed error responses and stack traces.

## Future Enhancements

### Potential Improvements

1. **Payment Analytics**: Detailed payment analytics dashboard
2. **Refund Support**: Implement refund functionality
3. **Multi-Currency**: Support for multiple currencies
4. **Subscription Payments**: Recurring payment support
5. **Advanced Fraud Detection**: Enhanced security measures

## Order Lifecycle Management

### Overview

The order lifecycle in the ZenoPay integration follows a structured flow from initiation to completion, with comprehensive tracking and state management throughout the process.

### 1. Order Creation and Sending

#### Initial Request Processing

**Endpoint**: `POST /api/payments/initiate`

**Step-by-Step Process**:

1. **User Authentication**
   ```typescript
   const session = await getServerSessionCached();
   if (!session?.user?.id) {
     return NextResponse.json({ success: false, error: 'Unauthorized' }, { status: 401 });
   }
   ```

2. **Input Validation**
   ```typescript
   const { buyer_email, buyer_name, buyer_phone, amount } = await req.json();
   
   // Validate required fields
   if (!buyer_email || !buyer_name || !buyer_phone || !amount) {
     return NextResponse.json({ success: false, error: 'Missing required fields' }, { status: 400 });
   }
   
   // Validate email format
   if (!buyer_email.includes('@')) {
     return NextResponse.json({ success: false, error: 'Invalid email format' }, { status: 400 });
   }
   
   // Validate amount
   const amountInt = typeof amount === 'string' ? parseInt(amount) : amount;
   if (isNaN(amountInt) || amountInt <= 0) {
     return NextResponse.json({ success: false, error: 'Invalid amount' }, { status: 400 });
   }
   ```

3. **Product/Course Validation**
   ```typescript
   const url = new URL(req.url);
   const course_id = url.searchParams.get('course_id');
   const product_id = url.searchParams.get('product_id');
   
   if (!course_id && !product_id) {
     return NextResponse.json({ success: false, error: 'Course ID or Product ID is required' }, { status: 400 });
   }
   ```

4. **Duplicate Payment Prevention**
   ```typescript
   const existingCompletedPayment = await prisma.payment.findFirst({
     where: {
       userId: session.user.id,
       status: 'COMPLETED',
       ...(course_id ? { courseId: course_id } : { productId: product_id }),
     },
   });
   
   if (existingCompletedPayment) {
     return NextResponse.json({
       success: false,
       error: course_id ? 'You have already purchased this course' : 'You have already purchased this product',
       existingPayment: { /* ... */ }
     }, { status: 409 });
   }
   ```

#### Order ID Generation

```typescript
import { v4 as uuidv4 } from 'uuid';

const order_id = uuidv4(); // Generates unique UUID for ZenoPay order
```

#### Financial Calculations

```typescript
const instructorPct = Number(env.INSTRUCTOR_SHARE_PERCENTAGE ?? '70') / 100;
const platformPct = Number(env.PLATFORM_FEE_PERCENTAGE ?? '30') / 100;
const instructorShare = (amountInt * instructorPct).toFixed(2);
const platformFee = (amountInt * platformPct).toFixed(2);
```

### 2. Order Database Creation

#### Initial Payment Record

**Table**: `Payment`

```typescript
await prisma.payment.create({
  data: {
    orderId: order_id,                    // UUID for ZenoPay
    amount: amountInt.toFixed(2),         // Payment amount in TZS
    status: 'PENDING',                    // Initial status
    userId: session.user.id,              // User making the payment
    courseId: course_id ?? null,          // Course ID if applicable
    productId: product_id ?? null,         // Product ID if applicable
    instructorShare,                      // Instructor's share (70% default)
    platformFee,                          // Platform fee (30% default)
    currency: 'TZS',                      // Tanzanian Shillings
    paymentMethod: 'MOBILE_MONEY',         // Payment method
    provider: 'ZENOPAY',                  // Payment provider
  },
});
```

**Database State at Creation**:
```sql
INSERT INTO Payment (
  id, orderId, amount, status, userId, courseId, productId,
  instructorShare, platformFee, currency, paymentMethod, provider,
  createdAt, updatedAt
) VALUES (
  'auto-generated-id', 'uuid-order-id', '1000.00', 'PENDING', 'user-id',
  'course-id', NULL, '700.00', '300.00', 'TZS', 'MOBILE_MONEY', 'ZENOPAY',
  NOW(), NOW()
);
```

### 3. Order Sending to ZenoPay API

#### API Request Construction

```typescript
const zenopayWebhookUrl = `${env.NEXT_PUBLIC_BASE_URL}/api/webhooks/zenopay`;

const controller = new AbortController();
const timeout = setTimeout(() => controller.abort(), 15000);

const res = await fetch(env.ZENOPAY_API_URL!, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'x-api-key': env.ZENOPAY_API_KEY!,
  },
  body: JSON.stringify({
    order_id,                              // UUID generated above
    buyer_email,                           // Customer email
    buyer_name,                            // Customer full name
    buyer_phone,                           // Tanzanian mobile number (07XXXXXXXX)
    amount: amountInt,                     // Amount in TZS
    webhook_url: zenopayWebhookUrl,        // Webhook endpoint
  }),
  signal: controller.signal,
}).finally(() => clearTimeout(timeout));
```

#### ZenoPay Request Payload

```json
{
  "order_id": "3rer407fe-3ee8-4525-456f-ccb95de38250",
  "buyer_email": "customer@example.com",
  "buyer_name": "John Doe",
  "buyer_phone": "0744963858",
  "amount": 1000,
  "webhook_url": "https://your-domain.com/api/webhooks/zenopay"
}
```

#### ZenoPay Response Handling

```typescript
const data = await res.json();

if (res.ok && (data.resultcode === '000' || data.status === 'success')) {
  // Success - payment initiated
  return NextResponse.json({
    success: true,
    message: 'Payment initiated successfully. Check your phone for USSD prompt.',
    order_id,
    data,
  }, { status: 200 });
} else {
  // Error - payment initiation failed
  return NextResponse.json(
    { success: false, error: data.message || 'Payment initiation failed' },
    { status: 400 }
  );
}
```

### 4. Order Status Updates

#### Polling-Based Status Checks

**Endpoint**: `GET /api/payments/status?order_id={ORDER_ID}`

**Status Check Process**:

1. **Cache Check First**
   ```typescript
   const cacheKey = `payment_status_${order_id}`;
   const cached = cache.get(cacheKey);
   if (cached) {
     return NextResponse.json({
       status: 'success',
       message: 'Payment status retrieved from cache',
       data: { ...cached.data, cached: true }
     });
   }
   ```

2. **Database Query**
   ```typescript
   const payment = await prisma.payment.findUnique({
     where: { orderId: order_id },
     select: {
       id: true, orderId: true, status: true, amount: true,
       reference: true, transactionId: true, userId: true,
       courseId: true, productId: true, provider: true,
       createdAt: true, updatedAt: true, paidAt: true,
     },
   });
   ```

3. **ZenoPay API Status Check** (for pending payments)
   ```typescript
   if (payment.provider === 'ZENOPAY' && payment.status !== 'COMPLETED') {
     const zenoResponse = await fetch(
       `https://zenoapi.com/api/payments/order-status?order_id=${order_id}`,
       {
         method: 'GET',
         headers: {
           'x-api-key': env.ZENOPAY_API_KEY,
           'Content-Type': 'application/json',
         },
         signal: controller.signal,
       }
     );
     
     const zenoData = await zenoResponse.json();
     
     if (zenoData.data && zenoData.data.length > 0) {
       const paymentData = zenoData.data[0];
       
       // Update database if status changed
       if (paymentData.payment_status !== payment.status) {
         const updatedPayment = await prisma.payment.update({
           where: { id: payment.id },
           data: {
             status: paymentData.payment_status,
             reference: paymentData.reference || payment.reference,
             transactionId: paymentData.transid || payment.transactionId,
             paidAt: paymentData.payment_status === 'COMPLETED' ? new Date() : payment.paidAt,
             updatedAt: new Date(),
           },
         });
       }
     }
   }
   ```

#### ZenoPay Status Response Format

```json
{
  "reference": "0936183435",
  "resultcode": "000",
  "result": "SUCCESS",
  "message": "Order fetch successful",
  "data": [
    {
      "order_id": "3rer407fe-3ee8-4525-456f-ccb95de38250",
      "creation_date": "2025-05-19 08:40:33",
      "amount": "1000",
      "payment_status": "COMPLETED",
      "transid": "CEJ3I3SETSN",
      "channel": "MPESA-TZ",
      "reference": "0936183435",
      "msisdn": "255744963858"
    }
  ]
}
```

### 5. Order Completion Process

#### Webhook-Triggered Completion

**Endpoint**: `POST /api/webhooks/zenopay`

**Webhook Processing Flow**:

1. **Security Verification**
   ```typescript
   const apiKey = req.headers.get('x-api-key');
   if (apiKey !== env.ZENOPAY_API_KEY) {
     return NextResponse.json({ error: 'Unauthorized' }, { status: 401 });
   }
   ```

2. **Webhook Data Validation**
   ```typescript
   const { order_id, payment_status, reference, metadata } = await req.json();
   
   if (!order_id || !payment_status) {
     return NextResponse.json({ error: 'Missing required fields' }, { status: 400 });
   }
   ```

3. **Payment Record Lookup**
   ```typescript
   const payment = await prisma.payment.findUnique({
     where: { orderId: order_id },
     select: {
       id: true, status: true, courseId: true, productId: true,
       userId: true, amount: true, reference: true,
     },
   });
   ```

4. **Status Change Processing**
   ```typescript
   // Only process COMPLETED status changes
   if (payment_status === 'COMPLETED' && payment.status !== 'COMPLETED') {
     const updatedPayment = await completePaymentAndEnroll(payment.id, reference || payment.reference);
     
     return NextResponse.json({
       message: 'Payment processed successfully',
       paymentId: updatedPayment.id,
       orderId: order_id
     }, { status: 200 });
   }
   ```

#### Payment Finalization Function

**File**: `lib/utils/paymentFinalize.ts`

```typescript
export async function completePaymentAndEnroll(paymentId: string, reference?: string | null) {
  // Update payment status
  const updatedPayment = await prisma.payment.update({
    where: { id: paymentId },
    data: {
      status: "COMPLETED",
      reference: reference || payment.reference,
      paidAt: new Date(),
      updatedAt: new Date(),
    },
  });

  // Handle course enrollment
  if (payment.courseId && payment.userId) {
    await updateCourseRevenue(payment.courseId);
    
    await prisma.enrollment.upsert({
      where: {
        studentId_courseId: {
          studentId: payment.userId,
          courseId: payment.courseId,
        },
      },
      update: {
        status: "ACTIVE",
        updatedAt: new Date(),
        completedAt: new Date(),
      },
      create: {
        studentId: payment.userId,
        courseId: payment.courseId,
        status: "ACTIVE",
        amount: payment.amount,
        completedAt: new Date(),
      },
    });
  }

  // Handle product enrollment
  if (payment.productId && payment.userId) {
    await updateProductRevenue(payment.productId);
    
    await prisma.enrollment.upsert({
      where: {
        studentId_productId: {
          studentId: payment.userId,
          productId: payment.productId,
        },
      },
      update: {
        status: "ACTIVE",
        updatedAt: new Date(),
        completedAt: new Date(),
      },
      create: {
        studentId: payment.userId,
        productId: payment.productId,
        status: "ACTIVE",
        amount: payment.amount,
        completedAt: new Date(),
      },
    });
  }

  return updatedPayment;
}
```

### 6. Order State Transitions

#### Status Flow Diagram

```
PENDING (Created)
    ↓
[User completes mobile money payment]
    ↓
COMPLETED (Webhook received)
    ↓
[Enrollment created]
    ↓
REVENUE_UPDATED (Final state)
```

#### Database State Changes

**Initial State (PENDING)**:
```sql
status = 'PENDING',
paidAt = NULL,
reference = NULL,
transactionId = NULL
```

**After ZenoPay Status Update**:
```sql
status = 'COMPLETED',
paidAt = '2025-05-19 08:45:00',
reference = '0936183435',
transactionId = 'CEJ3I3SETSN'
```

**Final State (With Enrollment)**:
```sql
-- Payment table
status = 'COMPLETED',
paidAt = '2025-05-19 08:45:00',
reference = '0936183435',
transactionId = 'CEJ3I3SETSN'

-- Enrollment table created
status = 'ACTIVE',
completedAt = '2025-05-19 08:45:00',
amount = '1000.00'
```

### 7. Error Handling and Recovery

#### Order Creation Failures

```typescript
try {
  const payment = await prisma.payment.create({ /* ... */ });
} catch (dbError) {
  console.error('Database error during payment creation:', dbError);
  return NextResponse.json(
    { success: false, error: 'Database error while saving payment.' },
    { status: 500 }
  );
}
```

#### ZenoPay API Failures

```typescript
if (!res.ok) {
  if (res.status === 401) {
    throw new Error('Authentication failed with ZenoPay API');
  } else if (res.status === 429) {
    throw new Error('Rate limit exceeded for ZenoPay API');
  } else if (res.status >= 500) {
    throw new Error('ZenoPay service is temporarily unavailable');
  }
}
```

#### Webhook Processing Errors

```typescript
try {
  const updatedPayment = await completePaymentAndEnroll(payment.id, reference);
  return NextResponse.json({ message: 'Payment processed successfully' });
} catch (error) {
  console.error('Error processing webhook:', error);
  return NextResponse.json({ error: 'Internal server error' }, { status: 500 });
}
```

### 8. Order Tracking and Monitoring

#### Key Order Metrics

- **Creation Rate**: Number of orders created per hour/day
- **Completion Rate**: Percentage of orders that complete successfully
- **Processing Time**: Time from PENDING to COMPLETED
- **Error Rate**: Percentage of failed orders

#### Logging Strategy

```typescript
console.log('Payment initiation request:', {
  userId: session.user.id,
  buyer_email, buyer_name, buyer_phone, amount,
  url: req.url
});

console.log('ZenoPay API response:', { status: res.status, data });

console.log('Payment record created:', { orderId: order_id, status: 'PENDING' });

console.log('Payment completed:', { orderId, paidAt: new Date() });
```

This comprehensive order lifecycle ensures reliable payment processing with proper state management, error handling, and automatic enrollment upon successful completion.

---

## Support

For technical issues with the ZenoPay integration:

1. Check the application logs for detailed error messages
2. Verify environment configuration
3. Test with the ZenoPay API documentation
4. Contact development team for code-related issues

For ZenoPay API-specific issues:
- **Email**: support@zenoapi.com
- **Website**: https://zenoapi.com

---

*Last Updated: March 2026*
*Version: 1.0*
