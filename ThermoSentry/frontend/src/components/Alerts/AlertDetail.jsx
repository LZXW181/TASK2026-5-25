import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { getAlerts, acknowledgeAlert, escalateAlert, resolveAlert } from '../../api/alerts';

const AlertDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const [alert, setAlert] = useState(null);
  const [loading, setLoading] = useState(true);
  const [actionLoading, setActionLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    loadAlert();
  }, [id]);

  const loadAlert = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await getAlerts({ id });
      if (data && data.length > 0) {
        setAlert(data[0]);
      } else {
        setError('Alert not found');
      }
    } catch (err) {
      console.error('Failed to load alert:', err);
      setError('Failed to load alert details');
    } finally {
      setLoading(false);
    }
  };

  const handleAction = async (action) => {
    try {
      setActionLoading(true);
      setError(null);

      switch (action) {
        case 'acknowledge':
          await acknowledgeAlert(id);
          break;
        case 'escalate':
          await escalateAlert(id);
          break;
        case 'resolve':
          await resolveAlert(id);
          break;
        default:
          return;
      }

      await loadAlert();
    } catch (err) {
      console.error(`Failed to ${action} alert:`, err);
      setError(`Failed to ${action} alert`);
    } finally {
      setActionLoading(false);
    }
  };

  const getSeverityColor = (severity) => {
    const colors = {
      critical: '#dc2626',
      warning: '#f59e0b',
      info: '#3b82f6',
    };
    return colors[severity] || '#6b7280';
  };

  const getStatusColor = (status) => {
    const colors = {
      active: '#dc2626',
      acknowledged: '#f59e0b',
      escalated: '#8b5cf6',
      resolved: '#22c55e',
    };
    return colors[status] || '#6b7280';
  };

  const getStatusHistory = () => {
    if (!alert?.status_history || alert.status_history.length === 0) {
      return [{ status: alert?.status, timestamp: alert?.created_at, changed_by: 'System' }];
    }
    return alert.status_history;
  };

  const canAcknowledge = alert?.status === 'active';
  const canEscalate = alert?.status === 'active' || alert?.status === 'acknowledged';
  const canResolve = alert?.status !== 'resolved';

  if (loading) {
    return (
      <div className="alert-detail-loading">
        <div className="loading-spinner" />
        <p>Loading alert details...</p>
      </div>
    );
  }

  if (error && !alert) {
    return (
      <div className="alert-detail-error">
        <p>{error}</p>
        <button onClick={() => navigate('/alerts')}>Back to Alerts</button>
      </div>
    );
  }

  const statusHistory = getStatusHistory();

  return (
    <div className="alert-detail-container">
      <div className="alert-detail-header">
        <button className="back-btn" onClick={() => navigate('/alerts')}>
          ← Back to Alerts
        </button>
        <h1>Alert Details</h1>
      </div>

      {error && <div className="alert-error-banner">{error}</div>}

      <div className="alert-detail-grid">
        <div className="alert-info-card">
          <div className="alert-info-header">
            <span
              className="severity-badge"
              style={{ backgroundColor: getSeverityColor(alert.severity) }}
            >
              {alert.severity}
            </span>
            <span
              className="status-badge"
              style={{ backgroundColor: getStatusColor(alert.status) }}
            >
              {alert.status}
            </span>
          </div>

          <h2 className="alert-message">{alert.message}</h2>

          <div className="alert-details">
            <div className="detail-row">
              <span className="detail-label">Created</span>
              <span className="detail-value">
                {new Date(alert.created_at).toLocaleString()}
              </span>
            </div>
            {alert.updated_at && (
              <div className="detail-row">
                <span className="detail-label">Last Updated</span>
                <span className="detail-value">
                  {new Date(alert.updated_at).toLocaleString()}
                </span>
              </div>
            )}
            {alert.threshold && (
              <div className="detail-row">
                <span className="detail-label">Threshold</span>
                <span className="detail-value">{alert.threshold}</span>
              </div>
            )}
            {alert.current_value && (
              <div className="detail-row">
                <span className="detail-label">Current Value</span>
                <span className="detail-value">{alert.current_value}</span>
              </div>
            )}
          </div>

          <div className="alert-actions">
            <button
              className="action-btn acknowledge-btn"
              onClick={() => handleAction('acknowledge')}
              disabled={!canAcknowledge || actionLoading}
            >
              Acknowledge
            </button>
            <button
              className="action-btn escalate-btn"
              onClick={() => handleAction('escalate')}
              disabled={!canEscalate || actionLoading}
            >
              Escalate
            </button>
            <button
              className="action-btn resolve-btn"
              onClick={() => handleAction('resolve')}
              disabled={!canResolve || actionLoading}
            >
              Resolve
            </button>
          </div>
        </div>

        <div className="alert-sidebar">
          {alert.zone && (
            <div className="related-info-card">
              <h3>Zone</h3>
              <div className="related-item">
                <span className="related-name">{alert.zone.name}</span>
                {alert.zone.description && (
                  <span className="related-desc">{alert.zone.description}</span>
                )}
              </div>
            </div>
          )}

          {alert.rack && (
            <div className="related-info-card">
              <h3>Rack</h3>
              <div className="related-item">
                <span className="related-name">{alert.rack.name}</span>
                {alert.rack.location && (
                  <span className="related-desc">{alert.rack.location}</span>
                )}
              </div>
            </div>
          )}

          {alert.sensor && (
            <div className="related-info-card">
              <h3>Sensor</h3>
              <div className="related-item">
                <span className="related-name">{alert.sensor.name}</span>
                {alert.sensor.type && (
                  <span className="related-desc">{alert.sensor.type}</span>
                )}
              </div>
            </div>
          )}

          <div className="status-history-card">
            <h3>Status History</h3>
            <div className="status-timeline">
              {statusHistory.map((entry, index) => (
                <div key={index} className="timeline-item">
                  <div
                    className="timeline-dot"
                    style={{ backgroundColor: getStatusColor(entry.status) }}
                  />
                  <div className="timeline-content">
                    <span className="timeline-status">{entry.status}</span>
                    <span className="timeline-time">
                      {new Date(entry.timestamp).toLocaleString()}
                    </span>
                    {entry.changed_by && (
                      <span className="timeline-user">by {entry.changed_by}</span>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default AlertDetail;
