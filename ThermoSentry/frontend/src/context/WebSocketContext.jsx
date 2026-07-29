import { createContext, useContext, useState, useCallback, useEffect, useRef } from 'react';
import { useAuth } from './AuthContext';

const WebSocketContext = createContext(null);

const MERCURE_HUB_URL = import.meta.env.VITE_MERCURE_HUB_URL || '/.well-known/mercure';

export function WebSocketProvider({ children }) {
  const { token } = useAuth();
  const [isConnected, setIsConnected] = useState(false);
  const [lastEvent, setLastEvent] = useState(null);
  const [error, setError] = useState(null);
  const eventSourceRef = useRef(null);
  const reconnectTimeoutRef = useRef(null);
  const reconnectAttemptsRef = useRef(0);
  const maxReconnectAttempts = 10;

  const connect = useCallback(() => {
    if (eventSourceRef.current) {
      eventSourceRef.current.close();
    }

    const url = new URL(MERCURE_HUB_URL);
    url.searchParams.append('topic', '/alerts');
    url.searchParams.append('topic', '/sensors');

    const eventSource = new EventSource(url.toString(), {
      withCredentials: true,
    });

    eventSource.onopen = () => {
      setIsConnected(true);
      setError(null);
      reconnectAttemptsRef.current = 0;
    };

    eventSource.onmessage = (event) => {
      try {
        const data = JSON.parse(event.data);
        setLastEvent({
          type: event.lastEventId ? 'message' : 'update',
          topic: data.topic || 'unknown',
          data,
          timestamp: new Date().toISOString(),
        });
      } catch (err) {
        setError('Failed to parse event data');
      }
    };

    eventSource.addEventListener('alert', (event) => {
      try {
        const data = JSON.parse(event.data);
        setLastEvent({
          type: 'alert',
          topic: 'alerts',
          data,
          timestamp: new Date().toISOString(),
        });
      } catch (err) {
        setError('Failed to parse alert event');
      }
    });

    eventSource.addEventListener('sensor', (event) => {
      try {
        const data = JSON.parse(event.data);
        setLastEvent({
          type: 'sensor',
          topic: 'sensors',
          data,
          timestamp: new Date().toISOString(),
        });
      } catch (err) {
        setError('Failed to parse sensor event');
      }
    });

    eventSource.onerror = () => {
      setIsConnected(false);
      eventSource.close();

      if (reconnectAttemptsRef.current < maxReconnectAttempts) {
        const delay = Math.min(1000 * Math.pow(2, reconnectAttemptsRef.current), 30000);
        reconnectTimeoutRef.current = setTimeout(() => {
          reconnectAttemptsRef.current += 1;
          connect();
        }, delay);
      } else {
        setError('Max reconnection attempts reached');
      }
    };

    eventSourceRef.current = eventSource;
  }, []);

  const disconnect = useCallback(() => {
    if (reconnectTimeoutRef.current) {
      clearTimeout(reconnectTimeoutRef.current);
      reconnectTimeoutRef.current = null;
    }
    if (eventSourceRef.current) {
      eventSourceRef.current.close();
      eventSourceRef.current = null;
    }
    setIsConnected(false);
    reconnectAttemptsRef.current = 0;
  }, []);

  const subscribe = useCallback((topics, callback) => {
    const eventHandler = (event) => {
      try {
        const data = JSON.parse(event.data);
        if (topics.includes(data.topic) || topics.includes('/' + data.topic)) {
          callback(data);
        }
      } catch {
        // Ignore parse errors for other events
      }
    };

    if (eventSourceRef.current) {
      eventSourceRef.current.addEventListener('message', eventHandler);
    }

    return () => {
      if (eventSourceRef.current) {
        eventSourceRef.current.removeEventListener('message', eventHandler);
      }
    };
  }, []);

  useEffect(() => {
    if (token) {
      connect();
    }
    return () => disconnect();
  }, [token, connect, disconnect]);

  useEffect(() => {
    return () => {
      if (reconnectTimeoutRef.current) {
        clearTimeout(reconnectTimeoutRef.current);
      }
    };
  }, []);

  const value = {
    isConnected,
    lastEvent,
    error,
    connect,
    disconnect,
    subscribe,
  };

  return (
    <WebSocketContext.Provider value={value}>
      {children}
    </WebSocketContext.Provider>
  );
}

export function useWebSocket() {
  const context = useContext(WebSocketContext);
  if (!context) {
    throw new Error('useWebSocket must be used within a WebSocketProvider');
  }
  return context;
}

export default WebSocketContext;
