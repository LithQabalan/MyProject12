const Pusher = require('pusher-js');
const Echo = require('laravel-echo');

// Pusher client in Node
global.Pusher = Pusher;

const echo = new Echo({
  broadcaster: 'pusher',
  key: process.env.VITE_REVERB_APP_KEY || 'ta77c1jrhwfazfa1v0mq',
  wsHost: process.env.VITE_REVERB_HOST || 'localhost',
  wsPort: process.env.VITE_REVERB_PORT || 8080,
  forceTLS: (process.env.VITE_REVERB_SCHEME || 'http') === 'https',
  disableStats: true,
  enabledTransports: ['ws','wss'],
});

console.log('Echo listener started: subscribing to video.1 ...');

echo.channel('video.1').listen('new-comment', (e) => {
  console.log('Received new-comment event:');
  console.log(e);
  // keep running to listen further; exit after 1 event
  process.exit(0);
});

// keep the process alive
setInterval(() => {}, 1000);