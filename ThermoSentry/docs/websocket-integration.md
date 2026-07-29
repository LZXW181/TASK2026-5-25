# WebSocket Integration Documentation

## Mercure Hub Setup

ThermoSentry uses Mercure for real-time WebSocket communication.

### Installation

1. Install Mercure hub using Docker:
   ```
   docker pull dunglas/mercure
   ```

2. Generate a JWT key pair for authentication:
   ```
   openssl genrsa -out private.key 4096
   openssl rsa -in private.key -pubout -out public.key
   ```

3. Start the Mercure hub:
   ```
   docker run -e JWT_KEY='your-jwt-key' -e SERVER_NAME=':3000' -p 3000:3000 dunglas/mercure
   ```

### Configuration

Set the following environment variables in your `.env` file:
```
MERCURE_URL=http://mercure:3000/.well-known/mercure
MERCURE_PUBLIC_URL=http://localhost:3000/.well-known/mercure
MERCURE_JWT_KEY=your-jwt-key
```

## EventSource Connection

To connect to the Mercure hub using EventSource:

```javascript
const eventSource = new EventSource('http://localhost:3000/.well-known/mercure?topic=thermosentry/updates');

eventSource.onmessage = function(event) {
  const data = JSON.parse(event.data);
  console.log('Received update:', data);
};
```

### Authentication

For authenticated topics, include the JWT token:
```javascript
const token = 'your-jwt-token';
const eventSource = new EventSource(
  `http://localhost:3000/.well-known/mercure?topic=thermosentry/updates`,
  { headers: { 'Authorization': `Bearer ${token}` } }
);
```

## Topic Subscriptions

ThermoSentry uses the following topic patterns:

- `thermosentry/sensors/{sensor_id}` - Individual sensor updates
- `thermosentry/alerts` - System alerts
- `thermosentry/status` - System status changes
- `thermosentry/commands` - Command acknowledgments

Subscribe to topics:
```javascript
// Subscribe to specific sensor
const eventSource = new EventSource('/.well-known/mercure?topic=thermosentry/sensors/123');

// Subscribe to multiple topics
const topics = ['thermosentry/sensors/123', 'thermosentry/alerts'];
const url = new URL('/.well-known/mercure', window.location.origin);
topics.forEach(topic => url.searchParams.append('topic', topic));
const eventSource = new EventSource(url);
```

## Event Handling

Handle different event types:

```javascript
eventSource.onmessage = function(event) {
  const data = JSON.parse(event.data);
  
  switch(data.type) {
    case 'sensor_update':
      handleSensorUpdate(data);
      break;
    case 'alert':
      handleAlert(data);
      break;
    case 'status_change':
      handleStatusChange(data);
      break;
  }
};

eventSource.onerror = function(error) {
  console.error('EventSource failed:', error);
  // Reconnection logic here
};
```

## Reconnection Logic

Implement automatic reconnection:

```javascript
let eventSource;
let reconnectAttempts = 0;
const maxReconnectAttempts = 5;
const baseDelay = 1000; // 1 second

function connect() {
  eventSource = new EventSource('/.well-known/mercure?topic=thermosentry/updates');
  
  eventSource.onopen = function() {
    reconnectAttempts = 0;
    console.log('Connected to Mercure hub');
  };
  
  eventSource.onmessage = function(event) {
    // Handle messages
  };
  
  eventSource.onerror = function(error) {
    eventSource.close();
    
    if (reconnectAttempts < maxReconnectAttempts) {
      const delay = baseDelay * Math.pow(2, reconnectAttempts);
      reconnectAttempts++;
      
      setTimeout(connect, delay);
    } else {
      console.error('Max reconnection attempts reached');
    }
  };
}

// Initial connection
connect();
```

### Exponential Backoff

The reconnection logic uses exponential backoff:
- 1st attempt: 1 second
- 2nd attempt: 2 seconds
- 3rd attempt: 4 seconds
- 4th attempt: 8 seconds
- 5th attempt: 16 seconds