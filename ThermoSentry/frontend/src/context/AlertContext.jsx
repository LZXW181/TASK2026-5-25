import { createContext, useContext, useState, useCallback, useEffect } from 'react';
import { getAlerts } from '../api/alerts';

const AlertContext = createContext(null);

export function AlertProvider({ children }) {
  const [alerts, setAlerts] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const fetchAlerts = useCallback(async (params = {}) => {
    setLoading(true);
    setError(null);
    try {
      const data = await getAlerts(params);
      setAlerts(data.alerts || data || []);
      return data;
    } catch (err) {
      setError(err.message || 'Failed to fetch alerts');
      throw err;
    } finally {
      setLoading(false);
    }
  }, []);

  const updateAlert = useCallback((updatedAlert) => {
    setAlerts(prev => {
      const index = prev.findIndex(a => a.id === updatedAlert.id);
      if (index >= 0) {
        const newAlerts = [...prev];
        newAlerts[index] = updatedAlert;
        return newAlerts;
      }
      return [updatedAlert, ...prev];
    });
  }, []);

  const removeAlert = useCallback((alertId) => {
    setAlerts(prev => prev.filter(a => a.id !== alertId));
  }, []);

  const addAlert = useCallback((newAlert) => {
    setAlerts(prev => [newAlert, ...prev]);
  }, []);

  const alertCount = alerts.length;

  const severitySummary = alerts.reduce((summary, alert) => {
    const severity = alert.severity?.toLowerCase() || 'unknown';
    summary[severity] = (summary[severity] || 0) + 1;
    return summary;
  }, {});

  const criticalAlerts = alerts.filter(a => a.severity?.toLowerCase() === 'critical');
  const warningAlerts = alerts.filter(a => a.severity?.toLowerCase() === 'warning');
  const infoAlerts = alerts.filter(a => a.severity?.toLowerCase() === 'info');

  const value = {
    alerts,
    loading,
    error,
    alertCount,
    severitySummary,
    criticalAlerts,
    warningAlerts,
    infoAlerts,
    fetchAlerts,
    updateAlert,
    removeAlert,
    addAlert,
  };

  return (
    <AlertContext.Provider value={value}>
      {children}
    </AlertContext.Provider>
  );
}

export function useAlerts() {
  const context = useContext(AlertContext);
  if (!context) {
    throw new Error('useAlerts must be used within an AlertProvider');
  }
  return context;
}

export default AlertContext;
