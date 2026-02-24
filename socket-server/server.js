/**
 * Socket.IO server for admin panel: new order & order cancelled alerts.
 * Laravel calls POST /broadcast-new-order and POST /broadcast-order-cancelled.
 * Admin Vue app connects here and on events plays sound + shows popup.
 * Host example: https://socket.bringmart.in
 */
const express = require('express');
const http = require('http');
const { Server } = require('socket.io');

const app = express();
app.use(express.json());

const PORT = process.env.PORT || 3001;
const server = http.createServer(app);

const io = new Server(server, {
  cors: {
    origin: '*',
    methods: ['GET', 'POST']
  }
});

io.on('connection', (socket) => {
  console.log('Admin client connected:', socket.id);
  socket.on('disconnect', () => {
    console.log('Admin client disconnected:', socket.id);
  });
});

// Laravel calls this when a new order is placed
app.post('/broadcast-new-order', (req, res) => {
  const { order_id, title, message, click_action } = req.body;
  const payload = {
    order_id: order_id || null,
    title: title || 'New Order!',
    message: message || 'You have a new order.',
    click_action: click_action || null,
    type: 'new_order'
  };
  io.emit('new_order', payload);
  res.json({ success: true, broadcast: 'new_order' });
});

// Laravel calls this when an order is cancelled
app.post('/broadcast-order-cancelled', (req, res) => {
  const { order_id, title, message, click_action } = req.body;
  const payload = {
    order_id: order_id || null,
    title: title || 'Order Cancelled',
    message: message || 'An order has been cancelled.',
    click_action: click_action || null,
    type: 'order_cancelled'
  };
  io.emit('order_cancelled', payload);
  res.json({ success: true, broadcast: 'order_cancelled' });
});

app.get('/health', (req, res) => {
  res.json({ status: 'ok', connections: io.engine.clientsCount });
});

server.listen(PORT, '0.0.0.0', () => {
  console.log('Order socket server running on port', PORT);
});
