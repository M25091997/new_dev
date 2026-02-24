# Frontend Integration: Customer Login (OTP + Google)

This document describes how to integrate **customer login** in your frontend (web app, Flutter, React Native, etc.):

1. **Custom OTP (Phone) Login** – Backend sends OTP via SMS (e.g. Twilio) and verifies it to log in or register.
2. **Login with Google** – User signs in with Google; backend uses email (and optional `auth_uid`) to login or register.

---

## Base URL

All customer APIs use the **customer** prefix (no `/api`):

```
{BASE_URL}/customer/
```

Example: `https://bringmart.in/customer/send_sms`

---

## 1. Check if OTP login is enabled

Before showing the phone-login UI, call the settings API and check:

- **`phone_login`** = `1` (phone login enabled)
- **`custom_sms_gateway_otp_based`** = `1` (OTP sent via your SMS gateway, not Firebase)

**Endpoint:** `GET /customer/settings/`  
(Requires customer auth for full settings; for login screen you may use a public settings endpoint if available, or rely on app config.)

Relevant keys in response:

| Key | Value | Meaning |
|-----|--------|--------|
| `phone_login` | `1` | Phone login is on |
| `custom_sms_gateway_otp_based` | `1` | Use backend OTP (send_sms + verify_user) |
| `firebase_authentication` | `1` | Use Firebase OTP instead |

If `custom_sms_gateway_otp_based` is `1`, use the flow below.

---

## 2. Send OTP (Step 1)

Sends a 6-digit OTP to the given phone number via SMS. Backend stores it and sets expiry (e.g. 10 minutes).

### Request

| Method | URL | Auth |
|--------|-----|------|
| `POST` | `/customer/send_sms` | Not required |

**Headers:**

```
Content-Type: application/json
```

**Body (JSON):**

```json
{
  "phone": "919876543210"
}
```

- **`phone`** (required, string): **Full number with country code**, no `+` or spaces (e.g. `919876543210` for India).  
  This value is stored in the backend and must match the number used in **verify_user** (i.e. `country_code + phone` in verify must equal this full number).

### Response (success)

**Status:** `200`

```json
{
  "status": 1,
  "message": "OTP sent Successfully!"
}
```

### Response (error)

**Status:** `200`

```json
{
  "status": 0,
  "message": "Sms Gateway error!"
}
```

Other validation errors (e.g. missing `phone`) also return `status: 0` and `message` with the error text.

---

## 3. Verify OTP and login (Step 2)

Verifies the OTP. If valid, and a user exists for that phone, returns **user + access_token** (login). If no user exists, returns success with a message so you can show registration.

### Request

| Method | URL | Auth |
|--------|-----|------|
| `POST` | `/customer/verify_user` | Not required |

**Headers:**

```
Content-Type: application/json
```

**Body (JSON):**

```json
{
  "phone": "9876543210",
  "country_code": "91",
  "otp": "123456"
}
```

- **`phone`** (required, numeric): National number without country code (e.g. `9876543210`).
- **`country_code`** (required, string): Country code without `+` (e.g. `"91"`). Backend builds full number as `country_code + phone`.
- **`otp`** (required, string): 6-digit OTP entered by the user.

### Response – OTP valid, user exists (login)

**Status:** `200`

```json
{
  "status": 1,
  "message": "OTP is valid! User found.",
  "data": {
    "user": {
      "id": 1,
      "username": "...",
      "email": "...",
      "mobile": "9876543210",
      "type": "phone",
      ...
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

- Store **`data.access_token`** and use it for all authenticated customer APIs (e.g. `Authorization: Bearer <access_token>`).
- Use **`data.user`** for profile/UI.

### Response – OTP valid, no user (new user → register)

**Status:** `200`

```json
{
  "status": 1,
  "message": "OTP is valid, but no user found with this phone number."
}
```

- No `data` or token. Show **registration** screen (name, email, etc.) and then call your **register** API with the same phone so the user is created and can log in next time with OTP.

### Response – OTP invalid or expired

**Status:** `200`

```json
{
  "status": 0,
  "message": "OTP is invalid or has expired."
}
```

- Ask user to re-enter OTP or request a new OTP.

---

## 4. Using the token on subsequent requests

After login, send the token in the **Authorization** header for protected customer routes:

```
Authorization: Bearer {access_token}
```

Example:

```
GET /customer/settings/
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

---

## 5. Frontend flow summary

