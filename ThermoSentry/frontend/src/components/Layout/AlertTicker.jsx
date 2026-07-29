import { useState, useEffect, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import './AlertTicker.css';

const SEVERITY_STYLES = {
  critical: { bg: '#dc2626', text: '#ffffff' },
  high: { bg: '#ea580c', text: '#ffffff' },
  medium: { bg: '#ca8a04', text: '#ffffff' },
  low: { bg: '#2563eb', text: '#ffffff' },
  info: { bg: '#6b7280', text: '#ffffff' },
};

const AlertTicker = ({ wsUrl = 'ws://localhost:8000/ws/alerts' }) => {
  const [alerts, setAlerts] = useState([]);
  const [isPaused, setIsPaused] = useState(false);
  const tickerRef = useRef(null);
  const wsRef = useRef(null);
  const navigate = useNavigate();

  useEffect(() => {
    const connectWebSocket = () => {
      wsRef.current = new WebSocket(wsUrl);

      wsRef.current.onmessage = (event) => {
        try {
          const newAlert = JSON.parse(event.data);
          setAlerts((prev) => [newAlert, ...prev].slice(0, 20));
        } catch {
          console.error('Failed to parse alert data');
        }
      };

      wsRef.current.onerror = (error) => {
        console.error('WebSocket error:', error);
      };

      wsRef.current.onclose = () => {
        setTimeout(connectWebSocket, 5000);
      };
    };

    connectWebSocket();

    return () => {
      if (wsRef.current) {
        wsRef.current.close();
      }
    };
  }, [wsUrl]);

  useEffect(() => {
    if (isPaused || !tickerRef.current) return;

    const ticker = tickerRef.current;
    let animationId;

    const animate = () => {
      if (ticker.scrollLeft >= ticker.scrollWidth - ticker.clientWidth) {
        ticker.scrollLeft = 0;
      } else {
        ticker.scrollLeft += 1;
      }
      animationId = requestAnimationFrame(animate);
    };

    animationId = requestAnimationFrame(animate);
    return () => cancelAnimationFrame(animationId);
  }, [isPaused, alerts]);

  const handleAlertClick = (alert) => {
    navigate(`/alerts/${alert.id}`);
  };

  const handlePauseToggle = () => {
    setIsPaused((prev) => !prev);
  };

  if (alerts.length === 0) return null;

  return (
    <div className="alert-ticker-container">
      <button
        className="alert-ticker-pause-btn"
        onClick={handlePauseToggle}
        aria-label={isPaused ? 'Resume alerts' : 'Pause alerts'}
      >
        {isPaused ? '▶' : '⏸'}
      </button>
      <div className="alert-ticker" ref={tickerRef}>
        <div className="alert-ticker-content">
          {alerts.map((alert) => {
            const style = SEVERITY_STYLES[alert.severity] || SEVERITY_STYLES.info;
            return (
              <button
                key={alert.id}
                className="alert-ticker-item"
                style={{ backgroundColor: style.bg, color: style.text }}
                onClick={() => handleAlertClick(alert)}
              >
                <span className="alert-severity-badge">{alert.severity.toUpperCase()}</span>
                <span className="alert-message">{alert.message}</span>
                <span className="alert-timestamp">
                  {new Date(alert.timestamp).toLocaleTimeString()}
                </span>
              </button>
            );
          })}
        </div>
      </div>
    </div>
  );
};

export default AlertTicker;
