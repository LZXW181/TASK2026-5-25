import { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import LoadingSpinner from '../components/common/LoadingSpinner';
import ConfirmDialog from '../components/common/ConfirmDialog';
import { getRack, getRackReadings, getRackAlerts } from '../api/racks';
import './RackDetailPage.css';

const RackDetailPage = () => {
  const { rackId } = useParams();
  const navigate = useNavigate();
  const [rack, setRack] = useState(null);
  const [readings, setReadings] = useState([]);
  const [alerts, setAlerts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [activeTab, setActiveTab] = useState('readings');

  useEffect(() => {
    loadRackData();
  }, [rackId]);

  const loadRackData = async () => {
    try {
      setLoading(true);
      setError(null);
      const [rackData, readingsData, alertsData] = await Promise.all([
        getRack(rackId),
        getRackReadings(rackId, { limit: 50 }),
        getRackAlerts(rackId, { limit: 20 }),
      ]);

      setRack(rackData);
      setReadings(readingsData || []);
      setAlerts(alertsData || []);
    } catch (err) {
      console.error('Failed to load rack data:', err);
      setError('Failed to load rack information');
    } finally {
      setLoading(false);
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

  if (loading) {
    return (
      <div className="rack-detail-loading">
        <LoadingSpinner size="large" message="Loading rack data..." />
      </div>
    );
  }

  if (error) {
    return (
      <div className="rack-detail-error">
        <h2>Error</h2>
        <p>{error}</p>
        <button onClick={loadRackData} className="retry-btn">
          Retry
        </button>
      </div>
    );
  }

  return (
    <div className="rack-detail-page">
      <div className="page-header">
        <div className="header-left">
          <button onClick={() => navigate(-1)} className="back-btn">
            Back
          </button>
          <h1>{rack?.name || 'Rack Details'}</h1>
        </div>
        <div className="header-right">
          <span className="rack-zone">{rack?.zone?.name}</span>
        </div>
      </div>

      <div className="rack-info-bar">
        <div className="info-item">
          <span className="info-label">Status</span>
          <span className={`info-value status-${rack?.status}`}>
            {rack?.status || 'Unknown'}
          </span>
        </div>
        <div className="info-item">
          <span className="info-label">Sensors</span>
          <span className="info-value">{rack?.sensors?.length || 0}</span>
        </div>
        <div className="info-item">
          <span className="info-label">Avg Temperature</span>
          <span className="info-value">
            {rack?.avg_temperature != null
              ? `${rack.avg_temperature.toFixed(1)}°C`
              : 'N/A'}
          </span>
        </div>
        <div className="info-item">
          <span className="info-label">CEI</span>
          <span className="info-value">
            {rack?.cei != null ? rack.cei.toFixed(2) : 'N/A'}
          </span>
        </div>
      </div>

      <div className="rack-tabs">
        <button
          className={`tab-btn ${activeTab === 'readings' ? 'active' : ''}`}
          onClick={() => setActiveTab('readings')}
        >
          Sensor Readings
        </button>
        <button
          className={`tab-btn ${activeTab === 'alerts' ? 'active' : ''}`}
          onClick={() => setActiveTab('alerts')}
        >
          Alert History
        </button>
      </div>

      <div className="rack-content">
        {activeTab === 'readings' && (
          <div className="readings-section">
            <div className="section-header">
              <h2>Sensor Readings</h2>
            </div>
            <div className="readings-table-container">
              <table className="readings-table">
                <thead>
                  <tr>
                    <th>Sensor</th>
                    <th>Temperature</th>
                    <th>Humidity</th>
                    <th>Status</th>
                    <th>Timestamp</th>
                  </tr>
                </thead>
                <tbody>
                  {readings.length === 0 ? (
                    <tr>
                      <td colSpan="5" className="empty-state">
                        No readings available
                      </td>
                    </tr>
                  ) : (
                    readings.map((reading) => (
                      <tr key={reading.id}>
                        <td>{reading.sensor?.name || 'Unknown'}</td>
                        <td>
                          <span
                            className="temp-badge"
                            style={{
                              backgroundColor: getSeverityColor(reading.status),
                            }}
                          >
                            {reading.temperature != null
                              ? `${reading.temperature.toFixed(1)}°C`
                              : 'N/A'}
                          </span>
                        </td>
                        <td>
                          {reading.humidity != null
                            ? `${reading.humidity.toFixed(1)}%`
                            : 'N/A'}
                        </td>
                        <td>
                          <span className={`status-badge status-${reading.status}`}>
                            {reading.status}
                          </span>
                        </td>
                        <td>
                          {new Date(reading.timestamp).toLocaleString()}
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        )}

        {activeTab === 'alerts' && (
          <div className="alerts-section">
            <div className="section-header">
              <h2>Alert History</h2>
            </div>
            <div className="alerts-list">
              {alerts.length === 0 ? (
                <div className="empty-state">No alerts recorded</div>
              ) : (
                alerts.map((alert) => (
                  <div key={alert.id} className="alert-item">
                    <div
                      className="alert-severity"
                      style={{ backgroundColor: getSeverityColor(alert.severity) }}
                    />
                    <div className="alert-content">
                      <p className="alert-message">{alert.message}</p>
                      <div className="alert-meta">
                        <span
                          className="alert-status"
                          style={{ color: getSeverityColor(alert.severity) }}
                        >
                          {alert.status}
                        </span>
                        <span className="alert-time">
                          {new Date(alert.created_at).toLocaleString()}
                        </span>
                      </div>
                    </div>
                  </div>
                ))
              )}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default RackDetailPage;