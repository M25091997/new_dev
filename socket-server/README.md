# Admin Order Socket Server (New Order + Order Cancelled)

Socket.IO server for admin panel:
- **New order** – Laravel calls `/broadcast-new-order`; admin gets sound + popup.
- **Order cancelled** – Laravel calls `/broadcast-order-cancelled`; admin gets sound + popup.

Works even if Firebase/browser notification is disabled.

## Setup

```bash
cd socket-server
npm install
npm start
```

Server runs on port **3001** by default. Set `PORT` env to change.

## Laravel .env

Local:
```
SOCKET_SERVER_URL=http://127.0.0.1:3001
```

Production (e.g. hosted at https://socket.bringmart.in):
```
SOCKET_SERVER_URL=https://socket.bringmart.in
```

## Endpoints

- **POST /broadcast-new-order** – Body: `{ "order_id", "title", "message", "click_action" }`. Emits `new_order`.
- **POST /broadcast-order-cancelled** – Body: same. Emits `order_cancelled`.
- **GET /health** – Returns `{ status: "ok", connections: n }`.
