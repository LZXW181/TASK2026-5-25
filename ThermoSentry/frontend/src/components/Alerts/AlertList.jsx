import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { getAlerts } from '../../api/alerts';
import AlertFilters from './AlertFilters';

const AlertList = () => {
  const navigate = useNavigate();
  const [alerts, setAlerts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [filters, setFilters] = useState({
    status: '',
    severity: '',
    startDate: '',
    endDate: '',
  });
  const [sortConfig, setSortConfig] = useState({ key: 'created_at', direction: 'desc' });

  useEffect(() => {
    loadAlerts();
  }, [filters]);

  const loadAlerts = async () => {
    try {
      setLoading(true);
      const params = {};
      if (filters.status) params.status = filters.status;
      if (filters.severity) params.severity = filters.severity;
      if (filters.startDate) params.start_date = filters.startDate;
      if (filters.endDate) params.end_date = filters.endDate;

      const data = await getAlerts(params);
      setAlerts(data || []);
    } catch (error) {
      console.error('Failed to load alerts:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleSort = (key) => {
    setSortConfig((prev) => ({
      key,
      direction: prev.key === key && prev.direction === 'asc' ? 'desc' : 'asc',
    }));
  };

  const getSortedAlerts = () => {
    const sorted = [...alerts].sort((a, b) => {
      let aVal = a[sortConfig.key];
      let bVal = b[sortConfig.key];

      if (sortConfig.key === 'created_at') {
        aVal = new Date(aVal);
        bVal = new Date(bVal);
      } else {
        aVal = String(aVal).toLowerCase();
        bVal = String(bVal).toLowerCase();
      }

      if (aVal < bVal) return sortConfig.direction === 'asc' ? -1 : 1;
      if (aVal > bVal) return sortConfig.direction === 'asc' ? 1 : -1;
      return 0;
    });
    return sorted;
  };

  const getSeverityColor = (severity) => {
    const colors = {
      critical: '#dc2626',
      warning: '#f59e0b',
      info: '#3b82f6',
    };
    return colors[severity] || '#6b7280';
  };

  const getStatusBadgeClass = (status) => {
    const classes = {
      active: 'status-badge status-active',
      acknowledged: 'status-badge status-acknowledged',
      escalated: 'status-badge status-escalated',
      resolved: 'status-badge status-resolved',
    };
    return classes[status] || 'status-badge';
  };

  const getSortIndicator = (key) => {
    if (sortConfig.key !== key) return '↕';
    return sortConfig.direction === 'asc' ? '↑' : '↓';
  };

  const handleAlertClick = (alertId) => {
    navigate(`/alerts/${alertId}`);
  };

  if (loading) {
    return (
      <div className="alerts-loading">
        <div className="loading-spinner" />
        <p>Loading alerts...</p>
      </div>
    );
  }

  const sortedAlerts = getSortedAlerts();

  return (
    <div className="alert-list-container">
      <div className="alert-list-header">
        <h1>Alerts</h1>
        <p className="alert-list-subtitle">
          {sortedAlerts.length} alert{sortedAlerts.length !== 1 ? 's' : ''} found
        </p>
      </div>

      <AlertFilters filters={filters} onFilterChange={setFilters} />

      <div className="alert-table-container">
        <table className="alert-table">
          <thead>
            <tr>
              <th onClick={() => handleSort('severity')}>
                Severity {getSortIndicator('severity')}
              </th>
              <th onClick={() => handleSort('message')}>
                Message {getSortIndicator('message')}
              </th>
              <th onClick={() => handleSort('status')}>
                Status {getSortIndicator('status')}
              </th>
              <th onClick={() => handleSort('created_at')}>
                Timestamp {getSortIndicator('created_at')}
              </th>
            </tr>
          </thead>
          <tbody>
            {sortedAlerts.length === 0 ? (
              <tr>
                <td colSpan="4" className="empty-state">
                  No alerts match your filters
                </td>
              </tr>
            ) : (
              sortedAlerts.map((alert) => (
                <tr
                  key={alert.id}
                  className="alert-row"
                  onClick={() => handleAlertClick(alert.id)}
                >
                  <td>
                    <span
                      className="severity-indicator"
                      style={{ backgroundColor: getSeverityColor(alert.severity) }}
                    />
                    <span className="severity-text">{alert.severity}</span>
                  </td>
                  <td className="alert-message-cell">{alert.message}</td>
                  <td>
                    <span className={getStatusBadgeClass(alert.status)}>
                      {alert.status}
                    </span>
                  </td>
                  <td className="timestamp-cell">
                    {new Date(alert.created_at).toLocaleString()}
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default AlertList;