```
1. User enters phone number (with country code or separate country code).
2. Frontend: POST /customer/send_sms
   Body: { "phone": "<full_number_or_national>" }
   → On success: show “OTP sent”, go to OTP screen.
   → On error: show message (e.g. “Sms Gateway error!”).

3. User enters 6-digit OTP.
4. Frontend: POST /customer/verify_user
   Body: { "phone": "<national>", "country_code": "<code>", "otp": "<6 digits>" }
   → status 1 + data.access_token + data.user: LOGIN (save token, go to home).
   → status 1 + “no user found”: go to REGISTER (collect name/email, then register).
   → status 0: show “OTP is invalid or has expired.” (retry or resend OTP).

5. Use access_token in Authorization header for all authenticated customer APIs.
```

---

## 6. Phone number format (send_sms vs verify_user)

- **send_sms** accepts a single `phone` string. Send the **full number** the backend should use to send SMS (e.g. `919876543210`). Backend stores this in `sms_verifications.phone`.
- **verify_user** expects `country_code` + `phone` and builds full number as `country_code + phone`. That full number must match what was stored at send_sms (e.g. `country_code: "91"`, `phone: "9876543210"` → `919876543210`).

So either:

- Use the same full number in both: e.g. send_sms `phone: "919876543210"`, and verify_user `country_code: "91"`, `phone: "9876543210"`, or  
- Ensure your backend stores and looks up by the same format (full number) so that verify finds the right OTP.

---

## 7. OTP validity

- OTP expires after **10 minutes** (backend uses `expires_at`).
- Only the **latest** OTP for that phone is considered (backend uses `latest('created_at')`).
- After successful verify, that OTP is marked used (`status = 'verified'`), so it cannot be reused.

---

## 8. Error handling (frontend)

| Scenario | status | Action |
|----------|--------|--------|
| Send OTP success | 1 | Show “OTP sent”, enable OTP input and Verify button. |
| Send OTP failure (gateway/config) | 0 | Show `message` (e.g. “Sms Gateway error!”). |
| Verify – valid, user exists | 1 + data | Save token and user, navigate to app home. |
| Verify – valid, no user | 1, no token | Navigate to registration with phone pre-filled. |
| Verify – invalid/expired | 0 | Show `message`, allow retry or “Resend OTP”. |
| Validation error (missing field) | 0 | Show `message`. |

---

## 9. Optional: Resend OTP

To resend OTP, call **POST /customer/send_sms** again with the same phone. A new OTP is generated and the previous one is no longer valid (only latest is used at verify).

---

# Part 2: Login with Google

Use this when **Google login** is enabled in admin (`google_login` = 1). The app does Google Sign-In on the client, then sends the user’s **email** (and optionally name, profile image, auth UID) to the backend. Backend either **logs in** an existing user or **registers** a new one and returns **user + access_token**.

---

## 1. Check if Google login is enabled

From settings (e.g. `GET /customer/settings/` or your app config), ensure:

| Key | Value |
|-----|--------|
| `google_login` | `1` |

---

## 2. Google Sign-In on the client

- Integrate **Google Sign-In** (e.g. Google OAuth 2.0 / One Tap / Firebase Auth) in your frontend.
- After the user signs in, you get at least:
  - **Email** (required for backend)
  - **Display name**
  - **Profile photo URL** (optional)
  - **Google user ID / UID** (optional but recommended; send as `auth_uid` for security)

Do **not** send the Google ID token to the backend for verification in this flow; the backend only expects **email** (and optional fields below) and treats Google login as “social login by email”.

---

## 3. Login (existing user)

If the user has already registered with this Google account, use **login** with `type: 'google'` and `id` = email.

### Request

| Method | URL | Auth |
|--------|-----|------|
| `POST` | `/customer/login` | Not required |

**Headers:**

```
Content-Type: application/json
```

**Body (JSON):**

```json
{
  "type": "google",
  "id": "user@gmail.com"
}
```

- **`type`** (required): `"google"`
- **`id`** (required): User’s **Google account email**. Backend finds user by `type = google` and `email = id`.

Optional (for FCM push):

- **`fcm_token`** (string): Device FCM token.
- **`platform`** (string): e.g. `"android"`, `"ios"`, `"web"`.

### Response – user exists (success)

**Status:** `200`

```json
{
  "status": 1,
  "data": {
    "user": {
      "id": 1,
      "name": "John",
      "email": "user@gmail.com",
      "mobile": "",
      "profile": "https://...",
      "balance": 0,
      "referral_code": "ABC123",
      "status": 1,
      "type": "google"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

- Store **`data.access_token`** and use it as `Authorization: Bearer <access_token>` for all authenticated customer APIs.
- Use **`data.user`** for profile/UI.

### Response – user does not exist

**Status:** `200`

```json
{
  "status": 0,
  "message": "User does not exist."
}
```

- Treat as **new user** and call **register** (Step 4) with the same Google email and details.

---

## 4. Register (new user or first-time Google sign-in)

Use **register** when the user is signing in with Google for the first time (or when **login** returned “User does not exist”). Backend creates a new customer with `type = google` and returns **user + access_token**.

### Request

| Method | URL | Auth |
|--------|-----|------|
| `POST` | `/customer/register` | Not required |

**Headers:**

```
Content-Type: application/json
```

**Body (JSON):**

```json
{
  "type": "google",
  "id": "user@gmail.com",
  "email": "user@gmail.com",
  "name": "John Doe",
  "profile": "https://lh3.googleusercontent.com/...",
  "auth_uid": "104812345678901234567",
  "country_code": "",
  "mobile": ""
}
```

| Field | Required | Description |
|-------|----------|-------------|
| `type` | Yes | `"google"` |
| `id` | Yes | Same as **email** (Google account email). Backend looks up existing user by `type=google` and `email=id`. |
| `email` | Yes | User’s Google email. |
| `name` | Yes | Display name from Google. |
| `profile` | No | Profile image URL from Google (default `""`). |
| `auth_uid` | No | Google user ID (sub/uid). Recommended; backend may use it to prevent account linking issues. |
| `country_code` | No | Default `""`. |
| `mobile` | No | Default empty. |
| `fcm_token` | No | For push notifications. |
| `platform` | No | e.g. `"android"`, `"ios"`, `"web"`. |

### Response – success

**Status:** `200`

```json
{
  "status": 1,
  "data": {
    "user": {
      "id": 2,
      "name": "John Doe",
      "email": "user@gmail.com",
      "profile": "https://...",
      "referral_code": "XYZ789",
      "status": 1,
      "type": "google"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
  }
}
```

- Store **`data.access_token`** and **`data.user`**; user is logged in.

### Response – error (e.g. existing user, deactivated, auth_uid mismatch)

**Status:** `200`

```json
{
  "status": 0,
  "message": "User is unauthorised, kindly contact admin."
}
```

or

```json
{
  "status": 0,
  "message": "This customer account is deactivated, kindly contact admin."
}
```

- Show the `message` to the user. If “user does not exist” was from **login**, you can still try **register** once with the same email; if user already exists, backend may return one of the above.

---

## 5. Frontend flow summary (Google)

```
1. User taps “Login with Google”.
2. Complete Google Sign-In on client; get email, name, profile (and optionally Google UID).
3. Call POST /customer/login with body: { "type": "google", "id": "<email>" }.
4. If status === 1 and data.user:
   → Save data.access_token and data.user; user is logged in. Go to app home.
5. If status === 0 (e.g. “User does not exist”):
   → Call POST /customer/register with:
      type: "google",
      id: "<email>",
      email: "<email>",
      name: "<name>",
      profile: "<photo_url>",
      auth_uid: "<google_uid>"  // optional but recommended
   → On status === 1: save token and user; go to app home.
   → On status === 0: show message (e.g. deactivated, unauthorised).
6. Use access_token in Authorization header for all authenticated customer APIs.
```

---

## 6. Using the token (same as OTP)

After login (OTP or Google), send the token on protected customer APIs:

```
Authorization: Bearer {access_token}
```

---

## 10. Admin / backend requirements

**OTP (phone) login**

- **Login setting:** Phone login = On, Custom SMS Gateway OTP based = On.
- **SMS gateway:** Twilio (or other) configured in admin (SMS/Twillio settings): SID, Auth Token, sender phone number.
- **sms_verifications** table and **SmsVerification** model in use for storing OTP.

Frontend only needs to call **send_sms** and **verify_user**; no Firebase or other client config is required for this flow.

**Google login**

- **Login setting:** Google login = On in admin (Store Settings → Login Setting).
- No backend SMS or Firebase config needed for Google; frontend does Google Sign-In and sends email (and optional name, profile, auth_uid) to **login** or **register**.
